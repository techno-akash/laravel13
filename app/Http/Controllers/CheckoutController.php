<?php

namespace App\Http\Controllers;

use App\Http\Requests\CheckoutRequest;
use App\Models\Order;
use App\Services\CartService;
use App\Services\MarketingService;
use App\Services\OrderService;
use App\Services\PayPalService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class CheckoutController extends Controller
{
    public function __construct(
        private readonly CartService $cart,
        private readonly OrderService $orders,
        private readonly PayPalService $paypal,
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
        ]);
    }

    public function store(CheckoutRequest $request): RedirectResponse
    {
        $data = $request->validated();

        if ($data['payment_method'] === 'paypal' && ! $this->paypal->configured() && app()->environment('production')) {
            return back()->withInput()->with('error', 'PayPal is not available right now. Please choose cash on delivery or try again later.');
        }

        $order = $this->orders->place($request->user(), $data);

        if ($order->payment_method === 'cod') {
            $this->cart->clear();

            return redirect()->route('checkout.success', $order)
                ->with('success', 'Order placed. You will pay on delivery.');
        }

        if (! $this->paypal->configured()) {
            $this->orders->markPaid($order);
            $this->cart->clear();

            return redirect()->route('checkout.success', $order)
                ->with('success', 'Test mode: payment simulated. Add PayPal keys to go live.');
        }

        $result = $this->paypal->createOrder($order);
        $order->update(['paypal_order_id' => $result['id']]);

        if ($result['approve_url'] === '') {
            return redirect()->route('checkout.index')->with('error', 'Unable to start the PayPal payment.');
        }

        return redirect()->away($result['approve_url']);
    }

    public function success(Order $order, MarketingService $marketing): View
    {
        abort_unless($order->user_id === auth()->id(), 403);

        $order->load('items');

        $marketingEvent = auth()->user()->is_admin ? null : $marketing->purchase($order);

        return view('checkout.success', compact('order', 'marketingEvent'));
    }
}
