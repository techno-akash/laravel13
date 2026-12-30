@extends('layouts.admin')

@section('title', 'Order #'.$order->id)

@section('content')
    <div class="page-head">
        <h1>Order #{{ $order->id }}</h1>
        <div class="actions">
            <a href="{{ $supportConversation ? route('admin.support.show', $supportConversation) : route('admin.support.index') }}"
                class="btn ghost">
                <x-icon name="message" /> {{ $supportConversation ? 'Customer chat' : 'Support inbox' }}
            </a>
            <a href="{{ route('admin.orders.index') }}" class="btn ghost"><x-icon name="back" /> Back to Orders</a>
        </div>
    </div>

    <div class="order-grid">
        <div>
            <fieldset>
                <legend>Items</legend>
                <x-admin-results :paginator="$items" label="Order items" empty="No items on this page.">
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
                            @foreach ($items as $item)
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
                </x-admin-results>

                <div class="summary order-totals">
                    <div class="line"><span>Subtotal</span><span>${{ number_format((float) $order->subtotal, 2) }}</span></div>
                    <div class="line"><span>Discount</span><span>-${{ number_format((float) $order->discount, 2) }}</span></div>
                    <div class="line"><span>Shipping</span><span>{{ (float) $order->shipping > 0 ? '$'.number_format((float) $order->shipping, 2) : 'Free' }}</span></div>
                    <div class="line"><span>Tax</span><span>${{ number_format((float) $order->tax, 2) }}</span></div>
                    <div class="line total"><span>Total</span><span>${{ number_format((float) $order->total, 2) }}</span></div>
                </div>
            </fieldset>

            <fieldset>
                <legend>Customer &amp; Delivery</legend>
                <div class="kv"><span>Name</span><span>{{ $order->name }}</span></div>
                <div class="kv"><span>Email</span><span>{{ $order->email }}</span></div>
                <div class="kv"><span>Phone</span><span>{{ $order->phone }}</span></div>
                <div class="kv"><span>Address</span><span>{{ $order->address }}</span></div>
                <div class="kv"><span>Placed</span><span>{{ $order->created_at->format('M d, Y H:i') }}</span></div>
            </fieldset>
        </div>

        <aside>
            <fieldset>
                <legend>Fulfillment</legend>
                <form action="{{ route('admin.orders.update', $order) }}" method="POST">
                    @csrf
                    @method('PATCH')
                    <div class="form-stack">
                        <div class="field">
                            <label>Status</label>
                            <select name="status">
                                @foreach (\App\Models\Order::STATUSES as $status)
                                    <option value="{{ $status }}" @selected(old('status', $order->status) === $status)>
                                        {{ ucfirst($status) }}
                                    </option>
                                @endforeach
                            </select>
                            @error('status') <small>{{ $message }}</small> @enderror
                        </div>

                        <div class="field">
                            <label>Carrier</label>
                            <input type="text" name="carrier" value="{{ old('carrier', $order->carrier) }}"
                                placeholder="e.g. DHL, FedEx, Blue Dart">
                            @error('carrier') <small>{{ $message }}</small> @enderror
                        </div>

                        <div class="field">
                            <label>Tracking number</label>
                            <input type="text" name="tracking_number"
                                value="{{ old('tracking_number', $order->tracking_number) }}">
                            @error('tracking_number') <small>{{ $message }}</small> @enderror
                        </div>

                        <button type="submit" class="btn primary"><x-icon name="check" /> Save Fulfillment</button>
                    </div>
                </form>
            </fieldset>

            <fieldset>
                <legend>Payment</legend>
                <div class="kv"><span>Method</span><span>{{ ucfirst($order->payment_method) }}</span></div>
                <div class="kv"><span>Status</span><span>{{ ucfirst($order->payment_status) }}</span></div>
                @if ($order->paypal_order_id)
                    <div class="kv"><span>PayPal ID</span><span>{{ $order->paypal_order_id }}</span></div>
                @endif
                @if ($order->refunded_at)
                    <div class="kv"><span>Refunded</span><span>{{ $order->refunded_at->format('M d, Y H:i') }}</span></div>
                @endif
                @if ($order->canBeRefunded())
                    <form action="{{ route('admin.orders.refund', $order) }}" method="POST" style="margin-top:12px;">
                        @csrf
                        <button type="submit" class="btn small ghost"><x-icon name="trash" /> Refund order</button>
                    </form>
                @endif
            </fieldset>
        </aside>
    </div>
@endsection
