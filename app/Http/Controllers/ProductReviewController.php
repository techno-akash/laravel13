<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductReviewRequest;
use App\Models\Product;
use App\Models\ProductReview;
use App\Services\ProductReviewService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProductReviewController extends Controller
{
    public function store(ProductReviewRequest $request, Product $product, ProductReviewService $reviews): RedirectResponse
    {
        $reviews->save($request->user(), $product, $request->validated());

        return redirect()->to(route('products.show', $product).'#reviews')->with('success', 'Review saved.');
    }

    public function destroy(Request $request, Product $product, ProductReview $review): RedirectResponse
    {
        abort_unless($review->product_id === $product->id, 404);
        abort_unless($review->user_id === $request->user()->id || $request->user()->is_admin, 403);

        $review->delete();

        return redirect()->to(route('products.show', $product).'#reviews')->with('success', 'Review removed.');
    }
}
