<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class ProductVariation extends Model
{
    protected $fillable = [
        'product_id',
        'sku',
        'image_path',
        'price',
        'compare_at_price',
        'stock',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'compare_at_price' => 'decimal:2',
            'stock' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @return BelongsToMany<AttributeValue, $this>
     */
    public function attributeValues(): BelongsToMany
    {
        return $this->belongsToMany(AttributeValue::class, 'product_variation_attribute_value')->withTimestamps();
    }

    public function optionLabel(): string
    {
        return $this->attributeValues->map(fn (AttributeValue $value): string => $value->value)->implode(' / ');
    }

    public function url(): ?string
    {
        return $this->image_path ? asset('storage/'.$this->image_path) : null;
    }

    public function inStock(): bool
    {
        return $this->stock > 0;
    }

    public function originalPrice(): ?float
    {
        return $this->compare_at_price > $this->price ? (float) $this->compare_at_price : null;
    }
}
