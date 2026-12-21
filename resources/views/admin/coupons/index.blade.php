@extends('layouts.admin')

@section('title', 'Coupons')

@section('content')
    <div class="page-head">
        <h1>Coupons</h1>
        <a href="{{ route('admin.coupons.create') }}" class="btn primary"><x-icon name="plus" /> Add Coupon</a>
    </div>

    <x-admin-results :paginator="$coupons" label="Coupons" noun="coupon" empty="No matching coupons.">
        <x-slot:controls>
            <x-admin-table-filters :action="route('admin.coupons.index')" :filters="$filters"
                placeholder="Search Coupon Code"
                :sort-options="['' => 'Newest First', 'code' => 'Code A–Z', 'expires' => 'Earliest Expiration']">
                <select name="status" aria-label="Coupon status">
                    <option value="">All Statuses</option>
                    <option value="active" @selected(($filters['status'] ?? '') === 'active')>Active</option>
                    <option value="expired" @selected(($filters['status'] ?? '') === 'expired')>Expired</option>
                    <option value="disabled" @selected(($filters['status'] ?? '') === 'disabled')>Disabled</option>
                </select>
                <select name="type" aria-label="Coupon type">
                    <option value="">All Types</option>
                    <option value="fixed" @selected(($filters['type'] ?? '') === 'fixed')>Fixed Amount</option>
                    <option value="percent" @selected(($filters['type'] ?? '') === 'percent')>Percentage</option>
                </select>
            </x-admin-table-filters>
        </x-slot:controls>

        <table>
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Type</th>
                    <th>Value</th>
                    <th>Min total</th>
                    <th>Scope</th>
                    <th>Usage</th>
                    <th>Expires</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($coupons as $coupon)
                    <tr>
                        <td>{{ $coupon->code }}</td>
                        <td>{{ $coupon->type }}</td>
                        <td>{{ $coupon->type === 'percent' ? $coupon->value.'%' : '$'.$coupon->value }}</td>
                        <td>${{ number_format((float) $coupon->min_total, 2) }}</td>
                        <td>
                            {{ $coupon->scopeLabel() }}
                            @if ($coupon->first_order_only)
                                <br><small class="muted">First order only</small>
                            @endif
                        </td>
                        <td>{{ $coupon->used_count }} / {{ $coupon->usage_limit ?? '∞' }}</td>
                        <td>{{ $coupon->expires_at?->format('Y-m-d') ?? '—' }}</td>
                        <td>{{ ! $coupon->is_active ? 'Disabled' : ($coupon->expires_at?->isPast() ? 'Expired' : 'Active') }}</td>
                        <td>
                            <div class="actions">
                                <a href="{{ route('admin.coupons.edit', $coupon) }}" class="btn small"><x-icon name="edit" /> Edit</a>
                                <form action="{{ route('admin.coupons.destroy', $coupon) }}" method="POST">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn small ghost"><x-icon name="trash" /> Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </x-admin-results>
@endsection
