<?php

namespace Tests\Feature\Api;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ItemApiTest extends TestCase
{
    use RefreshDatabase;

    private function login(int $type): string
    {
        User::query()->insert([
            'name' => 'U', 'email' => "u{$type}@example.test", 'password' => bcrypt('secret-pass'),
            'type' => $type, 'balance' => 0, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $res = $this->postJson('/v1/api/login', ['email' => "u{$type}@example.test", 'password' => 'secret-pass']);
        $res->assertOk();

        return $res->json('token');
    }

    private function item(array $attrs = []): Product
    {
        $category = Category::first() ?? Category::create(['title' => 'Coffee']);

        return Product::create($attrs + [
            'title' => 'Latte', 'description' => 'd', 'price' => 100, 'image_url' => '', 'category_id' => $category->id,
        ]);
    }

    private function payload(array $over = []): array
    {
        $category = Category::first() ?? Category::create(['title' => 'Coffee']);

        return $over + ['title' => 'New', 'description' => 'desc', 'price' => 50, 'category_id' => $category->id];
    }

    public function test_login_returns_token_and_role_and_stores_hash(): void
    {
        $token = $this->login(1);
        $this->assertDatabaseHas('users', ['api_token' => hash('sha256', $token)]);
        $this->assertDatabaseMissing('users', ['api_token' => $token]);
        $this->postJson('/v1/api/login', ['email' => 'u1@example.test', 'password' => 'secret-pass'])
            ->assertOk()->assertJsonPath('role', 'admin');
    }

    public function test_login_rejects_bad_credentials(): void
    {
        $this->login(0);
        $this->postJson('/v1/api/login', ['email' => 'u0@example.test', 'password' => 'wrong'])->assertStatus(401);
    }

    public function test_write_without_token_is_401(): void
    {
        $product = $this->item();
        $this->postJson('/v1/api/items', $this->payload())->assertStatus(401);
        $this->putJson("/v1/api/items/{$product->id}", ['title' => 'x'])->assertStatus(401);
        $this->deleteJson("/v1/api/items/{$product->id}")->assertStatus(401);
    }

    public function test_customer_token_is_403_and_data_unchanged(): void
    {
        $token = $this->login(0);
        $product = $this->item();
        $h = ['Authorization' => "Bearer {$token}"];

        $this->postJson('/v1/api/items', $this->payload(), $h)->assertStatus(403)->assertJsonStructure(['message']);
        $this->putJson("/v1/api/items/{$product->id}", ['title' => 'x'], $h)->assertStatus(403);
        $this->deleteJson("/v1/api/items/{$product->id}", [], $h)->assertStatus(403);

        $this->assertSame(1, Product::count());
        $this->assertSame('Latte', $product->fresh()->title);
    }

    public function test_staff_can_create_update_delete_and_get_reflects(): void
    {
        $h = ['Authorization' => 'Bearer '.$this->login(1)];

        $created = $this->postJson('/v1/api/items', $this->payload(), $h)->assertStatus(201)
            ->assertJsonStructure(['id', 'title', 'description', 'price', 'image_url', 'category_id', 'category' => ['id', 'title'], 'hidden']);
        $id = $created->json('id');

        $this->putJson("/v1/api/items/{$id}", ['price' => 77], $h)->assertOk()->assertJsonPath('price', 77)->assertJsonPath('title', 'New');
        $this->getJson("/v1/api/items/{$id}")->assertOk()->assertJsonPath('price', 77);

        $this->deleteJson("/v1/api/items/{$id}", [], $h)->assertStatus(204);
        $this->getJson("/v1/api/items/{$id}")->assertStatus(404);
        $this->putJson("/v1/api/items/{$id}", ['title' => 'x'], $h)->assertStatus(404);
        $this->deleteJson("/v1/api/items/{$id}", [], $h)->assertStatus(404);
    }

    public function test_hidden_items_only_for_staff(): void
    {
        $h = ['Authorization' => 'Bearer '.$this->login(1)];
        $product = $this->item();
        $this->putJson("/v1/api/items/{$product->id}", ['hidden' => true], $h)->assertOk()->assertJsonPath('hidden', true);

        $this->getJson('/v1/api/items')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/v1/api/items?include_hidden=1')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson("/v1/api/items/{$product->id}")->assertStatus(404);
        $this->getJson('/v1/api/items', $h)->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/v1/api/items?include_hidden=1', $h)->assertOk()->assertJsonCount(1, 'data');
        $this->getJson("/v1/api/items/{$product->id}", $h)->assertOk();
    }

    public function test_validation_failures_are_422(): void
    {
        $h = ['Authorization' => 'Bearer '.$this->login(1)];
        $this->postJson('/v1/api/items', $this->payload(['price' => -1]), $h)->assertStatus(422);
        $this->postJson('/v1/api/items', $this->payload(['price' => 'abc']), $h)->assertStatus(422);
        $this->postJson('/v1/api/items', $this->payload(['title' => '']), $h)->assertStatus(422);
        $product = $this->item();
        $this->putJson("/v1/api/items/{$product->id}", ['price' => -5], $h)->assertStatus(422);
    }
}
