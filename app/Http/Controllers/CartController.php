<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\CartService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function __construct(private readonly CartService $cart) {}

    public function index(): View
    {
        return view('cart.index', [
            'items' => $this->cart->itemsWithImages(),
            'subtotal' => $this->cart->subtotal(),
            'discount' => $this->cart->discount(),
            'shipping' => $this->cart->shipping(),
            'tax' => $this->cart->tax(),
            'total' => $this->cart->total(),
            'coupon' => $this->cart->coupon(),
        ]);
    }

    public function add(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'quantity' => ['nullable', 'integer', 'min:1'],
            'variation_id' => ['nullable', 'integer'],
        ]);

        $variation = null;

        if (! empty($validated['variation_id'])) {
            $variation = $product->variations()->with('attributeValues')->find($validated['variation_id']);

            if (! $variation) {
                return back()->with('error', 'Invalid product option selected.');
            }
        } elseif ($product->isVariable()) {
            return back()->with('error', 'Please choose the product options first.');
        }

        $this->cart->add($product, (int) ($validated['quantity'] ?? 1), $variation);

        return back()->with('success', $product->name.' added to cart.');
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:0'],
            'variation_id' => ['nullable', 'integer'],
        ]);

        $this->cart->update(
            $product,
            (int) $validated['quantity'],
            filled($validated['variation_id'] ?? null) ? (int) $validated['variation_id'] : null,
        );

        return redirect()->route('cart.index')->with('success', 'Cart updated.');
    }

    public function remove(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'variation_id' => ['nullable', 'integer'],
        ]);

        $this->cart->remove(
            $product,
            filled($validated['variation_id'] ?? null) ? (int) $validated['variation_id'] : null,
        );

        return redirect()->route('cart.index')->with('success', 'Item removed from cart.');
    }

    public function applyCoupon(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50'],
        ]);

        $error = $this->cart->applyCoupon($validated['code']);

        return $error
            ? back()->with('error', $error)
            : back()->with('success', 'Coupon applied.');
    }

    public function removeCoupon(): RedirectResponse
    {
        $this->cart->removeCoupon();

        return back()->with('success', 'Coupon removed.');
    }
}
