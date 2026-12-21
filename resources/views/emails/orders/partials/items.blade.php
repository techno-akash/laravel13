<x-mail::table>
| Product | Qty | Total |
|:--|:--:|--:|
@foreach ($order->items as $item)
| {{ $item->product_name }}@if (filled($item->variation_label)) — {{ $item->variation_label }}@endif | {{ $item->quantity }} | ${{ number_format((float) $item->subtotal, 2) }} |
@endforeach
</x-mail::table>

**Subtotal:** ${{ number_format((float) $order->subtotal, 2) }}  
@if ((float) $order->discount > 0)
**Discount:** -${{ number_format((float) $order->discount, 2) }}  
@endif
@if ((float) $order->shipping > 0)
**Shipping:** ${{ number_format((float) $order->shipping, 2) }}  
@endif
@if ((float) $order->tax > 0)
**Tax:** ${{ number_format((float) $order->tax, 2) }}  
@endif
**Total:** ${{ number_format((float) $order->total, 2) }}
