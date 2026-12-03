@extends('layouts.site')
@section('title', 'Tracking Details')
@push('head')<meta name="robots" content="noindex">@endpush
@section('content')
<div class="page">
    <div class="wrap">
        <div class="td-head">
            <h1 class="page-title title-rule">Tracking Details</h1>
            <form class="mini-track" method="get" action="{{ route('track') }}">
                <input class="input" name="number" aria-label="Tracking number" placeholder="Tracking No." maxlength="40" required>
                <button class="round-go" type="submit" aria-label="Track">@include('site._icon', ['name' => 'arrow'])</button>
            </form>
        </div>
        <div class="td-card tl">
            <div class="td-status"><h2>{{ count($rows) }} Tracking Numbers</h2><a class="link" href="{{ route('track') }}">Track Different Numbers</a></div>
            <ul class="tl-rows">
                @foreach ($rows as $r)
                    <li>
                        @if ($r['found'])
                            <div class="tl-num"><a class="link" href="{{ route('track.show', $r['label']) }}">{{ $r['label'] }}</a></div>
                            <div class="tl-status">{{ $r['status'] }}</div>
                            <div class="tl-update">{{ $r['update'] }}@if ($r['when'])<span>{{ $r['when']->format('m/d/Y, g:i A') }}</span>@endif</div>
                            <a class="link link-chev" href="{{ route('track.show', $r['label']) }}">View Details</a>
                        @else
                            <div class="tl-num">{{ $r['label'] }}</div>
                            <div class="tl-status muted">Not found</div>
                            <div class="tl-update">We couldn't find a shipment with that number. Check it against your receipt or label.</div>
                            <span></span>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
</div>
@endsection
