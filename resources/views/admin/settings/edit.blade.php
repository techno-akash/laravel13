@extends('layouts.admin')

@section('title', 'Site Settings')

@section('content')
    <div class="page-head">
        <h1>Site Settings</h1>
        <div class="actions">
            <form action="{{ route('admin.settings.test-email') }}" method="POST" class="admin-inline-form">
                @csrf
                <button type="submit" class="btn"><x-icon name="message" /> Send Test Email</button>
            </form>
            <a href="{{ route('admin.settings.logs') }}" class="btn"><x-icon name="receipt" /> Laravel Logs</a>
            <a href="{{ route('admin.dashboard') }}" class="btn ghost"><x-icon name="back" /> Back to Dashboard</a>
        </div>
    </div>

    <form action="{{ route('admin.settings.update') }}" method="POST">
        @csrf
        @method('PUT')
        <fieldset>
            <legend>Storefront Content</legend>
            <div class="form-stack">
                <div class="field">
                    <label for="marquee-text">Site Announcement</label>
                    <textarea id="marquee-text" name="marquee_text" rows="2" maxlength="500">{{ old('marquee_text', $settings->get('marquee_text')) }}</textarea>
                    @error('marquee_text') <small>{{ $message }}</small> @enderror
                </div>
                <div class="field">
                    <label for="banner-title">Homepage Banner Title</label>
                    <input id="banner-title" name="banner_title" maxlength="100" value="{{ old('banner_title', $settings->get('banner_title')) }}">
                    @error('banner_title') <small>{{ $message }}</small> @enderror
                </div>
                <div class="field">
                    <label for="banner-description">Homepage Banner Description</label>
                    <textarea id="banner-description" name="banner_description" rows="2" maxlength="160">{{ old('banner_description', $settings->get('banner_description')) }}</textarea>
                    @error('banner_description') <small>{{ $message }}</small> @enderror
                </div>
            </div>
        </fieldset>

        <fieldset>
            <legend>Search and Social Sharing</legend>
            <div class="form-stack">
                <div class="field">
                    <label for="seo-home-title">Homepage SEO Title</label>
                    <input id="seo-home-title" name="seo_home_title" maxlength="70" value="{{ old('seo_home_title', $settings->get('seo_home_title')) }}">
                    @error('seo_home_title') <small>{{ $message }}</small> @enderror
                </div>
                <div class="field">
                    <label for="seo-home-description">Homepage Meta Description</label>
                    <textarea id="seo-home-description" name="seo_home_description" rows="2" maxlength="170">{{ old('seo_home_description', $settings->get('seo_home_description')) }}</textarea>
                    @error('seo_home_description') <small>{{ $message }}</small> @enderror
                </div>
                <div class="field">
                    <label for="seo-share-image">Default Social Sharing Image URL</label>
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

        <fieldset>
            <legend>Shipping &amp; Tax</legend>
            <div class="form-stack">
                <div class="field-row">
                    <div class="field">
                        <label for="shipping-flat-rate">Flat Shipping Rate</label>
                        <input id="shipping-flat-rate" type="number" step="0.01" min="0" name="shipping_flat_rate"
                            value="{{ old('shipping_flat_rate', $settings->get('shipping_flat_rate', '0')) }}">
                        <small class="field-hint">Charged per order. Set to 0 for free shipping.</small>
                        @error('shipping_flat_rate') <small>{{ $message }}</small> @enderror
                    </div>
                    <div class="field">
                        <label for="free-shipping-threshold">Free Shipping Threshold</label>
                        <input id="free-shipping-threshold" type="number" step="0.01" min="0" name="free_shipping_threshold"
                            value="{{ old('free_shipping_threshold', $settings->get('free_shipping_threshold', '0')) }}">
                        <small class="field-hint">Order subtotal after discount needed for free shipping. 0 disables it.</small>
                        @error('free_shipping_threshold') <small>{{ $message }}</small> @enderror
                    </div>
                    <div class="field">
                        <label for="tax-rate">Tax Rate (%)</label>
                        <input id="tax-rate" type="number" step="0.01" min="0" max="100" name="tax_rate"
                            value="{{ old('tax_rate', $settings->get('tax_rate', '0')) }}">
                        <small class="field-hint">Applied to the discounted subtotal.</small>
                        @error('tax_rate') <small>{{ $message }}</small> @enderror
                    </div>
                </div>
            </div>
        </fieldset>

        <fieldset>
            <legend>Email Notifications</legend>
            <div class="form-stack">
                <div class="field-row">
                    <div class="field">
                        <label for="store-email">Store Email</label>
                        <input id="store-email" type="email" name="store_email" maxlength="254" value="{{ old('store_email', $settings->get('store_email')) }}" placeholder="{{ $defaultFromAddress }}">
                        @error('store_email') <small>{{ $message }}</small> @enderror
                        <small class="field-hint">Used as the reply-to address on customer emails.</small>
                    </div>
                    <div class="field">
                        <label for="email-from-name">Sender Name</label>
                        <input id="email-from-name" name="email_from_name" maxlength="100" value="{{ old('email_from_name', $settings->get('email_from_name')) }}" placeholder="{{ $defaultFromName }}">
                        @error('email_from_name') <small>{{ $message }}</small> @enderror
                        <small class="field-hint">The name customers see in their inbox.</small>
                    </div>
                </div>
                <div class="field">
                    <label for="order-notification-email">Order Alert Recipients</label>
                    <input id="order-notification-email" name="order_notification_email" maxlength="500" value="{{ old('order_notification_email', $settings->get('order_notification_email')) }}" placeholder="admin@yopmail.com, ops@yopmail.com">
                    @error('order_notification_email') <small>{{ $message }}</small> @enderror
                    <small class="field-hint">Separate multiple addresses with commas. Leave blank to notify all admin accounts.</small>
                </div>
                <input type="hidden" name="email_notifications_enabled" value="0">
                <label class="check-row">
                    <input type="checkbox" name="email_notifications_enabled" value="1" @checked(old('email_notifications_enabled', $settings->get('email_notifications_enabled', '1')) !== '0')>
                    Send order updates to customers
                </label>
                <input type="hidden" name="email_admin_notifications_enabled" value="0">
                <label class="check-row">
                    <input type="checkbox" name="email_admin_notifications_enabled" value="1" @checked(old('email_admin_notifications_enabled', $settings->get('email_admin_notifications_enabled', '1')) !== '0')>
                    Send new order alerts to store admins
                </label>
            </div>
        </fieldset>
        <button type="submit" class="btn primary"><x-icon name="check" /> Save Settings</button>
    </form>
@endsection
