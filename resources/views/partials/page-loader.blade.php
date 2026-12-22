<div class="page-loader" data-page-loader aria-hidden="true">
    <div class="page-loader-shell">
        <div class="page-loader-top">
            <span class="skeleton skeleton-brand"></span>
            <span class="skeleton skeleton-pill"></span>
            <span class="skeleton skeleton-pill skeleton-pill-sm"></span>
        </div>
        <div class="page-loader-body">
            <span class="skeleton skeleton-title"></span>
            <span class="skeleton skeleton-subtitle"></span>
            <div class="page-loader-grid">
                @for ($i = 0; $i < 6; $i++)
                    <div class="page-loader-card">
                        <span class="skeleton skeleton-media"></span>
                        <span class="skeleton skeleton-line"></span>
                        <span class="skeleton skeleton-line skeleton-line-short"></span>
                        <span class="skeleton skeleton-button"></span>
                    </div>
                @endfor
            </div>
        </div>
    </div>
</div>
<script>
    (() => {
        const loader = document.querySelector('[data-page-loader]');
        if (!loader) {
            return;
        }

        const startedAt = performance.now();
        const minShow = 220;
        let isHidden = false;

        const hide = (immediate = false) => {
            if (isHidden) {
                return;
            }
            isHidden = true;
            const delay = immediate ? 0 : Math.max(0, minShow - (performance.now() - startedAt));
            window.setTimeout(() => loader.classList.add('is-hidden'), delay);
        };

        const show = () => {
            isHidden = false;
            loader.classList.remove('is-hidden');
        };

        const finish = () => hide();

        if (document.readyState === 'complete') {
            finish();
        } else {
            window.addEventListener('load', finish, { once: true });
        }

        window.addEventListener('pageshow', (event) => {
            if (event.persisted) {
                hide(true);
            }
        });

        document.addEventListener('click', (event) => {
            if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey
                || event.shiftKey || event.altKey) {
                return;
            }
            const link = event.target.closest('a[href]');
            if (!link || (link.target && link.target !== '_self') || link.hasAttribute('download')
                || link.matches('[data-page-loader-skip]')
                || link.closest('[data-catalog-filters], [data-page-loader-skip], .catalog-categories, .catalog-active-filters, .catalog-empty')) {
                return;
            }
            if (link.closest('.pagination') && document.querySelector('[data-catalog-filters]')) {
                return;
            }
            const url = new URL(link.href, window.location.origin);
            if (url.origin !== window.location.origin || url.protocol === 'javascript:' || url.protocol === 'mailto:' || url.protocol === 'tel:') {
                return;
            }
            if (url.pathname === window.location.pathname && url.search === window.location.search && url.hash !== '') {
                return;
            }
            if (url.href === window.location.href && url.hash === '') {
                return;
            }

            show();
            window.setTimeout(() => {
                if (event.defaultPrevented) {
                    hide(true);
                }
            }, 0);
        });

        document.addEventListener('submit', (event) => {
            if (event.defaultPrevented) {
                return;
            }
            const form = event.target;
            if (!(form instanceof HTMLFormElement) || form.matches('[data-catalog-filters], [data-page-loader-skip]')
                || (form.target && form.target !== '_self')) {
                return;
            }

            show();
            window.setTimeout(() => {
                if (event.defaultPrevented) {
                    hide(true);
                }
            }, 0);
        });
    })();
</script>
