<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $products = [
            ['Wireless Headphones', 'Over-ear Bluetooth headphones with noise isolation.', 89.00, 25, true],
            ['Mechanical Keyboard', 'Compact mechanical keyboard with tactile switches.', 120.50, 15, true],
            ['USB-C Charger', '65W fast charger with foldable plug.', 35.00, 40, false],
            ['Laptop Sleeve', 'Water-resistant padded sleeve for 14-inch laptops.', 24.99, 60, false],
            ['Smart Watch', 'Fitness tracking, heart-rate and notifications.', 149.00, 10, true],
            ['Desk Lamp', 'Adjustable LED desk lamp with warm/cool modes.', 42.00, 30, false],
        ];

        foreach ($products as [$name, $description, $price, $stock, $featured]) {
            Product::query()->firstOrCreate(
                ['slug' => Str::slug($name)],
                [
                    'name' => $name,
                    'description' => $description,
                    'price' => $price,
                    'stock' => $stock,
                    'is_featured' => $featured,
                ],
            );
        }
    }
}
