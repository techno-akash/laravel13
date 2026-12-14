<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\Product;
use App\Models\ProductVariation;

class CartService
{
    /**
     * @return array<int, array{id: int, name: string, slug: string, price: float, image: string|null, quantity: int, variation_id?: int|null, variation_label?: string|null}>
     */
    public function items(): array
    {
        return session('cart', []);
    }

    /**
     * @return array<int, array{id: int, name: string, slug: string, price: float, image: string|null, quantity: int, variation_id?: int|null, variation_label?: string|null}>
     */
    public function itemsWithImages(): array
    {
        $items = $this->items();
        $variationIds = array_filter(array_column($items, 'variation_id'));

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
        $existing = $cart[$product->id] ?? null;

        if ($existing && (int) ($existing['variation_id'] ?? 0) !== (int) ($variation?->id ?? 0)) {
            $existing['quantity'] = 0;
        }

        $entry = $existing ?? [
            'id' => $product->id,
            'name' => $product->name,
            'slug' => $product->slug,
            'price' => (float) $product->price,
            'image' => $product->primaryImage()?->path,
            'quantity' => 0,
            'variation_id' => null,
            'variation_label' => null,
        ];

        $entry['price'] = (float) ($variation?->price ?? $product->price);
        $entry['variation_id'] = $variation?->id;
        $entry['variation_label'] = $variation?->optionLabel();
        $entry['quantity'] = min($entry['quantity'] + max(1, $quantity), $stock);

        $cart[$product->id] = $entry;

        session(['cart' => $cart]);
    }

    public function update(Product $product, int $quantity): void
    {
        $cart = $this->items();

        if (! isset($cart[$product->id])) {
            return;
        }

        if ($quantity <= 0) {
            unset($cart[$product->id]);
        } else {
            $max = $product->stock;
            $variationId = $cart[$product->id]['variation_id'] ?? null;

            if ($variationId) {
                $variation = ProductVariation::query()
                    ->where('product_id', $product->id)
                    ->find($variationId);

                if ($variation) {
                    $max = $variation->stock;
                }
            }

            $cart[$product->id]['quantity'] = min($quantity, $max);
        }

        session(['cart' => $cart]);
    }

    public function remove(Product $product): void
    {
        $cart = $this->items();
        unset($cart[$product->id]);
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

        return $coupon->isValidFor($subtotal) ? $coupon->discountFor($subtotal) : 0.0;
    }

    public function total(): float
    {
        return round(max(0, $this->subtotal() - $this->discount()), 2);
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

        if (! $coupon->isValidFor($this->subtotal())) {
            return 'This coupon is not valid for your current cart.';
        }

        session(['coupon' => $coupon->code]);

        return null;
    }

    public function removeCoupon(): void
    {
        session()->forget('coupon');
    }
}
