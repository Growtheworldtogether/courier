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
                <input class="input" id="number" name="number" value="{{ $input ?? '' }}" placeholder="Enter your tracking number" autocomplete="off" autocapitalize="characters" spellcheck="false" required maxlength="40" autofocus>
                <button class="btn btn-accent" type="submit">Track</button>
            </div>
            <div class="lookup-links">
                <a class="link" href="{{ route('shipping') }}#create">Create a Shipment</a>
                <a class="link" href="{{ route('services') }}#delivery">Delivery Times</a>
                <a class="link" href="{{ route('home') }}#help">Help</a>
            </div>
        </form>
        <div class="help-card" id="safe">
            @include('site._icon', ['name' => 'box'])
            <h2>Where Is My Tracking Number?</h2>
            <p>It's on your receipt and under the barcode on your label: two letters followed by 16 numbers or letters. Scanning the QR code on the label opens your tracking page directly.</p>
            <p style="margin-top: 14px">We only ever ask for payment into an account in the name <strong>{{ $brand['brand_legal_name'] }}</strong>. We never ask for gift cards, cryptocurrency or payment to a personal account.</p>
        </div>
    </div>
</div>
@endsection
