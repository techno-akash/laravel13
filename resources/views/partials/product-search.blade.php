<form action="{{ route('home') }}" method="GET" class="store-search" role="search" aria-label="Product search"
    data-suggestions-url="{{ route('products.search.suggestions') }}">
    <x-icon name="search" class="store-search-icon" />
    <input type="search" name="q" value="{{ request('q') }}" aria-label="Search products"
        aria-controls="store-search-results" placeholder="Search products…" autocomplete="off" maxlength="255">
    <div id="store-search-results" class="store-search-results" hidden></div>
</form>

@push('scripts')
    <script>
        (() => {
            const form = document.querySelector('.store-search');
            const input = form.querySelector('input');
            const results = form.querySelector('.store-search-results');
            let timer;
            let request;

            function close() {
                clearTimeout(timer);
                timer = undefined;
                request?.abort();
                request = undefined;
                results.hidden = true;
                results.replaceChildren();
            }

            async function load(query) {
                const pending = new AbortController();
                request = pending;
                const url = new URL(form.dataset.suggestionsUrl);
                url.searchParams.set('q', query);

                try {
                    const response = await fetch(url, { signal: pending.signal });
                    if (!response.ok) {
                        throw new Error('Could not load product search results.');
                    }

                    const html = await response.text();
                    if (!pending.signal.aborted) {
                        results.innerHTML = html;
                        results.hidden = false;
                    }
                } catch {
                    if (!pending.signal.aborted) {
                        const message = document.createElement('p');
                        message.className = 'store-search-message';
                        message.setAttribute('role', 'status');
                        message.textContent = 'Search suggestions could not load. Press Enter to see results.';
                        results.replaceChildren(message);
                        results.hidden = false;
                    }
                } finally {
                    if (request === pending) {
                        request = undefined;
                    }
                }
            }

            function schedule() {
                close();
                const query = input.value.trim();
                if (query.length >= 2) {
                    timer = setTimeout(() => {
                        timer = undefined;
                        load(query);
                    }, 180);
                }
            }

            input.addEventListener('input', event => {
                if (!event.isComposing) {
                    schedule();
                }
            });
            input.addEventListener('compositionend', schedule);
            input.addEventListener('focus', event => {
                if (!form.contains(event.relatedTarget)) {
                    schedule();
                }
            });
            input.addEventListener('click', () => {
                if (results.hidden && !timer && !request) {
                    schedule();
                }
            });

            form.addEventListener('focusout', event => {
                if (event.relatedTarget && !form.contains(event.relatedTarget)) {
                    close();
                }
            });

            document.addEventListener('pointerdown', event => {
                if (!form.contains(event.target)) {
                    close();
                }
            });

            form.addEventListener('keydown', event => {
                if (event.isComposing) {
                    return;
                }

                if (event.key === 'Escape') {
                    if (!results.hidden || request || timer) {
                        event.preventDefault();
                        input.focus();
                        close();
                    }
                    return;
                }

                if (results.hidden || !['ArrowDown', 'ArrowUp'].includes(event.key)) {
                    return;
                }

                const links = Array.from(results.querySelectorAll('a'));
                if (!links.length) {
                    return;
                }

                event.preventDefault();
                const index = links.indexOf(document.activeElement);
                if (event.key === 'ArrowDown') {
                    links[Math.min(index + 1, links.length - 1)].focus();
                } else if (index === 0) {
                    input.focus();
                } else {
                    links[index === -1 ? links.length - 1 : index - 1].focus();
                }
            });
        })();
    </script>
@endpush
