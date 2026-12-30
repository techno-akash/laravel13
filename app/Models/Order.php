<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Cache;

class Order extends Model
{
    public const STATUSES = ['placed', 'processing', 'shipped', 'delivered', 'cancelled'];

    protected static function booted(): void
    {
        static::saved(fn (): bool => Cache::forget('admin.dashboard.stats'));
        static::deleted(fn (): bool => Cache::forget('admin.dashboard.stats'));
    }

    protected $fillable = [
        'user_id',
        'name',
        'email',
        'phone',
        'address',
        'payment_method',
        'payment_status',
        'status',
        'carrier',
        'tracking_number',
        'shipped_at',
        'delivered_at',
        'subtotal',
        'discount',
        'shipping',
        'tax',
        'total',
        'coupon_code',
        'paypal_order_id',
        'stripe_session_id',
        'stock_restored_at',
        'refunded_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'shipping' => 'decimal:2',
            'tax' => 'decimal:2',
            'total' => 'decimal:2',
            'shipped_at' => 'datetime',
            'delivered_at' => 'datetime',
            'stock_restored_at' => 'datetime',
            'refunded_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasOne<OrderReturn, $this>
     */
    public function returnRequest(): HasOne
    {
        return $this->hasOne(OrderReturn::class);
    }

    /**
     * @return HasMany<OrderStatusHistory, $this>
     */
    public function statusHistories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class);
    }

    /**
     * @return HasMany<SupportConversation, $this>
     */
    public function supportConversations(): HasMany
    {
        return $this->hasMany(SupportConversation::class);
    }

    /**
     * @param  array<int, int|string>  $guestOrderIds
     */
    public function isAccessibleBy(?User $user, array $guestOrderIds = []): bool
    {
        if (in_array($this->id, array_map('intval', $guestOrderIds), true)) {
            return true;
        }

        if ($user === null) {
            return false;
        }

        return $user->is_admin || $this->user_id === $user->id;
    }

    public function isPaid(): bool
    {
        return $this->payment_status === 'paid';
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'placed' => 'Placed',
            'processing' => 'Processing',
            'shipped' => 'Shipped',
            'delivered' => 'Delivered',
            'cancelled' => 'Cancelled',
            default => ucfirst((string) $this->status),
        };
    }

    public function hasTracking(): bool
    {
        return filled($this->tracking_number);
    }

    public function isCancelled(): bool
    {
        return $this->status === 'cancelled';
    }

    public function isRefunded(): bool
    {
        return $this->payment_status === 'refunded';
    }

    public function canBeCancelled(): bool
    {
        return in_array($this->status, ['placed', 'processing'], true)
            && $this->payment_status !== 'paid';
    }

    public function canBeRefunded(): bool
    {
        return $this->payment_status === 'paid' && ! $this->isRefunded();
    }
}
