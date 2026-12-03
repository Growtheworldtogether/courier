@php
    $links = [['shipping', 'Shipping'], ['track', 'Tracking'], ['services', 'Products & Services']];
    $phoneHref = $brand['brand_phone'] ? 'tel:'.preg_replace('/[^0-9+]/', '', $brand['brand_phone']) : null;
    $mapUrl = 'https://www.google.com/maps/search/?api=1&query='.urlencode($brand['brand_legal_name'].' '.($brand['brand_address'] ?: 'Atlanta, GA'));
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@hasSection('title')@yield('title') | {{ $brand['brand_name'] }}@else{{ $brand['brand_name'] }} | Shipping and Tracking @endif</title>
    <meta name="description" content="@yield('description', $brand['brand_tagline'])">
    <meta property="og:title" content="@yield('title', $brand['brand_name'])">
    <meta property="og:description" content="@yield('description', $brand['brand_tagline'])">
    <meta name="theme-color" content="{{ $brand['brand_color'] }}">
    <link rel="stylesheet" href="{{ asset('css/site.css') }}?v={{ filemtime(public_path('css/site.css')) }}">
    <style>:root { --brand: {{ $brand['brand_color'] }}; --accent: {{ $brand['brand_accent'] }}; }</style>
    @stack('head')
</head>
<body>
<a class="skip" href="#main">Skip to content</a>
@php $alert = trim((string) ($brand['brand_alert'] ?? '')); @endphp
<div class="util">
    <div class="wrap">
        <div class="util-item">
            <button type="button" class="util-btn util-loc" data-menu="loc-menu" aria-expanded="false" aria-controls="loc-menu">
                @include('site._icon', ['name' => 'pin'])<span class="u">Find Closest {{ $brand['brand_name'] }} Location</span><i class="chev" aria-hidden="true"></i>
            </button>
            <div class="util-menu" id="loc-menu" hidden>
                <h3>Drop-off locations in Georgia</h3>
                @forelse ($dropoffs as $d)<p>{{ $d }}</p>@empty<p>Drop-off is in Georgia only. We confirm your nearest location when you book.</p>@endforelse
                @if ($brand['brand_hours'])<p class="muted">{{ $brand['brand_hours'] }}</p>@endif
                <p><a class="link link-chev" href="{{ $mapUrl }}" target="_blank" rel="noopener">View on a Map</a></p>
            </div>
        </div>
        <div class="util-right">
            <div class="util-item">
                <button type="button" class="util-btn" data-menu="alert-menu" aria-expanded="false" aria-controls="alert-menu">
                    <span class="util-ico">@include('site._icon', ['name' => 'alert'])@if ($alert)<b class="badge" aria-label="1 alert">1</b>@endif</span><span class="u">Service Alerts</span>
                </button>
                <div class="util-menu util-menu-r" id="alert-menu" hidden>
                    <h3>Service Alerts</h3>
                    <p>{{ $alert ?: 'There are no service alerts right now.' }}</p>
                </div>
            </div>
            <div class="util-item">
                <button type="button" class="util-btn" data-menu="lang-menu" aria-expanded="false" aria-controls="lang-menu">
                    <span class="u">United States - English</span><i class="chev" aria-hidden="true"></i>
                </button>
                <div class="util-menu util-menu-r" id="lang-menu" hidden>
                    <h3>Country and language</h3>
                    <p><b>United States - English</b></p>
                </div>
            </div>
            <a class="u" href="{{ route('support') }}">Support</a>
        </div>
    </div>
</div>
<header class="header" id="header">
    <div class="wrap">
        @php $initials = collect(preg_split('/\s+/', trim($brand['brand_name'])))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode(''); @endphp
        <a class="logo" href="{{ route('home') }}" aria-label="{{ $brand['brand_name'] }} home">
            @if ($brand['brand_logo'])
                <img src="{{ route('brand.logo') }}?v={{ md5($brand['brand_logo']) }}" alt="{{ $brand['brand_name'] }}">
            @else
                <span class="logo-ph" title="Upload your logo in Admin, Branding">{{ $initials ?: 'LOGO' }}</span>
            @endif
        </a>
        <nav class="nav" aria-label="Main">
            @foreach ($links as [$route, $text])
                <a href="{{ route($route) }}" @class(['on' => request()->routeIs($route, $route.'.*')])>{{ $text }}</a>
            @endforeach
        </nav>
        <a class="btn btn-accent" href="{{ route('shipping') }}#create">Ship Now</a>
        <button class="burger" type="button" aria-label="Menu" aria-expanded="false" onclick="var h=document.getElementById('header');this.setAttribute('aria-expanded',h.classList.toggle('open'))">@include('site._icon', ['name' => 'menu'])</button>
    </div>
</header>

<main id="main">
    @yield('content')
</main>

<footer class="footer" id="site-footer">
    <div class="wrap">
        <div class="footer-cols">
            <div class="foot-sec">
                <h4 class="foot-head">Support<span class="foot-chev" aria-hidden="true"></span></h4>
                <div class="foot-body">
                    <ul>
                        <li><a href="{{ route('support') }}">Help and Support Center</a></li>
                        <li><a href="{{ route('track') }}">Track a Package</a></li>
                        <li><a href="{{ route('support') }}#faq">Shipping Questions</a></li>
                        <li><a href="{{ route('services') }}#delivery">Delivery Times</a></li>
                    </ul>
                </div>
            </div>
            <div class="foot-sec">
                <h4 class="foot-head">Shipping<span class="foot-chev" aria-hidden="true"></span></h4>
                <div class="foot-body">
                    <ul>
                        <li><a href="{{ route('shipping') }}#create">Create a Shipment</a></li>
                        <li><a href="{{ route('services') }}#domestic">Domestic Shipping</a></li>
                        <li><a href="{{ route('services') }}#international">International Shipping</a></li>
                        <li><a href="{{ route('shipping') }}#create">Schedule a Pickup</a></li>
                    </ul>
                </div>
            </div>
            <div class="foot-sec">
                <h4 class="foot-head">Products &amp; Services<span class="foot-chev" aria-hidden="true"></span></h4>
                <div class="foot-body">
                    <ul>
                        <li><a href="{{ route('services') }}#express">Express Parcels</a></li>
                        <li><a href="{{ route('services') }}#air">Air Cargo</a></li>
                        <li><a href="{{ route('services') }}#ocean">Ocean Freight</a></li>
                        <li><a href="{{ route('services') }}#local">Local Delivery</a></li>
                    </ul>
                </div>
            </div>
            <div class="foot-sec">
                <h4 class="foot-head">Connect With Us<span class="foot-chev" aria-hidden="true"></span></h4>
                <div class="foot-body">
                    @php
                        $socialLabels = ['facebook' => 'Facebook', 'x' => 'X', 'instagram' => 'Instagram', 'linkedin' => 'LinkedIn', 'youtube' => 'YouTube'];
                        $socials = array_filter([
                            'facebook' => $brand['social_facebook'], 'x' => $brand['social_x'],
                            'instagram' => $brand['social_instagram'], 'linkedin' => $brand['social_linkedin'],
                            'youtube' => $brand['social_youtube'],
                        ]);
                    @endphp
                    <ul class="footer-social">
                        @foreach (($socials ?: array_fill_keys(array_keys($socialLabels), null)) as $net => $url)
                            <li>
                                @if ($url)<a href="{{ $url }}" target="_blank" rel="noopener"><span class="soc">@include('site._social', ['name' => $net])</span>{{ $socialLabels[$net] }}</a>
                                @else<span class="soc">@include('site._social', ['name' => $net])</span>{{ $socialLabels[$net] }}@endif
                            </li>
                        @endforeach
                    </ul>
                    @unless ($socials)<p class="footer-note">Add your links in Branding settings.</p>@endunless
                    <div class="footer-contact">
                        <span>{{ $brand['brand_address'] ?: 'Atlanta, GA' }}</span>
                        @if ($brand['brand_hours'])<span>{{ $brand['brand_hours'] }}</span>@endif
                        @if ($phoneHref)<span><a href="{{ $phoneHref }}">{{ $brand['brand_phone'] }}</a></span>@endif
                        @if ($brand['brand_email'])<span><a href="mailto:{{ $brand['brand_email'] }}">{{ $brand['brand_email'] }}</a></span>@endif
                    </div>
                </div>
            </div>
        </div>

        <div class="foot-sec foot-legal-sec">
            <h4 class="foot-head">Legal<span class="foot-chev" aria-hidden="true"></span></h4>
            <div class="foot-body">
                <div class="footer-legal">
                    <span><a href="{{ route('home') }}">Home</a></span>
                    <span><a href="{{ route('shipping') }}#create">Ship Now</a></span>
                    <span><a href="{{ route('track') }}">Tracking</a></span>
                    <span><a href="{{ route('terms') }}">Terms and Conditions</a></span>
                    <span><a href="{{ route('privacy') }}">Privacy Notice</a></span>
                    <span><a href="{{ route('cookies') }}">Cookie Settings</a></span>
                </div>
            </div>
        </div>
        <p class="copy">Copyright &copy; {{ date('Y') }} {{ $brand['brand_legal_name'] }}. All rights reserved.</p>
    </div>
</footer>

<script>
(function () {
    var mq = window.matchMedia('(max-width: 720px)');
    var secs = document.querySelectorAll('#site-footer .foot-sec');
    function apply() {
        secs.forEach(function (sec) {
            var head = sec.querySelector('.foot-head');
            if (mq.matches) {
                if (!head.dataset.acc) {
                    head.dataset.acc = '1';
                    head.setAttribute('role', 'button');
                    head.setAttribute('tabindex', '0');
                    head.addEventListener('click', toggle);
                    head.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); toggle.call(head); } });
                }
                sec.classList.remove('open');
            } else {
                sec.classList.add('open');
            }
        });
    }
    function toggle() { this.parentElement.classList.toggle('open'); }
    apply();
    mq.addEventListener('change', apply);
})();
</script>
<script>
(function () {
    var btns = document.querySelectorAll('.util [data-menu]');
    function closeAll(except) {
        btns.forEach(function (b) {
            if (b === except) return;
            b.setAttribute('aria-expanded', 'false');
            document.getElementById(b.dataset.menu).hidden = true;
        });
    }
    btns.forEach(function (b) {
        b.addEventListener('click', function (e) {
            e.stopPropagation();
            var m = document.getElementById(b.dataset.menu), open = m.hidden;
            closeAll(b);
            m.hidden = !open;
            b.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    });
    document.addEventListener('click', function (e) { if (!e.target.closest('.util-menu')) closeAll(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeAll(); });
})();
</script>
@stack('scripts')
</body>
</html>
