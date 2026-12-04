@php
    $nav = [
        ['admin.shipments.index', 'admin/shipments*', 'Shipments', '<path d="M3 7l9-4 9 4-9 4-9-4z"/><path d="M3 7v10l9 4 9-4V7"/><path d="M12 11v10"/>'],
        ['admin.shipments.create', null, 'New shipment', '<path d="M12 5v14M5 12h14"/>'],
    ];
    $settings = [
        ['admin.settings.branding', 'admin/settings/branding', 'Branding', '<circle cx="12" cy="12" r="9"/><path d="M12 3a9 9 0 0 0 0 18c1.1 0 2-.9 2-2 0-.5-.2-1-.5-1.3-.3-.4-.5-.8-.5-1.3 0-1.1.9-2 2-2h2.4A5.6 5.6 0 0 0 21 9.8C21 6 17 3 12 3z"/><circle cx="7.5" cy="11" r="1"/><circle cx="10.5" cy="7" r="1"/><circle cx="15" cy="7.5" r="1"/>'],
        ['admin.settings.services', 'admin/settings/services', 'Services', '<path d="M3 12h18M3 6h18M3 18h12"/>'],
        ['admin.settings.rates', 'admin/settings/rates', 'Rates', '<path d="M12 2v20M17 6H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>'],
        ['admin.system', 'admin/system*', 'System', '<path d="M12 3v12M7 10l5 5 5-5"/><path d="M4 19h16"/>'],
        ['admin.settings.payments', 'admin/settings/payments', 'Payment methods', '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 10h18M7 15h4"/>'],
    ];
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title', 'Admin') · {{ $brand['brand_name'] }}</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}">
    <style>:root { --brand: {{ $brand['brand_color'] }}; --accent: {{ $brand['brand_accent'] }}; }</style>
</head>
<body>
<div class="shell" id="shell">
    <aside class="side">
        <a class="side-brand" href="{{ route('admin.shipments.index') }}">
            @if ($brand['brand_logo'])<img src="{{ route('brand.logo') }}?v={{ md5($brand['brand_logo']) }}" alt="{{ $brand['brand_name'] }}">@else<strong>{{ $brand['brand_name'] }}</strong>@endif
        </a>
        <nav>
            @foreach ($nav as [$route, $match, $text, $icon])
                <a href="{{ route($route) }}" @class(['on' => $match ? request()->is($match) && ! request()->routeIs('admin.shipments.create') : request()->routeIs($route)])><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">{!! $icon !!}</svg>{{ $text }}</a>
            @endforeach
            <div class="side-label">Settings</div>
            @foreach ($settings as [$route, $match, $text, $icon])
                <a href="{{ route($route) }}" @class(['on' => request()->is($match)])><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">{!! $icon !!}</svg>{{ $text }}</a>
            @endforeach
            <a href="{{ route('home') }}" target="_blank" rel="noopener"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 4h6v6M20 4l-9 9M19 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1h5"/></svg>View website</a>
        </nav>
        <div class="side-foot">
            {{ auth()->user()->email }}
            <form method="post" action="{{ route('admin.logout') }}">@csrf<button type="submit">Log out</button></form>
        </div>
    </aside>
    <main class="main">
        <button type="button" class="btn btn-sm menu-btn" onclick="document.getElementById('shell').classList.toggle('open')">Menu</button>
        @if (session('ok'))<div class="flash flash-ok" role="status">{{ session('ok') }}</div>@endif
        @if (session('error'))<div class="flash flash-error" role="alert">{{ session('error') }}</div>@endif
        @if ($errors->any() && ! View::hasSection('inline-errors'))
            <div class="flash flash-error" role="alert">{{ $errors->first() }}</div>
        @endif
        @yield('content')
    </main>
</div>
<script>
document.addEventListener('click', function (e) {
    var shell = document.getElementById('shell');
    if (shell.classList.contains('open') && !e.target.closest('.side') && !e.target.closest('.menu-btn')) shell.classList.remove('open');
});
document.querySelectorAll('form[data-confirm]').forEach(function (f) {
    f.addEventListener('submit', function (e) { if (!window.confirm(f.dataset.confirm)) e.preventDefault(); });
});
</script>
</body>
</html>
