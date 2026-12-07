@extends('shop.layouts.app')

@section('title', 'Choose a New Password — ' . $store->siteName())

@section('content')
<section class="section auth-section">
    <div class="container-fluid px-3 px-lg-5">
        <div class="auth-card reveal">
            <p class="eyebrow">Client access</p>
            <h1>Choose a new password</h1>
            <form action="{{ route('shop.account.password.store') }}" method="POST" class="auth-form">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <label>Email
                    <input type="email" name="email" value="{{ old('email', $email) }}" required autocomplete="email">
                    @error('email')<span class="field-error">{{ $message }}</span>@enderror
                </label>
                <label>New password
                    <input type="password" name="password" required autocomplete="new-password">
                    @error('password')<span class="field-error">{{ $message }}</span>@enderror
                </label>
                <label>Confirm new password
                    <input type="password" name="password_confirmation" required autocomplete="new-password">
                </label>
                <button type="submit" class="btn-lux w-100">Reset password</button>
            </form>
        </div>
    </div>
</section>
@endsection
