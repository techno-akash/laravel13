@extends('layouts.app')

@section('title', 'Forgot password')

@section('content')
    <div class="auth-wrap">
        <div class="panel">
            <h1 class="center-text">Forgot password</h1>
            <p class="muted center-text">Enter your email address and we will send you a password reset link.</p>

            @if (session('status'))
                <div class="flash">{{ session('status') }}</div>
            @endif

            @if (session('error'))
                <div class="flash error">{{ session('error') }}</div>
            @endif

            <form action="{{ route('password.email') }}" method="POST" class="form-stack">
                @csrf

                <div class="field">
                    <label>Email</label>
                    <input type="email" name="email" value="{{ old('email') }}" required autofocus>
                    @error('email') <small>{{ $message }}</small> @enderror
                </div>

                <button type="submit" class="btn primary block"><x-icon name="forward" /> Send reset link</button>
            </form>

            <p class="muted center-text" style="margin:16px 0 0;">
                Remembered your password? <a href="{{ route('login') }}">Back to login</a>
            </p>
        </div>
    </div>
@endsection
