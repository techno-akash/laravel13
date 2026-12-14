@extends('layouts.admin')

@section('title', 'Categories')

@section('content')
    <div class="page-head">
        <h1>Categories</h1>
        <a href="{{ route('admin.categories.create') }}" class="btn primary"><x-icon name="plus" /> Add Category</a>
    </div>

    <x-admin-results :paginator="$categories" label="Categories" noun="category" empty="No matching categories.">
        <x-slot:controls>
            <x-admin-table-filters :action="route('admin.categories.index')" :filters="$filters"
                placeholder="Search Name or Slug"
                :sort-options="['' => 'Name A–Z', 'name-desc' => 'Name Z–A', 'products' => 'Most Products']">
            </x-admin-table-filters>
        </x-slot:controls>

        <table>
            <thead><tr><th>Category</th><th>Products</th><th>Actions</th></tr></thead>
            <tbody>
                @foreach ($categories as $category)
                    <tr>
                        <td>{{ $category->name }}</td>
                        <td>{{ $category->products_count }}</td>
                        <td>
                            <div class="actions">
                                <a href="{{ route('admin.categories.edit', $category) }}" class="btn small"><x-icon name="edit" /> Edit</a>
                                <form action="{{ route('admin.categories.destroy', $category) }}" method="POST">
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
