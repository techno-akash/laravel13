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
        <section class="catalog-section" aria-labelledby="featured-heading">
            <div class="catalog-banner">
                <div class="catalog-banner-copy">
                    <p class="catalog-banner-label">Featured products</p>
                    <h1 id="featured-heading">{{ $banner->get('banner_title') ?: $spotlight->name }}</h1>
                    @if (filled($banner->get('banner_description') ?: $spotlight->description))
                        <p class="catalog-banner-description">{{ Illuminate\Support\Str::limit($banner->get('banner_description') ?: $spotlight->description, 160, '…', preserveWords: true) }}</p>
                    @endif
                    <a href="{{ route('products.show', $spotlight) }}" class="btn">View product <x-icon name="forward" /></a>
                </div>
                @if ($spotlightImage)
                    <a href="{{ route('products.show', $spotlight) }}" class="catalog-banner-media" aria-label="{{ $spotlight->name }}">
                        <img src="{{ $spotlightImage->url() }}" alt="" fetchpriority="high">
                    </a>
                @endif
            </div>
            @if ($featured->count() > 1)
                <div class="grid featured-grid catalog-featured">
                    @foreach ($featured->skip(1) as $product)
                        @include('partials.product-card', ['product' => $product, 'showDescription' => true])
                    @endforeach
                </div>
            @endif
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
            const form = document.querySelector('[data-catalog-filters]');
            const toggle = document.querySelector('[data-catalog-filter-toggle]');
            const scrollKey = 'catalog-filter-scroll-y';
            if (!form) {
                return;
            }

            const restoreScroll = () => {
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

            const rememberScroll = () => {
                sessionStorage.setItem(scrollKey, String(window.scrollY));
            };

            const mobileQuery = window.matchMedia('(max-width: 760px)');
            const setExpanded = (expanded) => {
                form.classList.toggle('is-collapsed', !expanded);
                toggle?.setAttribute('aria-expanded', String(expanded));
            };
            const syncLayout = () => setExpanded(!mobileQuery.matches);

            restoreScroll();
            syncLayout();
            mobileQuery.addEventListener?.('change', syncLayout);
            toggle?.addEventListener('click', () => {
                setExpanded(form.classList.contains('is-collapsed'));
            });
            form.addEventListener('submit', rememberScroll);
            document.addEventListener('click', (event) => {
                const link = event.target.closest('a[href]');
                if (link && link.closest('.catalog-filters, .catalog-active-filters, .catalog-empty')) {
                    rememberScroll();
                }
            });
            form.querySelector('select[name="sort"]')?.addEventListener('change', () => form.requestSubmit());
            form.querySelector('input[name="in_stock"]')?.addEventListener('change', () => form.requestSubmit());
        })();
    </script>
@endpush
