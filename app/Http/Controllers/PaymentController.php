<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\CartService;
use App\Services\PayPalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function __construct(
        private readonly PayPalService $paypal,
        private readonly CartService $cart,
    ) {}

    public function paypalReturn(Request $request): RedirectResponse
    {
        $paypalOrderId = (string) $request->query('token');

        $order = Order::query()->where('paypal_order_id', $paypalOrderId)->firstOrFail();

        abort_unless($order->user_id === $request->user()?->id, 403);

        if (! $this->paypal->captureOrder($paypalOrderId)) {
            $order->update(['payment_status' => 'failed']);

            return redirect()->route('checkout.index')->with('error', 'Payment was not completed.');
        }

        $order->update(['payment_status' => 'paid', 'status' => 'processing']);
        $this->cart->clear();

        return redirect()->route('checkout.success', $order)->with('success', 'Payment successful.');
    }

    public function paypalCancel(Order $order, Request $request): RedirectResponse
    {
        abort_unless($order->user_id === $request->user()?->id, 403);

        $order->update(['payment_status' => 'failed']);

        return redirect()->route('cart.index')->with('error', 'Payment cancelled.');
    }
}
