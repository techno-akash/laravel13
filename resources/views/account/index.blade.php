@extends('layouts.app')

@section('title', 'My account')

@section('content')
    <x-breadcrumbs :items="[
        ['label' => 'Home', 'url' => route('home')],
        ['label' => 'My account'],
    ]" />

    <div class="page-head">
        <h1>My account</h1>
        <div class="actions">
            <a href="{{ route('orders.index') }}" class="btn ghost"><x-icon name="receipt" /> My orders ({{ $ordersCount }})</a>
            <a href="{{ route('wishlist.index') }}" class="btn ghost"><x-icon name="heart" /> Wishlist ({{ $wishlistCount }})</a>
            <a href="{{ route('support.index') }}" class="btn ghost"><x-icon name="message" /> Help &amp; support</a>
        </div>
    </div>

    <div class="two-col">
        <fieldset>
            <legend>Profile details</legend>
            <form action="{{ route('account.update') }}" method="POST" class="form-stack">
                @csrf
                @method('PUT')

                <div class="field">
                    <label>Email</label>
                    <input type="email" value="{{ $user->email }}" disabled>
                    <small class="muted">Contact support to change your email address.</small>
                </div>

                <div class="field">
                    <label>Name</label>
                    <input type="text" name="name" value="{{ old('name', $user->name) }}" required>
                    @error('name') <small>{{ $message }}</small> @enderror
                </div>

                <div class="field">
                    <label>Mobile</label>
                    <input type="text" name="mobile" value="{{ old('mobile', $user->mobile) }}" required>
                    @error('mobile') <small>{{ $message }}</small> @enderror
                </div>

                <button type="submit" class="btn primary"><x-icon name="check" /> Save profile</button>
            </form>
        </fieldset>

        <fieldset>
            <legend>Change password</legend>
            <form action="{{ route('account.password') }}" method="POST" class="form-stack">
                @csrf
                @method('PUT')

                <div class="field">
                    <label>Current password</label>
                    <input type="password" name="current_password" required autocomplete="current-password">
                    @error('current_password') <small>{{ $message }}</small> @enderror
                </div>

                <div class="field">
                    <label>New password</label>
                    <input type="password" name="password" required autocomplete="new-password">
                    <small class="muted">At least 8 characters with letters and numbers.</small>
                    @error('password') <small>{{ $message }}</small> @enderror
                </div>

                <div class="field">
                    <label>Confirm new password</label>
                    <input type="password" name="password_confirmation" required autocomplete="new-password">
                </div>

                <button type="submit" class="btn primary"><x-icon name="check" /> Update password</button>
            </form>
        </fieldset>
    </div>
@endsection
