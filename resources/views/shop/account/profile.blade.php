@extends('shop.layouts.app')

@section('title', 'My Account — ' . $store->siteName())

@section('content')
<section class="page-hero compact">
    <div class="container-fluid px-3 px-lg-5">
        <div class="page-hero-inner reveal">
            <p class="eyebrow">Client account</p>
            <h1>Your profile</h1>
        </div>
    </div>
</section>

<section class="section">
    <div class="container-fluid px-3 px-lg-5">
        <div class="account-layout">
            @include('shop.account.partials.nav')
            <div class="account-main reveal" style="--delay: 80ms">
                <div class="account-card">
                    <h2>Personal details</h2>
                    <form action="{{ route('shop.account.profile.update') }}" method="POST" class="auth-form">
                        @csrf
                        @method('PUT')
                        <div class="form-row">
                            <label>Full name
                                <input type="text" name="name" value="{{ old('name', $customer->name) }}" required>
                                @error('name')<span class="field-error">{{ $message }}</span>@enderror
                            </label>
                            <label>Mobile number
                                <input type="tel" name="phone" value="{{ old('phone', $customer->phone) }}">
                            </label>
                        </div>
                        <label>Email
                            <input type="email" name="email" value="{{ old('email', $customer->email) }}" required>
                            @error('email')<span class="field-error">{{ $message }}</span>@enderror
                        </label>
                        <div class="form-row">
                            <label>New password (optional)
                                <input type="password" name="password" autocomplete="new-password">
                            </label>
                            <label>Confirm new password
                                <input type="password" name="password_confirmation" autocomplete="new-password">
                            </label>
                        </div>
                        <button type="submit" class="btn-lux">Save changes</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
