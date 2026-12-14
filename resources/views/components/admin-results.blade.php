@props(['paginator', 'label', 'noun', 'empty'])

<section {{ $attributes->class(['admin-results']) }} aria-label="{{ $label }}">
    @isset($controls)
        <div class="admin-results-toolbar">
            <p class="admin-results-count">
                {{ number_format($paginator->total()) }} {{ Str::plural($noun, $paginator->total()) }}
            </p>
            {{ $controls }}
        </div>
    @endisset

    @isset($note)
        <div class="admin-results-note">{{ $note }}</div>
    @endisset

    @if ($paginator->isEmpty())
        <p class="admin-results-empty">{{ $empty }}</p>
    @else
        <div class="admin-results-table">
            {{ $slot }}
        </div>
    @endif

    {{ $paginator->onEachSide(1)->links('partials.admin-pagination') }}
</section>
