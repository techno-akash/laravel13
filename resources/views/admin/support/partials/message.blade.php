@php
    $fromAdmin = $message->isFromAdmin();
@endphp

<article class="support-message {{ $fromAdmin ? 'support-message--admin' : 'support-message--customer' }}"
    data-message-id="{{ $message->id }}">
    <div class="support-message-meta">
        <strong>{{ $fromAdmin ? ($message->user?->name ?: 'Support team') : $customerName }}</strong>
        <time datetime="{{ $message->created_at?->toIso8601String() }}">
            {{ $message->created_at?->format('M j, g:i a') }}
        </time>
    </div>
    <div class="support-message-bubble">{{ $message->body }}</div>
</article>
