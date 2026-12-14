@if ($paginator->hasPages())
    <nav class="admin-pagination" aria-label="Pagination">
        @if ($paginator->firstItem() !== null)
            <p>{{ number_format($paginator->firstItem()) }}–{{ number_format($paginator->lastItem()) }} of {{ number_format($paginator->total()) }}</p>
        @endif

        <div class="admin-pagination-links">
            @if ($paginator->previousPageUrl())
                <a class="btn small ghost" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Previous page"><x-icon name="back" /></a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="admin-pagination-gap" aria-hidden="true">{{ $element }}</span>
                @else
                    @foreach ($element as $page => $url)
                        @if ($page === $paginator->currentPage())
                            <span class="btn small primary" aria-current="page" aria-label="Page {{ $page }}">{{ $page }}</span>
                        @else
                            <a class="btn small ghost" href="{{ $url }}" aria-label="Page {{ $page }}">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->nextPageUrl())
                <a class="btn small ghost" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Next page"><x-icon name="forward" /></a>
            @endif
        </div>
    </nav>
@endif
