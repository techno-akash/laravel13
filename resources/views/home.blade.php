@extends('layouts.app')

@section('title', 'Shop')

@section('content')
    @php
        $hasCatalogFilters = $search !== '' || $minPrice !== null || $maxPrice !== null || $inStock || filled($sort);
        $breadcrumbItems = [
            ['label' => 'Home', 'url' => ($category || $search !== '' || $hasCatalogFilters) ? route('home') : null],
        ];
        if ($category) {
            $breadcrumbItems[] = [
                'label' => $category->name,
                'url' => $search !== '' || $hasCatalogFilters ? route('home', ['category' => $category->slug]) : null,
            ];
        }
        if ($search !== '') {
            $breadcrumbItems[] = ['label' => 'Search results'];
        }
        $sortLabels = [
            '' => 'Newest',
            'newest' => 'Newest',
            'price-asc' => 'Price: Low to High',
            'price-desc' => 'Price: High to Low',
            'name' => 'Name A–Z',
        ];
        $formattedMinPrice = $minPrice !== null ? number_format($minPrice, 2, '.', '') : null;
        $formattedMaxPrice = $maxPrice !== null ? number_format($maxPrice, 2, '.', '') : null;
        $currentFilters = array_filter([
            'q' => $search !== '' ? $search : null,
            'category' => $category?->slug,
            'sort' => filled($sort) ? $sort : null,
            'min_price' => $formattedMinPrice,
            'max_price' => $formattedMaxPrice,
            'in_stock' => $inStock ? '1' : null,
        ], fn ($value) => $value !== null && $value !== '');
        $parametersWithout = function (array $keys) use ($currentFilters): array {
            return array_filter(
                array_diff_key($currentFilters, array_flip($keys)),
                fn ($value) => $value !== null && $value !== '',
            );
        };
        $clearFiltersUrl = route('home', array_filter([
            'q' => $search !== '' ? $search : null,
            'category' => $category?->slug,
        ]));
        $activeFilters = [];
        if ($search !== '') {
            $activeFilters[] = [
                'label' => 'Search: “'.$search.'”',
                'remove' => route('home', $parametersWithout(['q'])),
            ];
        }
        if ($category) {
            $activeFilters[] = [
                'label' => 'Category: '.$category->name,
                'remove' => route('home', $parametersWithout(['category'])),
            ];
        }
        if ($minPrice !== null || $maxPrice !== null) {
            $priceLabel = match (true) {
                $minPrice !== null && $maxPrice !== null => '$'.number_format($minPrice, 2).' – $'.number_format($maxPrice, 2),
                $minPrice !== null => 'From $'.number_format($minPrice, 2),
                default => 'Up to $'.number_format($maxPrice, 2),
            };
            $activeFilters[] = [
                'label' => 'Price: '.$priceLabel,
                'remove' => route('home', $parametersWithout(['min_price', 'max_price'])),
            ];
        }
        if ($inStock) {
            $activeFilters[] = [
                'label' => 'In stock only',
                'remove' => route('home', $parametersWithout(['in_stock'])),
            ];
        }
        if (filled($sort)) {
            $activeFilters[] = [
                'label' => 'Sort: '.($sortLabels[$sort] ?? ucfirst($sort)),
                'remove' => route('home', $parametersWithout(['sort'])),
            ];
        }
    @endphp
    <x-breadcrumbs :items="$breadcrumbItems" />
    @if ($categories->isNotEmpty() || $category)
        @php($searchParameters = $search === '' ? [] : ['q' => $search])
        <nav class="catalog-categories" aria-label="Shop by category">
            <a href="{{ route('home', $searchParameters) }}" @if (! $category) aria-current="page" @endif>All products</a>
            @foreach ($categories as $option)
                <a href="{{ route('home', $searchParameters + ['category' => $option->slug]) }}"
                    @if ($category?->is($option)) aria-current="page" @endif>{{ $option->name }}</a>
            @endforeach
        </nav>
    @endif

    @if ($featured->isNotEmpty())
        @php($spotlight = $featured->first())
        @php($spotlightImage = $spotlight->primaryImage())
        <section class="catalog-section catalog-hero-section" aria-labelledby="featured-heading">
            <div @class(['catalog-banner', 'catalog-banner--no-media' => ! $spotlightImage])>
                <div class="catalog-banner-copy">
                    <p class="catalog-banner-label"><span class="catalog-banner-dot" aria-hidden="true"></span> Featured products</p>
                    <h1 id="featured-heading">{{ $banner->get('banner_title') ?: $spotlight->name }}</h1>
                    @if (filled($banner->get('banner_description') ?: $spotlight->description))
                        <p class="catalog-banner-description">{{ Illuminate\Support\Str::limit($banner->get('banner_description') ?: $spotlight->description, 160, '…', preserveWords: true) }}</p>
                    @endif
                    <div class="catalog-banner-actions">
                        <a href="{{ route('products.show', $spotlight) }}" class="btn banner-cta">Shop now <x-icon name="forward" /></a>
                        <a href="#catalog-heading" class="btn banner-cta-secondary">Browse all products</a>
                    </div>
                    <ul class="catalog-banner-trust" aria-label="Shopping benefits">
                        <li><x-icon name="check" /> Secure checkout</li>
                        <li><x-icon name="package" /> Fast dispatch</li>
                        <li><x-icon name="refresh" /> Easy returns</li>
                    </ul>
                </div>
                @if ($spotlightImage)
                    <a href="{{ route('products.show', $spotlight) }}" class="catalog-banner-media" aria-label="{{ $spotlight->name }}">
                        <span class="catalog-banner-media-badge">Trending now</span>
                        <img src="{{ $spotlightImage->url() }}" alt="" fetchpriority="high">
                        <span class="catalog-banner-media-caption">
                            <span class="catalog-banner-media-name">{{ $spotlight->name }}</span>
                            <span class="catalog-banner-media-price">${{ number_format((float) $spotlight->price, 2) }}</span>
                        </span>
                    </a>
                @endif
            </div>
            @if ($featured->count() > 1)
                <div class="catalog-featured-head">
                    <h2>More from the collection</h2>
                    <a href="#catalog-heading">View all products <x-icon name="forward" /></a>
                </div>
                <div class="grid featured-grid catalog-featured">
                    @foreach ($featured->skip(1) as $product)
                        @include('partials.product-card', ['product' => $product, 'showDescription' => true])
                    @endforeach
                </div>
            @endif
        </section>
    @endif

    @if ($search === '' && $category === null)
        <section class="store-benefits" aria-label="Why shop with us">
            <div class="store-benefit">
                <span class="store-benefit-icon"><x-icon name="check" /></span>
                <div><strong>Secure checkout</strong><span>Safe, encrypted payments</span></div>
            </div>
            <div class="store-benefit">
                <span class="store-benefit-icon"><x-icon name="package" /></span>
                <div><strong>Fast dispatch</strong><span>Orders packed with care</span></div>
            </div>
            <div class="store-benefit">
                <span class="store-benefit-icon"><x-icon name="refresh" /></span>
                <div><strong>Easy returns</strong><span>Request returns online</span></div>
            </div>
            <div class="store-benefit">
                <span class="store-benefit-icon"><x-icon name="message" /></span>
                <div><strong>Real support</strong><span>Help when you need it</span></div>
            </div>
        </section>
    @endif

    <section class="catalog-section" aria-labelledby="catalog-heading">
        <div class="catalog-toolbar">
            <div class="catalog-heading">
                @if ($featured->isEmpty())
                    <h1 id="catalog-heading">{{ $category?->name ?? ($search === '' ? 'All products' : 'Search results') }}</h1>
                @else
                    <h2 id="catalog-heading">{{ $category?->name ?? ($search === '' ? 'All products' : 'Search results') }}</h2>
                @endif
                <div class="catalog-heading-meta">
                    @if ($search !== '')
                        <span>“{{ $search }}”</span>
                    @endif
                    @if ($products->isNotEmpty())
                        <span class="catalog-results" role="status">Showing {{ $products->firstItem() }}–{{ $products->lastItem() }} of {{ $products->total() }} {{ $products->total() === 1 ? 'product' : 'products' }}</span>
                    @endif
                </div>
            </div>
            <button type="button" class="btn small catalog-filter-toggle" data-catalog-filter-toggle
                aria-controls="catalog-filters" aria-expanded="true">
                <x-icon name="filter" /> Filters
                @if (count($activeFilters) > 0)
                    <span class="catalog-filter-count">{{ count($activeFilters) }}</span>
                @endif
            </button>
        </div>

        <form method="GET" action="{{ route('home') }}" id="catalog-filters" class="catalog-filters"
            aria-label="Filter and sort products" data-catalog-filters>
            @if ($search !== '')
                <input type="hidden" name="q" value="{{ $search }}">
            @endif
            @if ($category)
                <input type="hidden" name="category" value="{{ $category->slug }}">
            @endif
            <div class="catalog-filter-head">
                <span class="catalog-filter-title"><x-icon name="filter" /> Filter &amp; sort</span>
                <span class="catalog-filter-head-note">
                    {{ count($activeFilters) > 0 ? count($activeFilters).' active' : 'Refine your results' }}
                </span>
            </div>
            <div class="catalog-filter-body">
                <div class="catalog-filter-controls">
                    <label class="catalog-field">
                        <span class="catalog-field-label">Sort by</span>
                        <select name="sort">
                            <option value="">Newest</option>
                            <option value="price-asc" @selected($sort === 'price-asc')>Price: Low to High</option>
                            <option value="price-desc" @selected($sort === 'price-desc')>Price: High to Low</option>
                            <option value="name" @selected($sort === 'name')>Name A–Z</option>
                        </select>
                    </label>
                    <fieldset class="catalog-field catalog-field-price">
                        <legend class="catalog-field-label">Price range</legend>
                        <div class="catalog-price-inputs">
                            <div class="catalog-price-input">
                                <span aria-hidden="true">$</span>
                                <input type="number" name="min_price" min="0" step="0.01"
                                    value="{{ $formattedMinPrice }}" placeholder="Min" aria-label="Minimum price">
                            </div>
                            <span class="catalog-price-sep" aria-hidden="true">–</span>
                            <div class="catalog-price-input">
                                <span aria-hidden="true">$</span>
                                <input type="number" name="max_price" min="0" step="0.01"
                                    value="{{ $formattedMaxPrice }}" placeholder="Max" aria-label="Maximum price">
                            </div>
                        </div>
                        @error('min_price')
                            <p class="catalog-field-error" role="alert">{{ $message }}</p>
                        @enderror
                        @error('max_price')
                            <p class="catalog-field-error" role="alert">{{ $message }}</p>
                        @enderror
                    </fieldset>
                    <label class="catalog-toggle">
                        <input type="checkbox" name="in_stock" value="1" @checked($inStock)>
                        <span class="catalog-toggle-track" aria-hidden="true"></span>
                        <span>In stock only</span>
                    </label>
                    <div class="catalog-filter-actions">
                        <button type="submit" class="btn small primary">Apply filters</button>
                        @if ($hasCatalogFilters)
                            <a href="{{ $clearFiltersUrl }}" class="btn small ghost">Clear filters</a>
                        @endif
                    </div>
                </div>
            </div>
        </form>

        @if (count($activeFilters) > 0)
            <div class="catalog-active-filters" aria-label="Active filters">
                <span class="catalog-active-label">Active</span>
                @foreach ($activeFilters as $activeFilter)
                    <a href="{{ $activeFilter['remove'] }}" class="catalog-chip"
                        aria-label="Remove {{ $activeFilter['label'] }} filter">
                        <span>{{ $activeFilter['label'] }}</span>
                        <x-icon name="close" />
                    </a>
                @endforeach
                <a href="{{ $clearFiltersUrl }}" class="catalog-clear-link">Clear all</a>
            </div>
        @endif

        @if ($products->isEmpty())
            <div class="catalog-empty">
                <x-icon name="search" />
                <h3>No products found.</h3>
                <p class="muted">Try changing your search or filters to see more products.</p>
                @if ($hasCatalogFilters)
                    <a href="{{ $clearFiltersUrl }}" class="btn small">Clear filters</a>
                @elseif ($category)
                    <a href="{{ route('home', $search !== '' ? ['q' => $search] : []) }}" class="btn small">View all products</a>
                @endif
            </div>
        @else
            <div class="grid catalog-grid">
                @foreach ($products as $product)
                    @include('partials.product-card', ['product' => $product, 'showDescription' => true])
                @endforeach
            </div>

            @if ($products->hasPages())
                <div class="pagination">
                    {{ $products->links() }}
                </div>
            @endif
        @endif
    </section>
@endsection

@push('scripts')
    <script>
        (() => {
            const scrollKey = 'catalog-filter-scroll-y';
            const mobileQuery = window.matchMedia('(max-width: 760px)');
            let activeController = null;

            const restoreFallbackScroll = () => {
                const saved = sessionStorage.getItem(scrollKey);
                if (saved === null) {
                    return;
                }
                sessionStorage.removeItem(scrollKey);
                const top = Number(saved);
                if (!Number.isFinite(top) || top <= 0) {
                    return;
                }
                window.scrollTo(0, top);
                requestAnimationFrame(() => window.scrollTo(0, top));
            };

            const syncFilterLayout = () => {
                const form = document.querySelector('[data-catalog-filters]');
                const toggle = document.querySelector('[data-catalog-filter-toggle]');
                if (!form) {
                    return;
                }
                const expanded = !mobileQuery.matches;
                form.classList.toggle('is-collapsed', !expanded);
                toggle?.setAttribute('aria-expanded', String(expanded));
            };

            const syncHead = (newDoc) => {
                document.title = newDoc.title;
                ['meta[name="description"]', 'meta[name="robots"]', 'link[rel="canonical"]'].forEach((selector) => {
                    const next = newDoc.head.querySelector(selector);
                    const current = document.head.querySelector(selector);
                    if (!next) {
                        current?.remove();
                        return;
                    }
                    const node = document.importNode(next, true);
                    if (current) {
                        current.replaceWith(node);
                    } else {
                        document.head.appendChild(node);
                    }
                });
            };

            const buildFilterUrl = (form) => {
                const params = new URLSearchParams();
                new FormData(form).forEach((value, key) => {
                    const normalized = typeof value === 'string' ? value.trim() : String(value);
                    if (normalized !== '') {
                        params.append(key, normalized);
                    }
                });
                const url = new URL(form.action, window.location.origin);
                url.search = params.toString();
                return url.href;
            };

            const loadCatalog = async (url, { push = true, scrollTo = null } = {}) => {
                const preservedScroll = window.scrollY;
                activeController?.abort();
                const controller = new AbortController();
                activeController = controller;
                const main = document.querySelector('main');
                if (!main) {
                    window.location.assign(url);
                    return;
                }
                main.classList.add('is-loading');
                main.setAttribute('aria-busy', 'true');

                try {
                    const response = await fetch(url, {
                        headers: { Accept: 'text/html' },
                        credentials: 'same-origin',
                        signal: controller.signal,
                    });
                    if (!response.ok) {
                        throw new Error('Catalog request failed');
                    }
                    const html = await response.text();
                    const newDoc = new DOMParser().parseFromString(html, 'text/html');
                    const newMain = newDoc.querySelector('main');
                    if (!newMain) {
                        throw new Error('Catalog response is incomplete');
                    }
                    const finalUrl = response.url || url;
                    if (push && finalUrl !== window.location.href) {
                        history.replaceState({ ...(history.state || {}), catalogScrollY: preservedScroll }, '', window.location.href);
                        history.pushState({ catalog: true, catalogScrollY: preservedScroll }, '', finalUrl);
                    }
                    main.innerHTML = newMain.innerHTML;
                    syncHead(newDoc);
                    syncFilterLayout();
                    const restored = scrollTo !== null ? scrollTo : preservedScroll;
                    window.scrollTo(0, restored);
                    requestAnimationFrame(() => window.scrollTo(0, restored));
                } catch (error) {
                    if (error.name === 'AbortError') {
                        return;
                    }
                    sessionStorage.setItem(scrollKey, String(preservedScroll));
                    window.location.assign(url);
                } finally {
                    if (activeController === controller) {
                        activeController = null;
                        main.classList.remove('is-loading');
                        main.removeAttribute('aria-busy');
                    }
                }
            };

            restoreFallbackScroll();
            syncFilterLayout();
            mobileQuery.addEventListener?.('change', syncFilterLayout);

            document.addEventListener('submit', (event) => {
                const form = event.target.closest('[data-catalog-filters]');
                if (!form) {
                    return;
                }
                event.preventDefault();
                loadCatalog(buildFilterUrl(form));
            });

            document.addEventListener('change', (event) => {
                const form = event.target.closest('[data-catalog-filters]');
                if (!form || !event.target.matches('select[name="sort"], input[name="in_stock"]')) {
                    return;
                }
                loadCatalog(buildFilterUrl(form));
            });

            document.addEventListener('click', (event) => {
                const toggle = event.target.closest('[data-catalog-filter-toggle]');
                if (toggle) {
                    const form = document.querySelector('[data-catalog-filters]');
                    if (form) {
                        const expanded = form.classList.contains('is-collapsed');
                        form.classList.toggle('is-collapsed', !expanded);
                        toggle.setAttribute('aria-expanded', String(expanded));
                    }
                    return;
                }

                const link = event.target.closest('a[href]');
                if (!link || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey
                    || event.shiftKey || event.altKey || (link.target && link.target !== '_self')
                    || link.hasAttribute('download')) {
                    return;
                }
                if (!link.closest('.catalog-categories, .catalog-filters, .catalog-active-filters, .catalog-empty, .pagination')) {
                    return;
                }
                const url = new URL(link.href, window.location.origin);
                if (url.origin !== window.location.origin) {
                    return;
                }
                event.preventDefault();
                loadCatalog(url.href);
            });

            window.addEventListener('popstate', (event) => {
                const targetScroll = event.state && Number.isFinite(event.state.catalogScrollY)
                    ? event.state.catalogScrollY
                    : 0;
                loadCatalog(window.location.href, { push: false, scrollTo: targetScroll });
            });
        })();
    </script>
@endpush
