@php
    $routeName = request()->route()?->getName() ?? '';
    $initialVariant = 'content';

    if ($routeName === 'home') {
        $hasCatalogQuery = collect(['q', 'category', 'sort', 'min_price', 'max_price', 'in_stock'])
            ->contains(fn (string $key) => filled(request()->query($key)));
        $initialVariant = $hasCatalogQuery ? 'catalog' : 'home';
    } elseif ($routeName === 'products.show') {
        $initialVariant = 'product';
    } elseif ($routeName === 'cart.index') {
        $initialVariant = 'cart';
    } elseif (str_starts_with($routeName, 'checkout.')) {
        $initialVariant = $routeName === 'checkout.success' ? 'checkout-success' : 'checkout';
    } elseif (in_array($routeName, ['login', 'register', 'password.request', 'password.reset', 'password.store'], true)) {
        $initialVariant = 'auth';
    } elseif ($routeName === 'orders.index') {
        $initialVariant = 'orders';
    } elseif ($routeName === 'orders.show') {
        $initialVariant = 'order-detail';
    } elseif ($routeName === 'wishlist.index') {
        $initialVariant = 'wishlist';
    } elseif ($routeName === 'account.index') {
        $initialVariant = 'account';
    } elseif ($routeName === 'pages.show') {
        $initialVariant = 'page';
    } elseif (str_starts_with($routeName, 'admin.')) {
        $initialVariant = match (true) {
            $routeName === 'admin.dashboard' => 'admin-dashboard',
            str_starts_with($routeName, 'admin.reports.') => 'admin-report',
            $routeName === 'admin.settings.logs' => 'admin-logs',
            in_array($routeName, ['admin.settings.edit', 'admin.marketing.edit', 'admin.marketing.update'], true) => 'admin-form',
            str_ends_with($routeName, '.create'), str_ends_with($routeName, '.edit') => 'admin-form',
            in_array($routeName, ['admin.orders.show', 'admin.customers.show'], true) => 'admin-detail',
            default => 'admin-table',
        };
    }

    $loaderVariants = [
        'home',
        'catalog',
        'product',
        'cart',
        'checkout',
        'checkout-success',
        'auth',
        'orders',
        'order-detail',
        'wishlist',
        'account',
        'page',
        'content',
        'admin-dashboard',
        'admin-table',
        'admin-form',
        'admin-detail',
        'admin-report',
        'admin-logs',
    ];
    $isAdminVariant = str_starts_with($initialVariant, 'admin');
@endphp

<div @class(['page-loader', 'page-loader--admin' => $isAdminVariant]) data-page-loader data-variant="{{ $initialVariant }}" aria-hidden="true">
    <div class="page-loader-shell">
        @include('partials.page-loader-skeleton', ['variant' => $initialVariant])
    </div>
</div>

@foreach ($loaderVariants as $variant)
    <template data-page-loader-template="{{ $variant }}">
        @include('partials.page-loader-skeleton', ['variant' => $variant])
    </template>
@endforeach

<script>
    (() => {
        const loader = document.querySelector('[data-page-loader]');
        if (!loader) {
            return;
        }

        const shell = loader.querySelector('.page-loader-shell');
        const templates = new Map();
        document.querySelectorAll('template[data-page-loader-template]').forEach((template) => {
            templates.set(template.dataset.pageLoaderTemplate, template);
        });

        const startedAt = performance.now();
        const minShow = 220;
        let isHidden = false;

        const resolveVariant = (variant) => {
            if (variant && templates.has(variant)) {
                return variant;
            }

            return templates.has('content') ? 'content' : loader.dataset.variant || 'home';
        };

        const applyVariant = (variant) => {
            const resolved = resolveVariant(variant);
            if (loader.dataset.variant !== resolved && shell) {
                shell.replaceChildren(templates.get(resolved).content.cloneNode(true));
                loader.dataset.variant = resolved;
            }

            loader.classList.toggle('page-loader--admin', resolved.startsWith('admin'));
        };

        const variantForUrl = (url, override) => {
            if (override) {
                return override;
            }

            const path = url.pathname.replace(/\/+$/, '') || '/';

            if (path === '/') {
                const keys = ['q', 'category', 'sort', 'min_price', 'max_price', 'in_stock'];
                return keys.some((key) => (url.searchParams.get(key) || '') !== '') ? 'catalog' : 'home';
            }

            if (path === '/logout') {
                return 'home';
            }

            if (path.startsWith('/admin')) {
                if (path === '/admin') {
                    return 'admin-dashboard';
                }

                const adminPath = path.slice('/admin/'.length);
                if (adminPath.startsWith('reports/sales')) {
                    return 'admin-report';
                }
                if (adminPath === 'settings/logs') {
                    return 'admin-logs';
                }
                if (adminPath === 'settings' || adminPath === 'marketing') {
                    return 'admin-form';
                }
                if (adminPath.endsWith('/create') || adminPath.endsWith('/edit')) {
                    return 'admin-form';
                }
                if (adminPath.startsWith('products/') && adminPath !== 'products/bulk') {
                    return 'admin-form';
                }
                if (/^(orders|customers)\//.test(adminPath) && adminPath !== 'orders/bulk') {
                    return 'admin-detail';
                }

                return 'admin-table';
            }

            if (path === '/cart' || path.startsWith('/cart/')) {
                return 'cart';
            }
            if (path.startsWith('/checkout/success')) {
                return 'checkout-success';
            }
            if (path === '/checkout' || path.startsWith('/checkout/') || path.startsWith('/payment/')) {
                return 'checkout';
            }
            if (['/login', '/register', '/forgot-password'].includes(path) || path.startsWith('/reset-password') || path.startsWith('/auth/')) {
                return 'auth';
            }
            if (path === '/orders') {
                return 'orders';
            }
            if (path.startsWith('/orders/')) {
                return 'order-detail';
            }
            if (path === '/wishlist' || path.startsWith('/wishlist/')) {
                return 'wishlist';
            }
            if (path === '/account' || path.startsWith('/account/')) {
                return 'account';
            }
            if (path.startsWith('/products/')) {
                return 'product';
            }
            if (path.startsWith('/pages/')) {
                return 'page';
            }

            return 'content';
        };

        const hide = (immediate = false) => {
            if (isHidden) {
                return;
            }
            isHidden = true;
            const delay = immediate ? 0 : Math.max(0, minShow - (performance.now() - startedAt));
            window.setTimeout(() => loader.classList.add('is-hidden'), delay);
        };

        const show = (variant) => {
            isHidden = false;
            applyVariant(variant);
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

            show(variantForUrl(url, link.dataset.pageLoaderVariant));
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

            const submitterAction = event.submitter?.getAttribute('formaction');
            const action = submitterAction || form.getAttribute('action') || window.location.href;
            const url = new URL(action, window.location.origin);
            const variantOverride = event.submitter?.dataset.pageLoaderVariant || form.dataset.pageLoaderVariant;
            show(variantForUrl(url, variantOverride));
            window.setTimeout(() => {
                if (event.defaultPrevented) {
                    hide(true);
                }
            }, 0);
        });
    })();
</script>
