@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')
    <div class="page-head">
        <h1>Dashboard</h1>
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
            <div class="label">Revenue (Paid)</div>
            <div class="value">${{ number_format($stats['revenue'], 2) }}</div>
        </div>
        <div class="stat">
            <div class="label">Revenue Today</div>
            <div class="value">${{ number_format($stats['revenue_today'], 2) }}</div>
        </div>
        <div class="stat">
            <div class="label">Open Orders</div>
            <div class="value">{{ $stats['pending_orders'] }}</div>
        </div>
        <div class="stat">
            <div class="label">Low Stock (≤ 5)</div>
            <div class="value">{{ $stats['low_stock'] }}</div>
        </div>
    </div>

    @if ($lowStockProducts->isNotEmpty())
        <section class="section" id="low-stock">
            <div class="page-head">
                <h2 style="margin:0;">Low Stock Products</h2>
                <a href="{{ route('admin.products.index', ['sort' => 'stock']) }}" class="btn ghost">View All Products <x-icon name="forward" /></a>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>SKU</th>
                            <th>Stock</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($lowStockProducts as $product)
                            <tr>
                                <td>{{ $product->name }}</td>
                                <td>{{ $product->sku ?: '—' }}</td>
                                <td><span class="badge">{{ $product->stock }}</span></td>
                                <td><a href="{{ route('admin.products.edit', $product) }}" class="btn small ghost">Edit</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    <section class="section" id="recent-orders">
        <div class="page-head">
            <h2 style="margin:0;">Recent Orders</h2>
            <a href="{{ route('admin.orders.index') }}" class="btn ghost">View All Orders <x-icon name="forward" /></a>
        </div>

        <x-admin-results :paginator="$recentOrders" label="Recent orders" empty="No orders on this page.">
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
        </x-admin-results>
    </section>
@endsection
