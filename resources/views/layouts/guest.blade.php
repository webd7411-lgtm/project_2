<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'Ali Cut Peace') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<div class="login-page">
    <div class="login-card">
        <div class="login-header">
            <div class="brand-icon"><i class="bi bi-gem"></i></div>
            <h3>Ali Cut Peace</h3>
            <p>Premium Cloth Shop Management</p>
        </div>
        @yield('content')
    </div>
</div>
</body>
</html>
