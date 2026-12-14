@extends('layouts.admin')

@section('title', $category->exists ? 'Edit category' : 'Add category')

@section('content')
    <div class="page-head">
        <h1>{{ $category->exists ? 'Edit category' : 'Add category' }}</h1>
        <a href="{{ route('admin.categories.index') }}" class="btn ghost"><x-icon name="back" /> Back to categories</a>
    </div>

    <form action="{{ $category->exists ? route('admin.categories.update', $category) : route('admin.categories.store') }}" method="POST">
        @csrf
        @if ($category->exists)
            @method('PUT')
        @endif

        <fieldset>
            <legend>Category details</legend>
            <div class="field">
                <label for="category-name">Name</label>
                <input id="category-name" name="name" value="{{ old('name', $category->name) }}" maxlength="100" required>
                @error('name') <small>{{ $message }}</small> @enderror
                @error('slug') <small>{{ $message }}</small> @enderror
            </div>
        </fieldset>

        <fieldset>
            <legend>SEO</legend>
            @include('partials.seo-fields', ['record' => $category])
        </fieldset>

        <button type="submit" class="btn primary"><x-icon name="check" /> Save category</button>
    </form>
@endsection
