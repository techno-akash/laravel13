<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script>document.documentElement.classList.add('js');</script>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Admin') · {{ config('app.store_name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
</head>

<body class="admin-page" data-admin-support-unread-url="{{ route('admin.support.unread') }}">
    @include('partials.page-loader')

    <script>
        try {
            document.body.classList.toggle('admin-sidebar-collapsed', localStorage.getItem('admin-sidebar-collapsed') === 'true');
        } catch {
            // The sidebar still works when browser storage is unavailable.
        }
    </script>

    <header class="admin-topbar">
        <div class="admin-topbar-start">
            <button type="button" class="admin-topbar-button admin-sidebar-toggle" aria-controls="admin-sidebar"
                aria-label="Collapse sidebar" title="Collapse sidebar" aria-expanded="true">
                <x-icon name="sidebar" />
            </button>
            <button type="button" class="admin-topbar-button admin-nav-toggle" aria-haspopup="dialog"
                aria-controls="admin-navigation-drawer" aria-expanded="false" aria-label="Open admin menu" title="Menu">
                <x-icon name="menu" />
            </button>
            <a href="{{ route('admin.dashboard') }}" class="admin-brand">
                <span class="admin-brand-mark"><x-icon name="store" /></span>
                <span class="admin-brand-name">{{ config('app.store_name') }} <small>Admin</small></span>
            </a>
        </div>

        <nav class="admin-topbar-nav" aria-label="Admin shortcuts">
            <a href="{{ route('admin.dashboard') }}" @if (request()->routeIs('admin.dashboard')) aria-current="page" @endif>Dashboard</a>
            <a href="{{ route('admin.orders.index') }}" @if (request()->routeIs('admin.orders.*')) aria-current="page" @endif>Orders</a>
            <a href="{{ route('admin.returns.index') }}" @if (request()->routeIs('admin.returns.*')) aria-current="page" @endif>Returns</a>
            <a href="{{ route('admin.customers.index') }}" @if (request()->routeIs('admin.customers.*')) aria-current="page" @endif>Customers</a>
            <a href="{{ route('admin.support.index') }}" @if (request()->routeIs('admin.support.*')) aria-current="page" @endif>
                Support
                <span class="admin-topbar-badge" data-admin-support-unread @if (($supportAdminUnread ?? 0) === 0) hidden @endif>{{ $supportAdminUnread ?? 0 }}</span>
            </a>
            <a href="{{ route('admin.reports.sales') }}" @if (request()->routeIs('admin.reports.*')) aria-current="page" @endif>Reports</a>
        </nav>

        <div class="admin-topbar-actions">
            <a href="{{ route('home') }}" class="admin-topbar-button" aria-label="View Store" title="View Store">
                <x-icon name="store" /> <span>View Store</span>
            </a>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="admin-topbar-button" aria-label="Logout" title="Logout">
                    <x-icon name="logout" /> <span>Logout</span>
                </button>
            </form>
        </div>
    </header>

    <aside class="admin-sidebar" id="admin-sidebar">
        <div class="admin-sidebar-header">
            <a href="{{ route('admin.dashboard') }}" class="admin-brand">
                <span class="admin-brand-mark"><x-icon name="store" /></span>
                <span class="admin-brand-name">{{ config('app.store_name') }} <small>Admin</small></span>
            </a>
            <button type="button" class="admin-nav-close" aria-label="Close admin menu" autofocus>
                <x-icon name="close" />
            </button>
        </div>

        <nav class="admin-navigation" aria-label="Admin navigation">
            <a href="{{ route('admin.dashboard') }}" title="Dashboard" @if (request()->routeIs('admin.dashboard')) aria-current="page" @endif><x-icon name="grid" /> <span>Dashboard</span></a>
            <a href="{{ route('admin.support.index') }}" title="Support" @if (request()->routeIs('admin.support.*')) aria-current="page" @endif>
                <x-icon name="message" /> <span>Support</span>
                <span class="admin-nav-badge" data-admin-support-unread @if (($supportAdminUnread ?? 0) === 0) hidden @endif>{{ $supportAdminUnread ?? 0 }}</span>
            </a>
            <a href="{{ route('admin.orders.index') }}" title="Orders" @if (request()->routeIs('admin.orders.*')) aria-current="page" @endif><x-icon name="receipt" /> <span>Orders</span></a>
            <a href="{{ route('admin.returns.index') }}" title="Returns" @if (request()->routeIs('admin.returns.*')) aria-current="page" @endif><x-icon name="refresh" /> <span>Returns</span></a>
            <a href="{{ route('admin.customers.index') }}" title="Customers" @if (request()->routeIs('admin.customers.*')) aria-current="page" @endif><x-icon name="user" /> <span>Customers</span></a>
            <a href="{{ route('admin.reports.sales') }}" title="Sales Report" @if (request()->routeIs('admin.reports.*')) aria-current="page" @endif><x-icon name="document" /> <span>Sales Report</span></a>
            <a href="{{ route('admin.reviews.index') }}" title="Reviews" @if (request()->routeIs('admin.reviews.*')) aria-current="page" @endif><x-icon name="message" /> <span>Reviews</span></a>

            <div class="admin-nav-group">
                <h2>Catalog</h2>
                <a href="{{ route('admin.products.index') }}" title="Products" @if (request()->routeIs('admin.products.*')) aria-current="page" @endif><x-icon name="package" /> <span>Products</span></a>
                <a href="{{ route('admin.categories.index') }}" title="Categories" @if (request()->routeIs('admin.categories.*')) aria-current="page" @endif><x-icon name="layers" /> <span>Categories</span></a>
                <a href="{{ route('admin.attributes.index') }}" title="Attributes" @if (request()->routeIs('admin.attributes.*')) aria-current="page" @endif><x-icon name="sliders" /> <span>Attributes</span></a>
            </div>

            <div class="admin-nav-group">
                <h2>Website</h2>
                <a href="{{ route('admin.pages.index') }}" title="Pages" @if (request()->routeIs('admin.pages.*')) aria-current="page" @endif><x-icon name="document" /> <span>Pages</span></a>
                <a href="{{ route('admin.marketing.edit') }}" title="Marketing" @if (request()->routeIs('admin.marketing.*')) aria-current="page" @endif><x-icon name="megaphone" /> <span>Marketing</span></a>
                <a href="{{ route('admin.coupons.index') }}" title="Coupons" @if (request()->routeIs('admin.coupons.*')) aria-current="page" @endif><x-icon name="tag" /> <span>Coupons</span></a>
            </div>

            <div class="admin-nav-group">
                <h2>Settings</h2>
                <a href="{{ route('admin.settings.edit') }}" title="Site settings" @if (request()->routeIs('admin.settings.edit')) aria-current="page" @endif><x-icon name="sliders" /> <span>Site Settings</span></a>
                <a href="{{ route('admin.settings.logs') }}" title="Laravel Logs" @if (request()->routeIs('admin.settings.logs')) aria-current="page" @endif><x-icon name="terminal" /> <span>Laravel Logs</span></a>
            </div>
        </nav>
    </aside>

    <main class="container admin-main">
        @if (session('success'))
            <div class="flash">{{ session('success') }}</div>
        @endif

        @if (session('error'))
            <div class="flash error">{{ session('error') }}</div>
        @endif

        @yield('content')
    </main>
    <dialog class="admin-drawer" id="admin-navigation-drawer" aria-label="Admin menu"></dialog>

    <script>
        (() => {
            const page = document.body;
            const sidebar = document.getElementById('admin-sidebar');
            const collapseButton = document.querySelector('.admin-sidebar-toggle');
            const toggle = document.querySelector('.admin-nav-toggle');
            const closeButton = sidebar.querySelector('.admin-nav-close');
            const drawer = document.getElementById('admin-navigation-drawer');
            const desktop = window.matchMedia('(min-width: 1024px)');

            function updateCollapseButton(collapsed) {
                const label = collapsed ? 'Expand sidebar' : 'Collapse sidebar';

                collapseButton.setAttribute('aria-expanded', String(!collapsed));
                collapseButton.setAttribute('aria-label', label);
                collapseButton.title = label;
            }

            updateCollapseButton(page.classList.contains('admin-sidebar-collapsed'));
            collapseButton.addEventListener('click', () => {
                const collapsed = page.classList.toggle('admin-sidebar-collapsed');

                updateCollapseButton(collapsed);
                try {
                    localStorage.setItem('admin-sidebar-collapsed', String(collapsed));
                } catch {
                    // The current layout stays active for this page.
                }
            });
            page.classList.add('admin-sidebar-ready');

            if (typeof drawer.showModal !== 'function') {
                return;
            }

            toggle.addEventListener('click', () => {
                drawer.append(sidebar);
                drawer.showModal();
                toggle.setAttribute('aria-expanded', 'true');
            });

            closeButton.addEventListener('click', () => drawer.close());
            drawer.addEventListener('click', event => {
                if (event.target === drawer) {
                    drawer.close();
                }
            });

            drawer.addEventListener('close', () => {
                if (drawer.open) {
                    return;
                }

                document.querySelector('.admin-main').before(sidebar);
                toggle.setAttribute('aria-expanded', 'false');

                (desktop.matches ? collapseButton : toggle).focus();
            });

            desktop.addEventListener('change', () => {
                if (desktop.matches && drawer.open) {
                    drawer.close();
                }
            });

            page.classList.add('admin-drawer-ready');
        })();
    </script>
    <script src="{{ asset('js/admin-support.js') }}" defer></script>
    @stack('scripts')
</body>

</html>
