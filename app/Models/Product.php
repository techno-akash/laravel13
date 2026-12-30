<?php

namespace App\Models;

use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::saved(fn (): bool => static::forgetStorefrontCache());
        static::deleted(fn (): bool => static::forgetStorefrontCache());
    }

    public static function forgetStorefrontCache(): bool
    {
        Cache::forget('home.categories.v2');
        Cache::forget('home.featured.v2');
        Cache::forget('admin.dashboard.stats');

        return true;
    }

    protected $fillable = [
        'name',
        'slug',
        'sku',
        'description',
        'price',
        'compare_at_price',
        'stock',
        'is_featured',
        'type',
        'category_id',
        'seo_title',
        'seo_description',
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
            'is_featured' => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * @return HasMany<ProductImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('position')->orderBy('id');
    }

    public function primaryImage(): ?ProductImage
    {
        return $this->images->firstWhere('is_primary', true) ?? $this->images->first();
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return BelongsToMany<AttributeValue, $this>
     */
    public function attributeValues(): BelongsToMany
    {
        return $this->belongsToMany(AttributeValue::class, 'product_attribute_value')->withTimestamps();
    }

    /**
     * @return HasMany<ProductVariation, $this>
     */
    public function variations(): HasMany
    {
        return $this->hasMany(ProductVariation::class);
    }

    /** @return HasMany<ProductReview, $this> */
    public function reviews(): HasMany
    {
        return $this->hasMany(ProductReview::class);
    }

    /** @return HasMany<ProductReview, $this> */
    public function visibleReviews(): HasMany
    {
        return $this->reviews()->where('is_visible', true);
    }

    /** @return Collection<int, ProductVariation> */
    public function storefrontVariations(): Collection
    {
        if (! $this->isVariable() || $this->attributeValues->isEmpty()) {
            return collect();
        }

        $assignedIds = $this->attributeValues->modelKeys();
        $groupCount = $this->attributeValues->unique('attribute_id')->count();

        return $this->variations->filter(fn (ProductVariation $variation): bool => $variation->attributeValues->count() === $groupCount
            && $variation->attributeValues->unique('attribute_id')->count() === $groupCount
            && array_diff($variation->attributeValues->modelKeys(), $assignedIds) === []
        )->sortBy('price')->values();
    }

    public function originalPrice(): ?float
    {
        return $this->compare_at_price > $this->price ? (float) $this->compare_at_price : null;
    }

    public function isVariable(): bool
    {
        return $this->type === 'variable';
    }

    public function inStock(): bool
    {
        return $this->stock > 0;
    }

    public function isOnSale(): bool
    {
        return $this->originalPrice() !== null;
    }

    public function isLowStock(): bool
    {
        return $this->stock > 0 && $this->stock <= 5;
    }

    /**
     * @return HasMany<Wishlist, $this>
     */
    public function wishlists(): HasMany
    {
        return $this->hasMany(Wishlist::class);
    }
}
