@extends('layouts.site')
@section('title', 'Products & Services')
@section('description', 'Express parcels, air cargo, ocean freight and local delivery from Atlanta.')
@php
    $lines = [
        ['express', 'Express parcels', 'Documents and parcels, door to door', 'The fastest way to send documents and parcels across the US or overseas. Your package travels with our partners\' express networks and is tracked from our hub to the door.', [
            ['Domestic and international', 'Overnight and 2-3 day options in the US; 1-3 business days to most countries.'],
            ['Customs paperwork included', 'We prepare the export and import documents with you.'],
            ['Tracked end to end', 'Every scan shows on your tracking page.'],
        ], 'bolt'],
        ['air', 'Air cargo', 'Heavier shipments on scheduled flights', 'For boxes, pallets and goods too large or heavy for express. Good for business stock, household goods and anything that needs to arrive within days, not weeks.', [
            ['Loose boxes or pallets', 'Consolidated with other shipments to keep the cost down.'],
            ['Airport to door', 'Collected from the destination airport and delivered.'],
            ['Commercial cargo welcome', 'Invoices, packing lists and permits handled with you.'],
        ], 'plane'],
        ['ocean', 'Ocean freight', 'Containers and barrels by sea', 'The lowest cost per pound for large volumes: moving home, shipping a car, or stocking a shop abroad.', [
            ['Full or shared containers', '20 ft and 40 ft containers, or space in a shared one.'],
            ['Barrels and drums', 'A popular way to send household goods to family.'],
            ['Port to door', 'Customs clearance and delivery at the destination arranged for you.'],
        ], 'ship'],
        ['local', 'Local delivery', 'Same day and next day across metro Atlanta', 'Our own drivers in our own vans, for deliveries across Atlanta and the surrounding counties.', [
            ['Same-day delivery', 'Book in the morning, delivered the same day.'],
            ['Pickup from your door', 'We collect from homes, shops and offices.'],
            ['Regular routes for businesses', 'Daily or weekly runs for shops and online sellers.'],
        ], 'truck'],
    ];
@endphp
@section('content')
<section class="page-head">
    <img class="page-head-img" src="{{ asset('img/site/air.webp') }}" alt="">
    <div class="wrap">
        <h1>Products &amp; Services</h1>
        <p class="lead">Four ways to ship, from one envelope to a full container, all from our Atlanta hub.</p>
        <div style="display: flex; gap: 10px; margin-top: 28px; flex-wrap: wrap">
            @foreach ($lines as [$key, $title])
                <a class="btn btn-ghost" style="height: 42px; font-size: 15px" href="#{{ $key }}">{{ $title }}</a>
            @endforeach
        </div>
    </div>
</section>

@foreach ($lines as $i => [$key, $title, $sub, $text, $facts, $icon])
    <section @class(['section', 'section-soft' => $i % 2 === 1]) id="{{ $key }}">
        <div class="wrap split">
            <div class="split-img" @if ($i % 2 === 1) style="order: 2" @endif><img src="{{ asset('img/site/'.$key.'.webp') }}" alt="" loading="lazy"></div>
            <div>
                <div class="eyebrow">{{ $sub }}</div>
                <h2>{{ $title }}</h2>
                <p class="lead">{{ $text }}</p>
                <ul class="facts-list">
                    @foreach ($facts as [$h, $p])
                        <li>@include('site._icon', ['name' => 'check'])<div><strong>{{ $h }}</strong>{{ $p }}</div></li>
                    @endforeach
                </ul>
                <div style="display: flex; gap: 12px; flex-wrap: wrap">
                    <a class="btn btn-brand" href="{{ route('shipping') }}#create">Create a shipment</a>
                    <a class="btn btn-line" href="{{ route('shipping') }}#options">Delivery times</a>
                </div>
            </div>
        </div>
    </section>
@endforeach

<section class="section section-brand">
    <div class="wrap">
        <div class="section-head">
            <div>
                <div class="eyebrow" style="color: var(--accent)">Who we ship for</div>
                <h2>For people, online sellers and businesses</h2>
            </div>
        </div>
        <div class="regions" style="grid-template-columns: repeat(3, 1fr)">
            <div class="region">
                <div class="count">Individuals</div>
                <h3>Sending to family and friends</h3>
                <p>Gifts, documents, barrels and household goods to loved ones at home and abroad. Drop off at our hub or we pick up.</p>
            </div>
            <div class="region">
                <div class="count">Online sellers</div>
                <h3>Getting orders to customers</h3>
                <p>Regular pickups, same-day local delivery and international shipping for stores that sell online.</p>
            </div>
            <div class="region">
                <div class="count">Businesses</div>
                <h3>Freight, stock and documents</h3>
                <p>Air and ocean freight, Bulk &amp; Freight for 150+ lbs, and scheduled routes across Atlanta.</p>
            </div>
        </div>
    </div>
</section>

<section class="section">
    <div class="wrap split">
        <div>
            <div class="eyebrow">For online sellers</div>
            <h2>Ship your orders without leaving the studio</h2>
            <p class="lead">We collect from you, deliver across Atlanta the same day and send international orders with the paperwork done.</p>
            <ul class="facts-list">
                <li>@include('site._icon', ['name' => 'check'])<div><strong>Scheduled pickups</strong>Daily or on the days you ship.</div></li>
                <li>@include('site._icon', ['name' => 'check'])<div><strong>One tracking link per order</strong>Send it to your customer; they follow it to the door.</div></li>
                <li>@include('site._icon', ['name' => 'check'])<div><strong>Bulk rates</strong>Ask us about pricing for regular volume.</div></li>
            </ul>
            <a class="btn btn-brand" href="{{ route('shipping') }}#create">Create a shipment</a>
        </div>
        <div class="split-img"><img src="{{ asset('img/site/sellers.webp') }}" alt="" loading="lazy"></div>
    </div>
</section>
@endsection
