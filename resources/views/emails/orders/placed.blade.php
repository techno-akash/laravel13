<x-mail::message>
# We've received your order

Hi {{ $order->name }},

Thank you for shopping with {{ $storeName }}. Your order **#{{ $order->id }}** is confirmed, and we will let you know as soon as it moves.

@include('emails.orders.partials.items', ['order' => $order])

<x-mail::table>
| Order summary | |
|:--|--:|
| Order number | #{{ $order->id }} |
| Placed | {{ $order->created_at->format('M j, Y') }} |
| Payment method | {{ $order->payment_method === 'cod' ? 'Cash on Delivery' : ucfirst($order->payment_method) }} |
| Payment status | {{ ucfirst($order->payment_status) }} |
</x-mail::table>

@if ($order->payment_method === 'cod')
You will pay **${{ number_format((float) $order->total, 2) }}** when your order is delivered.
@elseif ($order->payment_status !== 'paid')
PayPal is still confirming your payment. If you have already paid, no further action is needed.
@endif

<x-mail::button :url="route('orders.show', $order)">
View Order
</x-mail::button>

If you have any questions, reply to this email or contact us at {{ $supportEmail }}.

Thanks,<br>
{{ $storeName }}
</x-mail::message>
