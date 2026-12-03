@extends('layouts.site')
@section('title', 'Tracking '.$s->prettyNumber())
@push('head')<meta name="robots" content="noindex">@endpush
@php
    $headline = match (true) {
        $s->isRequest() => 'Request received',
        $s->isHeld() => 'On hold',
        default => $s->statusName(),
    };
    $steps = ['Label created', 'Picked up', 'In transit', 'Out for delivery', 'Delivered'];
    $latest = $s->events->first();
    $countryName = fn ($c) => \App\Support\RoutePlanner::countryName($c);
@endphp
@section('content')
<section class="page-head" style="padding-bottom: 40px">
    <div class="wrap">
        <div class="crumbs"><a href="{{ route('track') }}">Tracking</a> / {{ $s->prettyNumber() }}</div>
        <form method="get" action="{{ route('track') }}" class="track-row" style="max-width: 620px">
            <input class="input mono" name="number" aria-label="Track another number" value="{{ $s->prettyNumber() }}" maxlength="40" required>
            <button class="btn btn-accent" type="submit">Track</button>
        </form>
    </div>
</section>

<section class="section" style="padding-top: 44px">
    <div class="wrap">
        @if (session('created'))
            <div class="alert alert-ok" role="status">
                <strong>Your shipment request is in.</strong> Your tracking number is <span class="mono">{{ $s->prettyNumber() }}</span>. Write it on the package or keep this page. We'll confirm it once the package is with us.
            </div>
        @endif

        <div class="trk-top">
            <div>
                <span class="status-chip {{ $s->isHeld() ? 'on_hold' : $s->status }}">{{ $headline }}</span>
                <div class="trk-status" style="margin-top: 14px">{{ $latest?->description ?? $headline }}</div>
                <div class="trk-when">
                    @if ($s->delivered_at)
                        Delivered {{ $s->delivered_at->format('l, F j, Y \a\t g:i a') }}
                    @elseif ($s->isRequest())
                        Waiting for the package to reach us
                    @elseif ($s->isHeld())
                        Delivery date will be updated once it moves again
                    @elseif ($eta)
                        Estimated delivery: <strong style="color: var(--ink)">{{ $eta->format('l, F j') }}</strong> by {{ $eta->format('g:i a') }}
                    @endif
                </div>
            </div>
            <div style="text-align: right">
                <div class="muted" style="font-size: 14px">Tracking number</div>
                <div class="mono" style="font-size: 20px; font-weight: 700; color: var(--ink)">{{ $s->prettyNumber() }}</div>
            </div>
        </div>

        @unless ($s->isRequest())
        <div @class(['progress', 'held' => $s->isHeld()]) style="--w: {{ $step * 20 }}%" aria-label="Progress: {{ $steps[$step] }}">
            <div class="bar"></div>
            @foreach ($steps as $i => $label)
                <div @class(['p', 'done' => $i < $step || ($i === $step && $s->delivered_at), 'now' => $i === $step && ! $s->delivered_at])><div class="dot"></div>{{ $label }}</div>
            @endforeach
        </div>
        @endunless

        @if ($s->isHeld())
            <div class="notice" role="alert">
                <h2>@include('site._icon', ['name' => 'pause']){{ $s->hold_reason }}</h2>
                @if ($s->hold_instructions)<p>{{ $s->hold_instructions }}</p>@endif

                @if ($unpaid->isNotEmpty())
                    <div class="invoice">
                        @foreach ($unpaid as $c)
                            <div class="invoice-row">
                                <div><strong style="color: var(--ink)">{{ $c->description }}</strong><div class="muted" style="font-size: 14px">Invoice {{ $c->number }}@if ($c->reference) · Ref {{ $c->reference }}@endif</div></div>
                                <strong style="color: var(--ink)">${{ number_format((float) $c->amount, 2) }}</strong>
                            </div>
                        @endforeach
                        <div class="invoice-row invoice-total"><span>Amount due</span><span>${{ number_format((float) $unpaid->sum('amount'), 2) }} USD</span></div>
                    </div>

                    @if ($methods->isNotEmpty())
                        <div class="pay">
                            @foreach ($methods as $m)
                                <div class="pay-method">
                                    <h3>Pay by {{ $m->typeName() }}</h3>
                                    <dl class="pay-grid">
                                        <dt>Account name</dt><dd>{{ $brand['brand_legal_name'] }}</dd>
                                        @foreach ($m->fields() as $key => $label)
                                            @if (! empty($m->config[$key]))
                                                <dt>{{ $label }}</dt><dd><span class="mono">{{ $m->config[$key] }}</span><button class="copy" type="button" data-copy="{{ $m->config[$key] }}">Copy</button></dd>
                                            @endif
                                        @endforeach
                                        <dt>Payment reference</dt><dd><span class="mono">{{ $unpaid->count() === 1 ? $unpaid->first()->number : $s->tracking_number }}</span><button class="copy" type="button" data-copy="{{ $unpaid->count() === 1 ? $unpaid->first()->number : $s->tracking_number }}">Copy</button></dd>
                                    </dl>
                                </div>
                            @endforeach
                            <p style="font-size: 14.5px; margin: 0">Only pay into an account in the name <strong>{{ $brand['brand_legal_name'] }}</strong>. We never ask for gift cards, cryptocurrency or payment to a personal account. Your shipment moves again once the payment reaches us.</p>
                        </div>
                    @else
                        <p style="font-size: 15px">To pay, @if ($brand['brand_phone'])call us on {{ $brand['brand_phone'] }} @else contact us @endif and quote your invoice number.</p>
                    @endif
                @endif
            </div>
        @endif

        <div class="trk-grid">
            <div class="panel">
                <div class="panel-h"><h2>Shipment history</h2><span class="muted" style="font-size: 14px">Times are local to Atlanta</span></div>
                <div class="panel-b">
                    <ul class="history">
                        @foreach ($s->events as $e)
                            <li @class(['hold' => $e->status === 'on_hold'])>
                                <div class="when"><b>{{ $e->occurred_at->format('M j') }}</b>{{ $e->occurred_at->format('g:i a') }}</div>
                                <div class="rail"><i></i></div>
                                <div>
                                    <div class="what">{{ $e->description }}</div>
                                    @if ($e->location)<div class="where">{{ $e->location }}</div>@endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
            <div class="panel">
                <div class="panel-h"><h2>Shipment details</h2></div>
                <div class="panel-b">
                    <dl class="kv">
                        <div><dt>Service</dt><dd>{{ $s->serviceName() }}<div class="muted" style="font-weight: 400; font-size: 14px">{{ $s->serviceRow?->transit }}</div></dd></div>
                        <div><dt>From</dt><dd>{{ $s->sender_city }}@if ($s->sender_state), {{ $s->sender_state }}@endif, {{ $countryName($s->sender_country) }}</dd></div>
                        <div><dt>To</dt><dd>{{ $s->receiver_city }}@if ($s->receiver_state), {{ $s->receiver_state }}@endif, {{ $countryName($s->receiver_country) }}</dd></div>
                        <div><dt>Ship date</dt><dd>{{ $s->ship_date->format('F j, Y') }}</dd></div>
                        <div><dt>Pieces and weight</dt><dd>{{ $s->pieces }} · {{ rtrim(rtrim(number_format($s->weight_lb, 2), '0'), '.') }} lbs</dd></div>
                    </dl>
                    <p class="muted" style="font-size: 14px; margin-top: 18px">Questions about this shipment? @if ($brand['brand_phone'])Call {{ $brand['brand_phone'] }}@elseif ($brand['brand_email'])Email {{ $brand['brand_email'] }}@else Contact us @endif with your tracking number.</p>
                </div>
            </div>
        </div>
    </div>
</section>
@push('scripts')
<script>
document.querySelectorAll('[data-copy]').forEach(function (b) {
    b.addEventListener('click', function () {
        navigator.clipboard && navigator.clipboard.writeText(b.dataset.copy).then(function () { b.textContent = 'Copied'; setTimeout(function () { b.textContent = 'Copy'; }, 1500); });
    });
});
</script>
@endpush
@endsection
