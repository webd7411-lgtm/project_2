@extends('layouts.guest')

@section('content')
<x-auth-session-status class="alert alert-info mb-4" :status="session('status')" />

<form method="POST" action="{{ route('login') }}">
    @csrf
    <div class="mb-3">
        <label for="email" class="form-label">Email</label>
        <input id="email" type="email" class="form-control @error('email') is-invalid @enderror" name="email" value="{{ old('email') }}" placeholder="Enter your email" required autofocus>
        @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="mb-3">
        <label for="password" class="form-label">Password</label>
        <input id="password" type="password" class="form-control @error('password') is-invalid @enderror" name="password" placeholder="Enter your password" required>
        @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    @if (Route::has('password.request'))
    <div class="d-flex justify-content-end align-items-center mb-4">
        <a href="{{ route('password.request') }}" class="text-decoration-none small fw-medium">Forgot password?</a>
    </div>
    @endif

    <button type="submit" class="btn btn-primary w-100">Sign In</button>

    <div class="text-center mt-3">
        <small class="text-muted">Ali Cut Peace &mdash; Premium Cloth Shop</small>
    </div>
</form>
@endsection
