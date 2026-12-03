@php
    $links = [['home', 'Home'], ['shipping', 'Shipping'], ['track', 'Tracking'], ['services', 'Products & Services']];
    $phoneHref = $brand['brand_phone'] ? 'tel:'.preg_replace('/[^0-9+]/', '', $brand['brand_phone']) : null;
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@hasSection('title')@yield('title') · {{ $brand['brand_name'] }}@else{{ $brand['brand_name'] }} · {{ $brand['brand_tagline'] }}@endif</title>
    <meta name="description" content="@yield('description', $brand['brand_tagline'])">
    <meta property="og:title" content="@yield('title', $brand['brand_name'])">
    <meta property="og:description" content="@yield('description', $brand['brand_tagline'])">
    <meta property="og:image" content="{{ asset('img/site/hero.webp') }}">
    <meta name="theme-color" content="{{ $brand['brand_color'] }}">
    <link rel="stylesheet" href="{{ asset('css/site.css') }}?v={{ filemtime(public_path('css/site.css')) }}">
    <style>:root { --brand: {{ $brand['brand_color'] }}; --accent: {{ $brand['brand_accent'] }}; }</style>
    @stack('head')
</head>
<body>
<a class="skip" href="#main">Skip to content</a>
<div class="topbar">
    <div class="wrap">
        @if ($brand['brand_hours'])<span>{{ $brand['brand_hours'] }}</span>@endif
        @if ($phoneHref)<a href="{{ $phoneHref }}">{{ $brand['brand_phone'] }}</a>@endif
        @if ($brand['brand_email'])<a href="mailto:{{ $brand['brand_email'] }}">{{ $brand['brand_email'] }}</a>@endif
    </div>
</div>
<header class="header" id="header">
    <div class="wrap">
        <a class="logo" href="{{ route('home') }}" aria-label="{{ $brand['brand_name'] }} home">
            @if ($brand['brand_logo'])
                <img src="{{ route('brand.logo') }}?v={{ md5($brand['brand_logo']) }}" alt="{{ $brand['brand_name'] }}">
            @else
                <span class="logo-mark"><svg viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7.5 12 3l9 4.5-9 4.5-9-4.5Z"/><path d="M3 7.5v9L12 21l9-4.5v-9"/><path d="M12 12v9"/></svg></span>{{ $brand['brand_name'] }}
            @endif
        </a>
        <nav class="nav" aria-label="Main">
            @foreach ($links as [$route, $text])
                <a href="{{ route($route) }}" @class(['on' => request()->routeIs($route, $route.'.*')])>{{ $text }}</a>
            @endforeach
        </nav>
        <a class="btn btn-brand" href="{{ route('shipping') }}#create">Ship now</a>
        <button class="burger" type="button" aria-label="Menu" aria-expanded="false" onclick="var h=document.getElementById('header');var o=h.classList.toggle('open');this.setAttribute('aria-expanded',o)">@include('site._icon', ['name' => 'menu'])</button>
    </div>
</header>

<main id="main">
    @yield('content')
</main>

<section class="cta">
    <div class="wrap">
        <h2>Ready to ship? Book it online in a few minutes.</h2>
        <a class="btn btn-brand" href="{{ route('shipping') }}#create">Create a shipment @include('site._icon', ['name' => 'arrow'])</a>
    </div>
</section>

<footer class="footer">
    <div class="wrap">
        <div class="footer-grid">
            <div>
                <a class="logo" href="{{ route('home') }}">
                    @if ($brand['brand_logo'])<img src="{{ route('brand.logo') }}?v={{ md5($brand['brand_logo']) }}" alt="{{ $brand['brand_name'] }}">@else{{ $brand['brand_name'] }}@endif
                </a>
                <p>{{ $brand['brand_tagline'] }}</p>
            </div>
            <div>
                <h4>Ship</h4>
                <ul>
                    <li><a href="{{ route('shipping') }}#create">Create a shipment</a></li>
                    <li><a href="{{ route('shipping') }}">Shipping options</a></li>
                    <li><a href="{{ route('track') }}">Track a shipment</a></li>
                </ul>
            </div>
            <div>
                <h4>Services</h4>
                <ul>
                    <li><a href="{{ route('services') }}#express">Express parcels</a></li>
                    <li><a href="{{ route('services') }}#air">Air cargo</a></li>
                    <li><a href="{{ route('services') }}#ocean">Ocean freight</a></li>
                    <li><a href="{{ route('services') }}#local">Local delivery</a></li>
                </ul>
            </div>
            <div>
                <h4>Contact</h4>
                <ul>
                    @if ($brand['brand_address'])<li>{{ $brand['brand_address'] }}</li>@endif
                    @if ($brand['brand_hours'])<li>{{ $brand['brand_hours'] }}</li>@endif
                    @if ($phoneHref)<li><a href="{{ $phoneHref }}">{{ $brand['brand_phone'] }}</a></li>@endif
                    @if ($brand['brand_email'])<li><a href="mailto:{{ $brand['brand_email'] }}">{{ $brand['brand_email'] }}</a></li>@endif
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            <span>&copy; {{ date('Y') }} {{ $brand['brand_legal_name'] }}</span>
            <span>Atlanta, Georgia</span>
        </div>
    </div>
</footer>
@stack('scripts')
</body>
</html>
