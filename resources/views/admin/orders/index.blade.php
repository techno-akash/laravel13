@extends('layouts.admin')

@section('title', 'Orders')

@section('content')
    <div class="page-head">
        <h1 style="margin:0;">Orders</h1>
    </div>

    <form action="{{ route('admin.orders.index') }}" method="GET" class="filter-bar">
        <input type="text" name="q" value="{{ $search }}" placeholder="Search by #, name, email or phone">
        <select name="status">
            <option value="">All statuses</option>
            @foreach (\App\Models\Order::STATUSES as $status)
                <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn"><x-icon name="filter" /> Filter</button>
        @if (request()->filled('q') || request()->filled('status'))
            <a href="{{ route('admin.orders.index') }}" class="btn ghost"><x-icon name="refresh" /> Reset</a>
        @endif
    </form>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Customer</th>
                    <th>Items</th>
                    <th>Total</th>
                    <th>Payment</th>
                    <th>Status</th>
                    <th>Placed</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($orders as $order)
                    <tr>
                        <td>#{{ $order->id }}</td>
                        <td>
                            {{ $order->name }}
                            <br><small class="muted">{{ $order->email }}</small>
                        </td>
                        <td>{{ $order->items_count }}</td>
                        <td>${{ number_format((float) $order->total, 2) }}</td>
                        <td>{{ ucfirst($order->payment_method) }} / {{ $order->payment_status }}</td>
                        <td><span class="badge status-{{ $order->status }}">{{ $order->statusLabel() }}</span></td>
                        <td>{{ $order->created_at->format('M d, Y') }}</td>
                        <td><a href="{{ route('admin.orders.show', $order) }}" class="btn small"><x-icon name="forward" /> View</a></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="muted">No orders found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="pagination">{{ $orders->links() }}</div>
@endsection
