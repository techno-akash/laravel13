<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice #{{ $order->id }} · {{ config('app.store_name') }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; padding: 32px; font-family: system-ui, -apple-system, "Segoe UI", sans-serif; color: #1f2937; background: #f8fafc; }
        .invoice { max-width: 820px; margin: 0 auto; background: #fff; padding: 40px; border: 1px solid #e5e7eb; border-radius: 12px; }
        .invoice-head { display: flex; justify-content: space-between; gap: 24px; align-items: flex-start; margin-bottom: 28px; }
        .brand { font-size: 22px; font-weight: 700; margin: 0; }
        .muted { color: #6b7280; font-size: 13px; }
        h1 { font-size: 24px; margin: 0 0 4px; }
        .meta { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin-bottom: 28px; }
        .meta h2 { font-size: 13px; text-transform: uppercase; letter-spacing: .06em; color: #6b7280; margin: 0 0 6px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 24px; }
        th, td { text-align: left; padding: 10px 8px; border-bottom: 1px solid #e5e7eb; font-size: 14px; }
        th { font-size: 12px; text-transform: uppercase; letter-spacing: .05em; color: #6b7280; }
        .num { text-align: right; white-space: nowrap; }
        .totals { margin-left: auto; max-width: 300px; }
        .totals .line { display: flex; justify-content: space-between; padding: 6px 0; font-size: 14px; }
        .totals .total { border-top: 2px solid #1f2937; margin-top: 6px; padding-top: 10px; font-weight: 700; font-size: 16px; }
        .actions { max-width: 820px; margin: 0 auto 16px; display: flex; justify-content: space-between; gap: 12px; }
        .btn { display: inline-block; padding: 9px 16px; border-radius: 8px; border: 1px solid #d1d5db; background: #fff; color: #1f2937; text-decoration: none; font-size: 14px; cursor: pointer; }
        .btn.primary { background: #111827; border-color: #111827; color: #fff; }
        @media print {
            body { background: #fff; padding: 0; }
            .invoice { border: 0; border-radius: 0; padding: 0; max-width: none; }
            .actions { display: none; }
        }
    </style>
</head>
<body>
    <div class="actions">
        <a class="btn" href="{{ route('orders.show', $order) }}">&larr; Back to order</a>
        <button class="btn primary" type="button" onclick="window.print()">Print invoice</button>
    </div>

    <main class="invoice">
        <div class="invoice-head">
            <div>
                <p class="brand">{{ config('app.store_name') }}</p>
                <p class="muted">Thank you for shopping with us.</p>
            </div>
            <div style="text-align:right;">
                <h1>Invoice</h1>
                <p class="muted" style="margin:0;">Order #{{ $order->id }}</p>
                <p class="muted" style="margin:4px 0 0;">{{ $order->created_at->format('M d, Y H:i') }}</p>
            </div>
        </div>

        <div class="meta">
            <div>
                <h2>Billed to</h2>
                <div>{{ $order->name }}</div>
                <div class="muted">{{ $order->email }}</div>
                <div class="muted">{{ $order->phone }}</div>
                <div class="muted">{{ $order->address }}</div>
            </div>
            <div>
                <h2>Payment &amp; status</h2>
                <div>Payment: {{ $order->payment_method === 'cod' ? 'Cash on delivery' : ucfirst($order->payment_method) }}</div>
                <div class="muted">Payment status: {{ ucfirst($order->payment_status) }}</div>
                <div class="muted">Order status: {{ $order->statusLabel() }}</div>
                @if ($order->coupon_code)
                    <div class="muted">Coupon: {{ $order->coupon_code }}</div>
                @endif
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Item</th>
                    <th class="num">Qty</th>
                    <th class="num">Price</th>
                    <th class="num">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($order->items as $item)
                    <tr>
                        <td>
                            {{ $item->product_name }}
                            @if ($item->variation_label)
                                <div class="muted">{{ $item->variation_label }}</div>
                            @endif
                        </td>
                        <td class="num">{{ $item->quantity }}</td>
                        <td class="num">${{ number_format((float) $item->price, 2) }}</td>
                        <td class="num">${{ number_format((float) $item->subtotal, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="totals">
            <div class="line"><span>Subtotal</span><span>${{ number_format((float) $order->subtotal, 2) }}</span></div>
            <div class="line"><span>Discount</span><span>-${{ number_format((float) $order->discount, 2) }}</span></div>
            <div class="line"><span>Shipping</span><span>{{ (float) $order->shipping > 0 ? '$'.number_format((float) $order->shipping, 2) : 'Free' }}</span></div>
            <div class="line"><span>Tax</span><span>${{ number_format((float) $order->tax, 2) }}</span></div>
            <div class="line total"><span>Total</span><span>${{ number_format((float) $order->total, 2) }}</span></div>
        </div>
    </main>
</body>
</html>
