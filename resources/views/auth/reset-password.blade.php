@extends('layouts.app')

@section('title', 'Reset password')

@section('content')
    <div class="auth-wrap">
        <div class="panel">
            <h1 class="center-text">Reset password</h1>

            <form action="{{ route('password.store') }}" method="POST" class="form-stack">
                @csrf
                <input type="hidden" name="token" value="{{ $request->route('token') }}">

                <div class="field">
                    <label>Email</label>
                    <input type="email" name="email" value="{{ old('email', $request->query('email')) }}" required>
                    @error('email') <small>{{ $message }}</small> @enderror
                </div>

                <div class="field">
                    <label>New password</label>
                    <input type="password" name="password" required>
                    <small class="muted">At least 8 characters with letters and numbers.</small>
                    @error('password') <small>{{ $message }}</small> @enderror
                </div>

                <div class="field">
                    <label>Confirm new password</label>
                    <input type="password" name="password_confirmation" required>
                </div>

                <button type="submit" class="btn primary block"><x-icon name="check" /> Reset password</button>
            </form>
        </div>
    </div>
@endsection
