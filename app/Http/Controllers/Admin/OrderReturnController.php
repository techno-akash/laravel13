<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OrderReturn;
use App\Services\OrderService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OrderReturnController extends Controller
{
    public function __construct(private readonly OrderService $orders) {}

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in(OrderReturn::STATUSES)],
            'sort' => ['nullable', Rule::in(['oldest'])],
        ]);
        $search = trim($filters['q'] ?? '');
        $status = $filters['status'] ?? null;
        $orderId = str_starts_with($search, '#') ? substr($search, 1) : $search;
        $isOrderSearch = $orderId !== '' && ctype_digit($orderId);

        $returns = OrderReturn::query()
            ->with(['order', 'user'])
            ->when($status !== null, fn (Builder $query): Builder => $query->where('status', $status))
            ->when($search !== '', function (Builder $query) use ($search, $orderId, $isOrderSearch): void {
                if ($isOrderSearch) {
                    $query->where('order_id', (int) $orderId);

                    return;
                }

                $query->where(fn (Builder $matches): Builder => $matches
                    ->whereLike('reason', "%{$search}%")
                    ->orWhereHas('order', fn (Builder $orderQuery): Builder => $orderQuery
                        ->whereLike('name', "%{$search}%")
                        ->orWhereLike('email', "%{$search}%")));
            })
            ->when(($filters['sort'] ?? null) === 'oldest', fn (Builder $query): Builder => $query->oldest())
            ->when(($filters['sort'] ?? null) !== 'oldest', fn (Builder $query): Builder => $query->latest())
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.returns.index', compact('returns', 'filters'));
    }

    public function update(Request $request, OrderReturn $orderReturn): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(OrderReturn::STATUSES)],
            'admin_note' => ['nullable', 'string', 'max:1000'],
        ]);

        $order = $orderReturn->order;

        if ($validated['status'] === 'refunded' && $order->canBeRefunded()) {
            try {
                $this->orders->refund($order);
            } catch (ValidationException $exception) {
                return back()->with('error', collect($exception->errors())->flatten()->first());
            }
        }

        $resolved = in_array($validated['status'], ['approved', 'rejected', 'refunded'], true);

        $orderReturn->update([
            'status' => $validated['status'],
            'admin_note' => $validated['admin_note'] ?? null,
            'resolved_at' => $resolved ? ($orderReturn->resolved_at ?? now()) : null,
        ]);

        $message = $validated['status'] === 'refunded' && $order->isRefunded()
            ? 'Return marked refunded and the order was refunded.'
            : 'Return request updated.';

        return back()->with('success', $message);
    }
}
