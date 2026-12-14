<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Setting;
use App\Services\SeoService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class HomeController extends Controller
{
    public function index(Request $request, SeoService $seoService): View
    {
        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:255'],
        ]);
        $search = trim($data['q'] ?? '');
        $category = isset($data['category']) ? Category::query()->where('slug', $data['category'])->firstOrFail() : null;
        $categories = Category::query()->has('products')->orderBy('name')->get();

        $featured = $search === '' && $category === null
            ? Product::query()->with('images')->where('is_featured', true)->latest()->limit(8)->get()
            : collect();

        $products = $this->matchingProducts($search)
            ->when($category, fn (Builder $query, Category $selected): Builder => $query->where('category_id', $selected->id))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $parameters = [];
        if ($category) {
            $parameters['category'] = $category->slug;
        }
        if ($products->currentPage() > 1) {
            $parameters['page'] = $products->currentPage();
        }

        $noindex = $search !== '' || $products->currentPage() > $products->lastPage() || ($category && $products->isEmpty());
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

        return view('home', compact('category', 'categories', 'featured', 'products', 'search', 'seo', 'banner'));
    }

    public function suggestions(Request $request): Response
    {
        $data = $request->validate(['q' => ['nullable', 'string', 'max:255']]);
        $search = trim($data['q'] ?? '');
        $products = mb_strlen($search) >= 2
            ? $this->matchingProducts($search)
                ->orderByRaw('CASE WHEN name LIKE ? THEN 0 ELSE 1 END', ["%{$search}%"])
                ->latest()
                ->limit(6)
                ->get()
            : collect();

        return response()->view('partials.product-search-results', compact('products', 'search'))
            ->header('X-Robots-Tag', 'noindex');
    }

    /** @return Builder<Product> */
    private function matchingProducts(string $search): Builder
    {
        return Product::query()
            ->with('images')
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            });
    }
}
