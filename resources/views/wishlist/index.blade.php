@extends('layouts.app')

@section('title', 'My wishlist')

@section('content')
    <x-breadcrumbs :items="[
        ['label' => 'Home', 'url' => route('home')],
        ['label' => 'My account', 'url' => route('account.index')],
        ['label' => 'My wishlist'],
    ]" />

    <div class="page-head">
        <h1>My wishlist</h1>
        <a href="{{ route('account.index') }}" class="btn ghost"><x-icon name="back" /> My account</a>
    </div>

    @if ($wishlistItems->isEmpty())
        <p class="muted">Your wishlist is empty. <a href="{{ route('home') }}">Browse products</a> and tap the heart to save favourites.</p>
    @else
        <div class="grid catalog-grid">
            @foreach ($wishlistItems as $wishlist)
                @include('partials.product-card', ['product' => $wishlist->product, 'showDescription' => true])
            @endforeach
        </div>

        @if ($wishlistItems->hasPages())
            <div class="pagination">
                {{ $wishlistItems->links() }}
            </div>
        @endif
    @endif
@endsection
