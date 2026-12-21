<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariation;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class ProductService
{
    /**
     * @param  array{name: string, sku?: string|null, description?: string|null, seo_title?: string|null, seo_description?: string|null, category_id?: int|string|null, compare_at_price?: float|string|null, price: float|string, stock: int|string, type?: string, is_featured?: bool, attribute_values?: array<int, int|string>, variations?: array<int, array<string, mixed>>}  $data
     * @param  array<int, UploadedFile>  $images
     */
    public function create(array $data, array $images = []): Product
    {
        return DB::transaction(function () use ($data, $images): Product {
            $type = $data['type'] ?? 'simple';

            $product = Product::create([
                'name' => $data['name'],
                'slug' => $this->uniqueSlug($data['name']),
                'sku' => filled($data['sku'] ?? null) ? trim((string) $data['sku']) : null,
                'description' => $data['description'] ?? null,
                'seo_title' => $data['seo_title'] ?? null,
                'seo_description' => $data['seo_description'] ?? null,
                'category_id' => $data['category_id'] ?? null,
                'price' => $data['price'],
                'compare_at_price' => $data['compare_at_price'] ?? null,
                'stock' => $data['stock'],
                'is_featured' => (bool) ($data['is_featured'] ?? false),
                'type' => $type,
            ]);

            $this->storeImages($product, $images);

            $product->attributeValues()->sync($data['attribute_values'] ?? []);

            $this->syncVariations($product, $data['variations'] ?? [], $type === 'variable');

            return $product;
        });
    }

    /**
     * @param  array{name: string, sku?: string|null, description?: string|null, seo_title?: string|null, seo_description?: string|null, category_id?: int|string|null, compare_at_price?: float|string|null, price: float|string, stock: int|string, type?: string, is_featured?: bool, attribute_values?: array<int, int|string>, variations?: array<int, array<string, mixed>>}  $data
     * @param  array<int, UploadedFile>  $images
     */
    public function update(Product $product, array $data, array $images = []): Product
    {
        return DB::transaction(function () use ($product, $data, $images): Product {
            $product = Product::query()->lockForUpdate()->findOrFail($product->id);
            $type = $data['type'] ?? $product->type;
            $originalPrice = array_key_exists('compare_at_price', $data)
                ? $data['compare_at_price']
                : ($product->isVariable() ? null : $product->compare_at_price);

            $product->update([
                'name' => $data['name'],
                'slug' => $product->slug === Str::slug($data['name'])
                    ? $product->slug
                    : $this->uniqueSlug($data['name'], $product->id),
                'sku' => array_key_exists('sku', $data)
                    ? (filled($data['sku']) ? trim((string) $data['sku']) : null)
                    : $product->sku,
                'description' => $data['description'] ?? null,
                'seo_title' => array_key_exists('seo_title', $data) ? $data['seo_title'] : $product->seo_title,
                'seo_description' => array_key_exists('seo_description', $data) ? $data['seo_description'] : $product->seo_description,
                'category_id' => array_key_exists('category_id', $data) ? $data['category_id'] : $product->category_id,
                'price' => $data['price'],
                'compare_at_price' => $type === 'simple' && $originalPrice > $data['price'] ? $originalPrice : null,
                'stock' => $data['stock'],
                'is_featured' => (bool) ($data['is_featured'] ?? false),
                'type' => $type,
            ]);

            $this->storeImages($product, $images);

            $product->attributeValues()->sync($data['attribute_values'] ?? []);

            $this->syncVariations($product, $data['variations'] ?? [], $type === 'variable');

            return $product;
        });
    }

    public function delete(Product $product): void
    {
        DB::transaction(function () use ($product): void {
            $product = Product::query()->lockForUpdate()->findOrFail($product->id);

            foreach ($product->variations as $variation) {
                $this->deleteVariation($variation);
            }

            foreach ($product->images as $image) {
                $this->deleteFileAfterCommit($image->path);
            }

            $product->delete();
        });
    }

    /**
     * @param  array<int, int>  $optionIds
     */
    public function removeVariationsUsingOptions(array $optionIds): void
    {
        if ($optionIds === []) {
            return;
        }

        $usesRemovedOption = fn ($query) => $query->whereHas('attributeValues', fn ($values) => $values->whereKey($optionIds));

        foreach (Product::query()->whereHas('variations', $usesRemovedOption)->orderBy('id')->lockForUpdate()->get() as $product) {
            foreach ($usesRemovedOption($product->variations())->get() as $variation) {
                $this->deleteVariation($variation);
            }

            $this->updateVariationTotals($product);
        }
    }

    public function deleteImage(ProductImage $image): void
    {
        $product = $image->product;

        Storage::disk('public')->delete($image->path);
        $image->delete();

        if ($product) {
            $this->reindex($product);
        }
    }

    /**
     * Persist a new image order. The first image becomes the main (primary) image.
     *
     * @param  array<int, int|string>  $orderedIds
     */
    public function reorderImages(Product $product, array $orderedIds): void
    {
        DB::transaction(function () use ($product, $orderedIds): void {
            $validIds = $product->images()->pluck('id')->map(fn ($id): int => (int) $id)->all();
            $position = 0;

            foreach ($orderedIds as $id) {
                $id = (int) $id;

                if (! in_array($id, $validIds, true)) {
                    continue;
                }

                $product->images()->whereKey($id)->update([
                    'position' => $position,
                    'is_primary' => $position === 0,
                ]);

                $position++;
            }

            $handled = array_map('intval', $orderedIds);
            $remaining = array_diff($validIds, $handled);

            foreach ($remaining as $id) {
                $product->images()->whereKey($id)->update([
                    'position' => $position,
                    'is_primary' => false,
                ]);

                $position++;
            }
        });
    }

    /**
     * @param  array<int, UploadedFile>  $images
     */
    private function storeImages(Product $product, array $images): void
    {
        $max = $product->images()->max('position');
        $position = $max === null ? 0 : ((int) $max) + 1;

        foreach ($images as $image) {
            $path = $this->storeImage($image, 'products');

            $product->images()->create([
                'path' => $path,
                'position' => $position,
                'is_primary' => $position === 0,
            ]);

            $position++;
        }
    }

    private function reindex(Product $product): void
    {
        $position = 0;

        foreach ($product->images()->orderBy('position')->orderBy('id')->get() as $image) {
            $image->update([
                'position' => $position,
                'is_primary' => $position === 0,
            ]);

            $position++;
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $variations
     */
    private function syncVariations(Product $product, array $variations, bool $isVariable): void
    {
        $existing = $product->variations()->get()->keyBy('id');
        $keep = [];

        foreach ($isVariable ? $variations : [] as $row) {
            $variation = $existing->get($row['id'] ?? 0);
            $price = $row['price'] ?? $product->price;
            $originalPrice = array_key_exists('compare_at_price', $row) ? $row['compare_at_price'] : $variation?->compare_at_price;
            $payload = [
                'sku' => filled($row['sku'] ?? null) ? (string) $row['sku'] : null,
                'price' => $price,
                'compare_at_price' => $originalPrice > $price ? $originalPrice : null,
                'stock' => (int) ($row['stock'] ?? 0),
            ];

            $image = $row['image'] ?? null;

            if ($image instanceof UploadedFile || ! empty($row['remove_image'])) {
                $payload['image_path'] = $image instanceof UploadedFile ? $this->storeImage($image, 'variations') : null;
                $this->deleteFileAfterCommit($variation?->image_path);
            }

            if ($variation) {
                $variation->update($payload);
            } else {
                $variation = $product->variations()->create($payload);
            }

            $variation->attributeValues()->sync($row['attribute_value_ids'] ?? []);

            $keep[] = $variation->id;
        }

        foreach ($existing->except($keep) as $variation) {
            $this->deleteVariation($variation);
        }

        if ($isVariable) {
            $this->updateVariationTotals($product);
        }
    }

    private function updateVariationTotals(Product $product): void
    {
        $lowestPriced = $product->variations()->orderBy('price')->orderBy('id')->first(['price', 'compare_at_price']);

        $product->update([
            'price' => $lowestPriced?->price ?? $product->price,
            'compare_at_price' => $lowestPriced?->originalPrice(),
            'stock' => (int) $product->variations()->sum('stock'),
        ]);
    }

    private function deleteVariation(ProductVariation $variation): void
    {
        $variation->delete();
        $this->deleteFileAfterCommit($variation->image_path);
    }

    private function storeImage(UploadedFile $image, string $directory): string
    {
        $path = $image->store($directory, 'public');

        if ($path === false) {
            throw new RuntimeException('The product image could not be stored.');
        }

        DB::afterRollBack(fn () => Storage::disk('public')->delete($path));

        return $path;
    }

    private function deleteFileAfterCommit(?string $path): void
    {
        if ($path !== null) {
            DB::afterCommit(fn () => Storage::disk('public')->delete($path));
        }
    }

    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $slug = Str::slug($name);
        $original = $slug ?: 'product';
        $counter = 1;

        while (
            Product::query()
                ->where('slug', $slug)
                ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = $original.'-'.$counter++;
        }

        return $slug;
    }
}
