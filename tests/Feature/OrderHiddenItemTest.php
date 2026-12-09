<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderHiddenItemTest extends TestCase
{
    use RefreshDatabase;

    private function customer(int $balance = 1000): User
    {
        return User::findOrFail(User::query()->insertGetId([
            'name' => 'Customer', 'email' => 'c'.uniqid().'@example.test', 'password' => bcrypt('secret-pass'),
            'type' => 0, 'balance' => $balance, 'created_at' => now(), 'updated_at' => now(),
        ]));
    }

    private function token(User $user): string
    {
        $res = $this->postJson('/v1/api/login', ['email' => $user->email, 'password' => 'secret-pass']);
        $res->assertOk();

        return $res->json('token');
    }

    private function item(bool $hidden, int $price = 100): Product
    {
        $category = Category::first() ?? Category::create(['title' => 'Coffee']);

        return Product::create([
            'title' => 'Latte', 'description' => 'd', 'price' => $price, 'image_url' => '',
            'category_id' => $category->id, 'hidden' => $hidden,
        ]);
    }

    private function post(string $token, array $items)
    {
        return $this->withHeader('Authorization', "Bearer $token")->postJson('/v1/api/orders', ['items' => $items]);
    }

    public function test_requires_token(): void
    {
        $this->postJson('/v1/api/orders', ['items' => []])->assertUnauthorized();
    }

    public function test_visible_only_order_is_created_and_debited(): void
    {
        $user = $this->customer();
        $item = $this->item(false);

        $this->post($this->token($user), [['item_id' => $item->id, 'qty' => 2]])
            ->assertCreated()->assertJsonPath('total_price', 200)->assertJsonPath('status', 'In Process');

        $this->assertSame(800, (int) $user->fresh()->balance);
        $this->assertDatabaseHas('balance_histories', ['user_id' => $user->id, 'type' => 'expenditure', 'amount' => 200]);
    }

    public function test_hidden_item_is_rejected_and_nothing_changes(): void
    {
        $user = $this->customer();
        $hidden = $this->item(true);

        $this->post($this->token($user), [['item_id' => $hidden->id, 'qty' => 1]])
            ->assertStatus(400)->assertJsonStructure(['message']);

        $this->assertSame(0, Order::count());
        $this->assertDatabaseCount('order_product', 0);
        $this->assertSame(1000, (int) $user->fresh()->balance);
    }

    public function test_mixed_order_is_rejected_as_a_whole(): void
    {
        $user = $this->customer();
        $visible = $this->item(false);
        $hidden = $this->item(true);

        $this->post($this->token($user), [
            ['item_id' => $visible->id, 'qty' => 1],
            ['item_id' => $hidden->id, 'qty' => 1],
        ])->assertStatus(400);

        $this->assertSame(0, Order::count());
        $this->assertSame(1000, (int) $user->fresh()->balance);
    }

    public function test_missing_item_and_insufficient_balance_are_rejected(): void
    {
        $user = $this->customer(50);
        $item = $this->item(false);
        $token = $this->token($user);

        $this->post($token, [['item_id' => 9999, 'qty' => 1]])->assertStatus(400);
        $this->post($token, [['item_id' => $item->id, 'qty' => 1]])->assertStatus(400);

        $this->assertSame(0, Order::count());
        $this->assertSame(50, (int) $user->fresh()->balance);
    }

    public function test_web_store_with_hidden_item_flashes_error_and_creates_nothing(): void
    {
        $user = $this->customer();
        $hidden = $this->item(true);
        $cart = json_encode([['id' => $hidden->id, 'qty' => 1, 'size' => 'M']]);
        $_COOKIE['cart'] = $cart;

        try {
            $this->actingAs($user)->from('/order')
                ->post(route('order.store'), ['total_price' => 100])
                ->assertRedirect('/order')->assertSessionHas('error');
        } finally {
            unset($_COOKIE['cart']);
        }

        $this->assertSame(0, Order::count());
        $this->assertSame(1000, (int) $user->fresh()->balance);
    }
}
