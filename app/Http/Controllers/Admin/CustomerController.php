<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\OrderReturn;
use App\Models\User;
use App\Services\SearchService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CustomerController extends Controller
{
    public function __construct(private readonly SearchService $search) {}

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'sort' => ['nullable', Rule::in(['orders', 'spent'])],
        ]);
        $search = trim($filters['q'] ?? '');

        $boolean = $search !== '' ? $this->search->booleanQuery($search) : null;

        $query = User::query()
            ->where('is_admin', false)
            ->withCount('orders')
            ->withSum(['orders as total_spent' => fn (Builder $orders): Builder => $orders->where('status', '!=', 'cancelled')], 'total')
            ->when($search !== '', function (Builder $query) use ($search, $boolean): void {
                if ($boolean !== null) {
                    $query->whereFullText(['name', 'email', 'mobile'], $boolean, ['mode' => 'boolean']);

                    return;
                }

                $query->where(fn (Builder $matches): Builder => $matches
                    ->whereLike('name', "%{$search}%")
                    ->orWhereLike('email', "%{$search}%")
                    ->orWhereLike('mobile', "%{$search}%"));
            });

        match ($filters['sort'] ?? null) {
            'orders' => $query->orderByDesc('orders_count')->orderByDesc('id'),
            'spent' => $query->orderByDesc('total_spent')->orderByDesc('id'),
            default => $query->latest()->orderByDesc('id'),
        };

        $customers = $query->paginate(15)->withQueryString();

        return view('admin.customers.index', compact('customers', 'filters'));
    }

    public function show(User $customer): View
    {
        abort_if($customer->is_admin, 404);

        $orders = $customer->orders()->withCount('items')->latest()->orderByDesc('id')->paginate(10);
        $totalSpent = (float) $customer->orders()->where('status', '!=', 'cancelled')->sum('total');
        $returns = OrderReturn::query()
            ->with('order')
            ->whereHas('order', fn (Builder $query): Builder => $query->where('user_id', $customer->id))
            ->latest()
            ->take(5)
            ->get();

        return view('admin.customers.show', compact('customer', 'orders', 'totalSpent', 'returns'));
    }
}
