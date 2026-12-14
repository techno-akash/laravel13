@if ($products->isEmpty())
    <p class="store-search-message" role="status">No products found.</p>
@else
    <ul class="store-search-list" aria-label="Matching products">
        @foreach ($products as $product)
            @php($image = $product->primaryImage())
            <li>
                <a href="{{ route('products.show', $product) }}" class="store-search-result">
                    <span class="store-search-thumbnail">
                        @if ($image)
                            <img src="{{ $image->url() }}" alt="" width="48" height="48">
                        @else
                            <x-icon name="image" />
                        @endif
                    </span>
                    <span class="store-search-product">
                        <span class="store-search-name">{{ $product->name }}</span>
                        <span class="store-search-price">@if ($product->isVariable()) From @endif${{ number_format((float) $product->price, 2) }}
                            @if ($product->originalPrice() !== null)
                                <del class="original-price">${{ number_format($product->originalPrice(), 2) }}</del>
                            @endif
                        </span>
                    </span>
                </a>
            </li>
        @endforeach
    </ul>
    <a href="{{ route('home', ['q' => $search]) }}" class="store-search-all">View all results <x-icon name="forward" /></a>
@endif
