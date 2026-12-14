<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Admin') · {{ config('app.store_name') }}</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
</head>

<body class="admin-page">
    <header class="site-header admin-header">
        <div class="container admin-header-inner">
            <a href="{{ route('admin.dashboard') }}" class="brand admin-brand">{{ config('app.store_name') }} <span>Admin</span></a>

            <nav class="admin-navigation" id="admin-navigation" aria-label="Admin navigation">
                <a href="{{ route('admin.dashboard') }}" @if (request()->routeIs('admin.dashboard')) aria-current="page" @endif>Dashboard</a>
                <a href="{{ route('admin.orders.index') }}" @if (request()->routeIs('admin.orders.*')) aria-current="page" @endif>Orders</a>
                <a href="{{ route('admin.reviews.index') }}" @if (request()->routeIs('admin.reviews.*')) aria-current="page" @endif>Reviews</a>

                <details name="admin-navigation-group" @class(['admin-menu', 'is-active' => request()->routeIs('admin.products.*', 'admin.categories.*', 'admin.attributes.*')])>
                    <summary>Catalog</summary>
                    <div class="admin-menu-links">
                        <a href="{{ route('admin.products.index') }}" @if (request()->routeIs('admin.products.*')) aria-current="page" @endif><x-icon name="package" /> Products</a>
                        <a href="{{ route('admin.categories.index') }}" @if (request()->routeIs('admin.categories.*')) aria-current="page" @endif><x-icon name="grid" /> Categories</a>
                        <a href="{{ route('admin.attributes.index') }}" @if (request()->routeIs('admin.attributes.*')) aria-current="page" @endif><x-icon name="sliders" /> Attributes</a>
                    </div>
                </details>

                <details name="admin-navigation-group" @class(['admin-menu', 'is-active' => request()->routeIs('admin.marketing.*', 'admin.coupons.*')])>
                    <summary>Marketing</summary>
                    <div class="admin-menu-links">
                        <a href="{{ route('admin.marketing.edit') }}" @if (request()->routeIs('admin.marketing.*')) aria-current="page" @endif><x-icon name="sliders" /> Marketing settings</a>
                        <a href="{{ route('admin.coupons.index') }}" @if (request()->routeIs('admin.coupons.*')) aria-current="page" @endif><x-icon name="tag" /> Coupons</a>
                    </div>
                </details>

                <details name="admin-navigation-group" @class(['admin-menu', 'is-active' => request()->routeIs('admin.pages.*', 'admin.settings.edit')])>
                    <summary>Website</summary>
                    <div class="admin-menu-links">
                        <a href="{{ route('admin.pages.index') }}" @if (request()->routeIs('admin.pages.*')) aria-current="page" @endif><x-icon name="receipt" /> Pages</a>
                        <a href="{{ route('admin.settings.edit') }}" @if (request()->routeIs('admin.settings.edit')) aria-current="page" @endif><x-icon name="sliders" /> Site settings</a>
                    </div>
                </details>

                <a href="{{ route('admin.settings.logs') }}" @if (request()->routeIs('admin.settings.logs')) aria-current="page" @endif><x-icon name="receipt" /> Laravel Logs</a>
            </nav>

            <div class="admin-header-actions">
                <a href="{{ route('home') }}" class="btn small ghost admin-utility" aria-label="View store" title="View store">
                    <x-icon name="store" /> <span>View store</span>
                </a>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="btn small ghost admin-utility" aria-label="Logout" title="Logout">
                        <x-icon name="logout" /> <span>Logout</span>
                    </button>
                </form>
                <button type="button" class="btn small admin-nav-toggle" aria-controls="admin-navigation" aria-expanded="false">Menu</button>
            </div>
        </div>
    </header>

    <main class="container admin-main">
        @if (session('success'))
            <div class="flash">{{ session('success') }}</div>
        @endif

        @if (session('error'))
            <div class="flash error">{{ session('error') }}</div>
        @endif

        @yield('content')
    </main>
    <script>
        (() => {
            const header = document.querySelector('.admin-header');
            const nav = document.getElementById('admin-navigation');
            const toggle = header.querySelector('.admin-nav-toggle');
            const groups = Array.from(nav.querySelectorAll('.admin-menu'));

            function closeGroups() {
                groups.forEach(group => group.open = false);
            }

            function setExpanded(expanded) {
                toggle.setAttribute('aria-expanded', String(expanded));
                nav.classList.toggle('is-expanded', expanded);
                if (!expanded) {
                    closeGroups();
                }
            }

            header.dataset.menuReady = 'true';
            toggle.addEventListener('click', () => setExpanded(toggle.getAttribute('aria-expanded') !== 'true'));
            document.addEventListener('pointerdown', event => {
                if (!header.contains(event.target)) {
                    setExpanded(false);
                } else if (!nav.contains(event.target)) {
                    closeGroups();
                }
            });

            header.addEventListener('keydown', event => {
                if (event.key !== 'Escape') {
                    return;
                }

                const openGroup = groups.find(group => group.open);
                if (openGroup) {
                    openGroup.open = false;
                    openGroup.querySelector('summary').focus();
                } else if (toggle.getAttribute('aria-expanded') === 'true') {
                    setExpanded(false);
                    toggle.focus();
                }
            });
        })();
    </script>
</body>

</html>
