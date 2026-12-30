<?php

namespace App\Models;

use Database\Factories\SupportMessageFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupportMessage extends Model
{
    /** @use HasFactory<SupportMessageFactory> */
    use HasFactory;

    public const SENDER_CUSTOMER = 'customer';

    public const SENDER_ADMIN = 'admin';

    public const SENDER_SYSTEM = 'system';

    protected $fillable = [
        'support_conversation_id',
        'user_id',
        'sender',
        'body',
        'read_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['read_at' => 'datetime'];
    }

    /**
     * @return BelongsTo<SupportConversation, $this>
     */
    public function conversation(): BelongsTo
    {
        return $this->belongsTo(SupportConversation::class, 'support_conversation_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isFromAdmin(): bool
    {
        return $this->sender === self::SENDER_ADMIN;
    }

    public function isFromCustomer(): bool
    {
        return $this->sender === self::SENDER_CUSTOMER;
    }

    /**
     * @return array{id: int, sender: string, sender_name: string, body: string, created_at: string, created_label: string, read_at: string|null}
     */
    public function toChatArray(?string $customerName = null): array
    {
        $senderName = match ($this->sender) {
            self::SENDER_ADMIN => $this->user?->name ?: 'Support team',
            self::SENDER_CUSTOMER => $customerName ?: 'Customer',
            default => 'System',
        };

        return [
            'id' => $this->id,
            'sender' => $this->sender,
            'sender_name' => $senderName,
            'body' => $this->body,
            'created_at' => $this->created_at?->toIso8601String(),
            'created_label' => $this->created_at?->format('M j, g:i a'),
            'read_at' => $this->read_at?->toIso8601String(),
        ];
    }
}
