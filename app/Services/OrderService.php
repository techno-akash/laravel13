<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariation;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function __construct(
        private readonly CartService $cart,
        private readonly OrderMailer $mailer,
    ) {}

    /**
     * Create an order from the current cart, validating stock and totals server-side.
     *
     * @param  array{name: string, email: string, phone: string, address: string, payment_method: string, custom_total?: float|string|null}  $data
     *
     * @throws ValidationException
     */
    public function place(?User $user, array $data): Order
    {
        $order = DB::transaction(function () use ($user, $data): Order {
            $items = $this->cart->items();

            if ($items === []) {
                throw ValidationException::withMessages(['cart' => 'Your cart is empty.']);
            }

            $productIds = array_values(array_unique(array_map(fn (array $item): int => (int) $item['id'], $items)));
            $variationIds = array_values(array_filter(array_map(fn (array $item): int => (int) ($item['variation_id'] ?? 0), $items)));
            $products = Product::query()->whereKey($productIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $variations = $variationIds === []
                ? collect()
                : ProductVariation::query()->whereKey($variationIds)->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            $subtotal = 0.0;
            $lines = [];

            foreach ($items as $item) {
                $product = $products->get((int) $item['id']);

                if (! $product || ! $product->inStock() || $product->stock < (int) $item['quantity']) {
                    throw ValidationException::withMessages([
                        'cart' => 'Not enough stock available for '.$item['name'].'.',
                    ]);
                }

                $variation = null;

                if (! empty($item['variation_id'])) {
                    $variation = $variations->get((int) $item['variation_id']);

                    if (! $variation || $variation->product_id !== $product->id) {
                        throw ValidationException::withMessages([
                            'cart' => 'The selected option for '.$item['name'].' is no longer available.',
                        ]);
                    }

                    if ($variation->stock < (int) $item['quantity']) {
                        throw ValidationException::withMessages([
                            'cart' => 'Not enough stock available for '.$item['name'].' ('.$variation->optionLabel().').',
                        ]);
                    }
                }

                $unitPrice = (float) ($variation?->price ?? $product->price);
                $lineSubtotal = round($unitPrice * (int) $item['quantity'], 2);
                $subtotal += $lineSubtotal;

                $lines[] = [
                    'product' => $product,
                    'variation' => $variation,
                    'quantity' => (int) $item['quantity'],
                    'price' => $unitPrice,
                    'subtotal' => $lineSubtotal,
                ];
            }

            $subtotal = round($subtotal, 2);
            $coupon = $this->resolveCoupon($subtotal, $user, $lines);
            $eligibleSubtotal = $coupon ? $this->eligibleSubtotalForLines($coupon, $lines) : 0.0;
            $discount = $coupon?->discountFor($subtotal, $eligibleSubtotal) ?? 0.0;
            $merchandiseTotal = max(0, $subtotal - $discount);
            $shipping = $this->cart->shippingFor($merchandiseTotal);
            $tax = $this->cart->taxFor($merchandiseTotal);
            $total = round($merchandiseTotal + $shipping + $tax, 2);

            if (config('app.admin_test_pricing', false) && $user?->is_admin && isset($data['custom_total']) && $data['custom_total'] !== '') {
                $total = round(max(0, (float) $data['custom_total']), 2);
            }

            $order = Order::create([
                'user_id' => $user?->id,
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'address' => $data['address'],
                'payment_method' => $data['payment_method'],
                'payment_status' => 'pending',
                'status' => 'placed',
                'subtotal' => $subtotal,
                'discount' => $discount,
                'shipping' => $shipping,
                'tax' => $tax,
                'total' => $total,
                'coupon_code' => $coupon?->code,
            ]);

            foreach ($lines as $line) {
                $order->items()->create([
                    'product_id' => $line['product']->id,
                    'product_variation_id' => $line['variation']?->id,
                    'product_name' => $line['product']->name,
                    'variation_label' => $line['variation']?->optionLabel(),
                    'price' => $line['price'],
                    'quantity' => $line['quantity'],
                    'subtotal' => $line['subtotal'],
                ]);

                if ($line['variation']) {
                    $line['variation']->decrement('stock', $line['quantity']);
                }

                $line['product']->decrement('stock', $line['quantity']);
            }

            $coupon?->increment('used_count');

            $order->statusHistories()->create([
                'status' => 'placed',
                'changed_by' => $user?->id,
                'note' => 'Order placed',
            ]);

            return $order;
        });

        $this->mailer->orderPlaced($order);

        return $order;
    }

    public function markPaid(Order $order): void
    {
        if ($order->payment_status === 'paid') {
            return;
        }

        $previousStatus = $order->status;

        $order->update([
            'payment_status' => 'paid',
            'status' => $order->status === 'placed' ? 'processing' : $order->status,
        ]);

        if ($order->status !== $previousStatus) {
            $this->recordStatus($order, $order->status, 'Payment received');
        }

        $this->mailer->paymentReceived($order->refresh());
    }

    public function markPaymentFailed(Order $order): void
    {
        if ($order->payment_status === 'failed') {
            return;
        }

        DB::transaction(function () use ($order): void {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);
            $order->update([
                'payment_status' => 'failed',
                'status' => 'cancelled',
            ]);

            $this->recordStatus($order, 'cancelled', 'Payment failed');
            $this->restoreStock($order);
        });

        $this->mailer->paymentFailed($order->refresh());
    }

    public function cancel(Order $order): void
    {
        DB::transaction(function () use ($order): void {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);

            if (! $order->canBeCancelled()) {
                throw ValidationException::withMessages([
                    'order' => 'This order can no longer be cancelled.',
                ]);
            }

            $order->update(['status' => 'cancelled']);
            $this->recordStatus($order, 'cancelled', 'Cancelled by customer');
            $this->restoreStock($order);
        });

        $this->mailer->cancelled($order->refresh());
    }

    public function refund(Order $order): void
    {
        if (! $order->canBeRefunded()) {
            throw ValidationException::withMessages([
                'order' => 'This order is not eligible for a refund.',
            ]);
        }

        DB::transaction(function () use ($order): void {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);

            if (! $order->canBeRefunded()) {
                throw ValidationException::withMessages([
                    'order' => 'This order is not eligible for a refund.',
                ]);
            }

            $order->update([
                'payment_status' => 'refunded',
                'status' => 'cancelled',
                'refunded_at' => now(),
            ]);

            $this->recordStatus($order, 'cancelled', 'Refund issued');
            $this->restoreStock($order);
        });

        $this->mailer->cancelled($order->refresh());
    }

    /**
     * @param  array{status: string, carrier?: string|null, tracking_number?: string|null}  $data
     */
    public function updateFulfillment(Order $order, array $data): void
    {
        $previousStatus = $order->status;
        $previousCarrier = $order->carrier;
        $previousTracking = $order->tracking_number;
        $status = $data['status'];

        DB::transaction(function () use ($order, $data, $status): void {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);
            $wasCancelled = $order->status === 'cancelled';
            $statusChanged = $order->status !== $status;

            $order->update([
                'status' => $status,
                'carrier' => $data['carrier'] ?? null,
                'tracking_number' => $data['tracking_number'] ?? null,
                'shipped_at' => $status === 'shipped' && $order->shipped_at === null ? now() : $order->shipped_at,
                'delivered_at' => $status === 'delivered' && $order->delivered_at === null ? now() : $order->delivered_at,
            ]);

            if ($statusChanged) {
                $note = $status === 'shipped' && filled($order->tracking_number)
                    ? 'Tracking: '.trim(($order->carrier ? $order->carrier.' ' : '').$order->tracking_number)
                    : null;

                $this->recordStatus($order, $status, $note);
            }

            if ($status === 'cancelled' && ! $wasCancelled) {
                $this->restoreStock($order);
            }
        });

        $order->refresh();

        if ($status === 'shipped' && (
            $previousStatus !== 'shipped'
            || $previousCarrier !== $order->carrier
            || $previousTracking !== $order->tracking_number
        )) {
            $this->mailer->shipped($order);
        } elseif ($status === 'delivered' && $previousStatus !== 'delivered') {
            $this->mailer->delivered($order);
        } elseif ($status === 'cancelled' && $previousStatus !== 'cancelled') {
            $this->mailer->cancelled($order);
        }
    }

    private function restoreStock(Order $order): void
    {
        if ($order->stock_restored_at !== null) {
            return;
        }

        $order->loadMissing('items');

        foreach ($order->items as $item) {
            if ($item->product_variation_id) {
                ProductVariation::query()
                    ->whereKey($item->product_variation_id)
                    ->increment('stock', (int) $item->quantity);
            }

            if ($item->product_id) {
                Product::query()
                    ->whereKey($item->product_id)
                    ->increment('stock', (int) $item->quantity);
            }
        }

        if (filled($order->coupon_code)) {
            Coupon::query()
                ->where('code', $order->coupon_code)
                ->where('used_count', '>', 0)
                ->decrement('used_count');
        }

        $order->forceFill(['stock_restored_at' => now()])->save();
    }

    /**
     * @param  array<int, array{product: Product, variation: ProductVariation|null, quantity: int, price: float, subtotal: float}>  $lines
     */
    private function resolveCoupon(float $subtotal, ?User $user, array $lines): ?Coupon
    {
        $code = session('coupon');

        if (! $code) {
            return null;
        }

        $coupon = Coupon::query()->where('code', $code)->lockForUpdate()->first();

        if (! $coupon) {
            return null;
        }

        return $coupon->isValidFor($subtotal, $user, $this->eligibleSubtotalForLines($coupon, $lines)) ? $coupon : null;
    }

    /**
     * @param  array<int, array{product: Product, variation: ProductVariation|null, quantity: int, price: float, subtotal: float}>  $lines
     */
    private function eligibleSubtotalForLines(Coupon $coupon, array $lines): float
    {
        if (! $coupon->isScoped()) {
            return round(array_sum(array_column($lines, 'subtotal')), 2);
        }

        $eligible = 0.0;

        foreach ($lines as $line) {
            if ($coupon->appliesToProduct($line['product'])) {
                $eligible += (float) $line['subtotal'];
            }
        }

        return round($eligible, 2);
    }

    private function recordStatus(Order $order, string $status, ?string $note = null): void
    {
        $order->statusHistories()->create([
            'status' => $status,
            'changed_by' => Auth::id(),
            'note' => $note,
        ]);
    }
}
