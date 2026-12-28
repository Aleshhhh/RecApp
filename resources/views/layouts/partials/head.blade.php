<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">

<title>@yield('title', $defaultTitle ?? 'RecApp') — {{ config('app.name', 'RecApp') }}</title>
<meta name="description" content="Dispense, quiz e ripassi al momento giusto per gli esami del Politecnico di Bari.">

{{-- The bar of the browser on a phone: the same colour as the top of the page. store.js changes it with the theme. --}}
<meta name="theme-color" content="{{ request()->cookie('recapp_theme') === 'dark' ? '#151b2e' : '#ffffff' }}">
<link rel="icon" href="{{ asset('favicon.ico') }}" sizes="32x32">
<link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
<link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">

{{-- What a chat shows when somebody sends the link. --}}
<meta property="og:type" content="website">
<meta property="og:locale" content="it_IT">
<meta property="og:site_name" content="RecApp">
<meta property="og:title" content="@yield('title', $defaultTitle ?? 'RecApp')">
<meta property="og:description" content="Dispense, quiz e ripassi al momento giusto per gli esami del Politecnico di Bari.">
<meta property="og:image" content="{{ asset('images/share.png') }}">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta name="twitter:card" content="summary_large_image">

@if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
    @vite(['resources/css/app.css', 'resources/scss/app.scss', 'resources/js/app.js'])
@endif

@stack('styles')
