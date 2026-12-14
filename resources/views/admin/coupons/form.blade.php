@extends('layouts.admin')

@section('title', $coupon->exists ? 'Edit coupon' : 'Add coupon')

@section('content')
    <div class="page-head">
        <h1 style="margin:0;">{{ $coupon->exists ? 'Edit coupon' : 'Add coupon' }}</h1>
        <a href="{{ route('admin.coupons.index') }}" class="btn ghost"><x-icon name="back" /> Back to coupons</a>
    </div>

    <form action="{{ $coupon->exists ? route('admin.coupons.update', $coupon) : route('admin.coupons.store') }}"
        method="POST">
        @csrf
        @if ($coupon->exists)
            @method('PUT')
        @endif

        <fieldset>
            <legend>Coupon details</legend>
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
                            <option value="fixed" @selected(old('type', $coupon->type) === 'fixed')>Fixed amount</option>
                            <option value="percent" @selected(old('type', $coupon->type) === 'percent')>Percent</option>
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
                        <label>Minimum total</label>
                        <input type="number" step="0.01" name="min_total" value="{{ old('min_total', $coupon->min_total) }}">
                    </div>

                    <div class="field">
                        <label>Expires at</label>
                        <input type="date" name="expires_at"
                            value="{{ old('expires_at', optional($coupon->expires_at)->format('Y-m-d')) }}">
                    </div>
                </div>

                <label class="check-row">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $coupon->is_active ?? true))>
                    Active
                </label>
            </div>
        </fieldset>

        <div class="form-actions">
            <button type="submit" class="btn primary"><x-icon name="check" /> {{ $coupon->exists ? 'Update coupon' : 'Create coupon' }}</button>
            <a href="{{ route('admin.coupons.index') }}" class="btn ghost">Cancel</a>
        </div>
    </form>
@endsection
