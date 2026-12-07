@extends('shop.layouts.app')

@section('title', 'Sign In — ' . $store->siteName())

@section('content')
<section class="section auth-section">
    <div class="container-fluid px-3 px-lg-5">
        <div class="auth-card reveal">
            <p class="eyebrow">Client access</p>
            <h1>Welcome back</h1>
            <p class="muted">Sign in to view your orders, addresses and private edits.</p>
            <form action="{{ route('shop.account.login.store') }}" method="POST" class="auth-form">
                @csrf
                <label>Email
                    <input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email">
                    @error('email')<span class="field-error">{{ $message }}</span>@enderror
                </label>
                <label>Password
                    <input type="password" name="password" required autocomplete="current-password">
                    @error('password')<span class="field-error">{{ $message }}</span>@enderror
                </label>
                <div class="auth-row">
                    <label class="checkbox"><input type="checkbox" name="remember"> Remember me</label>
                    <a href="{{ route('shop.account.password.request') }}">Forgot password?</a>
                </div>
                <button type="submit" class="btn-lux w-100">Sign in</button>
            </form>
            <p class="auth-switch">New to {{ $store->siteName() }}? <a href="{{ route('shop.account.register') }}">Create an account</a></p>
            <p class="auth-guest">Prefer to shop as a guest? <a href="{{ route('shop.checkout') }}">Continue to checkout</a></p>
        </div>
    </div>
</section>
@endsection
