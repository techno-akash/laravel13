<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class WishlistController extends Controller
{
    public function index(Request $request): View
    {
        $wishlistItems = $request->user()->wishlists()
            ->with('product.images')
            ->latest('id')
            ->paginate(12);

        $wishlistIds = $request->user()->wishlists()->pluck('product_id')->all();

        return view('wishlist.index', compact('wishlistItems', 'wishlistIds'));
    }

    public function store(Request $request, Product $product): RedirectResponse
    {
        $request->user()->wishlists()->firstOrCreate(['product_id' => $product->id]);

        return back()->with('success', $product->name.' added to your wishlist.');
    }

    public function destroy(Request $request, Product $product): RedirectResponse
    {
        $request->user()->wishlists()->where('product_id', $product->id)->delete();

        return back()->with('success', $product->name.' removed from your wishlist.');
    }
}
