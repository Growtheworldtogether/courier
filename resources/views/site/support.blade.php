@extends('layouts.site')
@section('title', 'Help and Support Center')
@section('description', 'Answers about shipping, paying and tracking with '.$brand['brand_name'].', and how to reach us.')
@php
    $tiles = [
        ['Track a Package', 'See where your shipment is and what has happened so far.', route('track'), 'Track Now'],
        ['Create a Shipment', 'Get a price, pay and receive your tracking number.', route('shipping').'#create', 'Ship Now'],
        ['Where Is My Tracking Number?', 'Find it on your receipt and under the barcode on your label.', route('track').'#safe', 'Find Out How'],
        ['Delivery Times and Services', 'Compare services and how long each one takes.', route('services'), 'View Services'],
        ['Schedule a Pickup', 'Choose pickup when you book and we call to arrange a time.', route('shipping').'#create', 'Schedule Now'],
        ['Contact Us', 'Call, email or visit us.', '#contact', 'Contact Us'],
    ];
@endphp
@section('content')
<div class="page">
    <div class="wrap">
        <nav class="crumbs-d" aria-label="Breadcrumb"><a href="{{ route('home') }}">Home</a><span>/</span>Support</nav>
        <h1 class="page-title title-rule">Help and Support Center</h1>
        <p class="svc-lead">Find answers, follow a package or get in touch with us.</p>

        <div class="svc-grid sup-tiles">
            @foreach ($tiles as [$title, $text, $url, $cta])
                <a class="svc-card sup-tile" href="{{ $url }}">
                    <h3>{{ $title }}</h3>
                    <p>{{ $text }}</p>
                    <span class="link link-chev">{{ $cta }}</span>
                </a>
            @endforeach
        </div>

        <h2 class="sup-h title-rule">Shipping Questions</h2>
        @include('site._faq')

        <h2 class="sup-h title-rule" id="contact">Contact Us</h2>
        <div class="svc-grid sup-contact">
            <div class="svc-card">
                <h3>Talk to Us</h3>
                @if ($brand['brand_phone'])<p><a class="link" href="tel:{{ preg_replace('/[^0-9+]/', '', $brand['brand_phone']) }}">{{ $brand['brand_phone'] }}</a></p>@endif
                @if ($brand['brand_email'])<p><a class="link" href="mailto:{{ $brand['brand_email'] }}">{{ $brand['brand_email'] }}</a></p>@endif
                @unless ($brand['brand_phone'] || $brand['brand_email'])<p>Add your phone and email in Admin, Branding.</p>@endunless
                @if ($brand['brand_hours'])<p class="muted">{{ $brand['brand_hours'] }}</p>@endif
            </div>
            <div class="svc-card">
                <h3>Headquarters</h3>
                <p>{{ $brand['brand_address'] ?: 'Atlanta, GA' }}</p>
            </div>
            <div class="svc-card">
                <h3>Drop-off Locations</h3>
                @forelse ($dropoffs as $d)<p>{{ $d }}</p>@empty<p>Use "Find Closest {{ $brand['brand_name'] }} Location" at the top of the page to search by ZIP code, city or state, or choose pickup when you book.</p>@endforelse
            </div>
        </div>
    </div>
</div>
@endsection
