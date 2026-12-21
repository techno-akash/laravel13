@extends('layouts.app')

@section('title', 'Order confirmed')

@section('content')
    <div class="auth-wrap" style="max-width:640px;">
        <div class="panel">
            <div class="center-text">
                <h1>Thank you!</h1>
                <p>
                    Order #{{ $order->id }} —
                    <span class="badge">{{ $order->payment_method }} / {{ $order->payment_status }}</span>
                </p>
            </div>

            <div class="table-wrap" style="margin-top:16px;">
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

            <div class="center-text" style="margin-top:20px;">
                <a href="{{ route('orders.show', $order) }}" class="btn primary"><x-icon name="receipt" /> View order &amp; tracking</a>
                <a href="{{ route('home') }}" class="btn ghost"><x-icon name="back" /> Continue shopping</a>
            </div>
        </div>
    </div>
@endsection
