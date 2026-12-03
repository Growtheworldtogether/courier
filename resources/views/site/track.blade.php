@extends('layouts.site')
@section('title', 'Track a Package')
@section('description', 'Track your '.$brand['brand_name'].' shipment with your tracking number.')
@section('content')
<div class="page">
    <div class="wrap">
        <h1 class="page-title title-rule">Track a Package</h1>
        <form class="lookup" method="get" action="{{ route('track') }}">
            @isset($problem)<div class="alert alert-err" role="alert">{{ $problem }}</div>@endisset
            <div class="lookup-row">
                <label for="number">Tracking Number</label>
                <div class="lookup-field">
                    <textarea class="input" id="number" name="number" rows="2" placeholder="Enter up to 25 tracking numbers, one per line." autocomplete="off" autocapitalize="characters" spellcheck="false" required maxlength="1500" autofocus>{{ $input ?? '' }}</textarea>
                    <p class="lookup-count" id="count" aria-live="polite">0 of 25 tracking numbers entered.</p>
                </div>
                <button class="btn btn-accent" type="submit">Track</button>
            </div>
            <div class="lookup-links">
                <a class="link link-chev" href="{{ route('shipping') }}#create">Create a Shipment</a>
                <a class="link link-chev" href="{{ route('services') }}#delivery">Delivery Times and Services</a>
                <a class="link lookup-help" href="#safe" id="help-link">Help @include('site._icon', ['name' => 'external'])</a>
            </div>
        </form>

        <div class="help-card" id="safe" hidden>
            @include('site._icon', ['name' => 'box'])
            <h2>Where Is My Tracking Number?</h2>
            <p>It's on your receipt and under the barcode on your label: two letters followed by 16 numbers or letters. Scanning the QR code on the label opens your tracking page directly.</p>
        </div>

        <h2 class="recent-title"><span>Recently Tracked</span></h2>
        <div class="help-card recent" id="recent">
            @include('site._icon', ['name' => 'box'])
            <h3>Recently Tracked Items</h3>
            <p id="recent-empty">Packages you track on this device show up here.</p>
            <ul class="recent-list" id="recent-list" hidden></ul>
        </div>
    </div>
</div>
@push('scripts')
<script>
(function () {
    var box = document.getElementById('number'), count = document.getElementById('count');
    function n() { return box.value.split(/[\r\n,;]+/).filter(function (x) { return x.trim(); }).length; }
    function show() { var c = n(); count.textContent = c + ' of 25 tracking numbers entered.'; count.classList.toggle('over', c > 25); }
    box.addEventListener('input', show); show();

    var safe = document.getElementById('safe');
    function help() { safe.hidden = location.hash !== '#safe'; }
    document.getElementById('help-link').addEventListener('click', function (e) { e.preventDefault(); safe.hidden = !safe.hidden; if (!safe.hidden) safe.scrollIntoView({ behavior: 'smooth', block: 'center' }); });
    window.addEventListener('hashchange', help); help();

    var list = [];
    try { list = JSON.parse(localStorage.getItem('recent_tracked') || '[]'); } catch (e) {}
    if (list.length) {
        var ul = document.getElementById('recent-list');
        list.forEach(function (num) {
            var li = document.createElement('li'), a = document.createElement('a');
            a.href = @json(url('/track')) + '/' + encodeURIComponent(num); a.textContent = num; a.className = 'link';
            li.appendChild(a); ul.appendChild(li);
        });
        ul.hidden = false; document.getElementById('recent-empty').hidden = true;
    }
})();
</script>
@endpush
@endsection
