@extends('layouts.site')
@section('title', 'Tracking Details')
@push('head')<meta name="robots" content="noindex">@endpush
@php
    $headline = \App\Http\Controllers\SiteController::headline($s);
    $steps = ['Label Created', 'We Have Your Package', 'On the Way', 'Out for Delivery', 'Delivery'];
    $n = [0, 1, 1, 2, 3, 4][$step];   // our six internal stages shown as UPS's five
    $latest = $s->events->first();
    $at = fn ($d) => $s->localTime($d);
    $deliveredAt = $at($s->delivered_at);
    $latestAt = $at($latest?->occurred_at);
    $country = fn ($c) => \App\Support\RoutePlanner::countryName($c);
    $place = fn ($loc) => $loc ? preg_replace_callback('/, ([A-Z]{2})$/', fn ($m) => ', '.$country($m[1]), $loc) : null;
@endphp
@section('content')
<div class="page">
    <div class="wrap">
        <div class="td">
            <div class="td-head" style="grid-column: 1 / -1">
                <h1 class="page-title title-rule">Tracking Details</h1>
                <form class="mini-track" method="get" action="{{ route('track') }}">
                    <input class="input" name="number" aria-label="Tracking number" placeholder="Tracking No." maxlength="40" required>
                    <button class="round-go" type="submit" aria-label="Track">@include('site._icon', ['name' => 'arrow'])</button>
                </form>
            </div>

            <div style="display: grid; gap: 22px; min-width: 0">
                @if (session('created'))
                    <div class="alert alert-ok" role="status"><strong>Your shipment request is in.</strong> Keep this tracking number. We'll confirm your shipment once the package is with us.</div>
                @endif

                <div class="td-card">
                    <div @class(['td-status', 'held' => $s->isHeld()])>
                        <h2>{{ $headline }}</h2>
                        <span class="td-num">{{ $s->tracking_number }}<button type="button" data-copy="{{ $s->tracking_number }}" aria-label="Copy tracking number">@include('site._icon', ['name' => 'copy'])</button></span>
                    </div>
                    <div class="td-body">
                        <div class="td-label">Latest Update</div>
                        <div class="td-update">{{ $latest ? $latest->description : 'No Information Available' }}</div>

                        @if ($s->delivered_at)
                            <div class="td-label td-gap">Delivered On</div>
                            <div class="td-date">{{ $deliveredAt->isToday() ? 'Today, ' : '' }}{{ $deliveredAt->format('l, F d \a\t g:i A') }}</div>
                        @elseif ($s->isRequest())
                            <div class="td-label td-gap">Next Step</div>
                            <div class="td-date">Waiting for your package to reach us</div>
                        @elseif ($s->isHeld())
                            <div class="td-label td-gap">Scheduled Delivery</div>
                            <div class="td-date">Pending: we'll update this once it moves again</div>
                        @elseif (! $s->isShipping() && ! $eta)
                            <div class="td-label td-gap">Scheduled Delivery</div>
                            <div class="td-date">Pending: we'll update this once your package ships</div>
                        @elseif ($eta)
                            <div class="td-label td-gap">Scheduled Delivery</div>
                            <div class="td-date">{{ $eta->isToday() ? 'Today, ' : ($eta->isTomorrow() ? 'Tomorrow, ' : $eta->format('l, ')) }}{{ $eta->format('F d') }} by {{ $eta->format('g:i A') }}</div>
                        @endif

                        @if ($s->isHeld())
                            <div class="hold" role="alert">
                                <h3>{{ $s->hold_reason }}</h3>
                                @if ($s->hold_instructions)<p>{{ $s->hold_instructions }}</p>@endif
                                @include('site._pay')
                            </div>
                        @endif

                        @if ($latest && ! $s->isRequest())
                            <div class="td-loc">Last Location:<b>{{ $place($latest->location) ?? '—' }}, {{ $latestAt->format('m/d/Y, g:i A') }}</b></div>
                        @endif

                        @unless ($s->isRequest())
                            <div @class(['steps', 'held' => $s->isHeld()]) style="--w: {{ round($n / 4 * 80, 2) }}%; --h: {{ round($n / 4 * 100, 2) }}%" aria-label="Progress: {{ $steps[$n] }}">
                                <div class="fill"></div>
                                @foreach ($steps as $i => $label)
                                    <div @class(['s', 'done' => $i < $n || ($i === $n && $s->delivered_at), 'now' => $i === $n && ! $s->delivered_at])><i></i>{{ $label }}</div>
                                @endforeach
                            </div>
                        @endunless

                        @if ($s->isRequest() && $unpaid->isNotEmpty())
                            <div class="hold" role="status">
                                <h3>Payment needed to start your shipment</h3>
                                <p>Pay the amount below and we confirm your shipment as soon as it reaches us.</p>
                                @include('site._pay')
                            </div>
                        @endif

                        <div class="td-toggle"><button type="button" class="link-btn" id="hist-toggle" aria-expanded="false" aria-controls="hist">Show Details <span class="chev" aria-hidden="true"></span></button></div>
                        <div id="hist" hidden>
                        <div class="hist-head"><h3>Package History</h3><span class="muted" style="font-size: 14px">Times shown in the recipient's local time ({{ $latestAt?->format('T') ?? $at(now())->format('T') }})</span></div>
                            <ul class="hist">
                                @foreach ($s->events as $e)
                                    <li>
                                        <div class="d">{{ $at($e->occurred_at)->format('m/d/Y') }}<br>{{ $at($e->occurred_at)->format('g:i A') }}</div>
                                        <div class="w">
                                            @if ($loop->first || $e->status !== $s->events[$loop->index - 1]->status)<b>{{ ['requested' => 'Request Received', 'booked' => 'Label Created', 'picked_up' => 'Picked Up', 'in_transit' => 'On the Way', 'customs' => 'In Customs', 'out_for_delivery' => 'Out for Delivery', 'delivered' => 'Delivered', 'on_hold' => 'On Hold', 'exception' => 'Delivery Exception'][$e->status] ?? '' }}</b>@endif
                                            <span>{{ $e->description }}</span>
                                            @if ($e->location)<span>{{ $place($e->location) }}</span>@endif
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <aside class="details">
                <h3>Shipment Details</h3>
                <dl>
                    <div><dt>Ship To</dt><dd>{{ mb_strtoupper($s->receiver_city) }}@if ($s->receiver_state), {{ mb_strtoupper($s->receiver_state) }}@endif {{ $s->receiver_country }}</dd></div>
                    <div><dt>Service</dt><dd>{{ $brand['brand_name'] }} {{ $s->serviceName() }}</dd></div>
                    <div><dt>Shipment Category</dt><dd>{{ str_contains((string) $s->service, 'freight') ? 'Freight' : 'Package' }}</dd></div>
                    <div><dt>Shipped / Billed On</dt><dd>{{ $s->ship_date->format('m/d/Y') }}</dd></div>
                </dl>
            </aside>
        </div>
    </div>
</div>
@push('scripts')
<script>
(function () {
    var t = document.getElementById('hist-toggle'), h = document.getElementById('hist');
    t.addEventListener('click', function () {
        var open = h.hidden; h.hidden = !open;
        t.setAttribute('aria-expanded', open ? 'true' : 'false');
        t.firstChild.nodeValue = open ? 'Hide Details ' : 'Show Details ';
    });
    try {
        var n = @json($s->tracking_number), l = JSON.parse(localStorage.getItem('recent_tracked') || '[]').filter(function (x) { return x !== n; });
        l.unshift(n); localStorage.setItem('recent_tracked', JSON.stringify(l.slice(0, 10)));
    } catch (e) {}
})();
document.querySelectorAll('[data-copy]').forEach(function (b) {
    b.addEventListener('click', function () {
        if (!navigator.clipboard) return;
        navigator.clipboard.writeText(b.dataset.copy).then(function () {
            if (b.classList.contains('copybtn')) { b.textContent = 'Copied'; setTimeout(function () { b.textContent = 'Copy'; }, 1500); }
        });
    });
});
</script>
@endpush
@endsection
