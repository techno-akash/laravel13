(() => {
    'use strict';

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
    const unreadUrl = document.body.dataset.adminSupportUnreadUrl || '';
    const conversationRoot = document.querySelector('[data-admin-support-conversation]');
    let adminPollTimer = null;
    let resumeConversationPolling = null;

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
            return 'Too many requests. Please wait a moment and try again.';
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

    function setBadges(count) {
        const unread = Math.max(0, numberValue(count));
        const label = countLabel(unread);

        document.querySelectorAll('[data-admin-support-unread]').forEach(badge => {
            badge.textContent = label;
            badge.hidden = unread === 0;
        });
    }

    let unreadTimer = null;

    function scheduleUnreadRefresh(delay = 15000) {
        clearTimeout(unreadTimer);
        unreadTimer = setTimeout(refreshUnread, delay);
    }

    async function refreshUnread() {
        if (!unreadUrl || document.hidden) {
            scheduleUnreadRefresh(15000);
            return;
        }

        try {
            const data = await fetchJson(unreadUrl);
            if (typeof data.unread === 'number') {
                setBadges(data.unread);
            }
        } catch {
            // Ignore transient polling errors.
        } finally {
            scheduleUnreadRefresh(15000);
        }
    }

    function syncActiveList(listEl) {
        if (!conversationRoot) {
            return;
        }

        const id = conversationRoot.dataset.conversationId;

        if (!id) {
            return;
        }

        listEl.querySelectorAll('.support-conversation-item').forEach(link => {
            let active = false;

            try {
                active = new URL(link.href, window.location.origin).pathname
                    .replace(/\/$/, '')
                    .endsWith(`/support/${id}`);
            } catch {
                active = false;
            }

            link.classList.toggle('is-active', active);
            if (active) {
                link.setAttribute('aria-current', 'page');
            } else {
                link.removeAttribute('aria-current');
            }
        });
    }

    let listTimer = null;
    let listRefreshInFlight = false;

    function scheduleListRefresh(delay = 12000) {
        clearTimeout(listTimer);

        if (!document.querySelector('[data-admin-support-list][data-list-url]')) {
            return;
        }

        listTimer = setTimeout(refreshLists, delay);
    }

    async function refreshLists() {
        if (document.hidden || listRefreshInFlight) {
            scheduleListRefresh(12000);
            return;
        }

        const lists = Array.from(document.querySelectorAll('[data-admin-support-list][data-list-url]'));

        if (lists.length === 0) {
            scheduleListRefresh(12000);
            return;
        }

        listRefreshInFlight = true;

        try {
            await Promise.all(lists.map(async listEl => {
                if (!listEl.isConnected || listEl.matches(':hover') || listEl.contains(document.activeElement)) {
                    return;
                }

                const response = await fetch(listEl.dataset.listUrl, {
                    credentials: 'same-origin',
                    headers: {
                        Accept: 'text/html',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });

                if (!response.ok) {
                    return;
                }

                const html = await response.text();

                if (!listEl.isConnected) {
                    return;
                }

                listEl.innerHTML = html;
                syncActiveList(listEl);
            }));
        } catch {
            // Ignore transient list refresh errors.
        } finally {
            listRefreshInFlight = false;
            scheduleListRefresh(12000);
        }
    }

    if (conversationRoot) {
        const messagesUrl = conversationRoot.dataset.messagesUrl;
        const sendUrl = conversationRoot.dataset.sendUrl;
        const statusUrl = conversationRoot.dataset.statusUrl;

        const messagesEl = conversationRoot.querySelector('[data-admin-support-messages]');
        const replyForm = conversationRoot.querySelector('[data-admin-support-reply-form]');
        const replyBody = conversationRoot.querySelector('[data-admin-support-reply-body]');
        const sendButton = conversationRoot.querySelector('[data-admin-support-send]');
        const errorEl = conversationRoot.querySelector('[data-admin-support-error]');
        const statusBadge = conversationRoot.querySelector('[data-admin-support-status]');
        const statusForm = conversationRoot.querySelector('[data-admin-support-status-form]');
        const statusInput = conversationRoot.querySelector('[data-admin-support-status-input]');
        const statusButton = conversationRoot.querySelector('[data-admin-support-status-button]');
        const statusButtonLabel = conversationRoot.querySelector('[data-admin-support-status-button-label]');
        const statusError = conversationRoot.querySelector('[data-admin-support-status-error]');

        let isClosed = conversationRoot.dataset.isClosed === '1';
        let lastMessageId = 0;
        let pollInFlight = false;
        let sending = false;
        let updatingStatus = false;

        if (messagesEl) {
            messagesEl.querySelectorAll('[data-message-id]').forEach(node => {
                lastMessageId = Math.max(lastMessageId, numberValue(node.dataset.messageId));
            });
        }

        function scrollToBottom() {
            if (messagesEl) {
                messagesEl.scrollTop = messagesEl.scrollHeight;
            }
        }

        function createMessageNode(message) {
            const article = document.createElement('article');
            article.className = `support-message ${message.sender === 'admin' ? 'support-message--admin' : 'support-message--customer'}`;
            article.dataset.messageId = String(message.id);

            const meta = document.createElement('div');
            meta.className = 'support-message-meta';

            const author = document.createElement('strong');
            author.textContent = message.sender_name
                || (message.sender === 'admin' ? 'Support team' : 'Customer');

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

            if (appended > 0) {
                if (forceScroll) {
                    requestAnimationFrame(scrollToBottom);
                } else {
                    const nearBottom = messagesEl.scrollHeight - messagesEl.scrollTop - messagesEl.clientHeight < 160;
                    if (nearBottom) {
                        requestAnimationFrame(scrollToBottom);
                    }
                }
            }

            return appended;
        }

        function showReplyError(message) {
            if (!errorEl) {
                return;
            }

            errorEl.textContent = message || '';
            errorEl.hidden = !message;
        }

        function showStatusError(message) {
            if (!statusError) {
                return;
            }

            statusError.textContent = message || '';
            statusError.hidden = !message;
        }

        function applyClosed(closed) {
            isClosed = Boolean(closed);
            conversationRoot.dataset.isClosed = isClosed ? '1' : '0';

            if (replyBody) {
                replyBody.disabled = isClosed;
            }

            if (sendButton) {
                sendButton.disabled = isClosed || sending;
            }

            if (statusBadge) {
                statusBadge.textContent = isClosed ? 'Closed' : 'Open';
                statusBadge.classList.toggle('is-closed', isClosed);
                statusBadge.classList.toggle('is-open', !isClosed);
            }

            if (statusInput) {
                statusInput.value = isClosed ? 'open' : 'closed';
            }

            if (statusButtonLabel) {
                statusButtonLabel.textContent = isClosed ? 'Reopen conversation' : 'Mark resolved';
            }

            statusForm?.querySelectorAll('[data-admin-support-status-icon]').forEach(icon => {
                icon.hidden = icon.dataset.adminSupportStatusIcon !== (isClosed ? 'closed' : 'open');
            });

            if (statusButton && !updatingStatus) {
                statusButton.disabled = false;
            }
        }

        function schedulePoll(delay = 2500) {
            clearTimeout(adminPollTimer);

            if (document.hidden) {
                return;
            }

            adminPollTimer = setTimeout(pollMessages, delay);
        }

        async function pollMessages() {
            if (!messagesUrl || document.hidden) {
                schedulePoll(2500);
                return;
            }

            if (pollInFlight) {
                schedulePoll(1200);
                return;
            }

            pollInFlight = true;

            try {
                const data = await fetchJson(`${messagesUrl}?after_id=${lastMessageId}`);

                appendMessages(data.messages || [], false);

                if (data.conversation && typeof data.conversation.is_closed === 'boolean') {
                    applyClosed(data.conversation.is_closed);
                }

                if (typeof data.unread === 'number') {
                    setBadges(data.unread);
                }
            } catch {
                // Ignore transient polling errors.
            } finally {
                pollInFlight = false;
                schedulePoll(2500);
            }
        }

        async function sendReply(event) {
            event.preventDefault();

            if (!sendUrl || sending) {
                return;
            }

            showReplyError('');

            if (isClosed) {
                showReplyError('This conversation is closed. Reopen it to reply.');
                return;
            }

            const body = replyBody?.value.trim() || '';

            if (!body) {
                showReplyError('Write a reply first.');
                replyBody?.focus();
                return;
            }

            sending = true;
            if (sendButton) {
                sendButton.disabled = true;
            }

            try {
                const data = await fetchJson(sendUrl, {
                    method: 'POST',
                    body: JSON.stringify({ body }),
                });

                if (data.message) {
                    appendMessages([data.message], true);
                }

                if (data.conversation && typeof data.conversation.is_closed === 'boolean') {
                    applyClosed(data.conversation.is_closed);
                }

                if (typeof data.unread === 'number') {
                    setBadges(data.unread);
                }

                if (replyBody) {
                    replyBody.value = '';
                }

                schedulePoll(100);
            } catch (error) {
                const errors = error?.data?.errors;
                showReplyError(errors?.body?.[0] || errorMessage(error));
            } finally {
                sending = false;
                if (sendButton) {
                    sendButton.disabled = isClosed;
                }
            }
        }

        async function updateStatus(event) {
            event.preventDefault();

            if (!statusForm || !statusUrl || updatingStatus) {
                return;
            }

            showStatusError('');

            const nextStatus = statusInput?.value || (isClosed ? 'open' : 'closed');
            updatingStatus = true;

            if (statusButton) {
                statusButton.disabled = true;
            }

            try {
                const data = await fetchJson(statusUrl, {
                    method: 'PATCH',
                    body: JSON.stringify({ status: nextStatus }),
                });

                if (data.conversation) {
                    applyClosed(Boolean(data.conversation.is_closed));
                }

                scheduleListRefresh(100);
                scheduleUnreadRefresh(100);

                if (!isClosed && replyBody) {
                    requestAnimationFrame(() => replyBody.focus({ preventScroll: true }));
                }
            } catch (error) {
                showStatusError(errorMessage(error));
            } finally {
                updatingStatus = false;
                if (statusButton) {
                    statusButton.disabled = false;
                }
            }
        }

        replyForm?.addEventListener('submit', sendReply);
        replyBody?.addEventListener('input', () => showReplyError(''));
        replyBody?.addEventListener('keydown', event => {
            if (event.key === 'Enter' && !event.shiftKey && !event.isComposing) {
                event.preventDefault();
                replyForm?.requestSubmit();
            }
        });

        statusForm?.addEventListener('submit', updateStatus);
        applyClosed(isClosed);
        requestAnimationFrame(scrollToBottom);
        schedulePoll(150);
        resumeConversationPolling = () => schedulePoll(100);
    }

    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            clearTimeout(adminPollTimer);
            return;
        }

        scheduleUnreadRefresh(100);
        scheduleListRefresh(100);

        if (resumeConversationPolling) {
            resumeConversationPolling();
        }
    });

    scheduleUnreadRefresh(15000);
    scheduleListRefresh(12000);
})();
