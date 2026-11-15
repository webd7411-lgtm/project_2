<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Login - {{ \App\Models\Setting::getValue('shop_name', 'Ali Cut Peace') }}</title>
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- App Styles & Scripts -->
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <script src="{{ asset('js/app.js') }}"></script>
</head>
<body>
<div class="login-page">
    <div class="login-card">
        <div class="login-header">
            @php 
                $shopLogo = \App\Models\Setting::getValue('shop_logo'); 
                $hasLogo = $shopLogo && file_exists(public_path('storage/' . $shopLogo));
            @endphp
            @if($hasLogo)
                <div class="mb-3 text-center">
                    <img src="{{ asset('storage/' . $shopLogo) }}" alt="{{ \App\Models\Setting::getValue('shop_name', 'Ali Cut Peace') }}" style="max-height: 60px; max-width: 160px; object-fit: contain;">
                </div>
            @else
                <div class="brand-icon"><i class="bi bi-gem"></i></div>
            @endif
            <h3>{{ \App\Models\Setting::getValue('shop_name', 'Ali Cut Peace') }}</h3>
            <p>{{ \App\Models\Setting::getValue('shop_tagline', 'Premium Cloth Shop Management') }}</p>
        </div>
        @yield('content')
    </div>
</div>
</body>
</html>
