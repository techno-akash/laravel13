<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $orders = $request->user()->orders()->withCount('items')->latest()->orderByDesc('id')->paginate(10);

        return view('orders.index', compact('orders'));
    }

    public function show(Request $request, Order $order): View
    {
        $this->authorizeOrder($request, $order);

        $order->load(['items', 'returnRequest', 'statusHistories.changedBy']);

        return view('orders.show', compact('order'));
    }

    public function invoice(Request $request, Order $order): View
    {
        $this->authorizeOrder($request, $order);

        $order->load('items');

        return view('orders.invoice', compact('order'));
    }

    public function cancel(Request $request, Order $order, OrderService $orders): RedirectResponse
    {
        $this->authorizeOrder($request, $order);

        try {
            $orders->cancel($order);
        } catch (ValidationException $exception) {
            return back()->with('error', collect($exception->errors())->flatten()->first());
        }

        return redirect()->route('orders.show', $order)->with('success', 'Order cancelled.');
    }

    private function authorizeOrder(Request $request, Order $order): void
    {
        abort_unless($order->isAccessibleBy($request->user(), (array) $request->session()->get('guest_orders', [])), 403);
    }
}
