<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariation;
use App\Models\Setting;
use App\Services\SearchService;
use App\Services\SeoService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class HomeController extends Controller
{
    public function __construct(private readonly SearchService $search) {}

    public function index(Request $request, SeoService $seoService): View
    {
        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:255'],
            'sort' => ['nullable', Rule::in(['newest', 'price-asc', 'price-desc', 'name'])],
            'min_price' => ['nullable', 'numeric', 'min:0'],
            'max_price' => ['nullable', 'numeric', 'min:0'],
            'in_stock' => ['nullable', 'boolean'],
        ]);
        $search = trim($data['q'] ?? '');
        $category = isset($data['category']) ? Category::query()->where('slug', $data['category'])->firstOrFail() : null;
        $categories = Category::hydrate(Cache::remember(
            'home.categories.v2',
            now()->addMinutes(10),
            fn (): array => Category::query()->has('products')->orderBy('name')->get()
                ->map(fn (Category $category): array => $category->getAttributes())
                ->all(),
        ));
        $sort = $data['sort'] ?? null;
        $minPrice = isset($data['min_price']) ? (float) $data['min_price'] : null;
        $maxPrice = isset($data['max_price']) ? (float) $data['max_price'] : null;
        $inStock = (bool) ($data['in_stock'] ?? false);

        if ($minPrice !== null && $maxPrice !== null && $minPrice > $maxPrice) {
            throw ValidationException::withMessages([
                'max_price' => 'Max price must be greater than or equal to min price.',
            ]);
        }

        $featured = $search === '' && $category === null
            ? $this->featuredProducts()
            : collect();

        $productQuery = $this->matchingProducts($search)
            ->when($category, fn (Builder $query, Category $selected): Builder => $query->where('category_id', $selected->id))
            ->when($minPrice !== null, fn (Builder $query): Builder => $query->where('price', '>=', $minPrice))
            ->when($maxPrice !== null, fn (Builder $query): Builder => $query->where('price', '<=', $maxPrice))
            ->when($inStock, fn (Builder $query): Builder => $query->where(fn (Builder $query): Builder => $query
                ->where('stock', '>', 0)
                ->orWhereHas('variations', fn (Builder $variation): Builder => $variation->where('stock', '>', 0))));

        if ($search !== '' && $sort === null) {
            $this->applyRelevance($productQuery, $search);
        }

        $products = $this->applySort($productQuery, $sort)
            ->paginate(12)
            ->withQueryString();

        $parameters = [];
        if ($category) {
            $parameters['category'] = $category->slug;
        }
        if ($products->currentPage() > 1) {
            $parameters['page'] = $products->currentPage();
        }

        $hasActiveFilters = $search !== '' || $minPrice !== null || $maxPrice !== null || $inStock || filled($sort);
        $noindex = $hasActiveFilters || $products->currentPage() > $products->lastPage() || ($category && $products->isEmpty());
        $seo = [
            'title' => $category?->seo_title ?? $category?->name,
            'description' => $category ? ($category->seo_description ?? "Browse {$category->name} products at ".config('app.store_name').'.') : null,
            'canonical' => $noindex ? null : $seoService->route('home', $parameters),
            'noindex' => $noindex,
            'use_home_settings' => ! $parameters && $search === '',
        ];
        if ($products->currentPage() > 1) {
            $seo['title'] = ($seo['title'] ?? 'Shop').' · Page '.$products->currentPage();
        }

        $banner = $featured->isEmpty() ? collect() : Setting::query()->whereIn('key', ['banner_title', 'banner_description'])->pluck('value', 'key');
        $wishlistIds = $request->user()?->wishlists()->pluck('product_id')->all() ?? [];

        return view('home', compact('category', 'categories', 'featured', 'products', 'search', 'seo', 'banner', 'sort', 'minPrice', 'maxPrice', 'inStock', 'wishlistIds'));
    }

    public function suggestions(Request $request): Response
    {
        $data = $request->validate(['q' => ['nullable', 'string', 'max:255']]);
        $search = trim($data['q'] ?? '');
        $products = mb_strlen($search) >= 2
            ? $this->applyRelevance($this->matchingProducts($search), $search)
                ->latest()
                ->limit(6)
                ->get()
            : collect();

        return response()->view('partials.product-search-results', compact('products', 'search'))
            ->header('X-Robots-Tag', 'noindex');
    }

    /** @return Collection<int, Product> */
    private function featuredProducts(): Collection
    {
        $rows = Cache::remember(
            'home.featured.v2',
            now()->addMinutes(5),
            fn (): array => Product::query()
                ->with('images')
                ->where('is_featured', true)
                ->latest()
                ->limit(8)
                ->get()
                ->map(fn (Product $product): array => [
                    'attributes' => $product->getAttributes(),
                    'images' => $product->images
                        ->map(fn (ProductImage $image): array => $image->getAttributes())
                        ->all(),
                ])
                ->all(),
        );

        return collect($rows)->map(function (array $row): Product {
            $product = (new Product)->newFromBuilder($row['attributes']);
            $product->setRelation('images', ProductImage::hydrate($row['images']));

            return $product;
        });
    }

    /** @return Builder<Product> */
    private function matchingProducts(string $search): Builder
    {
        return Product::query()
            ->with('images')
            ->when($search !== '', function (Builder $query) use ($search): void {
                $boolean = $this->search->booleanQuery($search);

                if ($boolean !== null) {
                    $query->where(function (Builder $query) use ($boolean, $search): void {
                        $query->whereFullText(['name', 'description', 'sku'], $boolean, ['mode' => 'boolean'])
                            ->orWhereIn('products.id', ProductVariation::query()
                                ->select('product_id')
                                ->whereFullText('sku', $boolean, ['mode' => 'boolean']));

                        if (! str_contains(trim($search), ' ')) {
                            $query->orWhereIn('products.category_id', Category::query()
                                ->select('id')
                                ->whereLike('name', "%{$search}%"));
                        }
                    });

                    return;
                }

                $terms = preg_split('/\s+/u', trim($search), -1, PREG_SPLIT_NO_EMPTY) ?: [];

                foreach (array_slice($terms, 0, 6) as $term) {
                    $like = "%{$term}%";

                    $query->where(function (Builder $query) use ($like): void {
                        $query->whereLike('name', $like)
                            ->orWhereLike('description', $like)
                            ->orWhereLike('sku', $like)
                            ->orWhereHas('category', fn (Builder $category): Builder => $category->whereLike('name', $like))
                            ->orWhereHas('variations', fn (Builder $variation): Builder => $variation->whereLike('sku', $like));
                    });
                }
            });
    }

    /** @param Builder<Product> $query */
    private function applyRelevance(Builder $query, string $search): Builder
    {
        if ($search === '') {
            return $query;
        }

        $normalized = mb_strtolower(trim($search));

        return $query->orderByRaw(
            'CASE
                WHEN LOWER(name) = ? THEN 0
                WHEN LOWER(name) LIKE ? THEN 1
                WHEN LOWER(name) LIKE ? THEN 2
                WHEN LOWER(sku) = ? THEN 3
                WHEN EXISTS (
                    SELECT 1 FROM product_variations
                    WHERE product_variations.product_id = products.id
                        AND LOWER(product_variations.sku) LIKE ?
                ) THEN 3
                ELSE 4
            END',
            [$normalized, $normalized.'%', '%'.$normalized.'%', $normalized, '%'.$normalized.'%'],
        );
    }

    /** @param Builder<Product> $query */
    private function applySort(Builder $query, ?string $sort): Builder
    {
        return match ($sort) {
            'price-asc' => $query->orderBy('price')->orderBy('id'),
            'price-desc' => $query->orderByDesc('price')->orderByDesc('id'),
            'name' => $query->orderBy('name')->orderBy('id'),
            default => $query->latest()->orderByDesc('id'),
        };
    }
}
