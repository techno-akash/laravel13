<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            'audio' => ['Audio', ['wireless-headphones']],
            'desk-setup' => ['Desk Setup', ['mechanical-keyboard', 'desk-lamp']],
            'charging' => ['Charging', ['usb-c-charger']],
            'accessories' => ['Accessories', ['laptop-sleeve']],
            'wearables' => ['Wearables', ['smart-watch']],
        ];

        foreach ($categories as $slug => [$name, $products]) {
            $category = Category::query()->firstOrCreate(['slug' => $slug], ['name' => $name]);

            Product::query()->whereNull('category_id')->whereIn('slug', $products)
                ->update(['category_id' => $category->id]);
        }
    }
}
