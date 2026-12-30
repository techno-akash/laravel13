@extends('layouts.admin')

@section('title', 'Support · '.$conversation->displayName())

@section('content')
    <div class="page-head">
        <div>
            <h1>Support conversation</h1>
            <p class="muted support-page-sub">Reply to {{ $conversation->displayName() }}. New replies appear live for the customer.</p>
        </div>
        <a href="{{ route('admin.support.index') }}" class="btn ghost"><x-icon name="back" /> Back to inbox</a>
    </div>

    <div class="support-admin-layout" data-admin-support-conversation
        data-messages-url="{{ route('admin.support.messages', $conversation) }}"
        data-send-url="{{ route('admin.support.messages.store', $conversation) }}"
        data-status-url="{{ route('admin.support.status.update', $conversation) }}"
        data-conversation-id="{{ $conversation->id }}"
        data-is-closed="{{ $conversation->isClosed() ? '1' : '0' }}">
        <aside class="support-admin-sidebar">
            <div class="support-admin-sidebar-head">
                <strong>Conversations</strong>
                <a href="{{ route('admin.support.index') }}">View all</a>
            </div>
            <div class="support-admin-mini-list" data-admin-support-list
                data-list-url="{{ route('admin.support.list', ['status' => 'all', 'compact' => 1, 'active' => $conversation->id]) }}">
                @include('admin.support.partials.list', [
                    'conversations' => $conversations,
                    'compact' => true,
                    'activeId' => $conversation->id,
                ])
            </div>
        </aside>

        <section class="support-admin-thread">
            <header class="support-thread-head">
                <div class="support-thread-customer">
                    <span class="support-avatar support-avatar--admin">{{ mb_strtoupper(mb_substr($conversation->displayName(), 0, 1)) }}</span>
                    <div>
                        <h2>{{ $conversation->displayName() }}</h2>
                        <p class="muted">
                            {{ $conversation->displayEmail() ?: 'No email address' }}
                            @if ($conversation->order)
                                · <a href="{{ route('admin.orders.show', $conversation->order) }}">Order #{{ $conversation->order->id }}</a>
                            @endif
                        </p>
                    </div>
                </div>
                <div class="support-thread-badges">
                    <span class="badge">{{ $conversation->topicLabel() }}</span>
                    <span class="badge support-status-badge {{ $conversation->isClosed() ? 'is-closed' : 'is-open' }}"
                        data-admin-support-status>{{ $conversation->statusLabel() }}</span>
                </div>
            </header>

            <div class="support-admin-messages" data-admin-support-messages role="log" aria-live="polite">
                @foreach ($messages as $message)
                    @include('admin.support.partials.message', [
                        'message' => $message,
                        'customerName' => $conversation->displayName(),
                    ])
                @endforeach
            </div>

            <form class="support-admin-reply" data-admin-support-reply-form>
                <label class="sr-only" for="admin-support-reply-body">Reply</label>
                <textarea id="admin-support-reply-body" rows="3" maxlength="2000" placeholder="Type your reply..."
                    data-admin-support-reply-body @if ($conversation->isClosed()) disabled @endif></textarea>
                <div class="support-admin-reply-actions">
                    <span class="muted support-reply-hint">Enter to send · Shift+Enter for a new line</span>
                    <button type="submit" class="btn primary" data-admin-support-send
                        @if ($conversation->isClosed()) disabled @endif>
                        <x-icon name="forward" /> Send reply
                    </button>
                </div>
                <p class="support-form-error" data-admin-support-error hidden></p>
            </form>

            <div class="support-admin-status-actions">
                <form method="POST" action="{{ route('admin.support.status.update', $conversation) }}"
                    data-admin-support-status-form>
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="status" value="{{ $conversation->isClosed() ? 'open' : 'closed' }}"
                        data-admin-support-status-input>
                    <button type="submit" class="btn ghost" data-admin-support-status-button>
                        <span data-admin-support-status-icon="open" @if ($conversation->isClosed()) hidden @endif>
                            <x-icon name="check" />
                        </span>
                        <span data-admin-support-status-icon="closed" @unless ($conversation->isClosed()) hidden @endunless>
                            <x-icon name="refresh" />
                        </span>
                        <span data-admin-support-status-button-label>
                            {{ $conversation->isClosed() ? 'Reopen conversation' : 'Mark resolved' }}
                        </span>
                    </button>
                </form>
                <p class="support-form-error" data-admin-support-status-error hidden></p>
            </div>
        </section>
    </div>
@endsection
