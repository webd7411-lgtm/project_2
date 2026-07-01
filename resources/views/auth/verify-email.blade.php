@extends('layouts.guest')

@section('content')
<div class="text-center mb-4">
    <h4>Verify Email</h4>
    <p class="text-muted">Thanks for signing up! Please verify your email address.</p>
</div>

<div class="alert alert-info">
    {{ __("Before getting started, could you verify your email address by clicking on the link we just emailed to you? If you didn't receive the email, we will gladly send you another.") }}
</div>

@if (session('status') == 'verification-link-sent')
    <div class="alert alert-success">
        {{ __('A new verification link has been sent to the email address you provided during registration.') }}
    </div>
@endif

<div class="d-flex justify-content-between align-items-center">
    <form method="POST" action="{{ route('verification.send') }}">
        @csrf
        <button type="submit" class="btn btn-primary">Resend Verification Email</button>
    </form>

    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="btn btn-link text-decoration-none">Log Out</button>
    </form>
</div>
@endsection
