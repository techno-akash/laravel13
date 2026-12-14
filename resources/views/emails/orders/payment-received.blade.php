<x-mail::message>
# Payment received

Hi {{ $order->name }},

We have received your payment of **${{ number_format((float) $order->total, 2) }}** for order **#{{ $order->id }}**. Your order is now being prepared.

@include('emails.orders.partials.items', ['order' => $order])

<x-mail::table>
| Payment details | |
|:--|--:|
| Order number | #{{ $order->id }} |
| Amount paid | ${{ number_format((float) $order->total, 2) }} |
| Payment method | {{ ucfirst($order->payment_method) }} |
| Status | Paid |
</x-mail::table>

<x-mail::button :url="route('orders.show', $order)">
View Order
</x-mail::button>

If you have any questions, reply to this email or contact us at {{ $supportEmail }}.

Thanks,<br>
{{ $storeName }}
</x-mail::message>
