@extends('layouts.guest')

@section('content')
<div class="text-center mb-4">
    <h4>Reset Password</h4>
    <p class="text-muted">Forgot your password? No problem. Just let us know your email address and we will email you a password reset link.</p>
</div>

<x-auth-session-status class="alert alert-info mb-3" :status="session('status')" />

<form method="POST" action="{{ route('password.email') }}">
    @csrf
    <div class="mb-3">
        <label for="email" class="form-label">Email</label>
        <input id="email" type="email" class="form-control @error('email') is-invalid @enderror" name="email" value="{{ old('email') }}" required autofocus>
        @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="d-flex justify-content-end">
        <button type="submit" class="btn btn-primary">Email Password Reset Link</button>
    </div>
</form>
@endsection
