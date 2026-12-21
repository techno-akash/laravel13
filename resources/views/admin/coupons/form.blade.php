@extends('layouts.admin')

@section('title', $coupon->exists ? 'Edit Coupon' : 'Add Coupon')

@section('content')
    <div class="page-head">
        <h1>{{ $coupon->exists ? 'Edit Coupon' : 'Add Coupon' }}</h1>
        <a href="{{ route('admin.coupons.index') }}" class="btn ghost"><x-icon name="back" /> Back to Coupons</a>
    </div>

    <form action="{{ $coupon->exists ? route('admin.coupons.update', $coupon) : route('admin.coupons.store') }}"
        method="POST">
        @csrf
        @if ($coupon->exists)
            @method('PUT')
        @endif

        <fieldset>
            <legend>Coupon Details</legend>
            <div class="form-stack">
                <div class="field">
                    <label>Code</label>
                    <input type="text" name="code" value="{{ old('code', $coupon->code) }}">
                    @error('code') <small>{{ $message }}</small> @enderror
                </div>

                <div class="field-row">
                    <div class="field">
                        <label>Type</label>
                        <select name="type">
                            <option value="fixed" @selected(old('type', $coupon->type) === 'fixed')>Fixed Amount</option>
                            <option value="percent" @selected(old('type', $coupon->type) === 'percent')>Percentage</option>
                        </select>
                    </div>

                    <div class="field">
                        <label>Value</label>
                        <input type="number" step="0.01" name="value" value="{{ old('value', $coupon->value) }}">
                        @error('value') <small>{{ $message }}</small> @enderror
                    </div>
                </div>

                <div class="field-row">
                    <div class="field">
                        <label>Minimum Total</label>
                        <input type="number" step="0.01" name="min_total" value="{{ old('min_total', $coupon->min_total) }}">
                    </div>

                    <div class="field">
                        <label>Expires At</label>
                        <input type="date" name="expires_at"
                            value="{{ old('expires_at', optional($coupon->expires_at)->format('Y-m-d')) }}">
                    </div>
                </div>

                <div class="field-row">
                    <div class="field">
                        <label>Product scope</label>
                        <select name="product_id">
                            <option value="">All products</option>
                            @foreach ($products as $product)
                                <option value="{{ $product->id }}" @selected((int) old('product_id', $coupon->product_id) === $product->id)>{{ $product->name }}</option>
                            @endforeach
                        </select>
                        <small class="muted">Optional: restrict this coupon to one product.</small>
                        @error('product_id') <small>{{ $message }}</small> @enderror
                    </div>

                    <div class="field">
                        <label>Category scope</label>
                        <select name="category_id">
                            <option value="">All categories</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected((int) old('category_id', $coupon->category_id) === $category->id)>{{ $category->name }}</option>
                            @endforeach
                        </select>
                        <small class="muted">Optional: restrict this coupon to one category.</small>
                        @error('category_id') <small>{{ $message }}</small> @enderror
                    </div>
                </div>

                <div class="field-row">
                    <div class="field">
                        <label>Usage Limit</label>
                        <input type="number" min="1" name="usage_limit" value="{{ old('usage_limit', $coupon->usage_limit) }}">
                        <small class="muted">Leave blank for unlimited uses.</small>
                        @error('usage_limit') <small>{{ $message }}</small> @enderror
                    </div>

                    <div class="field">
                        <label>Per-User Limit</label>
                        <input type="number" min="1" name="per_user_limit" value="{{ old('per_user_limit', $coupon->per_user_limit) }}">
                        <small class="muted">Leave blank for unlimited uses per customer.</small>
                        @error('per_user_limit') <small>{{ $message }}</small> @enderror
                    </div>
                </div>

                <label class="check-row">
                    <input type="checkbox" name="first_order_only" value="1" @checked(old('first_order_only', $coupon->first_order_only ?? false))>
                    First order only (signed-in customers with no previous orders)
                </label>

                <label class="check-row">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $coupon->is_active ?? true))>
                    Active
                </label>
            </div>
        </fieldset>

        <div class="form-actions">
            <button type="submit" class="btn primary"><x-icon name="check" /> {{ $coupon->exists ? 'Update Coupon' : 'Create Coupon' }}</button>
            <a href="{{ route('admin.coupons.index') }}" class="btn ghost">Cancel</a>
        </div>
    </form>
@endsection
