<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class OrderReturnController extends Controller
{
    public function store(Request $request, Order $order): RedirectResponse
    {
        abort_unless($order->isAccessibleBy($request->user(), (array) $request->session()->get('guest_orders', [])), 403);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        if ($order->status !== 'delivered') {
            return back()->with('error', 'Returns can only be requested after an order has been delivered.');
        }

        if ($order->returnRequest()->exists()) {
            return back()->with('error', 'A return or exchange has already been requested for this order.');
        }

        $order->returnRequest()->create([
            'user_id' => $request->user()?->id,
            'reason' => $validated['reason'],
            'status' => 'requested',
        ]);

        return back()->with('success', 'Return request submitted. Our team will review it shortly.');
    }
}
