<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProductReview;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProductReviewController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(['visible', 'hidden'])],
            'q' => ['nullable', 'string', 'max:255'],
        ]);
        $status = $filters['status'] ?? null;
        $search = trim($filters['q'] ?? '');

        $reviews = ProductReview::query()
            ->with(['product:id,name,slug', 'user:id,name'])
            ->when($status !== null, fn (Builder $query): Builder => $query->where('is_visible', $status === 'visible'))
            ->when($search !== '', fn (Builder $query): Builder => $query
                ->whereHas('product', fn (Builder $products): Builder => $products->where('name', 'like', "%{$search}%")))
            ->latest()
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.reviews.index', compact('reviews', 'search', 'status'));
    }

    public function update(Request $request, ProductReview $review): RedirectResponse
    {
        $data = $request->validate(['is_visible' => ['required', 'boolean']]);

        $review->is_visible = (bool) $data['is_visible'];
        $review->save();

        return back()->with('success', $review->is_visible ? 'Review is visible on the storefront.' : 'Review hidden from the storefront.');
    }
}
