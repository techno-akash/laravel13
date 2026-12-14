<?php

namespace Database\Seeders;

use App\Models\Attribute;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class AttributeSeeder extends Seeder
{
    public function run(): void
    {
        $definitions = [
            ['Color', 'color', [
                ['Black', '#111827'],
                ['Blue', '#1d4ed8'],
                ['Silver', '#cbd5e1'],
            ]],
            ['Size', 'text', [
                ['S', null],
                ['M', null],
                ['L', null],
                ['XL', null],
            ]],
        ];

        foreach ($definitions as [$name, $type, $options]) {
            $attribute = Attribute::query()->firstOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'type' => $type],
            );

            foreach ($options as $position => [$value, $hex]) {
                $attribute->values()->firstOrCreate(
                    ['value' => $value],
                    ['hex' => $hex, 'position' => $position],
                );
            }
        }

        $product = Product::query()->where('slug', 'wireless-headphones')->first();
        $color = Attribute::query()->where('slug', 'color')->first();
        $size = Attribute::query()->where('slug', 'size')->first();

        if (! $product || ! $color || ! $size) {
            return;
        }

        $colors = $color->values()->whereIn('value', ['Black', 'Blue'])->get()->keyBy('value');
        $sizes = $size->values()->whereIn('value', ['M', 'L'])->get()->keyBy('value');

        $product->attributeValues()->syncWithoutDetaching(
            $colors->pluck('id')->merge($sizes->pluck('id'))->all()
        );

        $product->update(['type' => 'variable']);

        $combinations = [
            ['Black', 'M', 89.00, 6],
            ['Black', 'L', 92.00, 5],
            ['Blue', 'M', 95.00, 8],
            ['Blue', 'L', 98.00, 4],
        ];

        foreach ($combinations as [$colorName, $sizeName, $price, $stock]) {
            if (! isset($colors[$colorName], $sizes[$sizeName])) {
                continue;
            }

            $variation = $product->variations()->updateOrCreate(
                ['sku' => 'WH-'.strtoupper($colorName).'-'.$sizeName],
                ['price' => $price, 'stock' => $stock],
            );

            $variation->attributeValues()->syncWithoutDetaching([
                $colors[$colorName]->id,
                $sizes[$sizeName]->id,
            ]);
        }

        $all = $product->variations()->get();

        if ($all->isNotEmpty()) {
            $product->update([
                'price' => (float) $all->min('price'),
                'stock' => (int) $all->sum('stock'),
            ]);
        }
    }
}
