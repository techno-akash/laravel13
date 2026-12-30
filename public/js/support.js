(() => {
    'use strict';

    const widget = document.querySelector('[data-support-widget]');
    if (!widget) {
        return;
    }

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
    const inline = widget.dataset.inline === '1';
    const createUrl = widget.dataset.createUrl;
    const unreadUrl = widget.dataset.unreadUrl;
    const conversationBase = (widget.dataset.conversationBase || '').replace(/\/$/, '');

    const state = {
        conversations: [],
        active_id: null,
        active: null,
        orders: [],
        unread: 0,
    };

    try {
        const bootstrap = JSON.parse(widget.querySelector('[data-support-bootstrap]')?.textContent || '{}');
        Object.assign(state, bootstrap);
    } catch {
        // Keep the safe defaults if the bootstrap payload is malformed.
    }

    if (!Array.isArray(state.conversations)) {
        state.conversations = [];
    }

    if (!Array.isArray(state.orders)) {
        state.orders = [];
    }

    const launcher = widget.querySelector('[data-support-launcher]');
    const panel = widget.querySelector('[data-support-panel]');
    const unreadBadge = widget.querySelector('[data-support-unread]');
    const historyEl = widget.querySelector('[data-support-history]');
    const prechat = widget.querySelector('[data-support-prechat]');
    const thread = widget.querySelector('[data-support-thread]');
    const prechatForm = widget.querySelector('[data-support-prechat-form]');
    const topicInput = widget.querySelector('[data-support-topic-input]');
    const topicButtons = prechatForm ? Array.from(prechatForm.querySelectorAll('[data-support-topic-option]')) : [];
    const formError = widget.querySelector('[data-support-form-error]');
    const startButton = widget.querySelector('[data-support-start]');
    const orderField = widget.querySelector('[data-support-order-field]');
    const orderSelect = widget.querySelector('[data-support-order-select]');
    const guestFields = widget.querySelector('[data-support-guest-fields]');
    const guestName = widget.querySelector('input[name="guest_name"]');
    const guestEmail = widget.querySelector('input[name="guest_email"]');
    const firstMessage = widget.querySelector('[data-support-first-message]');
    const topicLabel = widget.querySelector('[data-support-topic-label]');
    const orderLabel = widget.querySelector('[data-support-order-label]');
    const statusLabel = widget.querySelector('[data-support-status-label]');
    const headline = widget.querySelector('[data-support-headline]');
    const messagesEl = widget.querySelector('[data-support-messages]');
    const closedNote = widget.querySelector('[data-support-closed-note]');
    const replyForm = widget.querySelector('[data-support-reply-form]');
    const replyBody = widget.querySelector('[data-support-reply-body]');
    const replyError = widget.querySelector('[data-support-reply-error]');
    const sendButton = widget.querySelector('[data-support-send]');
    const newButton = widget.querySelector('[data-support-new]');
    const closeButton = widget.querySelector('[data-support-close]');

    let lastMessageId = 0;
    let activePollTimer = null;
    let unreadPollTimer = null;
    let activePollInFlight = false;
    let sendingPrechat = false;
    let sendingReply = false;

    const numberValue = value => Number(value) || 0;
    const countLabel = value => (value > 99 ? '99+' : String(value));

    async function fetchJson(url, options = {}) {
        const method = (options.method || 'GET').toUpperCase();
        const headers = {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            ...(options.headers || {}),
        };

        if (options.body) {
            headers['Content-Type'] = 'application/json';
        }

        if (method !== 'GET' && method !== 'HEAD' && csrfToken) {
            headers['X-CSRF-TOKEN'] = csrfToken;
        }

        const response = await fetch(url, {
            credentials: 'same-origin',
            ...options,
            method,
            headers,
        });

        let data = null;
        try {
            data = await response.json();
        } catch {
            data = null;
        }

        if (!response.ok) {
            const error = new Error(data?.message || 'Request failed.');
            error.status = response.status;
            error.data = data;
            throw error;
        }

        return data;
    }

    function errorMessage(error) {
        if (error?.status === 419 || error?.status === 401) {
            return 'Your session expired. Please refresh the page and try again.';
        }

        if (error?.status === 429) {
            return 'You are sending messages too quickly. Please wait a moment and try again.';
        }

        const errors = error?.data?.errors;

        if (errors && typeof errors === 'object') {
            const first = Object.values(errors)[0];
            if (Array.isArray(first) && first.length > 0) {
                return String(first[0]);
            }
            if (typeof first === 'string') {
                return first;
            }
        }

        return error?.data?.message || 'Something went wrong. Please try again.';
    }

    function isPanelOpen() {
        return inline || (panel && !panel.hidden);
    }

    function maxMessageId(messages) {
        return (messages || []).reduce((highest, message) => Math.max(highest, numberValue(message.id)), 0);
    }

    function setUnread(count) {
        const unread = Math.max(0, numberValue(count));
        state.unread = unread;

        if (!unreadBadge) {
            return;
        }

        unreadBadge.textContent = countLabel(unread);
        unreadBadge.hidden = unread === 0;
    }

    function updateConversation(summary) {
        if (!summary || !summary.id) {
            return;
        }

        const id = numberValue(summary.id);
        const index = state.conversations.findIndex(conversation => numberValue(conversation.id) === id);
        const next = {
            ...(index >= 0 ? state.conversations[index] : {}),
            ...summary,
        };

        delete next.messages;
        delete next.can_reply;

        if (index >= 0) {
            state.conversations[index] = next;
        } else {
            state.conversations.unshift(next);
        }

        state.conversations.sort((a, b) => {
            const aTime = a.last_message_at ? Date.parse(a.last_message_at) : 0;
            const bTime = b.last_message_at ? Date.parse(b.last_message_at) : 0;
            return bTime - aTime;
        });
    }

    function renderHistory() {
        if (!historyEl) {
            return;
        }

        const prechatVisible = prechat && !prechat.hidden;
        const show = state.conversations.length > 0
            && (state.conversations.length > 1 || prechatVisible);

        historyEl.hidden = !show;
        historyEl.replaceChildren();

        if (!show) {
            return;
        }

        state.conversations.forEach(conversation => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'support-history-item';
            button.title = conversation.preview || '';
            button.dataset.conversationId = String(conversation.id);

            const active = numberValue(state.active_id) === numberValue(conversation.id);
            if (active) {
                button.classList.add('is-active');
                button.setAttribute('aria-current', 'true');
            }

            const label = document.createElement('span');
            label.className = 'support-history-label';

            let text = conversation.topic_label || 'Conversation';
            if (conversation.order_id) {
                text += ` · Order #${conversation.order_id}`;
            }
            if (conversation.is_closed) {
                text += ' · Closed';
            }
            label.textContent = text;
            button.append(label);

            if (numberValue(conversation.unread) > 0) {
                const badge = document.createElement('span');
                badge.className = 'support-history-unread';
                badge.textContent = countLabel(numberValue(conversation.unread));
                button.append(badge);
            }

            button.addEventListener('click', () => loadConversation(conversation.id));
            historyEl.append(button);
        });
    }

    function createMessageNode(message) {
        const article = document.createElement('article');
        article.className = `support-message ${message.sender === 'admin' ? 'support-message--admin' : 'support-message--customer'}`;
        article.dataset.messageId = String(message.id);

        const meta = document.createElement('div');
        meta.className = 'support-message-meta';

        const author = document.createElement('strong');
        author.textContent = message.sender_name || (message.sender === 'admin' ? 'Support team' : 'You');

        const time = document.createElement('time');
        if (message.created_at) {
            time.dateTime = message.created_at;
        }
        time.textContent = message.created_label || '';

        meta.append(author, time);

        const bubble = document.createElement('div');
        bubble.className = 'support-message-bubble';
        bubble.textContent = message.body || '';

        article.append(meta, bubble);

        return article;
    }

    function scrollToBottom() {
        if (messagesEl) {
            messagesEl.scrollTop = messagesEl.scrollHeight;
        }
    }

    function appendMessages(messages, forceScroll = false) {
        if (!messagesEl || !Array.isArray(messages) || messages.length === 0) {
            return 0;
        }

        const rendered = new Set(
            Array.from(messagesEl.querySelectorAll('[data-message-id]'))
                .map(node => numberValue(node.dataset.messageId)),
        );
        let appended = 0;

        messages.forEach(message => {
            const id = numberValue(message.id);
            lastMessageId = Math.max(lastMessageId, id);

            if (id > 0 && rendered.has(id)) {
                return;
            }

            messagesEl.append(createMessageNode(message));
            if (id > 0) {
                rendered.add(id);
            }
            appended += 1;
        });

        if (appended > 0 && forceScroll) {
            requestAnimationFrame(scrollToBottom);
        } else if (appended > 0) {
            const nearBottom = messagesEl.scrollHeight - messagesEl.scrollTop - messagesEl.clientHeight < 160;
            if (nearBottom) {
                requestAnimationFrame(scrollToBottom);
            }
        }

        return appended;
    }

    function renderMessages(messages) {
        if (!messagesEl) {
            return;
        }

        messagesEl.replaceChildren();
        lastMessageId = 0;
        appendMessages(messages, false);
        requestAnimationFrame(scrollToBottom);
    }

    function renderThreadMeta() {
        const active = state.active;

        if (!active) {
            return;
        }

        if (topicLabel) {
            topicLabel.textContent = active.topic_label || '';
        }

        if (orderLabel) {
            orderLabel.textContent = active.order_label || '';
            orderLabel.hidden = !active.order_label;
        }

        const isClosed = Boolean(active.is_closed);

        if (statusLabel) {
            statusLabel.textContent = active.status_label || (isClosed ? 'Closed' : 'Open');
            statusLabel.classList.toggle('is-closed', isClosed);
            statusLabel.classList.toggle('is-open', !isClosed);
        }

        if (headline) {
            headline.textContent = isClosed
                ? 'This conversation is closed'
                : (active.topic_label ? `${active.topic_label} · We usually reply quickly` : 'We usually reply in a few minutes');
        }

        if (replyForm) {
            replyForm.hidden = isClosed;
        }

        if (closedNote) {
            closedNote.hidden = !isClosed;
        }

        if (replyBody) {
            replyBody.disabled = isClosed;
        }

        if (sendButton) {
            sendButton.disabled = isClosed;
        }
    }

    function renderActive(scrollToEnd = true) {
        if (!state.active) {
            showPrechat();
            return;
        }

        if (prechat) {
            prechat.hidden = true;
        }

        if (thread) {
            thread.hidden = false;
        }

        renderThreadMeta();
        renderMessages(state.active.messages || []);
        renderHistory();

        if (scrollToEnd) {
            requestAnimationFrame(scrollToBottom);
        }
    }

    function showPrechat() {
        state.active = null;
        state.active_id = null;

        if (prechat) {
            prechat.hidden = false;
        }

        if (thread) {
            thread.hidden = true;
        }

        if (replyError) {
            replyError.textContent = '';
            replyError.hidden = true;
        }

        renderHistory();
        clearTimeout(activePollTimer);
    }

    function clearPrechatErrors() {
        if (!prechatForm) {
            return;
        }

        prechatForm.querySelectorAll('[data-error]').forEach(el => {
            el.textContent = '';
        });

        if (formError) {
            formError.textContent = '';
            formError.hidden = true;
        }
    }

    function setPrechatErrors(errors, message) {
        clearPrechatErrors();

        let handled = false;

        if (errors && typeof errors === 'object') {
            Object.entries(errors).forEach(([key, value]) => {
                const el = prechatForm?.querySelectorAll('[data-error]')
                    ? Array.from(prechatForm.querySelectorAll('[data-error]')).find(node => node.dataset.error === key)
                    : null;

                if (!el) {
                    return;
                }

                el.textContent = Array.isArray(value) ? String(value[0] || '') : String(value || '');
                handled = true;
            });
        }

        if (!handled && formError && message) {
            formError.textContent = message;
            formError.hidden = false;
        }
    }

    function showReplyError(message) {
        if (!replyError) {
            return;
        }

        replyError.textContent = message || '';
        replyError.hidden = !message;
    }

    function selectTopic(topic) {
        const selected = topicButtons.find(button => button.dataset.topic === topic) || topicButtons[0];

        if (!selected) {
            return;
        }

        if (topicInput) {
            topicInput.value = selected.dataset.topic;
        }

        topicButtons.forEach(button => {
            const active = button === selected;
            button.classList.toggle('is-selected', active);
            button.setAttribute('aria-pressed', active ? 'true' : 'false');
        });
    }

    function prefillPrechat(topic, orderId) {
        if (!prechatForm) {
            return;
        }

        clearPrechatErrors();
        selectTopic(topic);

        if (orderSelect && orderField) {
            if (orderId) {
                const value = String(orderId);
                const exists = Array.from(orderSelect.options).some(option => option.value === value);

                if (!exists) {
                    const option = document.createElement('option');
                    option.value = value;
                    option.textContent = `Order #${value}`;
                    orderSelect.append(option);
                }

                orderSelect.value = value;
                orderField.hidden = false;
            }
        }
    }

    function openPanel(focus = true) {
        if (inline) {
            return;
        }

        if (panel) {
            panel.hidden = false;
        }

        if (launcher) {
            launcher.setAttribute('aria-expanded', 'true');
        }

        if (focus) {
            requestAnimationFrame(() => {
                if (state.active && !state.active.is_closed && replyBody && !replyForm?.hidden) {
                    replyBody.focus({ preventScroll: true });
                } else if (firstMessage && prechat && !prechat.hidden) {
                    firstMessage.focus({ preventScroll: true });
                }
            });
        }

        scheduleActivePoll(100);
    }

    function closePanel() {
        if (inline || !panel) {
            return;
        }

        panel.hidden = true;

        if (launcher) {
            launcher.setAttribute('aria-expanded', 'false');
            launcher.focus();
        }

        clearTimeout(activePollTimer);
    }

    async function loadConversation(id) {
        if (!conversationBase) {
            return;
        }

        try {
            const data = await fetchJson(`${conversationBase}/${id}/messages`);
            const summary = data.conversation || {};

            state.active_id = numberValue(id);
            state.active = {
                ...summary,
                messages: data.messages || [],
                can_reply: !summary.is_closed,
            };

            lastMessageId = maxMessageId(data.messages);
            updateConversation(summary);
            setUnread(data.unread);
            renderActive(true);
            scheduleActivePoll(100);
        } catch {
            // Keep the current view if the conversation can no longer be loaded.
        }
    }

    async function submitPrechat(event) {
        event.preventDefault();

        if (!prechatForm || sendingPrechat) {
            return;
        }

        clearPrechatErrors();

        const topic = topicInput?.value || '';
        let hasError = false;

        if (!topic) {
            setPrechatErrors({ topic: ['Choose what this is about.'] });
            hasError = true;
        }

        if (guestFields && !guestFields.hidden) {
            const name = guestName?.value.trim() || '';
            const email = guestEmail?.value.trim() || '';
            const guestErrors = {};

            if (!name) {
                guestErrors.guest_name = ['Please enter your name.'];
            }

            if (!email) {
                guestErrors.guest_email = ['Please enter your email address.'];
            } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                guestErrors.guest_email = ['Enter a valid email address.'];
            }

            if (Object.keys(guestErrors).length > 0) {
                setPrechatErrors(guestErrors);
                hasError = true;
            }
        }

        if (hasError) {
            return;
        }

        const payload = { topic };
        const orderId = orderField && !orderField.hidden ? orderSelect?.value : '';

        if (orderId) {
            payload.order_id = orderId;
        }

        if (guestFields && !guestFields.hidden) {
            payload.guest_name = guestName?.value.trim() || '';
            payload.guest_email = guestEmail?.value.trim() || '';
        }

        const message = firstMessage?.value.trim() || '';
        if (message) {
            payload.message = message;
        }

        sendingPrechat = true;
        if (startButton) {
            startButton.disabled = true;
        }

        try {
            const data = await fetchJson(createUrl, {
                method: 'POST',
                body: JSON.stringify(payload),
            });

            const conversation = data.conversation;
            const { messages, can_reply: canReply, ...summary } = conversation || {};

            state.active_id = numberValue(conversation?.id);
            state.active = {
                ...summary,
                messages: messages || [],
                can_reply: canReply ?? !summary.is_closed,
            };

            lastMessageId = maxMessageId(messages);
            updateConversation(summary);
            setUnread(data.unread);

            if (firstMessage) {
                firstMessage.value = '';
            }

            renderActive(true);

            if (replyBody && !state.active.is_closed) {
                requestAnimationFrame(() => replyBody.focus({ preventScroll: true }));
            }

            scheduleActivePoll(100);
        } catch (error) {
            setPrechatErrors(error?.data?.errors, errorMessage(error));
        } finally {
            sendingPrechat = false;
            if (startButton) {
                startButton.disabled = false;
            }
        }
    }

    async function submitReply(event) {
        event.preventDefault();

        if (!state.active_id || !state.active || state.active.is_closed || sendingReply) {
            return;
        }

        const body = replyBody?.value.trim() || '';
        showReplyError('');

        if (!body) {
            showReplyError('Write a message first.');
            replyBody?.focus();
            return;
        }

        sendingReply = true;
        if (sendButton) {
            sendButton.disabled = true;
        }

        try {
            const data = await fetchJson(`${conversationBase}/${state.active_id}/messages`, {
                method: 'POST',
                body: JSON.stringify({ body }),
            });

            if (data.message) {
                appendMessages([data.message], true);
            }

            const summary = data.conversation;
            if (summary) {
                Object.assign(state.active, summary);
                updateConversation(summary);
            }

            setUnread(data.unread);
            renderThreadMeta();
            renderHistory();

            if (replyBody) {
                replyBody.value = '';
            }

            scheduleActivePoll(100);
        } catch (error) {
            const errors = error?.data?.errors;
            const message = errors?.body?.[0] || errorMessage(error);
            showReplyError(message);
        } finally {
            sendingReply = false;
            if (sendButton && !state.active?.is_closed) {
                sendButton.disabled = false;
            }
        }
    }

    function scheduleActivePoll(delay = 3000) {
        clearTimeout(activePollTimer);

        if (!isPanelOpen() || !state.active_id || document.hidden) {
            return;
        }

        activePollTimer = setTimeout(pollActive, delay);
    }

    async function pollActive() {
        const id = state.active_id;

        if (!id || !isPanelOpen() || document.hidden) {
            scheduleActivePoll(3000);
            return;
        }

        if (activePollInFlight) {
            scheduleActivePoll(1500);
            return;
        }

        activePollInFlight = true;

        try {
            const data = await fetchJson(`${conversationBase}/${id}/messages?after_id=${lastMessageId}&mark_read=1`);

            if (state.active_id !== id) {
                return;
            }

            appendMessages(data.messages || [], false);

            if (data.conversation) {
                Object.assign(state.active, data.conversation);
                updateConversation(data.conversation);
                renderThreadMeta();
                renderHistory();
            }

            if (typeof data.unread === 'number') {
                setUnread(data.unread);
            }
        } catch (error) {
            if (error?.status === 403 || error?.status === 404) {
                showPrechat();
                return;
            }
        } finally {
            activePollInFlight = false;
            scheduleActivePoll(state.active?.is_closed ? 6000 : 3000);
        }
    }

    function scheduleUnreadPoll(delay = 15000) {
        clearTimeout(unreadPollTimer);
        unreadPollTimer = setTimeout(pollUnread, delay);
    }

    async function pollUnread() {
        if (!unreadUrl || document.hidden) {
            scheduleUnreadPoll(15000);
            return;
        }

        try {
            const data = await fetchJson(unreadUrl);
            if (typeof data.unread === 'number') {
                setUnread(data.unread);
            }
        } catch {
            // Ignore transient polling errors.
        } finally {
            scheduleUnreadPoll(15000);
        }
    }

    function bindEnterToSend(textarea, form) {
        if (!textarea || !form) {
            return;
        }

        textarea.addEventListener('keydown', event => {
            if (event.key === 'Enter' && !event.shiftKey && !event.isComposing) {
                event.preventDefault();
                form.requestSubmit();
            }
        });
    }

    topicButtons.forEach(button => {
        button.addEventListener('click', () => selectTopic(button.dataset.topic));
    });

    if (prechatForm) {
        prechatForm.addEventListener('submit', submitPrechat);
    }

    if (replyForm) {
        replyForm.addEventListener('submit', submitReply);
    }

    if (replyBody) {
        replyBody.addEventListener('input', () => showReplyError(''));
    }

    bindEnterToSend(replyBody, replyForm);

    launcher?.addEventListener('click', () => {
        if (panel?.hidden) {
            openPanel();
        } else {
            closePanel();
        }
    });

    closeButton?.addEventListener('click', closePanel);

    newButton?.addEventListener('click', () => {
        clearPrechatErrors();
        if (firstMessage) {
            firstMessage.value = '';
        }
        showPrechat();

        if (inline) {
            widget.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }

        if (firstMessage) {
            requestAnimationFrame(() => firstMessage.focus({ preventScroll: true }));
        }
    });

    document.querySelectorAll('[data-support-open]').forEach(button => {
        button.addEventListener('click', event => {
            event.preventDefault();

            const topic = button.dataset.supportTopic || 'order';
            const orderId = button.dataset.supportOrder || '';

            if (!inline) {
                openPanel(false);
            } else {
                widget.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }

            const activeMatchesOrder = state.active
                && !state.active.is_closed
                && (!orderId || String(state.active.order_id || '') === String(orderId));

            if (state.active && activeMatchesOrder) {
                prefillPrechat(topic, orderId);
                if (replyBody && !replyForm?.hidden && !inline) {
                    requestAnimationFrame(() => replyBody.focus({ preventScroll: true }));
                }
                return;
            }

            showPrechat();
            prefillPrechat(topic, orderId);

            if (firstMessage) {
                requestAnimationFrame(() => firstMessage.focus({ preventScroll: true }));
            }
        });
    });

    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            clearTimeout(activePollTimer);
            return;
        }

        if (isPanelOpen() && state.active_id) {
            scheduleActivePoll(100);
        }

        scheduleUnreadPoll(100);
    });

    selectTopic(topicInput?.value || 'order');
    setUnread(state.unread);

    if (state.active) {
        state.active_id = state.active.id;
        lastMessageId = maxMessageId(state.active.messages);
        renderActive(false);
    } else {
        showPrechat();
    }

    scheduleUnreadPoll(15000);

    if (isPanelOpen() && state.active_id) {
        scheduleActivePoll(150);
    }
})();
