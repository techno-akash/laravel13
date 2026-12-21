<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\CartService;
use App\Services\OrderService;
use App\Services\PayPalService;
use App\Services\StripeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function __construct(
        private readonly PayPalService $paypal,
        private readonly CartService $cart,
        private readonly OrderService $orders,
        private readonly StripeService $stripe,
    ) {}

    public function paypalReturn(Request $request): RedirectResponse
    {
        $paypalOrderId = (string) $request->query('token');

        $order = Order::query()->where('paypal_order_id', $paypalOrderId)->firstOrFail();

        abort_unless($order->isAccessibleBy($request->user(), (array) $request->session()->get('guest_orders', [])), 403);

        if (! $this->paypal->captureOrder($paypalOrderId)) {
            $this->orders->markPaymentFailed($order);

            return redirect()->route('checkout.index')->with('error', 'Payment was not completed.');
        }

        $this->orders->markPaid($order);
        $this->cart->clear();

        return redirect()->route('checkout.success', $order)->with('success', 'Payment successful.');
    }

    public function paypalCancel(Order $order, Request $request): RedirectResponse
    {
        abort_unless($order->isAccessibleBy($request->user(), (array) $request->session()->get('guest_orders', [])), 403);

        if ($order->payment_status !== 'paid' && ! $order->isCancelled()) {
            $this->orders->markPaymentFailed($order);
        }

        return redirect()->route('cart.index')->with('error', 'Payment cancelled.');
    }

    public function stripeReturn(Request $request): RedirectResponse
    {
        $sessionId = (string) $request->query('session_id');

        if ($sessionId === '') {
            return redirect()->route('cart.index')->with('error', 'Invalid payment response.');
        }

        $order = Order::query()->where('stripe_session_id', $sessionId)->firstOrFail();

        abort_unless($order->isAccessibleBy($request->user(), (array) $request->session()->get('guest_orders', [])), 403);

        if ($order->payment_status === 'paid') {
            $this->cart->clear();

            return redirect()->route('checkout.success', $order)->with('success', 'Payment successful.');
        }

        $session = $this->stripe->retrieveSession($sessionId);
        $paid = $session !== null && $this->sessionMatchesOrder($session, $order);

        if (! $paid) {
            if ($order->payment_status === 'pending' && ! $order->isCancelled()) {
                $this->orders->markPaymentFailed($order);
            }

            return redirect()->route('checkout.index')->with('error', 'Payment was not completed.');
        }

        $this->orders->markPaid($order);
        $this->cart->clear();

        return redirect()->route('checkout.success', $order)->with('success', 'Payment successful.');
    }

    public function stripeCancel(Order $order, Request $request): RedirectResponse
    {
        abort_unless($order->isAccessibleBy($request->user(), (array) $request->session()->get('guest_orders', [])), 403);

        if ($order->payment_status === 'pending' && ! $order->isCancelled()) {
            $this->orders->markPaymentFailed($order);
        }

        return redirect()->route('cart.index')->with('error', 'Payment cancelled.');
    }

    public function stripeWebhook(Request $request): JsonResponse
    {
        $payload = $request->getContent();

        if (! $this->stripe->verifyWebhook($payload, $request->header('Stripe-Signature'))) {
            return response()->json(['message' => 'Invalid signature.'], 400);
        }

        $event = json_decode($payload, true);

        if (! is_array($event)) {
            return response()->json(['message' => 'Invalid payload.'], 400);
        }

        $session = $event['data']['object'] ?? null;

        if (is_array($session)) {
            $sessionId = (string) ($session['id'] ?? '');
            $orderId = (string) ($session['metadata']['order_id'] ?? $session['client_reference_id'] ?? '');

            $order = match (true) {
                $sessionId !== '' => Order::query()->where('stripe_session_id', $sessionId)->first(),
                $orderId !== '' => Order::query()->find((int) $orderId),
                default => null,
            };

            if ($order) {
                $type = (string) ($event['type'] ?? '');

                if (in_array($type, ['checkout.session.completed', 'checkout.session.async_payment_succeeded'], true)) {
                    if ($this->sessionMatchesOrder($session, $order) && $order->payment_status !== 'paid') {
                        $this->orders->markPaid($order);
                    }
                } elseif (in_array($type, ['checkout.session.expired', 'checkout.session.async_payment_failed'], true)) {
                    if ($order->payment_status === 'pending' && ! $order->isCancelled()) {
                        $this->orders->markPaymentFailed($order);
                    }
                }
            }
        }

        return response()->json(['received' => true]);
    }

    /**
     * @param  array<string, mixed>  $session
     */
    private function sessionMatchesOrder(array $session, Order $order): bool
    {
        $expectedAmount = (int) round((float) $order->total * 100);

        return ($session['payment_status'] ?? null) === 'paid'
            && (int) ($session['amount_total'] ?? -1) === $expectedAmount
            && strtolower((string) ($session['currency'] ?? '')) === strtolower($this->stripe->currency())
            && (string) ($session['metadata']['order_id'] ?? '') === (string) $order->id;
    }
}
