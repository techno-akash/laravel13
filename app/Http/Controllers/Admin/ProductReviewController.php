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
            'rating' => ['nullable', 'integer', 'between:1,5'],
            'q' => ['nullable', 'string', 'max:255'],
            'sort' => ['nullable', Rule::in(['oldest', 'rating-desc', 'rating-asc'])],
        ]);
        $status = $filters['status'] ?? null;
        $rating = $filters['rating'] ?? null;
        $search = $filters['q'] ?? '';

        $query = ProductReview::query()
            ->with(['product:id,name,slug', 'user:id,name'])
            ->when($status !== null, fn (Builder $query): Builder => $query->where('is_visible', $status === 'visible'))
            ->when($rating !== null, fn (Builder $query): Builder => $query->where('rating', $rating))
            ->when($search !== '', fn (Builder $query): Builder => $query
                ->where(fn (Builder $matches): Builder => $matches
                    ->whereLike('comment', "%{$search}%")
                    ->orWhereHas('product', fn (Builder $products): Builder => $products->whereLike('name', "%{$search}%"))
                    ->orWhereHas('user', fn (Builder $users): Builder => $users->whereLike('name', "%{$search}%"))));

        match ($filters['sort'] ?? null) {
            'oldest' => $query->oldest(),
            'rating-desc' => $query->orderByDesc('rating')->latest(),
            'rating-asc' => $query->orderBy('rating')->latest(),
            default => $query->latest(),
        };

        $reviews = $query->orderByDesc('id')->paginate(15)->withQueryString();

        return view('admin.reviews.index', compact('reviews', 'filters'));
    }

    public function update(Request $request, ProductReview $review): RedirectResponse
    {
        $data = $request->validate(['is_visible' => ['required', 'boolean']]);

        $review->is_visible = (bool) $data['is_visible'];
        $review->save();

        return back()->with('success', $review->is_visible ? 'Review is visible on the storefront.' : 'Review hidden from the storefront.');
    }
}
