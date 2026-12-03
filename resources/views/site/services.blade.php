@extends('layouts.site')
@section('title', 'Products & Services')
@section('description', 'Express parcels, air cargo, ocean freight and local delivery.')
@php
    $domestic = $services->where('region', 'domestic');
    $intl = $services->where('region', 'international');
    $lines = [
        ['express', 'Express Parcels', 'Documents and parcels, door to door. Overnight and 2-3 day options in the US, and 1-3 business days to most countries, with customs paperwork prepared with you.'],
        ['air', 'Air Cargo', 'Boxes and pallets too large or heavy for express, flown on scheduled flights and collected from the destination airport for delivery.'],
        ['ocean', 'Ocean Freight', 'Full or shared containers and barrels by sea, with customs clearance and delivery at the destination arranged for you.'],
        ['local', 'Local Delivery', 'Same-day and next-day local delivery in cities across the country with our own drivers, plus regular routes for shops and online sellers.'],
    ];
    $options = [
        ['Drop Off Near You', 'Bring your package to one of our drop-off locations and hand it over.'],
        ['Pickup From Your Door', 'Tell us when you are ready and we call to arrange a collection time.'],
        ['Customs Paperwork', 'Tell us what is inside and where it is going; we prepare the export documents with you.'],
        ['Tracked End to End', 'Every shipment gets its own tracking number and page, and the QR code on your label opens it.'],
    ];
    $handling = [
        ['Ground with Freight Pricing', 'Shipments of 150 lbs. or more are handled by arrangement, including pallets.'],
        ['Items We Cannot Ship', 'Loose batteries, aerosols and anything flammable cannot be shipped.'],
        ['Holds and Delays', 'If a shipment is held, for example for customs, the reason and next steps appear on its tracking page.'],
        ['Delivery Times', 'Times count from when we receive your package. Customs can add time on international shipments.'],
    ];
    $resources = [
        ['Track a Package', route('track')],
        ['Create a Shipment', route('shipping').'#create'],
        ['Where Is My Tracking Number?', route('track').'#safe'],
        ['Schedule a Pickup', route('shipping').'#create'],
        ['Shipping Questions', route('support').'#faq'],
    ];
@endphp
@section('content')
<section class="svc-hero">
    <div class="wrap">
        <div class="svc-hero-copy">
            <nav class="crumbs-d" aria-label="Breadcrumb"><a href="{{ route('home') }}">Home</a><span>/</span>Products &amp; Services</nav>
            <h1 class="page-title title-rule">{{ $brand['brand_name'] }} Shipping Services</h1>
            <p class="svc-lead">Whether you are sending across town or across the world, we have service options to help you find the right balance of speed and cost.</p>
            <div class="svc-hero-btns">
                <a class="btn btn-accent" href="{{ route('shipping') }}#create">Ship Now</a>
                <a class="btn btn-outline" href="{{ route('track') }}">Track a Package</a>
            </div>
        </div>
        <img class="svc-hero-img" src="{{ asset('img/site/express.webp') }}" alt="" width="760" height="420">
    </div>
</section>

<nav class="svc-tabs" aria-label="Service types">
    <div class="wrap">
        <button type="button" class="on" data-tab="domestic" id="domestic-tab">Domestic Shipping Services</button>
        <button type="button" data-tab="international" id="international-tab">International Shipping Services</button>
        <button type="button" data-tab="additional" id="additional-tab">Cargo and Freight Services</button>
    </div>
</nav>

<section class="svc-panel" id="domestic" data-panel>
    <div class="wrap">
        <h2 class="title-rule">Domestic Shipping Services</h2>
        <p class="svc-intro">We offer flexible shipping within the United States, ready to meet your needs.</p>
        <div class="svc-grid">
            @foreach ($domestic as $svc)
                <article class="svc-card">
                    <h3>{{ $svc->name }}</h3>
                    <p>{{ $svc->delivery_note }}</p>
                    <span class="svc-time">{{ $svc->transit }}</span>
                </article>
            @endforeach
        </div>
    </div>
</section>

<section class="svc-panel" id="international" data-panel>
    <div class="wrap">
        <h2 class="title-rule">International Shipping Services</h2>
        <p class="svc-intro">Ship from the United States to the world, or bring packages in from abroad. Delivery times count from when we receive your package.</p>
        <div class="svc-grid">
            @foreach ($intl as $svc)
                <article class="svc-card">
                    <h3>{{ $svc->name }}</h3>
                    <p>{{ $svc->delivery_note }}</p>
                    <span class="svc-time">{{ $svc->transit }}</span>
                </article>
            @endforeach
        </div>
    </div>
</section>

<section class="svc-panel" id="additional" data-panel>
    <div class="wrap">
        <h2 class="title-rule">Cargo and Freight Services</h2>
        <p class="svc-intro">For anything bigger than a parcel, from a box of stock to a full container.</p>
        <img class="svc-banner" src="{{ asset('img/site/air.webp') }}" alt="" loading="lazy" width="1600" height="893">
        <div class="svc-grid svc-grid-4">
            @foreach ($lines as [$key, $title, $text])
                <article class="svc-card" id="{{ $key }}">
                    <h3>{{ $title }}</h3>
                    <p>{{ $text }}</p>
                </article>
            @endforeach
        </div>
    </div>
</section>

<section class="svc-offer">
    <div class="wrap">
        <div>
            <h2>Ready to send something?</h2>
            <p>Create a shipment online and get your tracking number straight away. We confirm the price when your package reaches us.</p>
        </div>
        <a class="btn btn-accent" href="{{ route('shipping') }}#create">Start Shipping</a>
    </div>
</section>

<section class="svc-block" id="delivery">
    <div class="wrap">
        <h2 class="title-center title-rule">Delivery Options and Services</h2>
        <p class="svc-intro svc-center">Need more information about how handover and delivery work? Start here.</p>
        <div class="svc-two">
            <div class="svc-side" role="tablist">
                <button type="button" class="on" data-side="opt" role="tab">Delivery Options</button>
                <button type="button" data-side="hand" role="tab">Handling and Customs</button>
            </div>
            <div class="svc-side-body">
                <div data-sidepanel="opt">
                    <h3>Delivery Options</h3>
                    @foreach ($options as [$h, $t])<h4>{{ $h }}</h4><p>{{ $t }}</p>@endforeach
                </div>
                <div data-sidepanel="hand" hidden>
                    <h3>Handling and Customs</h3>
                    @foreach ($handling as [$h, $t])<h4>{{ $h }}</h4><p>{{ $t }}</p>@endforeach
                </div>
            </div>
        </div>
    </div>
</section>

<section class="svc-block svc-tools">
    <div class="wrap">
        <h2 class="title-center title-rule">Tools for Smarter Shipping</h2>
        <div class="svc-tool-row">
            <div class="svc-tool">
                @include('site._art', ['name' => 'tracking', 'fallback' => 'box'])
                <div>
                    <h3>Track a Package</h3>
                    <p>Enter your tracking number to see where your shipment is, what has happened so far and when it should arrive.</p>
                    <a class="btn btn-outline" href="{{ route('track') }}">Track Now</a>
                </div>
            </div>
            <div class="svc-tool">
                @include('site._art', ['name' => 'shipping', 'fallback' => 'box'])
                <div>
                    <h3>Create a Shipment</h3>
                    <p>Tell us who it is from, who it is for and what is inside. You get your tracking number straight away.</p>
                    <a class="btn btn-outline" href="{{ route('shipping') }}#create">Create Shipment</a>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="svc-block">
    <div class="wrap">
        <h2 class="title-center title-rule">Who We Ship For</h2>
        <p class="svc-intro svc-center">Not sure which service fits? <a href="{{ route('support') }}#contact">Talk to our team</a> and tell us what you ship.</p>
        <img class="svc-banner" src="{{ asset('img/site/sellers.webp') }}" alt="" loading="lazy" width="1600" height="893">
        <div class="svc-three">
            <article class="svc-card"><h3>Individuals</h3><p>Gifts, documents, barrels and household goods to loved ones at home and abroad. Drop off at one of our locations or we pick up.</p></article>
            <article class="svc-card"><h3>Online Sellers</h3><p>Regular pickups, same-day local delivery and international shipping for stores that sell online. One tracking link per order.</p></article>
            <article class="svc-card"><h3>Businesses</h3><p>Air and ocean freight, Ground with Freight Pricing for 150+ lbs., and scheduled local routes in the cities we serve.</p></article>
        </div>
    </div>
</section>

<section class="svc-block svc-res">
    <div class="wrap">
        <h2 class="title-center title-rule">Additional Shipping Resources</h2>
        <p class="svc-intro svc-center">Explore these resources to stay prepared and keep shipping simple.</p>
        <ul class="svc-links">
            @foreach ($resources as [$t, $u])<li><a class="link" href="{{ $u }}">{{ $t }}</a></li>@endforeach
        </ul>
    </div>
</section>

@push('scripts')
<script>
(function () {
    var tabs = document.querySelectorAll('.svc-tabs button'), panels = document.querySelectorAll('[data-panel]');
    function show(id) {
        var ok = false;
        panels.forEach(function (p) { var on = p.id === id; p.hidden = !on; if (on) ok = true; });
        tabs.forEach(function (b) { b.classList.toggle('on', b.dataset.tab === id); });
        return ok;
    }
    tabs.forEach(function (b) { b.addEventListener('click', function () { show(b.dataset.tab); }); });
    function fromHash() {
        var id = location.hash.slice(1), el = id && document.getElementById(id);
        if (!el) { show('domestic'); return; }
        var panel = el.closest('[data-panel]');
        if (panel) { show(panel.id); el.scrollIntoView(); }
        else show('domestic');
    }
    window.addEventListener('hashchange', fromHash); fromHash();

    var side = document.querySelectorAll('.svc-side button');
    side.forEach(function (b) {
        b.addEventListener('click', function () {
            side.forEach(function (x) { x.classList.toggle('on', x === b); });
            document.querySelectorAll('[data-sidepanel]').forEach(function (p) { p.hidden = p.dataset.sidepanel !== b.dataset.side; });
        });
    });
})();
</script>
@endpush
@endsection
