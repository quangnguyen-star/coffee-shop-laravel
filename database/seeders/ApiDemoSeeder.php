<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class ApiDemoSeeder extends Seeder
{
    /**
     * Staff and customer accounts for the token API (test/QA only; passwords come
     * from the environment, falling back to obviously fake values), plus sample items.
     */
    public function run(): void
    {
        $this->user('Api Staff', env('API_STAFF_EMAIL', 'api-staff@example.test'), env('API_STAFF_PASSWORD', 'fake-staff-password'), 1);
        $this->user('Api Customer', env('API_CUSTOMER_EMAIL', 'api-customer@example.test'), env('API_CUSTOMER_PASSWORD', 'fake-customer-password'), 0);

        $category = Category::firstOrCreate(['title' => 'Api Demo']);
        $items = [
            ['Demo Latte', 'Milk and espresso', 25000, false],
            ['Demo Croissant', 'Buttery pastry', 18000, false],
            ['Demo Secret Special', 'Off-menu item', 30000, true],
        ];
        foreach ($items as [$title, $description, $price, $hidden]) {
            Product::firstOrCreate(
                ['title' => $title, 'category_id' => $category->id],
                ['description' => $description, 'price' => $price, 'image_url' => '', 'hidden' => $hidden],
            );
        }
    }

    private function user(string $name, string $email, string $password, int $type): void
    {
        $user = User::firstOrNew(['email' => $email]);
        $user->forceFill(['name' => $name, 'password' => Hash::make($password), 'type' => $type])->save();
    }
}
