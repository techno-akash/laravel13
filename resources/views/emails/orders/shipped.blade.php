<x-mail::message>
# Your order is on the way

Hi {{ $order->name }},

Good news — order **#{{ $order->id }}** has shipped.

<x-mail::table>
| Shipping update | |
|:--|--:|
@if (filled($order->carrier))
| Carrier | {{ $order->carrier }} |
@endif
@if (filled($order->tracking_number))
| Tracking number | {{ $order->tracking_number }} |
@endif
@if ($order->shipped_at)
| Shipped | {{ $order->shipped_at->format('M j, Y') }} |
@endif
</x-mail::table>

You can follow your order and see its latest status from your account.

<x-mail::button :url="route('orders.show', $order)">
View Order & Tracking
</x-mail::button>

If you have any questions, reply to this email or contact us at {{ $supportEmail }}.

Thanks,<br>
{{ $storeName }}
</x-mail::message>
