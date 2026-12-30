<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;

class ProductImage extends Model
{
    protected static function booted(): void
    {
        static::saved(fn (): bool => Cache::forget('home.featured.v2'));
        static::deleted(fn (): bool => Cache::forget('home.featured.v2'));
    }

    protected $fillable = [
        'product_id',
        'path',
        'position',
        'is_primary',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'is_primary' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function url(): string
    {
        return asset('storage/'.$this->path);
    }
}
