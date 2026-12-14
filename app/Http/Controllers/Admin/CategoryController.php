<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\CategoryRequest;
use App\Models\Category;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'sort' => ['nullable', Rule::in(['name-desc', 'products'])],
        ]);
        $search = $filters['q'] ?? '';

        $query = Category::query()->withCount('products')
            ->when($search !== '', fn (Builder $query): Builder => $query
                ->where(fn (Builder $matches): Builder => $matches
                    ->whereLike('name', "%{$search}%")->orWhereLike('slug', "%{$search}%")));

        match ($filters['sort'] ?? null) {
            'name-desc' => $query->orderByDesc('name'),
            'products' => $query->orderByDesc('products_count')->orderBy('name'),
            default => $query->orderBy('name'),
        };

        $categories = $query->orderBy('id')->paginate(15)->withQueryString();

        return view('admin.categories.index', compact('categories', 'filters'));
    }

    public function create(): View
    {
        return view('admin.categories.form', ['category' => new Category]);
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        Category::query()->create($request->validated());

        return redirect()->route('admin.categories.index')->with('success', 'Category created.');
    }

    public function edit(Category $category): View
    {
        return view('admin.categories.form', compact('category'));
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        $category->update($request->validated());

        return redirect()->route('admin.categories.index')->with('success', 'Category updated.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        $category->delete();

        return redirect()->route('admin.categories.index')->with('success', 'Category deleted. Its products are now uncategorized.');
    }
}
