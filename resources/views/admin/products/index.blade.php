@extends('layouts.admin')

@section('title', 'Products')

@section('content')
    <div class="page-head">
        <h1>Products</h1>
        <a href="{{ route('admin.products.create') }}" class="btn primary"><x-icon name="plus" /> Add Product</a>
    </div>

    <form id="products-bulk-form" action="{{ route('admin.products.bulk') }}" method="POST" class="admin-bulk-form" aria-label="Bulk product actions">
        @csrf
        <select name="action" aria-label="Bulk product action" required>
            <option value="">Bulk action…</option>
            <option value="feature">Mark featured</option>
            <option value="unfeature">Remove featured</option>
            <option value="delete">Delete products</option>
        </select>
        <button type="submit" class="btn small primary"><x-icon name="check" /> Apply to selected</button>
        @if ($errors->any())
            <p class="field-error" role="alert">{{ $errors->first() }}</p>
        @endif
    </form>

    <x-admin-results :paginator="$products" label="Products" noun="product" empty="No matching products.">
        <x-slot:controls>
            <x-admin-table-filters :action="route('admin.products.index')" :filters="$filters"
                placeholder="Search Name, Slug or SKU"
                :sort-options="['' => 'Newest First', 'name' => 'Name A–Z', 'price-asc' => 'Lowest Price', 'price-desc' => 'Highest Price', 'stock' => 'Lowest Stock']">
                <select name="category" aria-label="Category">
                    <option value="">All Categories</option>
                    <option value="0" @selected(($filters['category'] ?? '') === '0')>Uncategorized</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) ($filters['category'] ?? '') === (string) $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
                <select name="featured" aria-label="Featured status">
                    <option value="">All Products</option>
                    <option value="1" @selected(($filters['featured'] ?? '') === '1')>Featured</option>
                    <option value="0" @selected(($filters['featured'] ?? '') === '0')>Not Featured</option>
                </select>
            </x-admin-table-filters>
        </x-slot:controls>

        <table>
            <thead>
                <tr>
                    <th>
                        <input type="checkbox" form="products-bulk-form" data-bulk-select-all="products" aria-label="Select all products on this page">
                    </th>
                    <th>Image</th>
                    <th>Name</th>
                    <th>SKU</th>
                    <th>Category</th>
                    <th>Price</th>
                    <th>Stock</th>
                    <th>Featured</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($products as $product)
                    <tr>
                        <td>
                            <input type="checkbox" form="products-bulk-form" name="ids[]" value="{{ $product->id }}"
                                data-bulk-item="products" aria-label="Select {{ $product->name }}">
                        </td>
                        <td>
                            @php($img = $product->primaryImage())
                            @if ($img)
                                <img src="{{ $img->url() }}" alt="" class="admin-thumb">
                            @else
                                <span class="muted">—</span>
                            @endif
                        </td>
                        <td>{{ $product->name }}</td>
                        <td>{{ $product->sku ?: '—' }}</td>
                        <td>{{ $product->category?->name ?? 'Uncategorized' }}</td>
                        <td>${{ number_format((float) $product->price, 2) }}</td>
                        <td>{{ $product->stock }}</td>
                        <td>{{ $product->is_featured ? 'Yes' : 'No' }}</td>
                        <td>
                            <div class="actions">
                                <a href="{{ route('admin.products.edit', $product) }}" class="btn small"><x-icon name="edit" /> Edit</a>
                                <form action="{{ route('admin.products.destroy', $product) }}" method="POST">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn small ghost"><x-icon name="trash" /> Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </x-admin-results>
@endsection

@push('scripts')
    <script>
        (() => {
            const master = document.querySelector('[data-bulk-select-all="products"]');
            const items = () => Array.from(document.querySelectorAll('[data-bulk-item="products"]'));

            if (!master) {
                return;
            }

            const sync = () => {
                const all = items();
                master.checked = all.length > 0 && all.every(item => item.checked);
                master.indeterminate = all.some(item => item.checked) && !master.checked;
            };

            master.addEventListener('change', () => {
                items().forEach(item => { item.checked = master.checked; });
                sync();
            });

            document.addEventListener('change', event => {
                if (event.target.matches('[data-bulk-item="products"]')) {
                    sync();
                }
            });
        })();
    </script>
@endpush
