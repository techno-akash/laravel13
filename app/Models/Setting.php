<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $fillable = [
        'key',
        'value',
    ];

    protected static function booted(): void
    {
        static::saved(fn (): bool => Cache::forget('settings.all'));
        static::deleted(fn (): bool => Cache::forget('settings.all'));
    }

    public static function get(string $key, ?string $default = null): ?string
    {
        /** @var array<string, string|null> $settings */
        $settings = Cache::rememberForever('settings.all', fn (): array => static::query()->pluck('value', 'key')->all());

        return $settings[$key] ?? $default;
    }

    public static function put(string $key, ?string $value): void
    {
        static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        Cache::forget('settings.all');
    }
}
