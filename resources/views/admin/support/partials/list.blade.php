@php
    $compact = $compact ?? false;
    $activeId = $activeId ?? null;
@endphp

@if ($conversations->isEmpty())
    <div class="support-empty-state">
        <span class="support-empty-icon"><x-icon name="message" /></span>
        <h2>No conversations yet</h2>
        <p class="muted">When a customer starts a chat, it will appear here in real time.</p>
    </div>
@else
    <div @class(['support-conversation-list', 'support-conversation-list--compact' => $compact])>
        @foreach ($conversations as $conversation)
            <a href="{{ route('admin.support.show', $conversation) }}"
                @class(['support-conversation-item', 'is-active' => $activeId === $conversation->id])
                @if ($activeId === $conversation->id) aria-current="page" @endif>
                <span class="support-conversation-avatar">{{ mb_strtoupper(mb_substr($conversation->displayName(), 0, 1)) }}</span>
                <span class="support-conversation-copy">
                    <span class="support-conversation-top">
                        <strong>{{ $conversation->displayName() }}</strong>
                        <time datetime="{{ $conversation->last_message_at?->toIso8601String() }}">
                            {{ $conversation->last_message_at?->diffForHumans(short: true) }}
                        </time>
                    </span>
                    <span class="support-conversation-sub">
                        {{ $conversation->topicLabel() }}
                        @if ($conversation->order_id)
                            · Order #{{ $conversation->order_id }}
                        @endif
                        @if ($conversation->isClosed())
                            · Closed
                        @endif
                    </span>
                    <span class="support-conversation-preview">{{ $conversation->preview() }}</span>
                </span>
                @if (($conversation->unread_count ?? 0) > 0)
                    <span class="support-conversation-unread" aria-label="{{ $conversation->unread_count }} unread">
                        {{ $conversation->unread_count > 99 ? '99+' : $conversation->unread_count }}
                    </span>
                @endif
            </a>
        @endforeach
    </div>

    @unless ($compact)
        <div class="support-admin-pagination">
            {{ $conversations->onEachSide(1)->links('partials.admin-pagination') }}
        </div>
    @endunless
@endif
