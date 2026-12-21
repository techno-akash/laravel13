@extends('layouts.app')

@section('title', 'Order #'.$order->id)

@section('content')
    <div class="page-head">
        <h1>Order #{{ $order->id }}</h1>
        <a href="{{ route('orders.index') }}" class="btn ghost"><x-icon name="back" /> Back to orders</a>
    </div>

    @php
        $steps = ['placed', 'processing', 'shipped', 'delivered'];
        $currentIndex = array_search($order->status, $steps, true);
    @endphp

    <div class="panel">
        <div class="page-head" style="margin-bottom:12px;">
            <h3 style="margin:0;">Status</h3>
            <span class="badge status-{{ $order->status }}">{{ $order->statusLabel() }}</span>
        </div>

        @if ($order->isCancelled())
            <p class="muted" style="margin:0;">This order was cancelled. Please contact support if you have questions.</p>
        @else
            <ol class="status-steps">
                @foreach ($steps as $index => $step)
                    <li class="{{ $index < $currentIndex ? 'done' : '' }} {{ $index === $currentIndex ? 'current' : '' }}">
                        {{ ucfirst($step) }}
                        @if ($step === 'shipped' && $order->shipped_at)
                            <small class="muted">{{ $order->shipped_at->format('M d') }}</small>
                        @endif
                        @if ($step === 'delivered' && $order->delivered_at)
                            <small class="muted">{{ $order->delivered_at->format('M d') }}</small>
                        @endif
                    </li>
                @endforeach
            </ol>
        @endif
    </div>

    <div class="order-grid" style="margin-top:18px;">
        <div>
            <fieldset>
                <legend>Items</legend>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Qty</th>
                                <th>Price</th>
                                <th>Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($order->items as $item)
                                <tr>
                                    <td>
                                        {{ $item->product_name }}
                                        @if ($item->variation_label)
                                            <br><small class="muted">{{ $item->variation_label }}</small>
                                        @endif
                                    </td>
                                    <td>{{ $item->quantity }}</td>
                                    <td>${{ number_format((float) $item->price, 2) }}</td>
                                    <td>${{ number_format((float) $item->subtotal, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="summary" style="margin-top:16px;">
                    <div class="line"><span>Subtotal</span><span>${{ number_format((float) $order->subtotal, 2) }}</span></div>
                    <div class="line"><span>Discount</span><span>-${{ number_format((float) $order->discount, 2) }}</span></div>
                    <div class="line"><span>Shipping</span><span>{{ (float) $order->shipping > 0 ? '$'.number_format((float) $order->shipping, 2) : 'Free' }}</span></div>
                    <div class="line"><span>Tax</span><span>${{ number_format((float) $order->tax, 2) }}</span></div>
                    <div class="line total"><span>Total</span><span>${{ number_format((float) $order->total, 2) }}</span></div>
                </div>
            </fieldset>
        </div>

        <aside>
            <fieldset>
                <legend>Tracking</legend>
                @if ($order->hasTracking())
                    <div class="kv"><span>Carrier</span><span>{{ $order->carrier ?: '—' }}</span></div>
                    <div class="kv"><span>Tracking #</span><span>{{ $order->tracking_number }}</span></div>
                @else
                    <p class="muted" style="margin:0;">Tracking details will appear here once your order ships.</p>
                @endif
            </fieldset>

            <fieldset>
                <legend>Delivery</legend>
                <div class="kv"><span>Name</span><span>{{ $order->name }}</span></div>
                <div class="kv"><span>Phone</span><span>{{ $order->phone }}</span></div>
                <div class="kv"><span>Address</span><span>{{ $order->address }}</span></div>
                <div class="kv"><span>Payment</span><span>{{ ucfirst($order->payment_method) }} / {{ $order->payment_status }}</span></div>
            </fieldset>

            @if ($order->canBeCancelled())
                <fieldset>
                    <legend>Cancel order</legend>
                    <p class="muted" style="margin-top:0;">You can cancel this order before it ships. Stock will be released immediately.</p>
                    <form action="{{ route('orders.cancel', $order) }}" method="POST">
                        @csrf
                        <button type="submit" class="btn ghost"><x-icon name="trash" /> Cancel order</button>
                    </form>
                </fieldset>
            @endif
        </aside>
    </div>
@endsection
