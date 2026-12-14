<?php

namespace App\Services;

use App\Models\Attribute;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AttributeService
{
    public function __construct(private readonly ProductService $products) {}

    /**
     * @param  array{name: string, type: string, options: array<int, array{id?: int|string|null, value: string, hex?: string|null}>}  $data
     */
    public function create(array $data): Attribute
    {
        return DB::transaction(function () use ($data): Attribute {
            $attribute = Attribute::create([
                'name' => $data['name'],
                'slug' => $this->uniqueSlug($data['name']),
                'type' => $data['type'],
            ]);

            $this->syncValues($attribute, $data['options']);

            return $attribute;
        });
    }

    /**
     * @param  array{name: string, type: string, options?: array<int, array{id?: int|string|null, value: string, hex?: string|null}>}  $data
     */
    public function update(Attribute $attribute, array $data): void
    {
        DB::transaction(function () use ($attribute, $data): void {
            $attribute->update([
                'name' => $data['name'],
                'slug' => $attribute->slug === Str::slug($data['name'])
                    ? $attribute->slug
                    : $this->uniqueSlug($data['name'], $attribute->id),
                'type' => $data['type'],
            ]);

            $this->syncValues($attribute, $data['options'] ?? []);
        });
    }

    public function delete(Attribute $attribute): void
    {
        DB::transaction(function () use ($attribute): void {
            $this->products->removeVariationsUsingOptions($attribute->values()->pluck('id')->all());
            $attribute->delete();
        });
    }

    /**
     * @param  array<int, array{id?: int|string|null, value: string, hex?: string|null}>  $options
     */
    private function syncValues(Attribute $attribute, array $options): void
    {
        $keep = [];
        $position = 0;

        foreach ($options as $option) {
            $value = trim((string) ($option['value'] ?? ''));

            if ($value === '') {
                continue;
            }

            $payload = [
                'value' => $value,
                'hex' => filled($option['hex'] ?? null) ? trim((string) $option['hex']) : null,
                'position' => $position,
            ];

            $existing = filled($option['id'] ?? null)
                ? $attribute->values()->whereKey($option['id'])->first()
                : null;

            if ($existing) {
                $existing->update($payload);
                $keep[] = $existing->id;
            } else {
                $keep[] = $attribute->values()->create($payload)->id;
            }

            $position++;
        }

        $removed = $attribute->values()->whereNotIn('id', $keep)->pluck('id')->all();
        $this->products->removeVariationsUsingOptions($removed);
        $attribute->values()->whereKey($removed)->delete();
    }

    private function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $slug = Str::slug($name);
        $original = $slug ?: 'attribute';
        $counter = 1;

        while (
            Attribute::query()
                ->where('slug', $slug)
                ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = $original.'-'.$counter++;
        }

        return $slug;
    }
}
