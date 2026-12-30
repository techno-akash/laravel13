<?php

namespace App\Models;

use Database\Factories\CouponFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Coupon extends Model
{
    /** @use HasFactory<CouponFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::saved(fn (): bool => Cache::forget('admin.dashboard.stats'));
        static::deleted(fn (): bool => Cache::forget('admin.dashboard.stats'));
    }

    protected $fillable = [
        'code',
        'type',
        'value',
        'min_total',
        'product_id',
        'category_id',
        'first_order_only',
        'usage_limit',
        'per_user_limit',
        'used_count',
        'expires_at',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'value' => 'decimal:2',
            'min_total' => 'decimal:2',
            'usage_limit' => 'integer',
            'per_user_limit' => 'integer',
            'used_count' => 'integer',
            'expires_at' => 'datetime',
            'is_active' => 'boolean',
            'product_id' => 'integer',
            'category_id' => 'integer',
            'first_order_only' => 'boolean',
        ];
    }

    /**
     * @param  Builder<Coupon>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true)
            ->where(function (Builder $query): void {
                $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
            });
    }

    public function isValidFor(float $subtotal, ?User $user = null, ?float $eligibleSubtotal = null, ?int $usedByUser = null, ?bool $hasOrders = null): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->expires_at !== null && $this->expires_at->isPast()) {
            return false;
        }

        if ($this->usage_limit !== null && $this->used_count >= $this->usage_limit) {
            return false;
        }

        if ($user !== null && $this->per_user_limit !== null && ($usedByUser ?? $this->usedByUser($user)) >= $this->per_user_limit) {
            return false;
        }

        if ($this->first_order_only) {
            if ($user === null || ($hasOrders ?? $user->orders()->where('status', '!=', 'cancelled')->exists())) {
                return false;
            }
        }

        if ($eligibleSubtotal !== null && $eligibleSubtotal <= 0.0) {
            return false;
        }

        return $subtotal >= (float) $this->min_total;
    }

    public function isScoped(): bool
    {
        return $this->product_id !== null || $this->category_id !== null;
    }

    public function appliesToProduct(Product $product): bool
    {
        if ($this->product_id !== null && $product->id !== $this->product_id) {
            return false;
        }

        if ($this->category_id !== null && $product->category_id !== $this->category_id) {
            return false;
        }

        return true;
    }

    public function scopeLabel(): string
    {
        if ($this->product_id !== null) {
            return 'Product #'.$this->product_id;
        }

        if ($this->category_id !== null) {
            return 'Category #'.$this->category_id;
        }

        return 'All products';
    }

    public function usedByUser(User $user): int
    {
        return Order::query()
            ->where('user_id', $user->id)
            ->where('coupon_code', $this->code)
            ->where('status', '!=', 'cancelled')
            ->count();
    }

    public function isExhausted(): bool
    {
        return $this->usage_limit !== null && $this->used_count >= $this->usage_limit;
    }

    public function discountFor(float $subtotal, ?float $eligibleSubtotal = null): float
    {
        $base = max(0.0, $eligibleSubtotal ?? $subtotal);
        $discount = $this->type === 'percent'
            ? $base * ((float) $this->value / 100)
            : (float) $this->value;

        return round(min($discount, $base), 2);
    }
}
