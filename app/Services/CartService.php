<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\Product;
use App\Models\ProductVariation;
use App\Models\Setting;
use Illuminate\Support\Facades\Auth;

class CartService
{
    /**
     * @return array<string, array{key: string, id: int, name: string, slug: string, price: float, image: string|null, quantity: int, variation_id?: int|null, variation_label?: string|null}>
     */
    public function items(): array
    {
        $items = [];

        foreach (session('cart', []) as $item) {
            if (! is_array($item) || ! isset($item['id'])) {
                continue;
            }

            $variationId = filled($item['variation_id'] ?? null) ? (int) $item['variation_id'] : null;
            $key = $this->itemKey((int) $item['id'], $variationId);
            $item['key'] = $key;
            $item['variation_id'] = $variationId;
            $items[$key] = $item;
        }

        return $items;
    }

    /**
     * @return array<string, array{key: string, id: int, name: string, slug: string, price: float, image: string|null, quantity: int, variation_id?: int|null, variation_label?: string|null}>
     */
    public function itemsWithImages(): array
    {
        $items = $this->items();
        $variationIds = array_values(array_filter(array_column($items, 'variation_id')));

        if ($variationIds === []) {
            return $items;
        }

        $variationImages = ProductVariation::query()->whereKey($variationIds)->pluck('image_path', 'id');

        return array_map(function (array $item) use ($variationImages): array {
            $item['image'] = $variationImages->get($item['variation_id'] ?? 0) ?? $item['image'] ?? null;

            return $item;
        }, $items);
    }

    public function add(Product $product, int $quantity = 1, ?ProductVariation $variation = null): void
    {
        $stock = $variation?->stock ?? $product->stock;

        if ($stock <= 0) {
            return;
        }

        $cart = $this->items();
        $key = $this->itemKey($product->id, $variation?->id);

        $entry = $cart[$key] ?? [
            'key' => $key,
            'id' => $product->id,
            'name' => $product->name,
            'slug' => $product->slug,
            'price' => (float) $product->price,
            'image' => $product->primaryImage()?->path,
            'quantity' => 0,
            'variation_id' => $variation?->id,
            'variation_label' => $variation?->optionLabel(),
        ];

        $entry['price'] = (float) ($variation?->price ?? $product->price);
        $entry['variation_id'] = $variation?->id;
        $entry['variation_label'] = $variation?->optionLabel();
        $entry['quantity'] = min((int) $entry['quantity'] + max(1, $quantity), $stock);

        $cart[$key] = $entry;

        session(['cart' => $cart]);
    }

    public function update(Product $product, int $quantity, ?int $variationId = null): void
    {
        $cart = $this->items();
        $key = $this->itemKey($product->id, $variationId);

        if (! isset($cart[$key])) {
            return;
        }

        if ($quantity <= 0) {
            unset($cart[$key]);
        } else {
            $max = $product->stock;

            if ($variationId !== null) {
                $variation = ProductVariation::query()
                    ->where('product_id', $product->id)
                    ->find($variationId);

                if (! $variation) {
                    unset($cart[$key]);
                    session(['cart' => $cart]);

                    return;
                }

                $max = $variation->stock;
            }

            $cart[$key]['quantity'] = max(1, min($quantity, $max));
        }

        session(['cart' => $cart]);
    }

    public function remove(Product $product, ?int $variationId = null): void
    {
        $cart = $this->items();
        unset($cart[$this->itemKey($product->id, $variationId)]);
        session(['cart' => $cart]);
    }

    public function clear(): void
    {
        session()->forget(['cart', 'coupon']);
    }

    public function count(): int
    {
        return (int) array_sum(array_column($this->items(), 'quantity'));
    }

    public function subtotal(): float
    {
        $subtotal = array_sum(array_map(
            fn (array $item): float => (float) $item['price'] * (int) $item['quantity'],
            $this->items(),
        ));

        return round($subtotal, 2);
    }

    public function coupon(): ?Coupon
    {
        $code = session('coupon');

        if (! $code) {
            return null;
        }

        return Coupon::query()->where('code', $code)->first();
    }

    public function discount(): float
    {
        $coupon = $this->coupon();

        if (! $coupon) {
            return 0.0;
        }

        $subtotal = $this->subtotal();

        return $coupon->isValidFor($subtotal, Auth::user()) ? $coupon->discountFor($subtotal) : 0.0;
    }

    public function shipping(): float
    {
        if ($this->items() === []) {
            return 0.0;
        }

        return $this->shippingFor(max(0, $this->subtotal() - $this->discount()));
    }

    public function shippingFor(float $merchandiseTotal): float
    {
        $flatRate = max(0, (float) Setting::get('shipping_flat_rate', '0'));
        $freeThreshold = (float) Setting::get('free_shipping_threshold', '0');

        if ($freeThreshold > 0 && $merchandiseTotal >= $freeThreshold) {
            return 0.0;
        }

        return round($flatRate, 2);
    }

    public function tax(): float
    {
        return $this->taxFor(max(0, $this->subtotal() - $this->discount()));
    }

    public function taxFor(float $merchandiseTotal): float
    {
        $rate = max(0, (float) Setting::get('tax_rate', '0'));

        if ($rate === 0.0) {
            return 0.0;
        }

        return round($merchandiseTotal * ($rate / 100), 2);
    }

    public function total(): float
    {
        $merchandiseTotal = max(0, $this->subtotal() - $this->discount());

        return round($merchandiseTotal + $this->shipping() + $this->tax(), 2);
    }

    /**
     * Apply a coupon code and return an error message when it is not valid.
     */
    public function applyCoupon(string $code): ?string
    {
        $coupon = Coupon::query()->where('code', strtoupper(trim($code)))->first();

        if (! $coupon) {
            return 'Invalid coupon code.';
        }

        if (! $coupon->isValidFor($this->subtotal(), Auth::user())) {
            return 'This coupon is not valid for your current cart.';
        }

        session(['coupon' => $coupon->code]);

        return null;
    }

    public function removeCoupon(): void
    {
        session()->forget('coupon');
    }

    private function itemKey(int $productId, ?int $variationId = null): string
    {
        return $productId.':'.($variationId ?? 0);
    }
}
