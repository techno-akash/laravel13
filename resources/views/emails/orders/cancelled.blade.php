<x-mail::message>
# Order cancelled

Hi {{ $order->name }},

Your order **#{{ $order->id }}** has been cancelled.

@if ($order->payment_status === 'paid')
If you have already paid, contact us at {{ $supportEmail }} so we can arrange your refund.
@else
No payment was taken for this order.
@endif

@include('emails.orders.partials.items', ['order' => $order])

If you would like to order again, you can return to the store any time.

<x-mail::button :url="$storeUrl">
Browse the Store
</x-mail::button>

If you have any questions, reply to this email or contact us at {{ $supportEmail }}.

Thanks,<br>
{{ $storeName }}
</x-mail::message>
