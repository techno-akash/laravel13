@php
    $supportState = $supportState ?? app(\App\Services\SupportService::class)->bootstrap(request());
    $supportInline = $supportInline ?? false;
    $supportUnread = (int) ($supportState['unread'] ?? 0);
    $supportActive = $supportState['active'] ?? null;
    $supportOrders = $supportState['orders'] ?? [];
    $supportTopics = \App\Models\SupportConversation::TOPICS;
    $supportTopicIcons = [
        'order' => 'receipt',
        'return' => 'refresh',
        'product' => 'package',
        'payment' => 'tag',
        'other' => 'message',
    ];
    $supportTopicHints = [
        'order' => 'Delivery, tracking or order status',
        'return' => 'Return, exchange or refund',
        'product' => 'Sizing, stock or product details',
        'payment' => 'Paid, pending or failed payment',
        'other' => 'Anything else',
    ];
    $supportSelectedTopic = old('topic', 'order');
    if (! array_key_exists($supportSelectedTopic, $supportTopics)) {
        $supportSelectedTopic = 'order';
    }
    $supportSelectedOrder = (string) old('order_id', '');
@endphp

<div @class(['support-widget', 'support-widget--page' => $supportInline]) data-support-widget
    data-create-url="{{ route('support.conversations.store') }}"
    data-unread-url="{{ route('support.unread') }}"
    data-conversation-base="{{ url('/support/conversations') }}"
    data-inline="{{ $supportInline ? '1' : '0' }}">
    <script type="application/json" data-support-bootstrap>{!! json_encode($supportState, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>

    @unless ($supportInline)
        <button type="button" class="support-launcher" data-support-launcher aria-expanded="false"
            aria-controls="support-panel">
            <span class="support-launcher-icon"><x-icon name="message" /></span>
            <span class="support-launcher-text">Need help?</span>
            <span class="support-unread" data-support-unread @if ($supportUnread === 0) hidden @endif>
                {{ $supportUnread > 99 ? '99+' : $supportUnread }}
            </span>
        </button>
    @endunless

    <section class="support-panel" id="support-panel" data-support-panel @unless ($supportInline) hidden @endunless
        aria-label="Customer support chat">
        <header class="support-panel-head">
            <div class="support-panel-identity">
                <span class="support-avatar"><x-icon name="message" /></span>
                <div>
                    <strong>Support</strong>
                    <small data-support-headline>We usually reply in a few minutes</small>
                </div>
            </div>
            <div class="support-head-actions">
                <button type="button" class="support-icon-btn" data-support-new title="Start a new conversation"
                    aria-label="Start a new conversation"><x-icon name="plus" /></button>
                @unless ($supportInline)
                    <button type="button" class="support-icon-btn" data-support-close title="Close chat"
                        aria-label="Close chat"><x-icon name="close" /></button>
                @endunless
            </div>
        </header>

        <div class="support-history" data-support-history hidden></div>

        <div class="support-panel-body" data-support-body>
            <div class="support-prechat" data-support-prechat @if ($supportActive) hidden @endif>
                <div class="support-prechat-intro">
                    <span class="support-intro-badge">Customer care</span>
                    <h2>How can we help?</h2>
                    <p>Choose a topic first so we can route you to the right help. If it is about an order, attach the
                        order so we have the full context.</p>
                </div>

                <form data-support-prechat-form class="support-form" novalidate>
                    <fieldset class="support-topic-group">
                        <legend>What is this about?</legend>
                        <input type="hidden" name="topic" value="{{ $supportSelectedTopic }}" data-support-topic-input>
                        <div class="support-topic-grid" role="group" aria-label="What is this about?">
                            @foreach ($supportTopics as $topicKey => $topicLabel)
                                <button type="button"
                                    @class(['support-topic-option', 'is-selected' => $supportSelectedTopic === $topicKey])
                                    data-support-topic-option data-topic="{{ $topicKey }}"
                                    aria-pressed="{{ $supportSelectedTopic === $topicKey ? 'true' : 'false' }}">
                                    <span class="support-topic-card">
                                        <span class="support-topic-icon"><x-icon name="{{ $supportTopicIcons[$topicKey] ?? 'message' }}" /></span>
                                        <span>
                                            <strong>{{ $topicLabel }}</strong>
                                            <small>{{ $supportTopicHints[$topicKey] ?? '' }}</small>
                                        </span>
                                    </span>
                                </button>
                            @endforeach
                        </div>
                        <small class="support-field-error" data-error="topic"></small>
                    </fieldset>

                    <div class="support-field" data-support-order-field @if ($supportOrders === []) hidden @endif>
                        <label for="support-order">Related order <span>optional</span></label>
                        <select id="support-order" name="order_id" data-support-order-select>
                            <option value="">Not about a specific order</option>
                            @foreach ($supportOrders as $order)
                                <option value="{{ $order['id'] }}" @selected($supportSelectedOrder === (string) $order['id'])>
                                    {{ $order['label'] }}
                                </option>
                            @endforeach
                        </select>
                        <small class="support-field-error" data-error="order_id"></small>
                    </div>

                    <div class="support-guest-fields" data-support-guest-fields @if (auth()->check()) hidden @endif>
                        <div class="support-field">
                            <label for="support-guest-name">Your name</label>
                            <input id="support-guest-name" type="text" name="guest_name"
                                value="{{ auth()->check() ? '' : old('guest_name') }}" maxlength="120" autocomplete="name">
                            <small class="support-field-error" data-error="guest_name"></small>
                        </div>
                        <div class="support-field">
                            <label for="support-guest-email">Email</label>
                            <input id="support-guest-email" type="email" name="guest_email"
                                value="{{ auth()->check() ? '' : old('guest_email') }}" maxlength="190" autocomplete="email">
                            <small class="support-field-error" data-error="guest_email"></small>
                        </div>
                    </div>

                    <div class="support-field">
                        <label for="support-message">Message <span>optional</span></label>
                        <textarea id="support-message" name="message" rows="3" maxlength="2000"
                            placeholder="Briefly describe the issue..." data-support-first-message></textarea>
                        <small class="support-field-error" data-error="message"></small>
                    </div>

                    <p class="support-form-error" data-support-form-error hidden></p>
                    <button type="submit" class="btn primary support-submit" data-support-start>
                        <x-icon name="message" /> Start conversation
                    </button>
                    <p class="support-privacy">We only use this chat to help with your request.</p>
                </form>
            </div>

            <div class="support-thread" data-support-thread @unless ($supportActive) hidden @endunless>
                <div class="support-thread-meta" data-support-thread-meta>
                    <div>
                        <strong data-support-topic-label>{{ $supportActive['topic_label'] ?? '' }}</strong>
                        <span data-support-order-label>{{ $supportActive['order_label'] ?? '' }}</span>
                    </div>
                    <span class="badge support-status-badge {{ ($supportActive['is_closed'] ?? false) ? 'is-closed' : 'is-open' }}"
                        data-support-status-label>{{ $supportActive['status_label'] ?? '' }}</span>
                </div>
                <div class="support-messages" data-support-messages role="log" aria-live="polite">
                    @foreach ($supportActive['messages'] ?? [] as $message)
                        <article class="support-message {{ $message['sender'] === 'admin' ? 'support-message--admin' : 'support-message--customer' }}"
                            data-message-id="{{ $message['id'] }}">
                            <div class="support-message-meta">
                                <strong>{{ $message['sender_name'] }}</strong>
                                <time datetime="{{ $message['created_at'] }}">{{ $message['created_label'] }}</time>
                            </div>
                            <div class="support-message-bubble">{{ $message['body'] }}</div>
                        </article>
                    @endforeach
                </div>
                <p class="support-closed-note" data-support-closed-note @if (! ($supportActive['is_closed'] ?? false)) hidden @endif>
                    This conversation is closed. Start a new conversation if you still need help.
                </p>
                <form class="support-reply" data-support-reply-form
                    @if (! $supportActive || ($supportActive['is_closed'] ?? false)) hidden @endif>
                    <label class="sr-only" for="support-reply-body">Reply</label>
                    <textarea id="support-reply-body" data-support-reply-body rows="2" maxlength="2000"
                        placeholder="Write a message..." required></textarea>
                    <button type="submit" class="btn primary support-send" data-support-send>
                        <x-icon name="forward" /><span>Send</span>
                    </button>
                    <p class="support-form-error" data-support-reply-error hidden></p>
                </form>
            </div>
        </div>
    </section>
</div>
