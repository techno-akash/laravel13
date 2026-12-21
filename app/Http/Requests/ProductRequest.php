<?php

namespace App\Http\Requests;

use App\Models\AttributeValue;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'sku' => ['nullable', 'string', 'max:100', Rule::unique('products', 'sku')->ignore($this->route('product'))],
            'description' => ['nullable', 'string'],
            'seo_title' => ['nullable', 'string', 'max:70'],
            'seo_description' => ['nullable', 'string', 'max:170'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'price' => ['required', 'numeric', 'min:0'],
            'compare_at_price' => ['exclude_if:type,variable', 'nullable', 'numeric', 'decimal:0,2', 'max:99999999.99', 'gt:price'],
            'stock' => ['required', 'integer', 'min:0'],
            'type' => ['required', Rule::in(['simple', 'variable'])],
            'is_featured' => ['nullable', 'boolean'],
            'images' => ['nullable', 'array'],
            'images.*' => ['file', 'mimes:jpg,jpeg,png,webp,avif,gif,bmp', 'max:4096'],
            'attribute_values' => ['nullable', 'array'],
            'attribute_values.*' => ['integer', 'exists:attribute_values,id'],
            'variations' => ['exclude_unless:type,variable', 'nullable', 'array'],
            'variations.*.id' => ['nullable', 'integer', 'distinct', Rule::exists('product_variations', 'id')
                ->where('product_id', $this->route('product')?->id)],
            'variations.*.sku' => ['nullable', 'string', 'max:100'],
            'variations.*.price' => ['required_with:variations', 'numeric', 'min:0'],
            'variations.*.compare_at_price' => ['nullable', 'numeric', 'decimal:0,2', 'max:99999999.99', 'gt:variations.*.price'],
            'variations.*.stock' => ['required_with:variations', 'integer', 'min:0'],
            'variations.*.attribute_value_ids' => ['required_with:variations', 'array', 'min:1'],
            'variations.*.attribute_value_ids.*' => ['integer', 'exists:attribute_values,id'],
            'variations.*.image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,avif,gif,bmp', 'max:4096'],
            'variations.*.remove_image' => ['nullable', 'boolean'],
        ];
    }

    /** @return array<int, callable(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $data = $validator->validated();
            if (empty($data['variations'])) {
                return;
            }

            $assigned = AttributeValue::query()->whereKey($data['attribute_values'] ?? [])->pluck('attribute_id', 'id');
            $attributeCount = $assigned->unique()->count();
            $combinations = [];

            foreach ($data['variations'] as $index => $variation) {
                $ids = collect($variation['attribute_value_ids'])->map(fn ($id): int => (int) $id)->sort();
                $attributes = $ids->map(fn (int $id): ?int => $assigned->get($id));
                $field = "variations.$index.attribute_value_ids";

                if ($attributes->containsStrict(null) || $ids->count() !== $attributeCount || $attributes->unique()->count() !== $attributeCount) {
                    $validator->errors()->add($field, 'Choose one assigned option for each product attribute.');

                    continue;
                }

                $combination = $ids->implode(':');
                if (isset($combinations[$combination])) {
                    $validator->errors()->add($field, 'Each variation must have a unique combination of options.');
                }
                $combinations[$combination] = true;
            }
        }];
    }
}
