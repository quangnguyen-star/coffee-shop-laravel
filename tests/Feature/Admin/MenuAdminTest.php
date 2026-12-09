<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MenuAdminTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(int $type): User
    {
        return User::create([
            'name' => 'Tester',
            'email' => 'user'.uniqid().'@example.com',
            'password' => 'secret-pass',
            'type' => $type,
            'balance' => 0,
        ]);
    }

    private function makeCategory(string $title): Category
    {
        $category = new Category();
        $category->title = $title;
        $category->save();

        return $category;
    }

    private function makeProduct(array $overrides = []): Product
    {
        $category = Category::first() ?? $this->makeCategory('Coffee');
        $product = new Product();
        $product->title = $overrides['title'] ?? 'Latte';
        $product->description = 'Milky';
        $product->price = $overrides['price'] ?? 20000;
        $product->image_url = 'https://example.com/latte.png';
        $product->category_id = $category->id;
        $product->hidden = $overrides['hidden'] ?? false;
        $product->save();

        return $product;
    }

    private function payload(array $overrides = []): array
    {
        $category = Category::first() ?? $this->makeCategory('Coffee');

        return array_merge([
            'title' => 'Mocha',
            'description' => 'Chocolatey',
            'price' => 25000,
            'category_id' => $category->id,
            'image_url' => 'https://example.com/mocha.png',
            'hidden' => 0,
        ], $overrides);
    }

    public function test_staff_login_lands_on_menu_admin(): void
    {
        $admin = $this->makeUser(1);

        $this->get('/admin/login')->assertOk()->assertSee('Staff login');
        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'secret-pass'])
            ->assertRedirect(route('admin.menu.index'));
        $this->assertAuthenticatedAs($admin);
    }

    public function test_customer_login_is_rejected_with_message(): void
    {
        $customer = $this->makeUser(0);

        $this->from('/admin/login')
            ->post('/admin/login', ['email' => $customer->email, 'password' => 'secret-pass'])
            ->assertRedirect('/admin/login')
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_manager_login_is_rejected(): void
    {
        $manager = $this->makeUser(2);

        $this->post('/admin/login', ['email' => $manager->email, 'password' => 'secret-pass'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_wrong_password_is_rejected(): void
    {
        $admin = $this->makeUser(1);

        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'wrong'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_logout_signs_staff_out(): void
    {
        $this->actingAs($this->makeUser(1))->post('/admin/logout')->assertRedirect(route('admin.login'));
        $this->assertGuest();
    }

    public function test_guest_and_customer_cannot_open_menu_admin(): void
    {
        $this->get('/admin/menu')->assertRedirect();
        $this->actingAs($this->makeUser(0))->get('/admin/menu')->assertRedirect('/');
        $this->actingAs($this->makeUser(0))->post('/admin/menu', $this->payload())->assertRedirect('/');
        $this->assertDatabaseCount('products', 0);
    }

    public function test_staff_sees_list_with_ids_in_testids(): void
    {
        $product = $this->makeProduct();

        $this->actingAs($this->makeUser(1))->get('/admin/menu')
            ->assertOk()
            ->assertSee('data-testid="menu-item-'.$product->id.'"', false);
    }

    public function test_staff_can_add_item_and_it_shows_on_public_menu(): void
    {
        $admin = $this->makeUser(1);
        $this->makeCategory('Coffee');

        $this->actingAs($admin)->get('/admin/menu/create')->assertOk();
        $this->actingAs($admin)->post('/admin/menu', $this->payload())
            ->assertRedirect(route('admin.menu.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('products', ['title' => 'Mocha', 'price' => 25000]);
        $this->get('/menu')->assertOk()->assertSee('Mocha');
        $this->get('/menu/Coffee')->assertOk()->assertSee('Mocha');
    }

    public function test_validation_errors_are_returned(): void
    {
        $this->actingAs($this->makeUser(1))
            ->from('/admin/menu/create')
            ->post('/admin/menu', ['price' => 'abc'])
            ->assertRedirect('/admin/menu/create')
            ->assertSessionHasErrors(['title', 'description', 'price', 'category_id', 'image_url']);
    }

    public function test_staff_can_edit_and_reprice_item(): void
    {
        $admin = $this->makeUser(1);
        $product = $this->makeProduct();

        $this->actingAs($admin)->get("/admin/menu/{$product->id}/edit")->assertOk()->assertSee('Latte');
        $this->actingAs($admin)->put("/admin/menu/{$product->id}", $this->payload([
            'title' => 'Big Latte',
            'price' => 31000,
        ]))->assertRedirect(route('admin.menu.index'))->assertSessionHas('success');

        $this->assertDatabaseHas('products', ['id' => $product->id, 'title' => 'Big Latte', 'price' => 31000]);
        $this->get('/menu')->assertSee('Big Latte');
    }

    public function test_staff_can_hide_and_unhide_item(): void
    {
        $admin = $this->makeUser(1);
        $product = $this->makeProduct(['title' => 'Cortado']);

        $this->actingAs($admin)->post("/admin/menu/{$product->id}/toggle-hidden")->assertSessionHas('success');
        $this->assertTrue((bool) $product->fresh()->hidden);
        $this->get('/menu')->assertDontSee('Cortado');
        $this->get('/menu/Coffee')->assertDontSee('Cortado');

        $this->actingAs($admin)->post("/admin/menu/{$product->id}/toggle-hidden");
        $this->assertFalse((bool) $product->fresh()->hidden);
        $this->get('/menu')->assertSee('Cortado');
    }

    public function test_staff_can_delete_item(): void
    {
        $product = $this->makeProduct(['title' => 'Affogato']);

        $this->actingAs($this->makeUser(1))->delete("/admin/menu/{$product->id}")
            ->assertRedirect(route('admin.menu.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
        $this->get('/menu')->assertDontSee('Affogato');
    }
}
