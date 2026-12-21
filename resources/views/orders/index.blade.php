@extends('layouts.app')

@section('title', 'My orders')

@section('content')
    <x-breadcrumbs :items="[
        ['label' => 'Home', 'url' => route('home')],
        ['label' => 'My orders'],
    ]" />

    <div class="page-head">
        <h1>My orders</h1>
        <a href="{{ route('home') }}" class="btn ghost"><x-icon name="back" /> Continue shopping</a>
    </div>

    @if ($orders->isEmpty())
        <div class="panel center-text">
            <p class="muted">You have not placed any orders yet.</p>
            <a href="{{ route('home') }}" class="btn primary"><x-icon name="store" /> Browse products</a>
        </div>
    @else
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Order</th>
                        <th>Date</th>
                        <th>Items</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($orders as $order)
                        <tr>
                            <td>#{{ $order->id }}</td>
                            <td>{{ $order->created_at->format('M d, Y') }}</td>
                            <td>{{ $order->items_count }}</td>
                            <td>${{ number_format((float) $order->total, 2) }}</td>
                            <td><span class="badge status-{{ $order->status }}">{{ $order->statusLabel() }}</span></td>
                            <td><a href="{{ route('orders.show', $order) }}" class="btn small"><x-icon name="receipt" /> Track / View</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="pagination">{{ $orders->links() }}</div>
    @endif
@endsection
