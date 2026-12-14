@extends('layouts.admin')

@section('title', 'Categories')

@section('content')
    <div class="page-head">
        <h1>Categories</h1>
        <a href="{{ route('admin.categories.create') }}" class="btn primary"><x-icon name="plus" /> Add category</a>
    </div>

    <div class="table-wrap">
        <table>
            <thead><tr><th>Category</th><th>Products</th><th>Actions</th></tr></thead>
            <tbody>
                @forelse ($categories as $category)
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
                @empty
                    <tr><td colspan="3" class="muted">No categories yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $categories->links() }}
@endsection
