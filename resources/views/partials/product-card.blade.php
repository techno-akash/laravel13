@php($image = $product->primaryImage())

<article class="card">
    @if ($product->isOnSale())
        <span class="badge card-badge card-badge-sale">Sale</span>
    @elseif ($product->isLowStock())
        <span class="badge card-badge card-badge-stock">Only {{ $product->stock }} left</span>
    @endif

    @auth
        @php($saved = in_array($product->id, $wishlistIds ?? [], true))
        <form action="{{ $saved ? route('wishlist.destroy', $product) : route('wishlist.store', $product) }}" method="POST" class="card-wishlist">
            @csrf
            @if ($saved)
                @method('DELETE')
            @endif
            <button type="submit" @class(['wishlist-button', 'is-saved' => $saved])
                aria-label="{{ $saved ? 'Remove '.$product->name.' from wishlist' : 'Add '.$product->name.' to wishlist' }}"
                title="{{ $saved ? 'Remove from wishlist' : 'Add to wishlist' }}">
                <x-icon name="heart" />
            </button>
        </form>
    @endauth

    <a href="{{ route('products.show', $product) }}" @class(['card-media', 'card-media--placeholder' => ! $image]) aria-label="{{ $product->name }}">
        @if ($image)
            <img src="{{ $image->url() }}" alt="{{ $product->name }}" loading="lazy">
        @else
            <x-icon name="image" />
        @endif
    </a>

    <div class="card-body">
        <a href="{{ route('products.show', $product) }}" class="card-title">{{ $product->name }}</a>
        @if (($showDescription ?? false) && filled($product->description))
            <p class="card-description">{{ Illuminate\Support\Str::limit($product->description, 105, '…', preserveWords: true) }}</p>
        @endif
        <p class="price">
            @if ($product->isVariable())
                <span class="card-price-prefix">From</span>
            @endif
            ${{ number_format((float) $product->price, 2) }}
            @if ($product->originalPrice() !== null)
                <del class="original-price">${{ number_format($product->originalPrice(), 2) }}</del>
            @endif
        </p>

        <div class="card-action">
            @if ($product->isVariable())
                <a href="{{ route('products.show', $product) }}" class="btn primary block">View options <x-icon name="forward" /></a>
            @elseif ($product->inStock())
                <form action="{{ route('cart.add', $product) }}" method="POST">
                    @csrf
                    <input type="hidden" name="quantity" value="1">
                    <button type="submit" class="btn primary block"><x-icon name="cart" /> Add to cart</button>
                </form>
            @else
                <span class="badge">Out of stock</span>
            @endif
        </div>
    </div>
</article>
