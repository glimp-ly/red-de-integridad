<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    {{-- Preconnect CDNs para mejorar rendimiento --}}
    <link rel="preconnect" href="https://cdnjs.cloudflare.com" crossorigin>
    
    {{-- <meta name="csrf-token" content="{{ csrf_token() }}"> --}}
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    
    {{-- SEO Meta Tags --}}
    <meta name="description" content="@yield('meta_description', 'Red de Integridad Lambayeque - Plataforma multiactor para la transparencia y participación ciudadana en obras públicas. Promovemos la integridad, el gobierno abierto y la rendición de cuentas en la región Lambayeque, Perú.')">
    <meta name="keywords" content="Red de Integridad, Lambayeque, transparencia, obras públicas, veeduría ciudadana, anticorrupción, gobierno abierto, rendición de cuentas, Perú">
    <meta name="author" content="Red de Integridad Lambayeque">
    <meta name="robots" content="index, follow">
    
    {{-- Canonical URL --}}
    <link rel="canonical" href="{{ url()->current() }}" />
    
    {{-- Open Graph / Facebook --}}
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:title" content="@yield('title', 'Red de Integridad Lambayeque')">
    <meta property="og:description" content="@yield('meta_description', 'Red de Integridad Lambayeque - Plataforma multiactor para la transparencia y participación ciudadana en obras públicas.')">
    <meta property="og:image" content="{{ asset('images/LOGO-PRINCIPAL-INTEGRIDAD.webp') }}">
    
    {{-- Twitter --}}
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="@yield('title', 'Red de Integridad Lambayeque')">
    <meta name="twitter:description" content="@yield('meta_description', 'Red de Integridad Lambayeque - Plataforma multiactor para la transparencia y participación ciudadana en obras públicas.')">

    <title>@yield('title')</title>

    {{-- Favicon (Optimizado para SEO y Google) --}}
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="icon" type="image/png" sizes="48x48" href="{{ asset('favicon-48x48.png') }}">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('favicon-192x192.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">


    {{-- Font Awesome - Solo paquetes necesarios (brands + solid), carga diferida --}}
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/fontawesome.min.css" media="print" onload="this.media='all'">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/brands.min.css" media="print" onload="this.media='all'">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/solid.min.css" media="print" onload="this.media='all'">
    <noscript>
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/fontawesome.min.css">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/brands.min.css">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/solid.min.css">
    </noscript>
    <!-- @vite(['resources/css/app.css', 'resources/js/app.js']) -->
    @vite('resources/css/partials/style-header.css')
    @vite('resources/css/general.css')
    @vite('resources/css/partials/style-footer.css')
@stack('styles')
</head>
<body>
    <a href="#main-content" class="skip-link">Saltar al contenido principal</a>
    @include('partials.header')

    <main id="main-content" class="main-content" tabindex="-1">
        @yield('content')
    </main>

    @include('partials.footer')

    @vite('resources/js/partials/header.js')
    @stack('scripts')
</body>
</html>
