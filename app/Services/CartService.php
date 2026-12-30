<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariation;
use App\Models\Setting;
use App\Models\UserCart;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class CartService
{
    /** @var array<string, array{key: string, id: int, name: string, slug: string, price: float, image: string|null, quantity: int, variation_id?: int|null, variation_label?: string|null}>|null */
    private ?array $itemsCache = null;

    private ?float $subtotalCache = null;

    private ?float $discountCache = null;

    private bool $discountLoaded = false;

    private ?Coupon $couponCache = null;

    private bool $couponLoaded = false;

    /** @var Collection<int, Product>|null */
    private ?Collection $cartProductsCache = null;

    private ?string $itemsSignature = null;

    private ?string $couponCode = null;

    /**
     * @return array<string, array{key: string, id: int, name: string, slug: string, price: float, image: string|null, quantity: int, variation_id?: int|null, variation_label?: string|null}>
     */
    public function items(): array
    {
        $this->hydrate();

        $raw = session('cart', []);
        $signature = md5(serialize($raw));

        if ($this->itemsCache !== null && $this->itemsSignature === $signature) {
            return $this->itemsCache;
        }

        $this->itemsSignature = $signature;
        $this->itemsCache = $this->normalize($raw);
        $this->subtotalCache = null;
        $this->discountCache = null;
        $this->discountLoaded = false;
        $this->cartProductsCache = null;

        return $this->itemsCache;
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

    public function add(Product $product, int $quantity = 1, ?ProductVariation $variation = null): bool
    {
        $stock = (int) ($variation?->stock ?? $product->stock);

        if ($stock <= 0) {
            return false;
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

        $this->store($cart);

        return true;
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
                    $this->store($cart);

                    return;
                }

                $max = $variation->stock;
            }

            $cart[$key]['quantity'] = max(1, min($quantity, $max));
        }

        $this->store($cart);
    }

    public function remove(Product $product, ?int $variationId = null): void
    {
        $cart = $this->items();
        unset($cart[$this->itemKey($product->id, $variationId)]);
        $this->store($cart);
    }

    public function clear(): void
    {
        session()->forget(['cart', 'coupon']);

        $userId = Auth::id();

        if ($userId !== null) {
            UserCart::query()->where('user_id', $userId)->delete();
            session(['cart_user_id' => $userId]);
        }

        $this->itemsCache = null;
        $this->itemsSignature = null;
        $this->subtotalCache = null;
        $this->discountCache = null;
        $this->discountLoaded = false;
        $this->couponCache = null;
        $this->couponCode = null;
        $this->couponLoaded = false;
        $this->cartProductsCache = null;
    }

    public function count(): int
    {
        return (int) array_sum(array_column($this->items(), 'quantity'));
    }

    public function subtotal(): float
    {
        $items = $this->items();

        if ($this->subtotalCache !== null) {
            return $this->subtotalCache;
        }

        $subtotal = array_sum(array_map(
            fn (array $item): float => (float) $item['price'] * (int) $item['quantity'],
            $items,
        ));

        return $this->subtotalCache = round($subtotal, 2);
    }

    public function coupon(): ?Coupon
    {
        $code = session('coupon');

        if ($this->couponLoaded && $this->couponCode === $code) {
            return $this->couponCache;
        }

        $this->couponLoaded = true;
        $this->couponCode = $code;
        $this->discountCache = null;
        $this->discountLoaded = false;

        if (! $code) {
            return $this->couponCache = null;
        }

        return $this->couponCache = Coupon::query()->where('code', $code)->first();
    }

    public function eligibleSubtotal(?Coupon $coupon = null): float
    {
        $coupon ??= $this->coupon();

        if (! $coupon || ! $coupon->isScoped()) {
            return $this->subtotal();
        }

        $items = $this->items();

        if ($items === []) {
            return 0.0;
        }

        $products = $this->cartProducts($items);
        $eligible = 0.0;

        foreach ($items as $item) {
            $product = $products->get((int) $item['id']);

            if ($product && $coupon->appliesToProduct($product)) {
                $eligible += (float) $item['price'] * (int) $item['quantity'];
            }
        }

        return round($eligible, 2);
    }

    public function discount(): float
    {
        $this->items();
        $coupon = $this->coupon();

        if ($this->discountLoaded) {
            return $this->discountCache ?? 0.0;
        }

        $this->discountLoaded = true;

        if (! $coupon) {
            return $this->discountCache = 0.0;
        }

        $subtotal = $this->subtotal();
        $eligible = $this->eligibleSubtotal($coupon);

        return $this->discountCache = $coupon->isValidFor($subtotal, Auth::user(), $eligible)
            ? $coupon->discountFor($subtotal, $eligible)
            : 0.0;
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

        $eligible = $this->eligibleSubtotal($coupon);

        if (! $coupon->isValidFor($this->subtotal(), Auth::user(), $eligible)) {
            return 'This coupon is not valid for your current cart.';
        }

        session(['coupon' => $coupon->code]);
        $this->couponCache = $coupon;
        $this->couponCode = $coupon->code;
        $this->couponLoaded = true;
        $this->discountCache = null;
        $this->discountLoaded = false;

        return null;
    }

    public function removeCoupon(): void
    {
        session()->forget('coupon');
        $this->couponCache = null;
        $this->couponCode = null;
        $this->couponLoaded = true;
        $this->discountCache = null;
        $this->discountLoaded = false;
    }

    public function bestCoupon(): ?Coupon
    {
        if ($this->items() === []) {
            return null;
        }

        $subtotal = $this->subtotal();
        $user = Auth::user();
        $usedByCode = collect();
        $hasOrders = false;

        if ($user !== null) {
            $usage = Order::query()
                ->where('user_id', $user->id)
                ->where('status', '!=', 'cancelled')
                ->selectRaw('coupon_code, COUNT(*) as total')
                ->groupBy('coupon_code')
                ->get();

            $hasOrders = $usage->isNotEmpty();
            $usedByCode = $usage->whereNotNull('coupon_code')->pluck('total', 'coupon_code');
        }

        $best = null;
        $bestDiscount = 0.0;

        foreach (Coupon::query()->active()->orderBy('id')->get() as $coupon) {
            $eligible = $this->eligibleSubtotal($coupon);

            if (! $coupon->isValidFor($subtotal, $user, $eligible, (int) ($usedByCode[$coupon->code] ?? 0), $hasOrders)) {
                continue;
            }

            $discount = $coupon->discountFor($subtotal, $eligible);

            if ($discount > $bestDiscount) {
                $best = $coupon;
                $bestDiscount = $discount;
            }
        }

        return $best;
    }

    /**
     * Apply the highest-value valid coupon and return an error message when none is available.
     */
    public function applyBestCoupon(): ?string
    {
        if ($this->items() === []) {
            return 'Your cart is empty.';
        }

        $coupon = $this->bestCoupon();

        if (! $coupon) {
            return 'No coupon is available for your cart right now.';
        }

        session(['coupon' => $coupon->code]);
        $this->couponCache = $coupon;
        $this->couponCode = $coupon->code;
        $this->couponLoaded = true;
        $this->discountCache = null;
        $this->discountLoaded = false;

        return null;
    }

    /**
     * @param  array<int|string, mixed>  $raw
     * @return array<string, array{key: string, id: int, name: string, slug: string, price: float, image: string|null, quantity: int, variation_id?: int|null, variation_label?: string|null}>
     */
    private function normalize(array $raw): array
    {
        $items = [];

        foreach ($raw as $item) {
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
     * @param  array<string, array<string, mixed>>  $cart
     */
    private function store(array $cart): void
    {
        session(['cart' => $cart]);

        $this->itemsCache = null;
        $this->itemsSignature = null;
        $this->subtotalCache = null;
        $this->discountCache = null;
        $this->discountLoaded = false;
        $this->cartProductsCache = null;

        $userId = Auth::id();

        if ($userId !== null) {
            UserCart::query()->updateOrCreate(['user_id' => $userId], ['items' => array_values($cart)]);
        }
    }

    /**
     * @param  array<string, array{key: string, id: int, name: string, slug: string, price: float, image: string|null, quantity: int, variation_id?: int|null, variation_label?: string|null}>  $items
     * @return Collection<int, Product>
     */
    private function cartProducts(array $items): Collection
    {
        if ($this->cartProductsCache !== null) {
            return $this->cartProductsCache;
        }

        return $this->cartProductsCache = Product::query()
            ->whereKey(array_unique(array_map(fn (array $item): int => (int) $item['id'], $items)))
            ->get(['id', 'category_id'])
            ->keyBy('id');
    }

    /**
     * Merge the guest session cart with the signed-in customer's saved cart once per login.
     */
    private function hydrate(): void
    {
        $userId = Auth::id();

        if ($userId === null || (int) session('cart_user_id') === $userId) {
            return;
        }

        $stored = UserCart::query()->where('user_id', $userId)->first()?->items ?? [];
        $guestItems = session('cart_user_id') === null ? session('cart', []) : [];

        $merged = $this->mergeItems(is_array($stored) ? $stored : [], is_array($guestItems) ? $guestItems : []);

        session(['cart' => array_values($merged), 'cart_user_id' => $userId]);
        $this->store($merged);
    }

    /**
     * @param  array<int|string, mixed>  $stored
     * @param  array<int|string, mixed>  $guest
     * @return array<string, array<string, mixed>>
     */
    private function mergeItems(array $stored, array $guest): array
    {
        $merged = $this->normalize($stored);

        foreach ($this->normalize($guest) as $key => $item) {
            if (isset($merged[$key])) {
                $merged[$key]['quantity'] = (int) $merged[$key]['quantity'] + (int) $item['quantity'];
            } else {
                $merged[$key] = $item;
            }
        }

        if ($merged === []) {
            return [];
        }

        $productIds = array_values(array_unique(array_map(fn (array $item): int => (int) $item['id'], $merged)));
        $products = Product::query()->with('images')->whereKey($productIds)->get()->keyBy('id');
        $variationIds = array_values(array_filter(array_map(fn (array $item): int => (int) ($item['variation_id'] ?? 0), $merged)));
        $variations = $variationIds === []
            ? collect()
            : ProductVariation::query()->with('attributeValues')->whereKey($variationIds)->get()->keyBy('id');

        $refreshed = [];

        foreach ($merged as $key => $item) {
            $product = $products->get((int) $item['id']);

            if (! $product) {
                continue;
            }

            $variationId = filled($item['variation_id'] ?? null) ? (int) $item['variation_id'] : null;
            $variation = $variationId !== null ? $variations->get($variationId) : null;

            if ($variationId !== null && (! $variation || $variation->product_id !== $product->id)) {
                continue;
            }

            $stock = (int) ($variation?->stock ?? $product->stock);

            if ($stock <= 0) {
                continue;
            }

            $refreshed[$key] = [
                'key' => $key,
                'id' => $product->id,
                'name' => $product->name,
                'slug' => $product->slug,
                'price' => (float) ($variation?->price ?? $product->price),
                'image' => $variation?->image_path ?? $product->primaryImage()?->path,
                'quantity' => min(max(1, (int) $item['quantity']), $stock),
                'variation_id' => $variation?->id,
                'variation_label' => $variation?->optionLabel(),
            ];
        }

        return $refreshed;
    }

    private function itemKey(int $productId, ?int $variationId = null): string
    {
        return $productId.':'.($variationId ?? 0);
    }
}
