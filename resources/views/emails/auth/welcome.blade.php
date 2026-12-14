<x-mail::message>
# Welcome to {{ $storeName }}, {{ $user->name }}

Your account is ready. You can now shop, follow your orders, and share reviews on the products you love.

<x-mail::button :url="$storeUrl">
Start Shopping
</x-mail::button>

When you place an order, we will email your confirmation and keep you updated as it ships and arrives.

If you have any questions, reply to this email or contact us at {{ $supportEmail }}.

Thanks,<br>
{{ $storeName }}
</x-mail::message>
