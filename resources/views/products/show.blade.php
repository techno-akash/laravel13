@extends('layouts.app')

@section('title', $product->name)

@section('content')
    @php
        $primary = $product->primaryImage();
        $isVariable = $product->isVariable();
        $groups = $product->attributeValues->groupBy('attribute_id');
        $usedIds = $variations->flatMap(fn ($variation) => $variation->attributeValues->modelKeys())->unique();
        $variationGroups = $groups->map(fn ($values) => $values->whereIn('id', $usedIds));
        [$specifications, $choices] = $variationGroups->partition(fn ($values) => $values->count() === 1);
        $variationImages = $variations->filter(fn ($variation) => $variation->image_path);
        $variationData = $variations->map(fn ($variation) => [
            'id' => $variation->id,
            'price' => (float) $variation->price,
            'compare_at_price' => $variation->originalPrice(),
            'stock' => $variation->stock,
            'values' => $variation->attributeValues->modelKeys(),
        ])->values();
    @endphp

    <x-breadcrumbs :items="array_values(array_filter([
        ['label' => 'Home', 'url' => route('home')],
        $product->category ? ['label' => $product->category->name, 'url' => route('home', ['category' => $product->category->slug])] : null,
        ['label' => $product->name],
    ]))" />

    <div class="page-head">
        <a href="{{ route('home') }}" class="btn ghost"><x-icon name="back" /> Back to shop</a>

        @auth
            @if (auth()->user()->is_admin)
                <a href="{{ route('admin.products.edit', $product) }}" class="btn primary"><x-icon name="edit" /> Edit product</a>
            @endif
        @endauth
    </div>

    <div class="product-detail">
        <div class="product-media">
            <img id="main-image" @if ($primary) src="{{ $primary->url() }}" @else hidden @endif
                alt="{{ $product->name }}" class="main-image">
            <div id="main-image-placeholder" class="main-image-placeholder" @if ($primary) hidden @endif></div>

            @if ($product->images->count() > 1 || $variationImages->isNotEmpty())
                <div class="gallery" role="group" aria-label="Product photos">
                    @foreach ($product->images as $image)
                        <button type="button" @class(['gallery-item', 'active' => $primary?->is($image)])
                            data-src="{{ $image->url() }}" aria-pressed="{{ $primary?->is($image) ? 'true' : 'false' }}"
                            aria-label="View image {{ $loop->iteration }}">
                            <img src="{{ $image->url() }}" alt="" loading="lazy">
                        </button>
                    @endforeach
                    @foreach ($variationImages as $variation)
                        @php($optionLabel = $variation->optionLabel())
                        <button type="button" class="gallery-item" data-src="{{ $variation->url() }}"
                            data-variation-id="{{ $variation->id }}" aria-pressed="false"
                            aria-label="Select {{ $optionLabel }}" title="{{ $optionLabel }}">
                            <img src="{{ $variation->url() }}" alt="" loading="lazy">
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="product-info">
            <h1>{{ $product->name }}</h1>
            @auth
                @php($saved = in_array($product->id, $wishlistIds ?? [], true))
                <form action="{{ $saved ? route('wishlist.destroy', $product) : route('wishlist.store', $product) }}" method="POST" style="margin:0 0 10px;">
                    @csrf
                    @if ($saved)
                        @method('DELETE')
                    @endif
                    <button type="submit" class="btn small ghost">
                        <x-icon name="heart" /> {{ $saved ? 'Remove from wishlist' : 'Add to wishlist' }}
                    </button>
                </form>
            @endauth
            <a class="product-rating-link" href="#reviews">
                <span aria-hidden="true">★</span>
                @if ($reviews->total())
                    {{ number_format($averageRating, 1) }} / 5 · {{ $reviews->total() }} {{ Str::plural('review', $reviews->total()) }}
                @else
                    No reviews yet
                @endif
            </a>
            <p>{{ $product->description }}</p>

            @if ($isVariable && $variations->isEmpty())
                <p class="price" style="font-size:24px;">${{ number_format((float) $product->price, 2) }}</p>
                <p class="badge">Out of stock</p>
            @elseif ($isVariable)
                <div class="variation-picker">
                    @if ($specifications->isNotEmpty())
                        <dl class="product-specifications">
                            @foreach ($specifications as $values)
                                @php($value = $values->first())
                                <div>
                                    <dt>{{ $value->attribute->name }}</dt>
                                    <dd>
                                        @if ($value->attribute->type === 'color' && $value->hex)
                                            <span class="swatch" style="background:{{ $value->hex }}"></span>
                                        @endif
                                        {{ $value->value }}
                                    </dd>
                                </div>
                            @endforeach
                        </dl>
                    @endif

                    @if ($choices->isNotEmpty())
                        <div class="product-choices">
                            @foreach ($choices as $attributeId => $values)
                                @php($attribute = $values->first()->attribute)
                                <fieldset class="product-choice">
                                    <legend>{{ $attribute->name }}</legend>
                                    <div class="product-choice-options">
                                        @foreach ($values as $value)
                                            <label class="product-choice-option">
                                                <input type="radio" name="option-{{ $attributeId }}" value="{{ $value->id }}"
                                                    @checked($initialVariation->attributeValues->contains($value))>
                                                <span class="product-choice-label">
                                                    @if ($attribute->type === 'color' && $value->hex)
                                                        <span class="swatch" style="background:{{ $value->hex }}"></span>
                                                    @endif
                                                    {{ $value->value }}
                                                </span>
                                            </label>
                                        @endforeach
                                    </div>
                                </fieldset>
                            @endforeach
                        </div>
                    @endif

                    <div class="variation-purchase">
                        <p class="price">
                            <span id="variation-price">${{ number_format((float) $initialVariation->price, 2) }}</span>
                            <del id="variation-original-price" class="original-price" @if ($initialVariation->originalPrice() === null) hidden @endif>
                                @if ($initialVariation->originalPrice() !== null)
                                    ${{ number_format($initialVariation->originalPrice(), 2) }}
                                @endif
                            </del>
                        </p>
                        <form action="{{ route('cart.add', $product) }}" method="POST" class="qty-form">
                            @csrf
                            <input type="hidden" name="variation_id" id="variation-id" value="">
                            <input type="number" name="quantity" id="variation-qty" aria-label="Quantity"
                                value="1" min="1" max="{{ $product->stock }}">
                            <button type="submit" class="btn primary" id="variation-add" disabled><x-icon name="cart" /> Add to cart</button>
                        </form>
                    </div>
                    <p class="muted variation-stock" id="variation-stock" role="status">
                        {{ $initialVariation->inStock() ? $initialVariation->stock.' in stock' : 'Out of stock' }}
                    </p>
                </div>
            @else
                <p class="price" style="font-size:24px;">
                    ${{ number_format((float) $product->price, 2) }}
                    @if ($product->originalPrice() !== null)
                        <del class="original-price">${{ number_format($product->originalPrice(), 2) }}</del>
                    @endif
                </p>
                <p class="muted">Stock: {{ $product->stock }}</p>

                @if ($product->attributeValues->isNotEmpty())
                    <div class="product-attrs">
                        @foreach ($groups as $values)
                            <div class="attr-block">
                                <div class="attr-name">{{ $values->first()->attribute->name }}</div>
                                <div class="attr-values">
                                    @foreach ($values as $value)
                                        <span class="attr-chip">
                                            @if ($value->attribute->type === 'color')
                                                <span class="swatch" style="background:{{ $value->hex ?: '#e5e7eb' }}"></span>
                                            @endif
                                            {{ $value->value }}
                                        </span>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                @if ($product->inStock())
                    <form action="{{ route('cart.add', $product) }}" method="POST" class="qty-form" style="margin-top:16px;">
                        @csrf
                        <input type="number" name="quantity" value="1" min="1" max="{{ $product->stock }}">
                        <button type="submit" class="btn primary"><x-icon name="cart" /> Add to cart</button>
                    </form>
                @else
                    <p class="badge">Out of stock</p>
                @endif
            @endif
            <ul class="product-trust" aria-label="Shopping benefits">
                <li><x-icon name="check" /> Secure checkout</li>
                <li><x-icon name="package" /> Fast dispatch</li>
                <li><x-icon name="refresh" /> Easy returns</li>
            </ul>
        </div>
    </div>

    @include('products.reviews')

    @if ($related->isNotEmpty())
        <section class="section">
            <h2>Related products</h2>
            <div class="grid">
                @foreach ($related as $item)
                    @include('partials.product-card', ['product' => $item])
                @endforeach
            </div>
        </section>
    @endif

    @if ($recentlyViewed->isNotEmpty())
        <section class="section">
            <h2>Recently viewed</h2>
            <div class="grid">
                @foreach ($recentlyViewed as $item)
                    @include('partials.product-card', ['product' => $item])
                @endforeach
            </div>
        </section>
    @endif

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const main = document.getElementById('main-image');
            const placeholder = document.getElementById('main-image-placeholder');
            const thumbnails = Array.from(document.querySelectorAll('.product-media .gallery-item'));
            const primaryImage = {{ Js::from($primary?->url()) }};
            const primaryThumbnail = thumbnails.find(thumbnail => !thumbnail.dataset.variationId && thumbnail.dataset.src === primaryImage);

            function showImage(source, activeThumbnail) {
                main.hidden = !source;
                placeholder.hidden = Boolean(source);

                if (source) {
                    main.src = source;
                } else {
                    main.removeAttribute('src');
                }

                for (const thumbnail of thumbnails) {
                    const active = thumbnail === activeThumbnail;
                    thumbnail.classList.toggle('active', active);
                    thumbnail.setAttribute('aria-pressed', String(active));
                }
            }

            for (const thumbnail of thumbnails.filter(item => !item.dataset.variationId)) {
                thumbnail.addEventListener('click', () => showImage(thumbnail.dataset.src, thumbnail));
            }

            const picker = document.querySelector('.variation-picker');
            if (!picker) {
                return;
            }

            const variations = {{ Js::from($variationData) }};
            const variationThumbnails = new Map(thumbnails.filter(thumbnail => thumbnail.dataset.variationId)
                .map(thumbnail => [Number(thumbnail.dataset.variationId), thumbnail]));
            const optionGroups = Array.from(picker.querySelectorAll('.product-choice'), group =>
                Array.from(group.querySelectorAll('input[type="radio"]'))
            );
            const price = document.getElementById('variation-price');
            const originalPrice = document.getElementById('variation-original-price');
            const stock = document.getElementById('variation-stock');
            const id = document.getElementById('variation-id');
            const quantity = document.getElementById('variation-qty');
            const addButton = document.getElementById('variation-add');

            function selectVariation(variation) {
                let compatible = variations;

                for (const options of optionGroups) {
                    for (const option of options) {
                        const value = Number(option.value);
                        const visible = compatible.some(candidate => candidate.values.includes(value));
                        option.closest('label').hidden = option.disabled = !visible;
                        option.checked = variation.values.includes(value);
                    }

                    const selected = Number(options.find(option => option.checked).value);
                    compatible = compatible.filter(candidate => candidate.values.includes(selected));
                }

                const available = variation.stock > 0;
                price.textContent = '$' + variation.price.toFixed(2);
                originalPrice.hidden = variation.compare_at_price === null;
                originalPrice.textContent = variation.compare_at_price === null ? '' : '$' + variation.compare_at_price.toFixed(2);
                stock.textContent = available ? variation.stock + ' in stock' : 'Out of stock';
                id.value = variation.id;
                addButton.disabled = quantity.disabled = !available;

                if (available) {
                    quantity.max = variation.stock;
                    if (Number(quantity.value) > variation.stock) {
                        quantity.value = variation.stock;
                    }
                }

                const thumbnail = variationThumbnails.get(variation.id);
                showImage(thumbnail ? thumbnail.dataset.src : primaryImage, thumbnail || primaryThumbnail);
            }

            picker.addEventListener('change', function (event) {
                const groupIndex = optionGroups.findIndex(options => options.includes(event.target));
                if (groupIndex === -1) {
                    return;
                }

                const selectedValues = optionGroups.map(options => Number(options.find(option => option.checked).value));
                const requiredValues = selectedValues.slice(0, groupIndex + 1);
                const candidates = variations.filter(variation => requiredValues.every(value => variation.values.includes(value)));
                const remaining = selectedValues.slice(groupIndex + 1);
                const matching = candidates.filter(variation => remaining.every(value => variation.values.includes(value)));

                selectVariation(matching.find(variation => variation.stock > 0) ?? matching[0]
                    ?? candidates.find(variation => variation.stock > 0) ?? candidates[0]);
            });

            for (const [variationId, thumbnail] of variationThumbnails) {
                const variation = variations.find(item => item.id === variationId);
                thumbnail.addEventListener('click', () => selectVariation(variation));
            }

            selectVariation(variations.find(variation => variation.id === {{ Js::from($initialVariation?->id) }}));
        });
    </script>
@endsection
