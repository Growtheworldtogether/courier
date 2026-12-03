@extends('layouts.site')
@section('title', 'Tracking Details')
@push('head')<meta name="robots" content="noindex">@endpush
@php
    $headline = match (true) {
        $s->isRequest() => 'Request Received',
        $s->isHeld() => 'On Hold',
        default => [
            'booked' => 'Label Created', 'picked_up' => 'Picked Up', 'in_transit' => 'On the Way',
            'customs' => 'In Customs', 'out_for_delivery' => 'Out for Delivery', 'delivered' => 'Delivered',
            'exception' => 'Delivery Exception',
        ][$s->status] ?? $s->statusName(),
    };
    $steps = ['Label Created', 'Picked Up', 'We Have Your Package', 'On the Way', 'Out for Delivery', 'Delivered'];
    $latest = $s->events->first();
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
                        @if ($s->delivered_at)
                            <div class="td-label">Delivered On</div>
                            <div class="td-date">{{ $s->delivered_at->isToday() ? 'Today, ' : '' }}{{ $s->delivered_at->format('l, F d \a\t g:i A') }}</div>
                        @elseif ($s->isRequest())
                            <div class="td-label">Next Step</div>
                            <div class="td-date">Waiting for your package to reach us</div>
                        @elseif ($s->isHeld())
                            <div class="td-label">Scheduled Delivery</div>
                            <div class="td-date">Pending: we'll update this once it moves again</div>
                        @elseif ($eta)
                            <div class="td-label">Scheduled Delivery</div>
                            <div class="td-date">{{ $eta->isToday() ? 'Today, ' : ($eta->isTomorrow() ? 'Tomorrow, ' : $eta->format('l, ')) }}{{ $eta->format('F d') }} by {{ $eta->format('g:i A') }}</div>
                        @endif

                        @if ($latest && ! $s->isRequest())
                            <div class="td-loc">Last Location:<b>{{ $place($latest->location) ?? '—' }}, {{ $latest->occurred_at->format('m/d/Y, g:i A') }}</b></div>
                        @endif

                        @unless ($s->isRequest())
                            <div @class(['steps', 'held' => $s->isHeld()]) style="--w: {{ round($step / 5 * (100 - 100 / 6), 2) }}%; --h: {{ round($step / 5 * 100, 2) }}%" aria-label="Progress: {{ $steps[$step] }}">
                                <div class="fill"></div>
                                @foreach ($steps as $i => $label)
                                    <div @class(['s', 'done' => $i < $step || ($i === $step && $s->delivered_at), 'now' => $i === $step && ! $s->delivered_at])><i></i>{{ $label }}</div>
                                @endforeach
                            </div>
                        @endunless

                        @if ($s->isHeld())
                            <div class="hold" role="alert">
                                <h3>{{ $s->hold_reason }}</h3>
                                @if ($s->hold_instructions)<p>{{ $s->hold_instructions }}</p>@endif
                                @if ($unpaid->isNotEmpty())
                                    <div class="inv">
                                        @foreach ($unpaid as $c)
                                            <div class="inv-row"><div><strong>{{ $c->description }}</strong><div class="muted" style="font-size: 14px">Invoice {{ $c->number }}@if ($c->reference) · Ref {{ $c->reference }}@endif</div></div><strong>${{ number_format((float) $c->amount, 2) }}</strong></div>
                                        @endforeach
                                        <div class="inv-row inv-total"><span>Amount Due</span><span>${{ number_format((float) $unpaid->sum('amount'), 2) }} USD</span></div>
                                    </div>
                                    @php $ref = $unpaid->count() === 1 ? $unpaid->first()->number : $s->tracking_number; @endphp
                                    @forelse ($methods as $m)
                                        <div class="pay">
                                            <h4>Pay by {{ $m->typeName() }}</h4>
                                            <dl>
                                                <dt>Account name</dt><dd>{{ $brand['brand_legal_name'] }}</dd>
                                                @foreach ($m->fields() as $key => $label)
                                                    @if (! empty($m->config[$key]))<dt>{{ $label }}</dt><dd>{{ $m->config[$key] }}<button class="copybtn" type="button" data-copy="{{ $m->config[$key] }}">Copy</button></dd>@endif
                                                @endforeach
                                                <dt>Payment reference</dt><dd>{{ $ref }}<button class="copybtn" type="button" data-copy="{{ $ref }}">Copy</button></dd>
                                            </dl>
                                        </div>
                                    @empty
                                        <p>To pay, @if ($brand['brand_phone'])call us on {{ $brand['brand_phone'] }} @else contact us @endif and quote your invoice number.</p>
                                    @endforelse
                                    <p style="font-size: 14.5px">Only pay into an account in the name <strong>{{ $brand['brand_legal_name'] }}</strong>. Your package moves again once your payment reaches us.</p>
                                @endif
                            </div>
                        @endif

                        <div class="hist-head"><h3>Package History</h3><span class="muted" style="font-size: 14px">Times shown in Atlanta time</span></div>
                        <ul class="hist">
                            @foreach ($s->events as $e)
                                <li>
                                    <div class="d">{{ $e->occurred_at->format('m/d/Y') }}<br>{{ $e->occurred_at->format('g:i A') }}</div>
                                    <div class="w">
                                        @if ($loop->first || $e->status !== $s->events[$loop->index - 1]->status)<b>{{ ['requested' => 'Request Received', 'booked' => 'Label Created', 'picked_up' => 'Picked Up', 'in_transit' => 'On the Way', 'customs' => 'In Customs', 'out_for_delivery' => 'Out for Delivery', 'delivered' => 'Delivered', 'on_hold' => 'On Hold', 'exception' => 'Delivery Exception'][$e->status] ?? '' }}</b>@endif
                                        <span>{{ $e->description }}</span>
                                        @if ($e->location)<span>{{ $place($e->location) }}</span>@endif
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                        <div class="td-actions">
                            <a class="btn btn-accent" href="{{ route('home') }}#help">Get Help With This Package</a>
                            <a class="btn btn-outline" href="{{ route('shipping') }}#create">Ship a Package</a>
                        </div>
                    </div>
                </div>

                <div class="safe">
                    @include('site._icon', ['name' => 'lock'])
                    <div>
                        <h3>Stay Safe: Avoid Fraud and Scams</h3>
                        <p>We only ask for payment into an account in the name {{ $brand['brand_legal_name'] }}. Never pay with gift cards or cryptocurrency.</p>
                    </div>
                    <a class="btn btn-outline" href="{{ route('track') }}#safe">Tips to Stay Safe</a>
                </div>
            </div>

            <aside class="details">
                <h3>Shipment Details</h3>
                <dl>
                    <div><dt>Ship To</dt><dd>{{ mb_strtoupper($s->receiver_city) }}@if ($s->receiver_state), {{ mb_strtoupper($s->receiver_state) }}@endif {{ $s->receiver_country }}</dd></div>
                    <div><dt>Ship From</dt><dd>{{ mb_strtoupper($s->sender_city) }}@if ($s->sender_state), {{ mb_strtoupper($s->sender_state) }}@endif {{ $s->sender_country }}</dd></div>
                    <div><dt>Service</dt><dd>{{ $s->serviceName() }}</dd></div>
                    <div><dt>Weight</dt><dd>{{ rtrim(rtrim(number_format($s->weight_lb, 2), '0'), '.') }} lbs · {{ $s->pieces }} {{ Str::plural('package', $s->pieces) }}</dd></div>
                    <div><dt>Shipped On</dt><dd>{{ $s->ship_date->format('m/d/Y') }}</dd></div>
                </dl>
            </aside>
        </div>
    </div>
</div>
@push('scripts')
<script>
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
