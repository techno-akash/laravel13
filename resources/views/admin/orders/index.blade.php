@extends('layouts.admin')

@section('title', 'Orders')

@section('content')
    <div class="page-head">
        <h1>Orders</h1>
        <a href="{{ route('admin.orders.export', request()->query()) }}" class="btn"><x-icon name="receipt" /> Export CSV</a>
    </div>

    <x-admin-results :paginator="$orders" label="Orders" noun="order" empty="No orders found.">
        <x-slot:controls>
            <x-admin-table-filters :action="route('admin.orders.index')" :filters="$filters"
                placeholder="Order ID, Name, Email or Phone"
                :sort-options="['' => 'Newest First', 'oldest' => 'Oldest First', 'total-desc' => 'Highest Total', 'total-asc' => 'Lowest Total']">
                <select name="status" aria-label="Order status">
                    <option value="">All Statuses</option>
                    @foreach (\App\Models\Order::STATUSES as $status)
                        <option value="{{ $status }}" @selected(($filters['status'] ?? null) === $status)>{{ ucfirst($status) }}</option>
                    @endforeach
                </select>
                <select name="payment" aria-label="Payment status">
                    <option value="">Any Payment Status</option>
                    <option value="pending" @selected(($filters['payment'] ?? '') === 'pending')>Pending Payment</option>
                    <option value="paid" @selected(($filters['payment'] ?? '') === 'paid')>Paid</option>
                    <option value="failed" @selected(($filters['payment'] ?? '') === 'failed')>Failed Payment</option>
                    <option value="refunded" @selected(($filters['payment'] ?? '') === 'refunded')>Refunded</option>
                </select>
            </x-admin-table-filters>
        </x-slot:controls>

        <table class="admin-orders-table" role="table">
            <thead role="rowgroup">
                <tr role="row">
                    <th scope="col" role="columnheader">Order</th>
                    <th scope="col" role="columnheader">Customer</th>
                    <th scope="col" role="columnheader">Items</th>
                    <th scope="col" role="columnheader">Total</th>
                    <th scope="col" role="columnheader">Payment</th>
                    <th scope="col" role="columnheader">Status</th>
                    <th scope="col" role="columnheader">Placed</th>
                    <th scope="col" role="columnheader">Actions</th>
                </tr>
            </thead>
            <tbody role="rowgroup">
                @foreach ($orders as $order)
                    <tr role="row">
                        <td class="admin-order-id" role="cell">#{{ $order->id }}</td>
                        <td class="admin-order-customer" role="cell">
                            <strong>{{ $order->name }}</strong>
                            <small>{{ $order->email }}</small>
                        </td>
                        <td class="admin-order-items" role="cell">
                            <small class="admin-order-mobile-label" aria-hidden="true">Items</small>
                            {{ $order->items_count }}
                        </td>
                        <td class="admin-order-total" role="cell">
                            <small class="admin-order-mobile-label" aria-hidden="true">Total</small>
                            <strong>${{ number_format((float) $order->total, 2) }}</strong>
                        </td>
                        <td class="admin-order-payment" role="cell">
                            <small class="admin-order-mobile-label" aria-hidden="true">Payment</small>
                            {{ match ($order->payment_method) { 'cod' => 'Cash on delivery', 'paypal' => 'PayPal', default => ucfirst($order->payment_method) } }}
                            <small>{{ ucfirst($order->payment_status) }}</small>
                        </td>
                        <td class="admin-order-state" role="cell">
                            <span class="admin-order-status">{{ $order->statusLabel() }}</span>
                        </td>
                        <td class="admin-order-date" role="cell">
                            <small class="admin-order-mobile-label" aria-hidden="true">Placed</small>
                            <time datetime="{{ $order->created_at->toDateString() }}">{{ $order->created_at->format('M d, Y') }}</time>
                        </td>
                        <td class="admin-order-action" role="cell">
                            <a href="{{ route('admin.orders.show', $order) }}" class="btn small ghost" aria-label="View order #{{ $order->id }}">
                                View <x-icon name="forward" />
                            </a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </x-admin-results>
@endsection
