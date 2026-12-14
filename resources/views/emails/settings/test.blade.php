<x-mail::message>
# Email delivery is working

Hi {{ $recipientName }},

This test email confirms that {{ $storeName }} can send transactional email.

<x-mail::table>
| Test details | |
|:--|--:|
| Sent | {{ $sentAt }} |
| Store | {{ $storeName }} |
</x-mail::table>

No action is needed. You can close this email.

Thanks,<br>
{{ $storeName }}
</x-mail::message>
