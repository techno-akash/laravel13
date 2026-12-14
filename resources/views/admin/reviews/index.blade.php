@extends('layouts.admin')

@section('title', 'Reviews')

@section('content')
    <div class="page-head">
        <h1>Product reviews</h1>
    </div>

    <form class="filter-bar" method="GET" action="{{ route('admin.reviews.index') }}">
        <input type="search" name="q" value="{{ $search }}" placeholder="Search by product" aria-label="Search by product">
        <select name="status" aria-label="Review visibility">
            <option value="">All reviews</option>
            <option value="visible" @selected($status === 'visible')>Visible</option>
            <option value="hidden" @selected($status === 'hidden')>Hidden</option>
        </select>
        <button type="submit" class="btn"><x-icon name="filter" /> Filter</button>
        @if ($search !== '' || $status)
            <a href="{{ route('admin.reviews.index') }}" class="btn ghost"><x-icon name="refresh" /> Reset</a>
        @endif
    </form>

    <div class="table-wrap">
        <table class="admin-review-table">
            <thead><tr><th>Product</th><th>Rating and review</th><th>Customer</th><th>Status</th><th>Action</th></tr></thead>
            <tbody>
                @forelse ($reviews as $review)
                    <tr>
                        <td><a href="{{ route('products.show', $review->product) }}#reviews">{{ $review->product->name }}</a></td>
                        <td>
                            <strong>{{ $review->rating }} / 5</strong>
                            <p class="admin-review-comment">{{ $review->comment }}</p>
                        </td>
                        <td>{{ $review->user->name }}</td>
                        <td>{{ $review->is_visible ? 'Visible' : 'Hidden' }}</td>
                        <td>
                            <form method="POST" action="{{ route('admin.reviews.update', $review) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="is_visible" value="{{ $review->is_visible ? '0' : '1' }}">
                                <button type="submit" class="btn small ghost">
                                    {{ $review->is_visible ? 'Hide review' : 'Show review' }}
                                </button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="muted">No matching reviews.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $reviews->links() }}
@endsection
