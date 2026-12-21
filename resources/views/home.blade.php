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
        <div class="catalog-heading">
            @if ($featured->isEmpty())
                <h1 id="catalog-heading">{{ $category?->name ?? ($search === '' ? 'All products' : 'Search results') }}</h1>
            @else
                <h2 id="catalog-heading">{{ $category?->name ?? ($search === '' ? 'All products' : 'Search results') }}</h2>
            @endif
            @if ($search !== '')
                <span class="muted">“{{ $search }}”</span>
            @endif
        </div>

        <form method="GET" action="{{ route('home') }}" class="catalog-filters" aria-label="Filter and sort products">
            @if ($search !== '')
                <input type="hidden" name="q" value="{{ $search }}">
            @endif
            @if ($category)
                <input type="hidden" name="category" value="{{ $category->slug }}">
            @endif
            <label>
                <span>Sort</span>
                <select name="sort">
                    <option value="">Newest</option>
                    <option value="price-asc" @selected($sort === 'price-asc')>Price: Low to High</option>
                    <option value="price-desc" @selected($sort === 'price-desc')>Price: High to Low</option>
                    <option value="name" @selected($sort === 'name')>Name A–Z</option>
                </select>
            </label>
            <label>
                <span>Min price</span>
                <input type="number" name="min_price" min="0" step="0.01"
                    value="{{ $minPrice !== null ? number_format($minPrice, 2, '.', '') : '' }}" placeholder="0">
            </label>
            <label>
                <span>Max price</span>
                <input type="number" name="max_price" min="0" step="0.01"
                    value="{{ $maxPrice !== null ? number_format($maxPrice, 2, '.', '') : '' }}" placeholder="Any">
            </label>
            <label class="catalog-checkbox">
                <input type="checkbox" name="in_stock" value="1" @checked($inStock)>
                <span>In stock only</span>
            </label>
            <button type="submit" class="btn small">Apply</button>
            @if ($sort || $minPrice !== null || $maxPrice !== null || $inStock)
                <a href="{{ route('home', array_filter(['q' => $search !== '' ? $search : null, 'category' => $category?->slug])) }}"
                    class="btn small ghost">Clear filters</a>
            @endif
        </form>

        @if ($products->isEmpty())
            <p class="muted">No products found.</p>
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
