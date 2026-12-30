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
    private const MAX_URLS_PER_SITEMAP = 10000;

    private const SECTIONS = ['pages', 'categories', 'products'];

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

        $productCount = Product::query()->count();
        $categoryCount = Category::query()->has('products')->count();
        $pageCount = ContentPage::query()->where('is_published', true)->count();
        $totalUrls = 1 + $categoryCount + $productCount + $pageCount;

        if ($totalUrls <= self::MAX_URLS_PER_SITEMAP) {
            return response()->stream(function () use ($seo): void {
                $this->startUrlSet();
                $write = $this->urlWriter();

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

                $this->endUrlSet();
            }, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
        }

        $sections = [
            ['pages', max(1, (int) ceil($pageCount / self::MAX_URLS_PER_SITEMAP))],
            ['categories', (int) ceil($categoryCount / self::MAX_URLS_PER_SITEMAP)],
            ['products', (int) ceil($productCount / self::MAX_URLS_PER_SITEMAP)],
        ];

        return response()->stream(function () use ($seo, $sections): void {
            echo '<?xml version="1.0" encoding="UTF-8"?>', "\n";
            echo '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">', "\n";

            foreach ($sections as [$section, $pageCount]) {
                for ($page = 1; $page <= $pageCount; $page++) {
                    $location = $seo->route('seo.sitemap.section', ['section' => $section, 'page' => $page]);
                    echo '<sitemap><loc>', htmlspecialchars($location, ENT_XML1 | ENT_QUOTES, 'UTF-8'), '</loc></sitemap>', "\n";
                }
            }

            echo '</sitemapindex>', "\n";
        }, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function section(SeoService $seo, string $section, int $page): StreamedResponse
    {
        abort_if(Setting::get('seo_noindex', '0') === '1', 404);
        abort_unless(in_array($section, self::SECTIONS, true) && $page >= 1, 404);

        return response()->stream(function () use ($seo, $section, $page): void {
            $this->startUrlSet();
            $write = $this->urlWriter();

            if ($section === 'pages') {
                if ($page === 1) {
                    $write($seo->route('home'));
                }

                foreach (ContentPage::query()->where('is_published', true)->select('id', 'slug', 'updated_at')->orderBy('id')->forPage($page, self::MAX_URLS_PER_SITEMAP)->get() as $contentPage) {
                    $write(
                        $seo->route('pages.show', ['page' => $contentPage->slug]),
                        $contentPage->updated_at?->toAtomString(),
                    );
                }
            } elseif ($section === 'categories') {
                foreach (Category::query()->has('products')->select('id', 'slug', 'updated_at')->orderBy('id')->forPage($page, self::MAX_URLS_PER_SITEMAP)->get() as $category) {
                    $write(
                        $seo->route('home', ['category' => $category->slug]),
                        $category->updated_at?->toAtomString(),
                    );
                }
            } else {
                foreach (Product::query()->select('id', 'slug', 'updated_at')->orderBy('id')->forPage($page, self::MAX_URLS_PER_SITEMAP)->get() as $product) {
                    $write(
                        $seo->route('products.show', ['product' => $product->slug]),
                        $product->updated_at?->toAtomString(),
                    );
                }
            }

            $this->endUrlSet();
        }, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    private function startUrlSet(): void
    {
        echo '<?xml version="1.0" encoding="UTF-8"?>', "\n";
        echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">', "\n";
    }

    private function endUrlSet(): void
    {
        echo '</urlset>', "\n";
    }

    private function urlWriter(): \Closure
    {
        return function (string $location, ?string $lastModified = null): void {
            echo '<url><loc>', htmlspecialchars($location, ENT_XML1 | ENT_QUOTES, 'UTF-8'), '</loc>';
            if ($lastModified !== null) {
                echo '<lastmod>', htmlspecialchars($lastModified, ENT_XML1 | ENT_QUOTES, 'UTF-8'), '</lastmod>';
            }
            echo '</url>', "\n";
        };
    }
}
