@extends('layouts.app')

@section('title', 'Login')

@section('content')
    <div class="auth-wrap">
        <div class="panel">
            <h1 class="center-text">Login</h1>

            @if (session('status'))
                <div class="flash">{{ session('status') }}</div>
            @endif

            @if (str_contains(session('url.intended', ''), 'checkout'))
                <p class="muted center-text">Login or create an account to finish your checkout.</p>
            @endif

            <form action="{{ route('login.store') }}" method="POST" class="form-stack">
                @csrf

                <div class="field">
                    <label>Email</label>
                    <input type="email" name="email" value="{{ old('email') }}">
                    @error('email') <small>{{ $message }}</small> @enderror
                </div>

                <div class="field">
                    <label>Password</label>
                    <input type="password" name="password">
                    @error('password') <small>{{ $message }}</small> @enderror
                </div>

                <div class="check-row" style="justify-content:space-between;">
                    <label><input type="checkbox" name="remember"> Remember me</label>
                    <a href="{{ route('password.request') }}">Forgot password?</a>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn primary block"><x-icon name="login" /> Login</button>
                </div>
            </form>

            @include('partials.google-login')

            <p class="muted center-text" style="margin:16px 0 0;">
                New here? <a href="{{ route('register') }}">Create an account</a>
            </p>
        </div>

        <div class="center-text" style="margin-top:16px;">
            <a href="{{ route('home') }}" class="btn ghost"><x-icon name="back" /> Back to shop</a>
        </div>
    </div>
@endsection
