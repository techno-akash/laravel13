@extends('layouts.admin')

@section('title', 'Marketing')

@section('content')
    <div class="page-head">
        <h1>Marketing</h1>
        <a href="{{ route('admin.settings.edit') }}" class="btn ghost"><x-icon name="sliders" /> Site and SEO Settings</a>
    </div>

    <form method="POST" action="{{ route('admin.marketing.update') }}">
        @csrf
        @method('PUT')

        <fieldset>
            <legend>Search Engine Verification</legend>
            <div class="form-stack">
                <div class="field">
                    <label for="google-verification">Google Search Console verification code</label>
                    <input id="google-verification" name="google_site_verification" value="{{ old('google_site_verification', $settings->get('google_site_verification')) }}" maxlength="255" spellcheck="false">
                    <p class="muted">Use the content value from the verification meta tag.</p>
                    @error('google_site_verification') <small>{{ $message }}</small> @enderror
                </div>
                <div class="field">
                    <label for="bing-verification">Bing Webmaster Tools verification code</label>
                    <input id="bing-verification" name="bing_site_verification" value="{{ old('bing_site_verification', $settings->get('bing_site_verification')) }}" maxlength="255" spellcheck="false">
                    @error('bing_site_verification') <small>{{ $message }}</small> @enderror
                </div>
                <div>
                    @if ($indexingPaused)
                        <p class="muted">Storefront indexing is paused in Site settings.</p>
                    @else
                        <a href="{{ $sitemapUrl }}">{{ $sitemapUrl }}</a>
                        <p class="muted">Submit this sitemap after verifying your site.</p>
                    @endif
                </div>
            </div>
        </fieldset>

        <fieldset>
            <legend>Analytics and Advertising</legend>
            <p class="muted">Choose Google Tag Manager to manage tags in one place, or connect Google Analytics and Meta Pixel directly.</p>
            <div class="form-stack">
                <div class="field">
                    <label for="tag-manager">Google Tag Manager container ID</label>
                    <input id="tag-manager" name="google_tag_manager_id" value="{{ old('google_tag_manager_id', $settings->get('google_tag_manager_id')) }}" maxlength="30" placeholder="GTM-XXXXXXX" spellcheck="false">
                    @error('google_tag_manager_id') <small>{{ $message }}</small> @enderror
                </div>
                <div class="field-row">
                    <div class="field">
                        <label for="analytics-id">Google Analytics 4 measurement ID</label>
                        <input id="analytics-id" name="google_analytics_id" value="{{ old('google_analytics_id', $settings->get('google_analytics_id')) }}" maxlength="30" placeholder="G-XXXXXXXXXX" spellcheck="false">
                        @error('google_analytics_id') <small>{{ $message }}</small> @enderror
                    </div>
                    <div class="field">
                        <label for="meta-pixel">Meta Pixel ID</label>
                        <input id="meta-pixel" name="meta_pixel_id" inputmode="numeric" value="{{ old('meta_pixel_id', $settings->get('meta_pixel_id')) }}" maxlength="25">
                        @error('meta_pixel_id') <small>{{ $message }}</small> @enderror
                    </div>
                </div>
                <p class="muted">Tracking starts after a visitor opts in. Product views and eligible purchases are available to Tag Manager as <code>view_item</code> and <code>purchase</code> events.</p>
            </div>
        </fieldset>

        <button type="submit" class="btn primary"><x-icon name="check" /> Save Marketing Settings</button>
    </form>
@endsection
