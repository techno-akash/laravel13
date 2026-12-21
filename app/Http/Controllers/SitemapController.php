<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\ContentPage;
use App\Models\Product;
use App\Models\Setting;
use App\Services\SeoService;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SitemapController extends Controller
{
    public function robots(SeoService $seo): Response
    {
        $content = implode("\n", [
            'User-agent: *',
            'Disallow: /admin',
            'Disallow: /auth/',
            'Disallow: /cart',
            'Disallow: /checkout',
            'Disallow: /login',
            'Disallow: /orders',
            'Disallow: /payment',
            'Disallow: /register',
            'Disallow: /search/suggestions',
            'Allow: /',
        ])."\n";

        if (Setting::get('seo_noindex', '0') !== '1') {
            $content .= 'Sitemap: '.$seo->route('seo.sitemap')."\n";
        }

        return response($content, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    public function index(SeoService $seo): StreamedResponse
    {
        abort_if(Setting::get('seo_noindex', '0') === '1', 404);

        return response()->stream(function () use ($seo): void {
            echo '<?xml version="1.0" encoding="UTF-8"?>', "\n";
            echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">', "\n";

            $write = function (string $location, ?string $lastModified = null): void {
                echo '<url><loc>', htmlspecialchars($location, ENT_XML1 | ENT_QUOTES, 'UTF-8'), '</loc>';
                if ($lastModified !== null) {
                    echo '<lastmod>', htmlspecialchars($lastModified, ENT_XML1 | ENT_QUOTES, 'UTF-8'), '</lastmod>';
                }
                echo '</url>', "\n";
            };

            $write($seo->route('home'));

            foreach (Category::query()->has('products')->select('id', 'slug', 'updated_at')->lazyById() as $category) {
                $write(
                    $seo->route('home', ['category' => $category->slug]),
                    $category->updated_at?->toAtomString(),
                );
            }

            foreach (Product::query()->select('id', 'slug', 'updated_at')->lazyById() as $product) {
                $write(
                    $seo->route('products.show', ['product' => $product->slug]),
                    $product->updated_at?->toAtomString(),
                );
            }

            foreach (ContentPage::query()->where('is_published', true)->select('id', 'slug', 'updated_at')->lazyById() as $page) {
                $write(
                    $seo->route('pages.show', ['page' => $page->slug]),
                    $page->updated_at?->toAtomString(),
                );
            }

            echo '</urlset>', "\n";
        }, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
