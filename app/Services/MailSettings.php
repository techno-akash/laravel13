<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\User;
use Throwable;

class MailSettings
{
    public const string CUSTOMER_ENABLED = 'email_notifications_enabled';

    public const string ADMIN_ENABLED = 'email_admin_notifications_enabled';

    public const string STORE_EMAIL = 'store_email';

    public const string FROM_NAME = 'email_from_name';

    public const string ADMIN_RECIPIENTS = 'order_notification_email';

    public static function customerEmailsEnabled(): bool
    {
        return self::setting(self::CUSTOMER_ENABLED, '1') !== '0';
    }

    public static function adminEmailsEnabled(): bool
    {
        return self::setting(self::ADMIN_ENABLED, '1') !== '0';
    }

    public static function storeEmail(): ?string
    {
        return self::firstValid([
            self::setting(self::STORE_EMAIL),
            config('mail.from.address'),
        ]);
    }

    public static function supportEmail(): string
    {
        return self::storeEmail() ?? self::fromAddress();
    }

    public static function fromAddress(): string
    {
        return self::firstValid([
            config('mail.from.address'),
            'northline@yopmail.com',
        ]) ?? 'northline@yopmail.com';
    }

    public static function fromName(): string
    {
        $name = trim((string) self::setting(self::FROM_NAME));

        return $name !== '' ? $name : (string) (config('app.store_name') ?: config('app.name'));
    }

    /**
     * @return list<string>
     */
    public static function adminRecipients(): array
    {
        $configured = self::parseRecipients(self::setting(self::ADMIN_RECIPIENTS));

        if ($configured !== []) {
            return $configured;
        }

        $fallback = self::firstValid([config('mail.admin_address')]);

        if ($fallback !== null) {
            return [$fallback];
        }

        try {
            $admins = self::parseRecipients(
                User::query()->where('is_admin', true)->pluck('email')->implode(',')
            );

            if ($admins !== []) {
                return $admins;
            }
        } catch (Throwable) {
            // Fall through to the store support address.
        }

        return [self::supportEmail()];
    }

    /**
     * @return list<string>
     */
    public static function parseRecipients(?string $value): array
    {
        return array_values(array_unique(array_filter(
            self::recipientTokens($value),
            fn (string $email): bool => filter_var($email, FILTER_VALIDATE_EMAIL) !== false,
        )));
    }

    public static function hasInvalidRecipients(?string $value): bool
    {
        foreach (self::recipientTokens($value) as $token) {
            if (filter_var($token, FILTER_VALIDATE_EMAIL) === false) {
                return true;
            }
        }

        return false;
    }

    public static function formatRecipients(?string $value): string
    {
        return implode(', ', self::parseRecipients($value));
    }

    /**
     * @param  list<string|null>  $candidates
     */
    private static function firstValid(array $candidates): ?string
    {
        foreach ($candidates as $candidate) {
            $email = trim((string) $candidate);

            if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) !== false) {
                return $email;
            }
        }

        return null;
    }

    private static function setting(string $key, ?string $default = null): ?string
    {
        try {
            return Setting::get($key, $default);
        } catch (Throwable) {
            return $default;
        }
    }

    /**
     * @return list<string>
     */
    private static function recipientTokens(?string $value): array
    {
        $tokens = preg_split('/[,;\s]+/', trim((string) $value), -1, PREG_SPLIT_NO_EMPTY);

        return array_values(array_map('trim', $tokens ?: []));
    }
}
