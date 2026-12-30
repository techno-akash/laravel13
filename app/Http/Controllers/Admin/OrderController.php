<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderService;
use App\Services\SearchService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orders,
        private readonly SearchService $search,
    ) {}

    public function index(Request $request): View
    {
        $filters = $this->filters($request);
        $orders = $this->filteredQuery($filters)->withCount('items')->paginate(15)->withQueryString();

        return view('admin.orders.index', compact('orders', 'filters'));
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $this->filters($request);
        $query = $this->filteredQuery($filters)->reorder()->orderBy('id');
        $fileName = 'orders-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($query): void {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                return;
            }

            fputcsv($handle, [
                'Order', 'Customer', 'Email', 'Phone', 'Status', 'Payment Method', 'Payment Status',
                'Subtotal', 'Discount', 'Shipping', 'Tax', 'Total', 'Coupon', 'Placed At',
            ]);

            $query->chunkById(500, function ($orders) use ($handle): void {
                foreach ($orders as $order) {
                    fputcsv($handle, [
                        $order->id,
                        $order->name,
                        $order->email,
                        $order->phone,
                        $order->status,
                        $order->payment_method,
                        $order->payment_status,
                        number_format((float) $order->subtotal, 2, '.', ''),
                        number_format((float) $order->discount, 2, '.', ''),
                        number_format((float) $order->shipping, 2, '.', ''),
                        number_format((float) $order->tax, 2, '.', ''),
                        number_format((float) $order->total, 2, '.', ''),
                        $order->coupon_code,
                        $order->created_at?->toDateTimeString(),
                    ]);
                }
            });

            fclose($handle);
        }, $fileName, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function show(Order $order): View
    {
        $items = $order->items()->orderBy('id')->paginate(15);
        $supportConversation = $order->supportConversations()->with('user:id,name')->latest('last_message_at')->first();

        return view('admin.orders.show', compact('order', 'items', 'supportConversation'));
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

    public function bulk(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', Rule::in(['processing', 'shipped', 'delivered', 'cancelled'])],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'distinct', 'exists:orders,id'],
        ]);

        $updated = 0;

        Order::query()->whereKey($validated['ids'])->orderBy('id')->chunkById(50, function ($orders) use ($validated, &$updated): void {
            foreach ($orders as $order) {
                if ($order->status === $validated['action']) {
                    continue;
                }

                $this->orders->updateFulfillment($order, [
                    'status' => $validated['action'],
                    'carrier' => $order->carrier,
                    'tracking_number' => $order->tracking_number,
                ]);

                $updated++;
            }
        });

        return back()->with('success', $updated.' order(s) updated.');
    }

    public function refund(Order $order): RedirectResponse
    {
        try {
            $this->orders->refund($order);
        } catch (ValidationException $exception) {
            return back()->with('error', collect($exception->errors())->flatten()->first());
        }

        return back()->with('success', 'Order refunded and stock restored.');
    }

    /**
     * @return array{q?: string|null, status?: string|null, payment?: string|null, sort?: string|null}
     */
    private function filters(Request $request): array
    {
        return $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in(Order::STATUSES)],
            'payment' => ['nullable', Rule::in(['pending', 'paid', 'failed', 'refunded'])],
            'sort' => ['nullable', Rule::in(['oldest', 'total-desc', 'total-asc'])],
        ]);
    }

    /**
     * @param  array{q?: string|null, status?: string|null, payment?: string|null, sort?: string|null}  $filters
     * @return Builder<Order>
     */
    private function filteredQuery(array $filters): Builder
    {
        $search = trim($filters['q'] ?? '');
        $orderId = str_starts_with($search, '#') ? substr($search, 1) : null;
        $isOrderIdSearch = $orderId !== null && $orderId !== '' && ctype_digit($orderId);
        $status = $filters['status'] ?? null;
        $payment = $filters['payment'] ?? null;

        $boolean = $search !== '' ? $this->search->booleanQuery($search) : null;

        $query = Order::query()
            ->when($status !== null, fn (Builder $query): Builder => $query->where('status', $status))
            ->when($payment !== null, fn (Builder $query): Builder => $query->where('payment_status', $payment))
            ->when($search !== '', function (Builder $query) use ($search, $orderId, $isOrderIdSearch, $boolean): void {
                if ($isOrderIdSearch) {
                    $query->whereKey((int) $orderId);

                    return;
                }

                if ($boolean !== null) {
                    $query->where(function (Builder $matches) use ($boolean, $search): void {
                        $matches->whereFullText(['name', 'email', 'phone'], $boolean, ['mode' => 'boolean']);

                        if (ctype_digit($search)) {
                            $matches->orWhere('id', (int) $search);
                        }
                    });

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

        return $query->orderByDesc('id');
    }
}
