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
    <!-- Premium Typography (CDN — zero build step) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- App Styles & Scripts -->
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('css/acp-theme.css') }}?v={{ filemtime(public_path('css/acp-theme.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/acp-motion.css') }}?v={{ filemtime(public_path('css/acp-motion.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/acp-responsive.css') }}?v={{ filemtime(public_path('css/acp-responsive.css')) }}">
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
