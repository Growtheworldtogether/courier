@extends('layouts.site')
@section('title', 'Page Not Found')
@push('head')<meta name="robots" content="noindex">@endpush
@php
    $links = [
        ['Track a Package', route('track')],
        ['Create a Shipment', route('shipping').'#create'],
        ['Schedule a Pickup', route('shipping').'#create'],
        ['Delivery Times and Services', route('services')],
        ['Help and Support Center', route('support')],
    ];
@endphp
@section('content')
<section class="svc-hero nf">
    <div class="wrap">
        <div class="svc-hero-copy">
            <h1 class="page-title title-rule">Sorry! We Can't Find That Page.</h1>
            <p class="svc-lead">Looks like the page you're trying to find may have been moved or deleted.</p>
        </div>
        <img class="svc-hero-img" src="{{ asset('img/site/express.webp') }}" alt="" width="760" height="420">
    </div>
</section>
<section class="svc-block nf-links">
    <div class="wrap">
        <h2 class="title-rule">Let's Get You Back on Track</h2>
        <p class="svc-intro">Here are some popular links that may help.</p>
        <ul class="svc-links">
            @foreach ($links as [$label, $url])
                <li><a class="link link-chev" href="{{ $url }}">{{ $label }}</a></li>
            @endforeach
        </ul>
    </div>
</section>
@endsection
