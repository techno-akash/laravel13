<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\MarketingService;
use App\Services\ProductReviewService;
use App\Services\SeoService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function show(Request $request, Product $product, ProductReviewService $reviewService, SeoService $seoService, MarketingService $marketing): View
    {
        $product->load(['images', 'attributeValues.attribute', 'variations.attributeValues']);
        $reviews = $product->visibleReviews()->with('user:id,name')->latest('updated_at')->orderByDesc('id')
            ->paginate(6, pageName: 'review_page')->fragment('reviews');
        $averageRating = $reviews->total() ? (float) $product->visibleReviews()->avg('rating') : 0.0;
        $variations = $product->storefrontVariations();
        $seo = $seoService->product($product, $variations, $averageRating, $reviews->total());
        $initialVariation = $variations->firstWhere('stock', '>', 0) ?? $variations->first();
        $marketingEvent = $marketing->viewItem($product, $initialVariation);
        $user = $request->user();
        $canReview = $user && $reviewService->canReview($user, $product);
        $ownReview = $canReview ? $product->reviews()->where('user_id', $user->id)->first() : null;

        $relatedQuery = Product::query()
            ->with('images')
            ->whereKeyNot($product->id);

        if ($product->category_id !== null) {
            $relatedQuery->orderByRaw('CASE WHEN category_id = ? THEN 0 ELSE 1 END', [$product->category_id]);
        }

        $related = $relatedQuery->latest()->orderByDesc('id')->take(4)->get();

        return view('products.show', compact(
            'product', 'related', 'reviews', 'averageRating', 'canReview', 'ownReview', 'variations', 'initialVariation', 'seo', 'marketingEvent',
        ));
    }
}
