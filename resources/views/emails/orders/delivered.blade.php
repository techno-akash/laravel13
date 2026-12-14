<x-mail::message>
# Your order has arrived

Hi {{ $order->name }},

Order **#{{ $order->id }}** was delivered@if ($order->delivered_at) on {{ $order->delivered_at->format('M j, Y') }}@endif. We hope you love it.

@include('emails.orders.partials.items', ['order' => $order])

If everything looks good, a review helps other shoppers choose with confidence. You can leave one from your order page.

<x-mail::button :url="route('orders.show', $order)">
View Order
</x-mail::button>

If something is not right, reply to this email or contact us at {{ $supportEmail }} and we will help.

Thanks,<br>
{{ $storeName }}
</x-mail::message>
