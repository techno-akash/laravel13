<?php

namespace App\Models;

use Database\Factories\SupportConversationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class SupportConversation extends Model
{
    /** @use HasFactory<SupportConversationFactory> */
    use HasFactory;

    public const TOPICS = [
        'order' => 'Order issue',
        'return' => 'Return or refund',
        'product' => 'Product question',
        'payment' => 'Payment',
        'other' => 'Something else',
    ];

    public const STATUS_OPEN = 'open';

    public const STATUS_CLOSED = 'closed';

    public const STATUSES = [self::STATUS_OPEN, self::STATUS_CLOSED];

    protected $fillable = [
        'user_id',
        'order_id',
        'guest_name',
        'guest_email',
        'topic',
        'status',
        'last_message_at',
        'closed_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'last_message_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * @return HasMany<SupportMessage, $this>
     */
    public function messages(): HasMany
    {
        return $this->hasMany(SupportMessage::class)->orderBy('id');
    }

    /**
     * @return HasOne<SupportMessage, $this>
     */
    public function latestMessage(): HasOne
    {
        return $this->hasOne(SupportMessage::class)->latestOfMany('id');
    }

    public function topicLabel(): string
    {
        return self::TOPICS[$this->topic] ?? ucfirst((string) $this->topic);
    }

    public function statusLabel(): string
    {
        return $this->isClosed() ? 'Closed' : 'Open';
    }

    public function isClosed(): bool
    {
        return $this->status === self::STATUS_CLOSED;
    }

    public function displayName(): string
    {
        return $this->user?->name ?: $this->guest_name ?: 'Guest customer';
    }

    public function displayEmail(): ?string
    {
        return $this->user?->email ?: $this->guest_email;
    }

    public function orderLabel(): ?string
    {
        return $this->order?->id ? 'Order #'.$this->order->id : null;
    }

    /**
     * @param  array<int, int|string>  $guestConversationIds
     */
    public function isAccessibleByCustomer(?User $user, array $guestConversationIds = []): bool
    {
        if (in_array($this->id, array_map('intval', $guestConversationIds), true)) {
            return true;
        }

        if ($user === null) {
            return false;
        }

        return $this->user_id === $user->id;
    }

    public function unreadCountForCustomer(): int
    {
        return SupportMessage::query()
            ->where('support_conversation_id', $this->id)
            ->where('sender', SupportMessage::SENDER_ADMIN)
            ->whereNull('read_at')
            ->count();
    }

    public function unreadCountForAdmin(): int
    {
        return SupportMessage::query()
            ->where('support_conversation_id', $this->id)
            ->where('sender', SupportMessage::SENDER_CUSTOMER)
            ->whereNull('read_at')
            ->count();
    }

    public function markReadByCustomer(): int
    {
        return SupportMessage::query()
            ->where('support_conversation_id', $this->id)
            ->where('sender', SupportMessage::SENDER_ADMIN)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }

    public function markReadByAdmin(): int
    {
        return SupportMessage::query()
            ->where('support_conversation_id', $this->id)
            ->where('sender', SupportMessage::SENDER_CUSTOMER)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }

    public function preview(): string
    {
        $message = $this->relationLoaded('latestMessage') ? $this->latestMessage : $this->latestMessage()->first();

        return $message ? str($message->body)->squish()->limit(90)->toString() : 'No messages yet.';
    }
}
