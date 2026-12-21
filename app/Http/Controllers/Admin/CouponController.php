<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\CouponRequest;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CouponController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in(['active', 'expired', 'disabled'])],
            'type' => ['nullable', Rule::in(['fixed', 'percent'])],
            'sort' => ['nullable', Rule::in(['code', 'expires'])],
        ]);
        $search = $filters['q'] ?? '';
        $type = $filters['type'] ?? null;

        $query = Coupon::query()
            ->when($search !== '', fn (Builder $query): Builder => $query->whereLike('code', "%{$search}%"))
            ->when($type !== null, fn (Builder $query): Builder => $query->where('type', $type));

        match ($filters['status'] ?? null) {
            'active' => $query->active(),
            'expired' => $query->where('is_active', true)->where('expires_at', '<=', now()),
            'disabled' => $query->where('is_active', false),
            default => null,
        };

        match ($filters['sort'] ?? null) {
            'code' => $query->orderBy('code'),
            'expires' => $query->orderByRaw('case when expires_at is null then 1 else 0 end')->orderBy('expires_at'),
            default => $query->latest(),
        };

        $coupons = $query->orderByDesc('id')->paginate(15)->withQueryString();

        return view('admin.coupons.index', compact('coupons', 'filters'));
    }

    public function create(): View
    {
        return view('admin.coupons.form', $this->formData(new Coupon));
    }

    public function store(CouponRequest $request): RedirectResponse
    {
        Coupon::create($this->payload($request));

        return redirect()->route('admin.coupons.index')->with('success', 'Coupon created.');
    }

    public function edit(Coupon $coupon): View
    {
        return view('admin.coupons.form', $this->formData($coupon));
    }

    public function update(CouponRequest $request, Coupon $coupon): RedirectResponse
    {
        $coupon->update($this->payload($request));

        return redirect()->route('admin.coupons.index')->with('success', 'Coupon updated.');
    }

    public function destroy(Coupon $coupon): RedirectResponse
    {
        $coupon->delete();

        return redirect()->route('admin.coupons.index')->with('success', 'Coupon deleted.');
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(CouponRequest $request): array
    {
        return [
            'code' => $request->validated('code'),
            'type' => $request->validated('type'),
            'value' => $request->validated('value'),
            'min_total' => $request->validated('min_total') ?? 0,
            'product_id' => $request->filled('product_id') ? (int) $request->validated('product_id') : null,
            'category_id' => $request->filled('category_id') ? (int) $request->validated('category_id') : null,
            'first_order_only' => $request->boolean('first_order_only'),
            'usage_limit' => $request->filled('usage_limit') ? (int) $request->validated('usage_limit') : null,
            'per_user_limit' => $request->filled('per_user_limit') ? (int) $request->validated('per_user_limit') : null,
            'expires_at' => $request->validated('expires_at'),
            'is_active' => $request->boolean('is_active'),
        ];
    }

    /**
     * @return array{coupon: Coupon, products: Collection<int, Product>, categories: Collection<int, Category>}
     */
    private function formData(Coupon $coupon): array
    {
        return [
            'coupon' => $coupon,
            'products' => Product::query()->orderBy('name')->get(['id', 'name']),
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
        ];
    }
}
