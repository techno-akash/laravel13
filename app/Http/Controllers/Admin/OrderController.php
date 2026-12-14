<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function __construct(private readonly OrderService $orders) {}

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in(Order::STATUSES)],
            'payment' => ['nullable', Rule::in(['pending', 'paid', 'failed'])],
            'sort' => ['nullable', Rule::in(['oldest', 'total-desc', 'total-asc'])],
        ]);
        $search = trim($filters['q'] ?? '');
        $orderId = str_starts_with($search, '#') ? substr($search, 1) : null;
        $isOrderIdSearch = $orderId !== null && $orderId !== '' && ctype_digit($orderId);
        $status = $filters['status'] ?? null;
        $payment = $filters['payment'] ?? null;

        $query = Order::query()->withCount('items')
            ->when($status !== null, fn (Builder $query): Builder => $query->where('status', $status))
            ->when($payment !== null, fn (Builder $query): Builder => $query->where('payment_status', $payment))
            ->when($search !== '', function (Builder $query) use ($search, $orderId, $isOrderIdSearch): void {
                if ($isOrderIdSearch) {
                    $query->whereKey((int) $orderId);

                    return;
                }

                $query->where(fn (Builder $matches): Builder => $matches->whereLike('name', "%{$search}%")
                    ->orWhereLike('email', "%{$search}%")->orWhereLike('phone', "%{$search}%")
                    ->when(ctype_digit($search), fn (Builder $matches): Builder => $matches->orWhere('id', (int) $search)));
            });

        match ($filters['sort'] ?? null) {
            'oldest' => $query->oldest(),
            'total-desc' => $query->orderByDesc('total'),
            'total-asc' => $query->orderBy('total'),
            default => $query->latest(),
        };

        $orders = $query->orderByDesc('id')->paginate(15)->withQueryString();

        return view('admin.orders.index', compact('orders', 'filters'));
    }

    public function show(Order $order): View
    {
        $items = $order->items()->orderBy('id')->paginate(15);

        return view('admin.orders.show', compact('order', 'items'));
    }

    public function update(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(Order::STATUSES)],
            'carrier' => ['nullable', 'string', 'max:100'],
            'tracking_number' => ['nullable', 'string', 'max:255'],
        ]);

        $this->orders->updateFulfillment($order, $validated);

        return back()->with('success', 'Order updated.');
    }
}
