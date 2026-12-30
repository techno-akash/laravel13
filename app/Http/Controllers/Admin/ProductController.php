<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductRequest;
use App\Models\Attribute;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Services\ProductService;
use App\Services\SearchService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function __construct(
        private readonly ProductService $products,
        private readonly SearchService $search,
    ) {}

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'category' => ['nullable', 'integer', 'min:0'],
            'featured' => ['nullable', 'boolean'],
            'sort' => ['nullable', Rule::in(['name', 'price-asc', 'price-desc', 'stock'])],
        ]);
        $search = $filters['q'] ?? '';
        $category = $filters['category'] ?? null;
        $featured = $filters['featured'] ?? null;

        $boolean = $search !== '' ? $this->search->booleanQuery($search) : null;
        $query = Product::query()->with(['images', 'category'])
            ->when($search !== '', function (Builder $query) use ($search, $boolean): void {
                if ($boolean !== null) {
                    $query->whereFullText(['name', 'slug', 'sku'], $boolean, ['mode' => 'boolean']);

                    return;
                }

                $query->where(fn (Builder $matches): Builder => $matches
                    ->whereLike('name', "%{$search}%")->orWhereLike('slug', "%{$search}%")->orWhereLike('sku', "%{$search}%"));
            })
            ->when($category !== null, fn (Builder $query): Builder => (int) $category === 0
                ? $query->whereNull('category_id')
                : $query->where('category_id', $category))
            ->when($featured !== null, fn (Builder $query): Builder => $query->where('is_featured', (bool) $featured));

        match ($filters['sort'] ?? null) {
            'name' => $query->orderBy('name'),
            'price-asc' => $query->orderBy('price'),
            'price-desc' => $query->orderByDesc('price'),
            'stock' => $query->orderBy('stock'),
            default => $query->latest(),
        };

        $products = $query->orderByDesc('id')->paginate(15)->withQueryString();
        $categories = Category::query()->orderBy('name')->get(['id', 'name']);

        return view('admin.products.index', compact('products', 'categories', 'filters'));
    }

    public function create(): View
    {
        return view('admin.products.form', [
            'product' => new Product,
            'attributes' => Attribute::query()->with('values')->orderBy('name')->get(),
            'categories' => Category::query()->orderBy('name')->get(),
        ]);
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $this->products->create(
            $request->safe()->except('images'),
            $request->file('images', []),
        );

        return redirect()->route('admin.products.index')->with('success', 'Product created.');
    }

    public function edit(Product $product): View
    {
        $product->load(['images', 'attributeValues', 'variations.attributeValues']);

        return view('admin.products.form', [
            'product' => $product,
            'attributes' => Attribute::query()->with('values')->orderBy('name')->get(),
            'categories' => Category::query()->orderBy('name')->get(),
        ]);
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $this->products->update(
            $product,
            $request->safe()->except('images'),
            $request->file('images', []),
        );

        return redirect()->route('admin.products.index')->with('success', 'Product updated.');
    }

    public function bulk(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', Rule::in(['feature', 'unfeature', 'delete'])],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'distinct', 'exists:products,id'],
        ]);

        $count = 0;

        if ($validated['action'] === 'delete') {
            Product::query()->whereKey($validated['ids'])->orderBy('id')->chunkById(50, function ($products) use (&$count): void {
                foreach ($products as $product) {
                    $this->products->delete($product);
                    $count++;
                }
            });
        } else {
            $count = Product::query()->whereKey($validated['ids'])->update([
                'is_featured' => $validated['action'] === 'feature',
            ]);
            Product::forgetStorefrontCache();
        }

        $message = $validated['action'] === 'delete'
            ? $count.' product(s) deleted.'
            : $count.' product(s) updated.';

        return back()->with('success', $message);
    }

    public function destroy(Product $product): RedirectResponse
    {
        $this->products->delete($product);

        return redirect()->route('admin.products.index')->with('success', 'Product deleted.');
    }

    public function destroyImage(Request $request, Product $product, ProductImage $image): RedirectResponse
    {
        abort_unless($image->product_id === $product->id, 404);

        $this->products->deleteImage($image);

        return back()->with('success', 'Image removed.');
    }

    public function reorderImages(Request $request, Product $product): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'order' => ['required', 'array'],
            'order.*' => ['integer'],
        ]);

        $this->products->reorderImages($product, $validated['order']);

        if ($request->expectsJson()) {
            return response()->json(['status' => 'ok']);
        }

        return back()->with('success', 'Image order saved.');
    }
}
