@extends('layouts.admin')

@section('title', 'Reviews')

@section('content')
    <div class="page-head">
        <h1>Product Reviews</h1>
    </div>

    <x-admin-results :paginator="$reviews" label="Product reviews" noun="review" empty="No matching reviews.">
        <x-slot:controls>
            <x-admin-table-filters :action="route('admin.reviews.index')" :filters="$filters"
                placeholder="Search Product, Customer or Review"
                :sort-options="['' => 'Newest First', 'oldest' => 'Oldest First', 'rating-desc' => 'Highest Rating', 'rating-asc' => 'Lowest Rating']">
                <select name="status" aria-label="Review visibility">
                    <option value="">All Reviews</option>
                    <option value="visible" @selected(($filters['status'] ?? '') === 'visible')>Visible</option>
                    <option value="hidden" @selected(($filters['status'] ?? '') === 'hidden')>Hidden</option>
                </select>
                <select name="rating" aria-label="Review rating">
                    <option value="">All Ratings</option>
                    @foreach (range(5, 1) as $rating)
                        <option value="{{ $rating }}" @selected((int) ($filters['rating'] ?? 0) === $rating)>{{ $rating }} / 5</option>
                    @endforeach
                </select>
            </x-admin-table-filters>
        </x-slot:controls>

        <table class="admin-review-table">
            <thead><tr><th>Product</th><th>Rating and review</th><th>Customer</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
                @foreach ($reviews as $review)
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
                                    {{ $review->is_visible ? 'Hide Review' : 'Show Review' }}
                                </button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </x-admin-results>
@endsection
