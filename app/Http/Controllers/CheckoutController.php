<?php

namespace App\Http\Controllers;

use App\Http\Requests\CheckoutRequest;
use App\Models\Order;
use App\Services\CartService;
use App\Services\MarketingService;
use App\Services\OrderService;
use App\Services\PayPalService;
use App\Services\StripeService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CheckoutController extends Controller
{
    public function __construct(
        private readonly CartService $cart,
        private readonly OrderService $orders,
        private readonly PayPalService $paypal,
        private readonly StripeService $stripe,
    ) {}

    public function index(): View|RedirectResponse
    {
        if ($this->cart->items() === []) {
            return redirect()->route('cart.index')->with('error', 'Your cart is empty.');
        }

        return view('checkout.index', [
            'items' => $this->cart->itemsWithImages(),
            'subtotal' => $this->cart->subtotal(),
            'discount' => $this->cart->discount(),
            'shipping' => $this->cart->shipping(),
            'tax' => $this->cart->tax(),
            'total' => $this->cart->total(),
            'coupon' => $this->cart->coupon(),
            'paypalConfigured' => $this->paypal->configured(),
            'stripeConfigured' => $this->stripe->configured(),
        ]);
    }

    public function store(CheckoutRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $unavailableInProduction = app()->environment('production') && (
            ($data['payment_method'] === 'paypal' && ! $this->paypal->configured())
            || ($data['payment_method'] === 'stripe' && ! $this->stripe->configured())
        );

        if ($unavailableInProduction) {
            $gateway = $data['payment_method'] === 'paypal' ? 'PayPal' : 'Stripe';

            return back()->withInput()->with('error', $gateway.' is not available right now. Please choose cash on delivery or try again later.');
        }

        $order = $this->orders->place($request->user(), $data);

        if ($request->user() === null) {
            $request->session()->push('guest_orders', $order->id);
        }

        if ($order->payment_method === 'cod') {
            $this->cart->clear();

            return redirect()->route('checkout.success', $order)
                ->with('success', 'Order placed. You will pay on delivery.');
        }

        if ($order->payment_method === 'paypal') {
            if (! $this->paypal->configured()) {
                $this->orders->markPaid($order);
                $this->cart->clear();

                return redirect()->route('checkout.success', $order)
                    ->with('success', 'Test mode: payment simulated. Add PayPal keys to go live.');
            }

            $result = $this->paypal->createOrder($order);

            if ($result['approve_url'] === '') {
                return redirect()->route('checkout.index')->with('error', 'Unable to start the PayPal payment.');
            }

            $order->update(['paypal_order_id' => $result['id']]);

            return redirect()->away($result['approve_url']);
        }

        if ($order->payment_method === 'stripe') {
            if (! $this->stripe->configured()) {
                $this->orders->markPaid($order);
                $this->cart->clear();

                return redirect()->route('checkout.success', $order)
                    ->with('success', 'Test mode: payment simulated. Add Stripe keys to go live.');
            }

            if ((float) $order->total <= 0.0) {
                $this->orders->markPaid($order);
                $this->cart->clear();

                return redirect()->route('checkout.success', $order)->with('success', 'Order placed.');
            }

            $result = $this->stripe->createCheckoutSession($order);

            if ($result['url'] === '' || $result['id'] === '') {
                $this->orders->markPaymentFailed($order);

                return redirect()->route('checkout.index')->with('error', 'Unable to start the Stripe payment.');
            }

            $order->update(['stripe_session_id' => $result['id']]);

            return redirect()->away($result['url']);
        }

        return redirect()->route('checkout.index')->with('error', 'Unsupported payment method.');
    }

    public function success(Request $request, Order $order, MarketingService $marketing): View
    {
        abort_unless($order->isAccessibleBy($request->user(), (array) $request->session()->get('guest_orders', [])), 403);

        $order->load('items');

        $marketingEvent = $request->user()?->is_admin ? null : $marketing->purchase($order);

        return view('checkout.success', compact('order', 'marketingEvent'));
    }
}
