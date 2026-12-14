@extends('layouts.admin')

@section('title', $page->exists ? 'Edit page' : 'Add page')

@section('content')
    <div class="page-head">
        <h1>{{ $page->exists ? 'Edit page' : 'Add page' }}</h1>
        <a href="{{ route('admin.pages.index') }}" class="btn ghost"><x-icon name="back" /> Back to pages</a>
    </div>

    <form method="POST" action="{{ $page->exists ? route('admin.pages.update', $page) : route('admin.pages.store') }}">
        @csrf
        @if ($page->exists)
            @method('PUT')
        @endif
        <fieldset>
            <legend>Page content</legend>
            <div class="form-stack">
                <div class="field">
                    <label for="page-title">Title</label>
                    <input id="page-title" name="title" value="{{ old('title', $page->title) }}" maxlength="120" required>
                    @error('title') <small>{{ $message }}</small> @enderror
                </div>
                <div class="field">
                    <label for="page-slug">URL slug</label>
                    <input id="page-slug" name="slug" value="{{ old('slug', $page->slug) }}" maxlength="160" @readonly($page->exists)>
                    @unless ($page->exists)
                        <small class="muted">Leave blank to generate a URL from the title.</small>
                    @endunless
                    @error('slug') <small>{{ $message }}</small> @enderror
                </div>
                <div class="field">
                    <label for="page-body">Content</label>
                    <textarea id="page-body" name="body" rows="10" maxlength="30000" required>{{ old('body', $page->body) }}</textarea>
                    @error('body') <small>{{ $message }}</small> @enderror
                </div>
                <label class="check-row">
                    <input type="hidden" name="is_published" value="0">
                    <input type="checkbox" name="is_published" value="1" @checked(old('is_published', $page->is_published))> Publish page
                </label>
                <label class="check-row">
                    <input type="hidden" name="show_in_footer" value="0">
                    <input type="checkbox" name="show_in_footer" value="1" @checked(old('show_in_footer', $page->show_in_footer))> Show in storefront footer
                </label>
            </div>
        </fieldset>
        <fieldset>
            <legend>SEO</legend>
            @include('partials.seo-fields', ['record' => $page])
        </fieldset>
        <button type="submit" class="btn primary"><x-icon name="check" /> Save page</button>
    </form>
@endsection
