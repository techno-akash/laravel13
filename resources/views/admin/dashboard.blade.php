@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')
    <div class="page-head">
        <h1 style="margin:0;">Dashboard</h1>
    </div>

    <div class="stat-grid">
        <div class="stat">
            <div class="label">Products</div>
            <div class="value">{{ $stats['products'] }}</div>
        </div>
        <div class="stat">
            <div class="label">Orders</div>
            <div class="value">{{ $stats['orders'] }}</div>
        </div>
        <div class="stat">
            <div class="label">Coupons</div>
            <div class="value">{{ $stats['coupons'] }}</div>
        </div>
        <div class="stat">
            <div class="label">Revenue (paid)</div>
            <div class="value">${{ number_format($stats['revenue'], 2) }}</div>
        </div>
    </div>

    <section class="section">
        <div class="page-head">
            <h2 style="margin:0;">Recent orders</h2>
        </div>

        @if ($recentOrders->isEmpty())
            <p class="muted">No orders yet.</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Customer</th>
                            <th>Total</th>
                            <th>Payment</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($recentOrders as $order)
                            <tr>
                                <td>{{ $order->id }}</td>
                                <td>{{ $order->name }}</td>
                                <td>${{ number_format((float) $order->total, 2) }}</td>
                                <td>{{ $order->payment_method }}</td>
                                <td><span class="badge">{{ $order->payment_status }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
