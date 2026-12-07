@extends('shop.layouts.app')

@section('title', 'Reset Password — ' . $store->siteName())

@section('content')
<section class="section auth-section">
    <div class="container-fluid px-3 px-lg-5">
        <div class="auth-card reveal">
            <p class="eyebrow">Client access</p>
            <h1>Forgot password</h1>
            <p class="muted">Enter your email and we will send a secure reset link.</p>
            <form action="{{ route('shop.account.password.email') }}" method="POST" class="auth-form">
                @csrf
                <label>Email
                    <input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email">
                    @error('email')<span class="field-error">{{ $message }}</span>@enderror
                </label>
                <button type="submit" class="btn-lux w-100">Send reset link</button>
            </form>
            <p class="auth-switch"><a href="{{ route('shop.account.login') }}">Back to sign in</a></p>
        </div>
    </div>
</section>
@endsection
