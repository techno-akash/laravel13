@extends('layouts.admin')

@section('title', 'Customer · '.$customer->name)

@section('content')
    <div class="page-head">
        <h1>{{ $customer->name }}</h1>
        <div class="actions">
            <a href="{{ route('admin.orders.index', ['q' => $customer->email]) }}" class="btn ghost"><x-icon name="receipt" /> Orders</a>
            <a href="{{ route('admin.customers.index') }}" class="btn ghost"><x-icon name="back" /> Back to Customers</a>
        </div>
    </div>

    <div class="order-grid">
        <div>
            <fieldset>
                <legend>Recent orders</legend>
                <x-admin-results :paginator="$orders" label="Customer orders" noun="order" empty="This customer has not placed any orders yet.">
                    <table>
                        <thead>
                            <tr>
                                <th>Order</th>
                                <th>Items</th>
                                <th>Total</th>
                                <th>Payment</th>
                                <th>Status</th>
                                <th>Placed</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($orders as $order)
                                <tr>
                                    <td>#{{ $order->id }}</td>
                                    <td>{{ $order->items_count }}</td>
                                    <td>${{ number_format((float) $order->total, 2) }}</td>
                                    <td>{{ ucfirst($order->payment_status) }}</td>
                                    <td><span class="badge status-{{ $order->status }}">{{ $order->statusLabel() }}</span></td>
                                    <td>{{ $order->created_at->format('M d, Y') }}</td>
                                    <td><a href="{{ route('admin.orders.show', $order) }}" class="btn small ghost">View</a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </x-admin-results>
            </fieldset>

            @if ($returns->isNotEmpty())
                <fieldset>
                    <legend>Return requests</legend>
                    <div class="table-wrap">
                        <table>
                            <thead><tr><th>Order</th><th>Reason</th><th>Status</th><th>Requested</th></tr></thead>
                            <tbody>
                                @foreach ($returns as $return)
                                    <tr>
                                        <td><a href="{{ route('admin.orders.show', $return->order) }}">#{{ $return->order->id }}</a></td>
                                        <td>{{ Illuminate\Support\Str::limit($return->reason, 80) }}</td>
                                        <td>{{ $return->statusLabel() }}</td>
                                        <td>{{ $return->created_at->format('M d, Y') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </fieldset>
            @endif
        </div>

        <aside>
            <fieldset>
                <legend>Profile</legend>
                <div class="kv"><span>Name</span><span>{{ $customer->name }}</span></div>
                <div class="kv"><span>Email</span><span>{{ $customer->email }}</span></div>
                <div class="kv"><span>Mobile</span><span>{{ $customer->mobile ?: '—' }}</span></div>
                <div class="kv"><span>Joined</span><span>{{ $customer->created_at?->format('M d, Y') }}</span></div>
                <div class="kv"><span>Lifetime spend</span><span>${{ number_format($totalSpent, 2) }}</span></div>
            </fieldset>
        </aside>
    </div>
@endsection
