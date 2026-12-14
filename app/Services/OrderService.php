<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariation;
use App\Models\User;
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

            $subtotal = 0.0;
            $lines = [];

            foreach ($items as $item) {
                $product = Product::query()->lockForUpdate()->find($item['id']);

                if (! $product || ! $product->inStock() || $product->stock < (int) $item['quantity']) {
                    throw ValidationException::withMessages([
                        'cart' => 'Not enough stock available for '.$item['name'].'.',
                    ]);
                }

                $variation = null;

                if (! empty($item['variation_id'])) {
                    $variation = ProductVariation::query()
                        ->where('product_id', $product->id)
                        ->lockForUpdate()
                        ->find($item['variation_id']);

                    if (! $variation) {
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
            $coupon = $this->resolveCoupon($subtotal);
            $discount = $coupon?->discountFor($subtotal) ?? 0.0;
            $total = round(max(0, $subtotal - $discount), 2);

            if ($user?->is_admin && isset($data['custom_total']) && $data['custom_total'] !== '') {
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

        $order->update([
            'payment_status' => 'paid',
            'status' => $order->status === 'placed' ? 'processing' : $order->status,
        ]);

        $this->mailer->paymentReceived($order->refresh());
    }

    public function markPaymentFailed(Order $order): void
    {
        if ($order->payment_status === 'failed') {
            return;
        }

        $order->update(['payment_status' => 'failed']);

        $this->mailer->paymentFailed($order->refresh());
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

        $order->update([
            'status' => $status,
            'carrier' => $data['carrier'] ?? null,
            'tracking_number' => $data['tracking_number'] ?? null,
            'shipped_at' => $status === 'shipped' && $order->shipped_at === null ? now() : $order->shipped_at,
            'delivered_at' => $status === 'delivered' && $order->delivered_at === null ? now() : $order->delivered_at,
        ]);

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

    private function resolveCoupon(float $subtotal): ?Coupon
    {
        $code = session('coupon');

        if (! $code) {
            return null;
        }

        $coupon = Coupon::query()->where('code', $code)->first();

        return $coupon?->isValidFor($subtotal) ? $coupon : null;
    }
}
