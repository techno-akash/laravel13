<?php

namespace App\Models;

use Database\Factories\ContentPageFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class ContentPage extends Model
{
    /** @use HasFactory<ContentPageFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::saved(fn (): bool => Cache::forget('layout.footer_pages.v2'));
        static::deleted(fn (): bool => Cache::forget('layout.footer_pages.v2'));
    }

    protected $fillable = ['title', 'slug', 'body', 'seo_title', 'seo_description', 'is_published', 'show_in_footer'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_published' => 'boolean', 'show_in_footer' => 'boolean'];
    }
}
