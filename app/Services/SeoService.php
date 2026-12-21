<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductVariation;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class SeoService
{
    /** @param array<string, int|string> $parameters */
    public function route(string $name, array $parameters = []): string
    {
        return $this->url(route($name, $parameters, absolute: false));
    }

    public function url(string $path): string
    {
        return rtrim(config('app.url'), '/').'/'.ltrim($path, '/');
    }

    public function description(?string $description): ?string
    {
        return filled($description) ? Str::limit(Str::squish(strip_tags($description)), 170, '…', preserveWords: true) : null;
    }

    /**
     * @param  Collection<int, ProductVariation>  $variants
     * @return array<string, mixed>
     */
    public function product(Product $product, Collection $variants, float $rating, int $reviewCount): array
    {
        $canonical = $this->route('products.show', ['product' => $product->slug]);
        $description = $this->description($product->seo_description ?? $product->description);
        $image = $product->primaryImage()?->path;
        $image ??= $variants->first(fn (ProductVariation $variation): bool => filled($variation->image_path))?->image_path;
        $imageUrl = $image ? $this->url('storage/'.$image) : null;

        $schema = array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $product->name,
            'description' => $this->description($product->description),
            'url' => $canonical,
            'image' => $imageUrl,
        ], fn ($value): bool => $value !== null);

        if (! $product->isVariable()) {
            $schema['offers'] = [
                '@type' => 'Offer',
                'url' => $canonical,
                'priceCurrency' => config('services.paypal.currency', 'USD'),
                'price' => $product->price,
                'availability' => $product->inStock() ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
            ];
        } elseif ($variants->isNotEmpty()) {
            $schema['offers'] = [
                '@type' => 'AggregateOffer',
                'priceCurrency' => config('services.paypal.currency', 'USD'),
                'lowPrice' => $variants->first()->price,
                'highPrice' => $variants->last()->price,
                'offerCount' => $variants->count(),
            ];
        }

        if ($reviewCount > 0) {
            $schema['aggregateRating'] = [
                '@type' => 'AggregateRating',
                'ratingValue' => round($rating, 1),
                'reviewCount' => $reviewCount,
            ];
        }

        return [
            'title' => $product->seo_title ?? $product->name,
            'description' => $description,
            'canonical' => $canonical,
            'og_type' => 'product',
            'image' => $imageUrl,
            'schema' => isset($schema['offers']) || isset($schema['aggregateRating']) ? $schema : null,
        ];
    }
}
