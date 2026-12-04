<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Admin login · {{ $brand['brand_name'] }}</title>
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v={{ filemtime(public_path('css/admin.css')) }}">
    <style>:root { --brand: {{ $brand['brand_color'] }}; }</style>
</head>
<body>
<div class="login">
    <form class="login-card" method="post" action="{{ route('admin.login.post') }}">
        @csrf
        <div class="brandline">
            @if ($brand['brand_logo'])<img src="{{ route('brand.logo') }}" alt="{{ $brand['brand_name'] }}">@else<h1>{{ $brand['brand_name'] }}</h1>@endif
        </div>
        <h2 style="margin-bottom: 4px">Admin login</h2>
        <p class="muted small" style="margin: 0 0 20px">Manage shipments, tracking and settings.</p>
        @if (session('ok'))<div class="flash flash-ok" role="status" style="margin-bottom: 16px">{{ session('ok') }}</div>@endif
        <div class="field">
            <label for="email">Email</label>
            <input class="input" id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
            @error('email')<div class="err">{{ $message }}</div>@enderror
        </div>
        <div class="field">
            <label for="password">Password</label>
            <input class="input" id="password" type="password" name="password" required autocomplete="current-password">
        </div>
        <label class="check" style="margin-bottom: 18px"><input type="checkbox" name="remember" value="1"> Keep me logged in</label>
        <button class="btn btn-primary" type="submit" style="width: 100%; height: 40px">Log in</button>
    </form>
</div>
</body>
</html>
