@extends('layouts.app')

@section('title', 'Checkout')

@section('content')
    <x-breadcrumbs :items="[
        ['label' => 'Home', 'url' => route('home')],
        ['label' => 'Cart', 'url' => route('cart.index')],
        ['label' => 'Checkout'],
    ]" />

    <div class="page-head">
        <h1>Checkout</h1>
        <a href="{{ route('cart.index') }}" class="btn ghost"><x-icon name="back" /> Back to cart</a>
    </div>

    <div class="two-col">
        <form action="{{ route('checkout.store') }}" method="POST">
            @csrf

            <fieldset>
                <legend>Delivery details</legend>
                @guest
                    <p class="muted" style="margin:0 0 12px;font-size:13px;">
                        Checking out as a guest. <a href="{{ route('login') }}">Log in</a> to use your saved cart and track all orders in one place.
                    </p>
                @endguest
                <div class="form-stack">
                    <div class="field">
                        <label>Name</label>
                        <input type="text" name="name" value="{{ old('name', auth()->user()?->name) }}">
                        @error('name') <small>{{ $message }}</small> @enderror
                    </div>

                    <div class="field-row">
                        <div class="field">
                            <label>Email</label>
                            <input type="email" name="email" value="{{ old('email', auth()->user()?->email) }}">
                            @error('email') <small>{{ $message }}</small> @enderror
                        </div>

                        <div class="field">
                            <label>Phone</label>
                            <input type="text" name="phone" value="{{ old('phone', auth()->user()?->mobile) }}">
                            @error('phone') <small>{{ $message }}</small> @enderror
                        </div>
                    </div>

                    <div class="field">
                        <label>Address</label>
                        <textarea name="address" rows="3">{{ old('address') }}</textarea>
                        @error('address') <small>{{ $message }}</small> @enderror
                    </div>
                </div>
            </fieldset>

            <fieldset>
                <legend>Payment method</legend>
                <div class="radio-row">
                    <label><input type="radio" name="payment_method" value="cod" @checked(old('payment_method', 'cod') === 'cod')> Cash on delivery</label>
                    <label><input type="radio" name="payment_method" value="paypal" @checked(old('payment_method') === 'paypal')> PayPal</label>
                    <label><input type="radio" name="payment_method" value="stripe" @checked(old('payment_method') === 'stripe')> Stripe (card)</label>
                </div>
                @error('payment_method') <small style="color:#a11;">{{ $message }}</small> @enderror

                @unless ($paypalConfigured)
                    <p class="muted" style="margin:10px 0 0;font-size:13px;">
                        PayPal keys not set — PayPal will run in test mode (no real charge).
                    </p>
                @endunless
                @unless ($stripeConfigured)
                    <p class="muted" style="margin:6px 0 0;font-size:13px;">
                        Stripe keys not set — Stripe will run in test mode (no real charge).
                    </p>
                @endunless
            </fieldset>

            @error('cart')
                <div class="flash error">{{ $message }}</div>
            @enderror

            @if (config('app.admin_test_pricing', false) && auth()->user()?->is_admin)
                <fieldset>
                    <legend>Admin test pricing</legend>
                    <div class="field">
                        <label>Custom order total</label>
                        <input type="number" step="0.01" min="0" name="custom_total"
                            value="{{ old('custom_total') }}" placeholder="{{ number_format($total, 2) }}">
                        <small class="muted">Leave blank to use the normal total. Enter 0 for a free test order, or any amount.</small>
                        @error('custom_total') <small>{{ $message }}</small> @enderror
                    </div>
                </fieldset>
            @endif

            <div class="form-actions">
                <button type="submit" class="btn primary"><x-icon name="check" /> Place order</button>
                <a href="{{ route('cart.index') }}" class="btn ghost">Cancel</a>
            </div>
        </form>

        <aside class="summary">
            <h3>Order summary</h3>

            <ul class="checkout-items">
                @foreach ($items as $item)
                    <li>
                        @if (!empty($item['image']))
                            <img class="checkout-item-image" src="{{ asset('storage/'.$item['image']) }}"
                                alt="" width="96" height="96" loading="lazy">
                        @endif
                        <div class="line">
                            <span>
                                {{ $item['name'] }} &times; {{ $item['quantity'] }}
                                @if (!empty($item['variation_label']))
                                    <br><small class="muted">{{ $item['variation_label'] }}</small>
                                @endif
                            </span>
                            <span>${{ number_format($item['price'] * $item['quantity'], 2) }}</span>
                        </div>
                    </li>
                @endforeach
            </ul>

            <div class="checkout-totals">
                <div class="line"><span>Subtotal</span><span>${{ number_format($subtotal, 2) }}</span></div>
                <div class="line"><span>Discount</span><span>-${{ number_format($discount, 2) }}</span></div>
                <div class="line"><span>Shipping</span><span>{{ $shipping > 0 ? '$'.number_format($shipping, 2) : 'Free' }}</span></div>
                <div class="line"><span>Tax</span><span>${{ number_format($tax, 2) }}</span></div>
                <div class="line total"><span>Total</span><span>${{ number_format($total, 2) }}</span></div>
            </div>

            @if (config('app.admin_test_pricing', false) && auth()->user()?->is_admin)
                <p class="muted" style="margin:10px 0 0;font-size:13px;">
                    Admin: a custom total (if entered) will replace the final total.
                </p>
            @endif
        </aside>
    </div>
@endsection
