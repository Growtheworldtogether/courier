@extends('layouts.site')
@section('title', 'Shipping')
@section('description', 'Domestic and international shipping options from Atlanta, and online booking.')
@php
    $intlGroups = [
        'Same day' => fn ($s) => $s->transit_days_max === 0,
        '1-3 business days' => fn ($s) => $s->transit_days_max > 0 && $s->transit_days_min <= 1,
        '2+ business days' => fn ($s) => $s->transit_days_min >= 2,
    ];
    $intl = $services->where('region', 'international');
@endphp
@section('content')
<section class="page-head">
    <img class="page-head-img" src="{{ asset('img/site/express.webp') }}" alt="">
    <div class="wrap">
        <h1>Shipping</h1>
        <p class="lead">Pick the delivery time that suits you, then book your shipment online.</p>
        <div style="display: flex; gap: 12px; margin-top: 28px; flex-wrap: wrap">
            <a class="btn btn-accent" href="#create">Create a shipment</a>
            <a class="btn btn-ghost" href="#options">See delivery options</a>
        </div>
    </div>
</section>

<section class="section section-soft" id="options">
    <div class="wrap">
        <div class="section-head">
            <div>
                <div class="eyebrow">Shipping services</div>
                <h2>Delivery options</h2>
                <p class="lead">Delivery times count from when we receive your package. Customs can add time on international shipments.</p>
            </div>
        </div>
        <div class="speeds">
            <div class="speed-box">
                <h3>@include('site._icon', ['name' => 'truck'])Within the US</h3>
                <ul class="speed-list">
                    @foreach ($services->where('region', 'domestic') as $svc)
                        <li><strong>{{ $svc->name }}</strong><span class="t">{{ $svc->transit }}</span>@if ($svc->delivery_note)<span class="n">{{ $svc->delivery_note }}</span>@endif</li>
                    @endforeach
                </ul>
            </div>
            <div class="speed-box">
                <h3>@include('site._icon', ['name' => 'globe'])International</h3>
                <ul class="speed-list">
                    @foreach ($intlGroups as $group => $match)
                        @php $rows = $intl->filter($match); @endphp
                        @if ($rows->isNotEmpty())
                            <li class="speed-group" style="display: block">{{ $group }}</li>
                            @foreach ($rows as $svc)
                                <li><strong>{{ $svc->name }}</strong><span class="t">{{ $svc->transit }}</span>@if ($svc->delivery_note)<span class="n">{{ $svc->delivery_note }}</span>@endif</li>
                            @endforeach
                        @endif
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
</section>

<section class="section" id="create">
    <div class="wrap">
        <div class="section-head">
            <div>
                <div class="eyebrow">Book online</div>
                <h2>Create a shipment</h2>
                <p class="lead">You get a tracking number as soon as you send this. We confirm the price and details when the package reaches us.</p>
            </div>
        </div>

        @if ($errors->any())
            <div class="alert alert-err" role="alert">Please check the {{ Str::plural('field', $errors->count()) }} marked below.</div>
        @endif

        <form method="post" action="{{ route('shipping.store') }}" class="trk-grid" style="margin-top: 0" novalidate>
            @csrf
            <div class="hp" aria-hidden="true"><label>Website <input name="website" tabindex="-1" autocomplete="off"></label></div>
            <input type="hidden" name="t" value="{{ time() }}">
            <div>
                <fieldset class="form-card"><legend>1. Sender</legend>@include('site._party', ['p' => 'sender'])
                    <div class="field" style="margin-bottom: 0">
                        <label for="sender_email">Email <span class="opt">(optional)</span></label>
                        <input class="input" id="sender_email" type="email" name="sender_email" value="{{ old('sender_email') }}" maxlength="120" autocomplete="email">
                        @error('sender_email')<div class="err">{{ $message }}</div>@enderror
                    </div>
                </fieldset>
                <fieldset class="form-card"><legend>2. Receiver</legend>@include('site._party', ['p' => 'receiver'])</fieldset>
                <fieldset class="form-card">
                    <legend>3. Package</legend>
                    <div class="row row-3">
                        <div class="field">
                            <label for="pieces">Number of packages</label>
                            <input class="input" id="pieces" type="number" name="pieces" min="1" max="99" value="{{ old('pieces', 1) }}" required>
                        </div>
                        <div class="field">
                            <label for="weight_lb">Total weight (lbs)</label>
                            <input class="input" id="weight_lb" type="number" step="0.1" min="0.1" name="weight_lb" value="{{ old('weight_lb') }}" required>
                            @error('weight_lb')<div class="err">{{ $message }}</div>@enderror
                        </div>
                        <div class="field">
                            <label for="declared_value">Value in USD <span class="opt">(optional)</span></label>
                            <input class="input" id="declared_value" type="number" step="0.01" min="0" name="declared_value" value="{{ old('declared_value') }}">
                        </div>
                    </div>
                    <div class="row row-3">
                        <div class="field"><label for="length_in">Length (in) <span class="opt">(optional)</span></label><input class="input" id="length_in" type="number" step="0.1" min="0" name="length_in" value="{{ old('length_in') }}"></div>
                        <div class="field"><label for="width_in">Width (in)</label><input class="input" id="width_in" type="number" step="0.1" min="0" name="width_in" value="{{ old('width_in') }}"></div>
                        <div class="field"><label for="height_in">Height (in)</label><input class="input" id="height_in" type="number" step="0.1" min="0" name="height_in" value="{{ old('height_in') }}"></div>
                    </div>
                    <div class="field" style="margin-bottom: 0">
                        <label for="contents">What's inside?</label>
                        <input class="input" id="contents" name="contents" value="{{ old('contents') }}" required maxlength="200" placeholder="e.g. Clothing, shoes and documents">
                        <p class="hint">Customs needs this for international shipments. Some items can't be shipped, such as batteries sent loose, aerosols and anything flammable.</p>
                        @error('contents')<div class="err">{{ $message }}</div>@enderror
                    </div>
                </fieldset>
            </div>

            <div class="sticky">
                <fieldset class="form-card">
                    <legend>4. Delivery option</legend>
                    <div class="service-pick" id="service-pick">
                        @foreach ($services as $svc)
                            <label data-region="{{ $svc->region }}">
                                <input type="radio" name="service" value="{{ $svc->code }}" @checked(old('service') === $svc->code) required>
                                <span><strong>{{ $svc->name }}</strong>@if ($svc->delivery_note)<small>{{ $svc->delivery_note }}</small>@endif</span>
                                <span class="t">{{ $svc->transit }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('service')<div class="err">{{ $message }}</div>@enderror
                </fieldset>
                <fieldset class="form-card">
                    <legend>5. Getting it to us</legend>
                    <div class="service-pick" style="margin-bottom: 18px">
                        <label><input type="radio" name="handover" value="dropoff" @checked(old('handover', 'dropoff') === 'dropoff')><span><strong>I'll drop it off</strong><small>At our hub: {{ $brand['brand_address'] ?: 'Atlanta, GA' }}</small></span><span></span></label>
                        <label><input type="radio" name="handover" value="pickup" @checked(old('handover') === 'pickup')><span><strong>Pick it up from me</strong><small>We call you to arrange a time</small></span><span></span></label>
                    </div>
                    <div class="field">
                        <label for="notes">Anything we should know? <span class="opt">(optional)</span></label>
                        <textarea class="input" id="notes" name="notes" maxlength="500">{{ old('notes') }}</textarea>
                    </div>
                    <button class="btn btn-accent" type="submit" style="width: 100%; height: 54px; font-size: 17px">Create shipment</button>
                    <p class="hint" style="text-align: center">You pay when we receive the package.</p>
                </fieldset>
            </div>
        </form>
    </div>
</section>
@push('scripts')
<script>
(function () {
    var from = document.getElementById('sender_country'), to = document.getElementById('receiver_country');
    var options = document.querySelectorAll('#service-pick label');
    function sync() {
        var region = from.value !== to.value ? 'international' : 'domestic';
        options.forEach(function (l) {
            var show = l.dataset.region === region;
            l.hidden = !show;
            var input = l.querySelector('input');
            if (!show && input.checked) input.checked = false;
        });
    }
    from.addEventListener('change', sync); to.addEventListener('change', sync); sync();
})();
</script>
@endpush
@endsection
