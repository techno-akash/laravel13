@extends('layouts.app')

@section('title', 'Register')

@section('content')
    <div class="auth-wrap">
        <div class="panel">
            <h1 class="center-text">Create an account</h1>

            <form action="{{ route('register.store') }}" method="POST" class="form-stack">
                @csrf

                <div style="display:none;" aria-hidden="true">
                    <input type="text" name="website" tabindex="-1" autocomplete="off">
                </div>
                @error('website')
                    <div class="flash error">{{ $message }}</div>
                @enderror

                <div class="field">
                    <label>Name</label>
                    <input type="text" name="name" value="{{ old('name') }}">
                    @error('name') <small>{{ $message }}</small> @enderror
                </div>

                <div class="field-row">
                    <div class="field">
                        <label>Email</label>
                        <input type="email" name="email" value="{{ old('email') }}">
                        @error('email') <small>{{ $message }}</small> @enderror
                    </div>

                    <div class="field">
                        <label>Mobile</label>
                        <input type="text" name="mobile" value="{{ old('mobile') }}">
                        @error('mobile') <small>{{ $message }}</small> @enderror
                    </div>
                </div>

                <div class="field-row">
                    <div class="field">
                        <label>Password</label>
                        <input type="password" name="password">
                        @error('password') <small>{{ $message }}</small> @enderror
                    </div>

                    <div class="field">
                        <label>Confirm password</label>
                        <input type="password" name="password_confirmation">
                    </div>
                </div>

                <button type="submit" class="btn primary block"><x-icon name="plus" /> Create account</button>
            </form>

            @include('partials.google-login')

            <p class="muted center-text" style="margin:16px 0 0;">
                Already have an account? <a href="{{ route('login') }}">Login</a>
            </p>
        </div>

        <div class="center-text" style="margin-top:16px;">
            <a href="{{ route('home') }}" class="btn ghost"><x-icon name="back" /> Back to shop</a>
        </div>
    </div>
@endsection
