@extends('layouts.admin')

@section('title', 'Site settings')

@section('content')
    <div class="page-head">
        <h1>Site settings</h1>
        <div class="actions">
            <a href="{{ route('admin.settings.logs') }}" class="btn"><x-icon name="receipt" /> Laravel Logs</a>
            <a href="{{ route('admin.dashboard') }}" class="btn ghost"><x-icon name="back" /> Back to dashboard</a>
        </div>
    </div>

    <form action="{{ route('admin.settings.update') }}" method="POST">
        @csrf
        @method('PUT')
        <fieldset>
            <legend>Storefront content</legend>
            <div class="form-stack">
                <div class="field">
                    <label for="marquee-text">Site announcement</label>
                    <textarea id="marquee-text" name="marquee_text" rows="2" maxlength="500">{{ old('marquee_text', $settings->get('marquee_text')) }}</textarea>
                    @error('marquee_text') <small>{{ $message }}</small> @enderror
                </div>
                <div class="field">
                    <label for="banner-title">Homepage banner title</label>
                    <input id="banner-title" name="banner_title" maxlength="100" value="{{ old('banner_title', $settings->get('banner_title')) }}">
                    @error('banner_title') <small>{{ $message }}</small> @enderror
                </div>
                <div class="field">
                    <label for="banner-description">Homepage banner description</label>
                    <textarea id="banner-description" name="banner_description" rows="2" maxlength="160">{{ old('banner_description', $settings->get('banner_description')) }}</textarea>
                    @error('banner_description') <small>{{ $message }}</small> @enderror
                </div>
            </div>
        </fieldset>

        <fieldset>
            <legend>Search and social sharing</legend>
            <div class="form-stack">
                <div class="field">
                    <label for="seo-home-title">Homepage SEO title</label>
                    <input id="seo-home-title" name="seo_home_title" maxlength="70" value="{{ old('seo_home_title', $settings->get('seo_home_title')) }}">
                    @error('seo_home_title') <small>{{ $message }}</small> @enderror
                </div>
                <div class="field">
                    <label for="seo-home-description">Homepage meta description</label>
                    <textarea id="seo-home-description" name="seo_home_description" rows="2" maxlength="170">{{ old('seo_home_description', $settings->get('seo_home_description')) }}</textarea>
                    @error('seo_home_description') <small>{{ $message }}</small> @enderror
                </div>
                <div class="field">
                    <label for="seo-share-image">Default social sharing image URL</label>
                    <input id="seo-share-image" type="url" name="seo_share_image" value="{{ old('seo_share_image', $settings->get('seo_share_image')) }}" placeholder="https://">
                    @error('seo_share_image') <small>{{ $message }}</small> @enderror
                </div>
                <input type="hidden" name="seo_noindex" value="0">
                <label class="check-row">
                    <input type="checkbox" name="seo_noindex" value="1" @checked(old('seo_noindex', $settings->get('seo_noindex')) === '1')>
                    Ask search engines to keep the storefront out of search results
                </label>
            </div>
        </fieldset>
        <button type="submit" class="btn primary"><x-icon name="check" /> Save settings</button>
    </form>
@endsection
