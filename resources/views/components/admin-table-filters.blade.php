@props(['action', 'filters' => [], 'placeholder', 'sortOptions'])

<form {{ $attributes->class(['admin-table-filters']) }} action="{{ $action }}" method="GET" aria-label="Filter results"
    data-admin-filters>
    <div class="admin-table-search">
        <button type="submit" class="admin-table-search-submit" aria-label="Search">
            <x-icon name="search" />
        </button>
        <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="255"
            placeholder="{{ $placeholder }}" aria-label="{{ $placeholder }}" autocomplete="off">
    </div>

    {{ $slot }}

    <select name="sort" aria-label="Sort results">
        @foreach ($sortOptions as $value => $label)
            <option value="{{ $value }}" @selected(($filters['sort'] ?? '') === $value)>{{ $label }}</option>
        @endforeach
    </select>
    <button type="submit" class="btn primary"><x-icon name="filter" /> Filter</button>

    @php($hasActiveFilters = collect($filters)->contains(fn ($value) => filled($value)))

    @if ($hasActiveFilters)
        <a href="{{ $action }}" class="admin-table-reset" aria-label="Reset filters"><x-icon name="refresh" /> Reset</a>
    @else
        <span class="admin-table-reset is-idle" aria-hidden="true"><x-icon name="refresh" /> Reset</span>
    @endif

    @if ($errors->any())
        <p class="field-error" role="alert">{{ $errors->first() }}</p>
    @endif
</form>

@once
    <script>
        (() => {
            const forms = document.querySelectorAll('[data-admin-filters]');

            forms.forEach(form => {
                const search = form.querySelector('input[name="q"]');

                if (!search) {
                    return;
                }

                let timer;
                let submitted = false;

                const submit = () => {
                    if (submitted) {
                        return;
                    }

                    submitted = true;
                    form.requestSubmit();
                };

                search.addEventListener('input', () => {
                    clearTimeout(timer);
                    timer = setTimeout(submit, 500);
                });

                search.addEventListener('search', () => {
                    clearTimeout(timer);
                    submit();
                });

                search.addEventListener('keydown', event => {
                    if (event.key === 'Enter') {
                        clearTimeout(timer);
                    }
                });
            });

            const search = document.querySelector('.admin-table-filters input[name="q"]');

            if (search && search.value !== '') {
                search.focus();
                search.setSelectionRange(search.value.length, search.value.length);
            }
        })();
    </script>
@endonce
