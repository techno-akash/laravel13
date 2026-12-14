<x-mail::message>
# New order received

A new order has been placed on {{ $storeName }}.

<x-mail::table>
| Order summary | |
|:--|--:|
| Order number | #{{ $order->id }} |
| Total | ${{ number_format((float) $order->total, 2) }} |
| Payment method | {{ $order->payment_method === 'cod' ? 'Cash on Delivery' : ucfirst($order->payment_method) }} |
| Payment status | {{ ucfirst($order->payment_status) }} |
| Placed | {{ $order->created_at->format('M j, Y H:i') }} |
</x-mail::table>

<x-mail::panel>
**Customer**

- **Name:** {{ $order->name }}
- **Email:** {{ $order->email }}
- **Phone:** {{ $order->phone }}
- **Address:** {{ $order->address }}
</x-mail::panel>

@include('emails.orders.partials.items', ['order' => $order])

<x-mail::button :url="$adminUrl">
Open in Admin
</x-mail::button>

This is an automated order alert from {{ $storeName }}.

Thanks,<br>
{{ $storeName }}
</x-mail::message>
