<!DOCTYPE html>
<html lang="en" class="store-document">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <script>document.documentElement.classList.add('js');</script>
    @php
        $pageTitle = $seo['title'] ?? trim($__env->yieldContent('title'));
        $siteName = config('app.store_name');
        $title = $pageTitle !== '' && $pageTitle !== $siteName ? $pageTitle.' · '.$siteName : $siteName;
    @endphp
    <title>{{ $title }}</title>
    @if (filled($seo['description'] ?? null))
        <meta name="description" content="{{ $seo['description'] }}">
    @endif
    @if ($seo['noindex'])
        <meta name="robots" content="noindex, follow">
    @endif
    @if (filled($seo['canonical'] ?? null))
        <link rel="canonical" href="{{ $seo['canonical'] }}">
        <meta property="og:type" content="{{ $seo['og_type'] ?? 'website' }}">
        <meta property="og:site_name" content="{{ $siteName }}">
        <meta property="og:title" content="{{ $title }}">
        <meta property="og:url" content="{{ $seo['canonical'] }}">
        @if (filled($seo['description'] ?? null))
            <meta property="og:description" content="{{ $seo['description'] }}">
        @endif
        @if (filled($seo['image'] ?? null))
            <meta property="og:image" content="{{ $seo['image'] }}">
        @endif
        <meta name="twitter:card" content="{{ filled($seo['image'] ?? null) ? 'summary_large_image' : 'summary' }}">
        <meta name="twitter:title" content="{{ $title }}">
        @if (filled($seo['description'] ?? null))
            <meta name="twitter:description" content="{{ $seo['description'] }}">
        @endif
        @if (filled($seo['image'] ?? null))
            <meta name="twitter:image" content="{{ $seo['image'] }}">
        @endif
    @endif
    @if (! $seo['noindex'] && ! empty($seo['schema']))
        <script type="application/ld+json">@json($seo['schema'])</script>
    @endif
    @if ($googleVerification)
        <meta name="google-site-verification" content="{{ $googleVerification }}">
    @endif
    @if ($bingVerification)
        <meta name="msvalidate.01" content="{{ $bingVerification }}">
    @endif
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
</head>

<body class="store-page">
    @include('partials.page-loader')

    <header class="site-header store-header">
        @if (filled($siteMarquee))
            <div class="store-announcement">
                <p class="container">{{ $siteMarquee }}</p>
            </div>
        @endif

        <div class="container store-header-inner">
            <a href="{{ route('home') }}" class="brand">{{ config('app.store_name') }}</a>

            @include('partials.product-search')

            <nav class="store-nav" aria-label="Store navigation">
                @auth
                    <a href="{{ route('orders.index') }}"><x-icon name="receipt" /> My orders</a>
                    <a href="{{ route('wishlist.index') }}"><x-icon name="heart" /> Wishlist</a>
                    <a href="{{ route('account.index') }}"><x-icon name="user" /> Account</a>
                    @if (auth()->user()->is_admin)
                        <a href="{{ route('admin.dashboard') }}"><x-icon name="grid" /> Admin</a>
                    @endif
                    <a href="{{ route('support.index') }}"><x-icon name="message" /> Help</a>
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit"><x-icon name="logout" /> Logout</button>
                    </form>
                @else
                    <a href="{{ route('support.index') }}"><x-icon name="message" /> Help</a>
                    <a href="{{ route('login') }}"><x-icon name="login" /> Login</a>
                @endauth
                <a href="{{ route('cart.index') }}" class="store-cart" aria-label="Cart ({{ $cartCount }})">
                    <x-icon name="cart" />
                    <span>Cart</span>
                    <span class="store-cart-count">{{ $cartCount }}</span>
                </a>
            </nav>
        </div>
    </header>

    <main class="container">
        @if (session('success'))
            <div class="flash">{{ session('success') }}</div>
        @endif

        @if (session('error'))
            <div class="flash error">{{ session('error') }}</div>
        @endif

        @yield('content')
    </main>

    <footer class="site-footer">
        <div class="container">
            <div class="store-footer-top">
                <a href="{{ route('home') }}" class="brand">{{ config('app.store_name') }}</a>
                <nav class="store-footer-nav" aria-label="Footer navigation">
                    <a href="{{ route('home') }}"><x-icon name="store" /> Shop</a>
                    <a href="{{ route('cart.index') }}"><x-icon name="cart" /> Cart</a>
                    @auth
                        <a href="{{ route('orders.index') }}"><x-icon name="receipt" /> My orders</a>
                        <a href="{{ route('wishlist.index') }}"><x-icon name="heart" /> Wishlist</a>
                        <a href="{{ route('account.index') }}"><x-icon name="user" /> Account</a>
                    @else
                        <a href="{{ route('login') }}"><x-icon name="login" /> Login</a>
                    @endauth
                    <a href="{{ route('support.index') }}"><x-icon name="message" /> Help &amp; support</a>
                    @foreach ($footerPages as $footerPage)
                        <a href="{{ route('pages.show', ['page' => $footerPage->slug]) }}">{{ $footerPage->title }}</a>
                    @endforeach
                    @if ($marketingConfigured)
                        <button type="button" id="marketing-preferences" class="footer-preferences" hidden>Cookie preferences</button>
                    @endif
                </nav>
            </div>
            <p class="store-footer-copyright">&copy; {{ date('Y') }} {{ config('app.store_name') }}. All rights reserved.</p>
        </div>
    </footer>
    @if ($marketingConfigured)
        @include('partials.marketing-consent')
    @endif
    @unless (request()->routeIs('support.index'))
        @include('partials.support-widget')
    @endunless
    <script src="{{ asset('js/support.js') }}" defer></script>
    @stack('scripts')
</body>

</html>
