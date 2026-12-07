@extends('shop.layouts.app')

@section('title', 'Create Account — ' . $store->siteName())

@section('content')
<section class="section auth-section">
    <div class="container-fluid px-3 px-lg-5">
        <div class="auth-card reveal">
            <p class="eyebrow">Join the atelier</p>
            <h1>Create your account</h1>
            <p class="muted">Save your details, follow your orders and receive private previews.</p>
            <form action="{{ route('shop.account.register.store') }}" method="POST" class="auth-form">
                @csrf
                <label>Full name
                    <input type="text" name="name" value="{{ old('name') }}" required autofocus autocomplete="name">
                    @error('name')<span class="field-error">{{ $message }}</span>@enderror
                </label>
                <label>Email
                    <input type="email" name="email" value="{{ old('email') }}" required autocomplete="email">
                    @error('email')<span class="field-error">{{ $message }}</span>@enderror
                </label>
                <label>Mobile number (optional)
                    <input type="tel" name="phone" value="{{ old('phone') }}" autocomplete="tel">
                </label>
                <div class="form-row">
                    <label>Password
                        <input type="password" name="password" required autocomplete="new-password">
                        @error('password')<span class="field-error">{{ $message }}</span>@enderror
                    </label>
                    <label>Confirm password
                        <input type="password" name="password_confirmation" required autocomplete="new-password">
                    </label>
                </div>
                <button type="submit" class="btn-lux w-100">Create account</button>
            </form>
            <p class="auth-switch">Already have an account? <a href="{{ route('shop.account.login') }}">Sign in</a></p>
        </div>
    </div>
</section>
@endsection
