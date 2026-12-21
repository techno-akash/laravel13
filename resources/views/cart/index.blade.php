@extends('layouts.app')

@section('title', 'Cart')

@section('content')
    <x-breadcrumbs :items="[
        ['label' => 'Home', 'url' => route('home')],
        ['label' => 'Cart'],
    ]" />

    <div class="page-head">
        <h1>Your cart</h1>
        <a href="{{ route('home') }}" class="btn ghost"><x-icon name="back" /> Continue shopping</a>
    </div>

    @if (empty($items))
        <div class="panel center-text">
            <p class="muted">Your cart is empty.</p>
            <a href="{{ route('home') }}" class="btn primary"><x-icon name="store" /> Browse products</a>
        </div>
    @else
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>Price</th>
                        <th>Quantity</th>
                        <th>Subtotal</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($items as $item)
                        <tr>
                            <td>
                                <div class="cart-item-product">
                                    @if (!empty($item['image']))
                                        <img class="cart-item-image" src="{{ asset('storage/'.$item['image']) }}"
                                            alt="" width="72" height="72" loading="lazy">
                                    @endif
                                    <span class="cart-item-name">
                                        {{ $item['name'] }}
                                        @if (!empty($item['variation_label']))
                                            <br><small class="muted">{{ $item['variation_label'] }}</small>
                                        @endif
                                    </span>
                                </div>
                            </td>
                            <td>${{ number_format($item['price'], 2) }}</td>
                            <td>
                                <form action="{{ route('cart.update', $item['slug']) }}" method="POST" class="qty-form">
                                    @csrf
                                    @method('PATCH')
                                    @if (!empty($item['variation_id']))
                                        <input type="hidden" name="variation_id" value="{{ $item['variation_id'] }}">
                                    @endif
                                    <input type="number" name="quantity" value="{{ $item['quantity'] }}" min="1">
                                    <button type="submit" class="btn small"><x-icon name="refresh" /> Update</button>
                                </form>
                            </td>
                            <td>${{ number_format($item['price'] * $item['quantity'], 2) }}</td>
                            <td>
                                <form action="{{ route('cart.remove', $item['slug']) }}" method="POST">
                                    @csrf
                                    @method('DELETE')
                                    @if (!empty($item['variation_id']))
                                        <input type="hidden" name="variation_id" value="{{ $item['variation_id'] }}">
                                    @endif
                                    <button type="submit" class="btn small ghost"><x-icon name="trash" /> Remove</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="two-col" style="margin-top:24px;">
            <div class="panel">
                <h3>Have a coupon?</h3>
                @if ($coupon)
                    <p>Applied: <span class="badge">{{ $coupon->code }}</span></p>
                    <form action="{{ route('cart.coupon.remove') }}" method="POST">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn ghost small"><x-icon name="trash" /> Remove coupon</button>
                    </form>
                @else
                    <form action="{{ route('cart.coupon') }}" method="POST" class="actions">
                        @csrf
                        <input type="text" name="code" placeholder="Coupon code" class="field-input"
                            style="padding:9px 12px;border:1px solid var(--border);border-radius:6px;flex:1;">
                        <button type="submit" class="btn"><x-icon name="tag" /> Apply</button>
                    </form>
                    @if ($bestCoupon)
                        <form action="{{ route('cart.coupon.best') }}" method="POST" style="margin-top:10px;">
                            @csrf
                            <button type="submit" class="btn ghost small"><x-icon name="tag" /> Apply best coupon ({{ $bestCoupon->code }})</button>
                        </form>
                    @endif
                @endif
            </div>

            <aside class="summary">
                <h3>Summary</h3>
                <div class="line"><span>Subtotal</span><span>${{ number_format($subtotal, 2) }}</span></div>
                <div class="line"><span>Discount</span><span>-${{ number_format($discount, 2) }}</span></div>
                <div class="line"><span>Shipping</span><span>{{ $shipping > 0 ? '$'.number_format($shipping, 2) : 'Free' }}</span></div>
                <div class="line"><span>Tax</span><span>${{ number_format($tax, 2) }}</span></div>
                <div class="line total"><span>Total</span><span>${{ number_format($total, 2) }}</span></div>

                <a href="{{ route('checkout.index') }}" class="btn primary block" style="margin-top:14px;">Checkout <x-icon name="forward" /></a>

                @guest
                    <p class="muted" style="margin:12px 0 0;font-size:13px;">
                        Checking out as a guest? You can place your order without an account.
                    </p>
                @endguest
            </aside>
        </div>
    @endif
@endsection
