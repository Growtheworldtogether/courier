@extends('layouts.site')
@section('title', 'Track a shipment')
@section('description', 'Track your '.$brand['brand_name'].' shipment with your tracking number.')
@section('content')
<section class="page-head">
    <div class="wrap">
        <h1>Track a shipment</h1>
        <p class="lead">Enter the tracking number from your receipt or label.</p>
    </div>
</section>
<section class="section" style="padding-top: 48px">
    <div class="wrap" style="max-width: 760px">
        <form class="form-card" method="get" action="{{ route('track') }}">
            @isset($problem)<div class="alert alert-err" role="alert">{{ $problem }}</div>@endisset
            <label for="number" style="display: block; font-weight: 650; color: var(--ink); margin-bottom: 8px">Tracking number</label>
            <div class="track-row">
                <input class="input mono" id="number" name="number" value="{{ $input ?? '' }}" placeholder="e.g. {{ $brand['tracking_prefix'] }} 4829 1736 5021 8374" autocomplete="off" autocapitalize="characters" spellcheck="false" required maxlength="40" autofocus>
                <button class="btn btn-accent" type="submit">Track</button>
            </div>
            <p class="hint">Two letters followed by 16 numbers or letters. Spaces don't matter.</p>
        </form>
        <p class="muted" style="margin-top: 22px; text-align: center">Can't find your number? @if ($brand['brand_phone'])Call us on <a href="tel:{{ preg_replace('/[^0-9+]/', '', $brand['brand_phone']) }}">{{ $brand['brand_phone'] }}</a>.@else Contact us with your name and the sender's name.@endif</p>
    </div>
</section>
@endsection
