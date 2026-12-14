<x-mail::message>
# Payment not completed

Hi {{ $order->name }},

We could not complete the payment for order **#{{ $order->id }}**. Your order will not be prepared until payment is confirmed.

Your cart is still saved, so you can return to checkout and try again.

<x-mail::button :url="route('checkout.index')">
Return to Checkout
</x-mail::button>

<x-mail::table>
| Order summary | |
|:--|--:|
| Order number | #{{ $order->id }} |
| Total | ${{ number_format((float) $order->total, 2) }} |
| Payment method | {{ ucfirst($order->payment_method) }} |
</x-mail::table>

If you believe this is a mistake, contact us at {{ $supportEmail }}.

Thanks,<br>
{{ $storeName }}
</x-mail::message>
