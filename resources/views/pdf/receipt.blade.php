@php
    $color = $b['brand_color'];
    $paid = $s->charges->where('status', 'paid');
    $total = (float) $s->shipping_charge + (float) $s->charges->sum('amount');
    $due = (float) $s->charges->where('status', 'unpaid')->sum('amount');
@endphp
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<style>
    @page { margin: 40pt 44pt; }
    body { font-family: Helvetica, Arial, sans-serif; font-size: 9.5pt; color: #1c1f24; }
    table { border-collapse: collapse; width: 100%; }
    td, th { vertical-align: top; }
    .muted { color: #6b7280; }
    .brand { font-size: 18pt; font-weight: bold; color: {{ $color }}; }
    .h { font-size: 7.5pt; letter-spacing: 0.8pt; text-transform: uppercase; color: #6b7280; margin-bottom: 4pt; }
    .box { border: 1pt solid #d7dbe0; padding: 10pt 12pt; }
    .num { font-size: 15pt; font-weight: bold; letter-spacing: 0.6pt; }
    .bar { border-top: 3pt solid {{ $color }}; margin: 14pt 0 16pt; }
    .lines th { text-align: left; font-size: 7.5pt; letter-spacing: 0.6pt; text-transform: uppercase; color: #6b7280; border-bottom: 1pt solid #d7dbe0; padding: 6pt 0; }
    .lines td { padding: 7pt 0; border-bottom: 1pt solid #eceef1; }
    .r { text-align: right; }
    .total td { font-weight: bold; border-bottom: none; padding-top: 9pt; }
    .tag { font-size: 7.5pt; font-weight: bold; padding: 2pt 5pt; border-radius: 2pt; }
    .tag-paid { background: #dcfce7; color: #166534; }
    .tag-due { background: #fef3c7; color: #92400e; }
    .foot { position: fixed; bottom: -14pt; left: 0; right: 0; font-size: 7.5pt; color: #6b7280; border-top: 1pt solid #e5e7eb; padding-top: 6pt; }
</style>
</head>
<body>
<table>
    <tr>
        <td>
            @if ($logo)<img src="{{ $logo }}" style="max-height: 38pt; max-width: 180pt"><br>@else<div class="brand">{{ $b['brand_name'] }}</div>@endif
            <div class="muted" style="margin-top: 4pt">{{ $b['brand_legal_name'] }}@if ($b['brand_address']) · {{ $b['brand_address'] }}@endif</div>
        </td>
        <td class="r">
            <div style="font-size: 13pt; font-weight: bold">Shipping receipt</div>
            <div class="muted">Waybill and charges</div>
            <div style="margin-top: 6pt">Issued {{ now()->format('M j, Y') }}</div>
        </td>
    </tr>
</table>

<div class="bar"></div>

<table>
    <tr>
        <td style="width: 70%">
            <div class="h">Tracking number</div>
            <div class="num">{{ $s->prettyNumber() }}</div>
            <img src="{{ $bar }}" style="height: 34pt; width: 260pt; margin-top: 6pt">
        </td>
        <td class="r">
            <img src="{{ $qr }}" style="width: 72pt; height: 72pt"><br>
            <span class="muted" style="font-size: 7.5pt">Scan to track</span>
        </td>
    </tr>
</table>

<table style="margin-top: 16pt">
    <tr>
        <td style="width: 50%; padding-right: 8pt">
            <div class="box">
                <div class="h">From</div>
                <b>{{ $s->sender_name }}</b><br>
                @if ($s->sender_company){{ $s->sender_company }}<br>@endif
                {{ $s->sender_address }}<br>
                {{ $s->sender_city }}@if ($s->sender_state), {{ $s->sender_state }}@endif {{ $s->sender_postcode }}<br>
                {{ $country($s->sender_country) }}
                @if ($s->sender_phone)<br>{{ $s->sender_phone }}@endif
            </div>
        </td>
        <td style="width: 50%; padding-left: 8pt">
            <div class="box">
                <div class="h">To</div>
                <b>{{ $s->receiver_name }}</b><br>
                @if ($s->receiver_company){{ $s->receiver_company }}<br>@endif
                {{ $s->receiver_address }}<br>
                {{ $s->receiver_city }}@if ($s->receiver_state), {{ $s->receiver_state }}@endif {{ $s->receiver_postcode }}<br>
                {{ $country($s->receiver_country) }}
                @if ($s->receiver_phone)<br>{{ $s->receiver_phone }}@endif
            </div>
        </td>
    </tr>
</table>

<table style="margin-top: 14pt" class="box">
    <tr>
        <td><div class="h">Service</div>{{ $s->serviceName() }}<br><span class="muted">{{ $s->serviceRow?->transit }}</span></td>
        <td><div class="h">Ship date</div>{{ $s->ship_date->format('M j, Y') }}</td>
        <td><div class="h">Pieces / weight</div>{{ $s->pieces }} / {{ rtrim(rtrim(number_format($s->weight_lb, 2), '0'), '.') }} lbs</td>
        <td><div class="h">Dimensions</div>@if ($s->length_in){{ (float) $s->length_in }} x {{ (float) $s->width_in }} x {{ (float) $s->height_in }} in @else — @endif</td>
    </tr>
    <tr>
        <td style="padding-top: 10pt"><div class="h">Contents</div>{{ $s->contents ?: '—' }}</td>
        <td style="padding-top: 10pt"><div class="h">Declared value</div>@if ($s->declared_value !== null)USD {{ number_format((float) $s->declared_value, 2) }}@else — @endif</td>
        <td style="padding-top: 10pt"><div class="h">Reference</div>{{ $s->reference ?: '—' }}</td>
        <td style="padding-top: 10pt"><div class="h">Billing</div>{{ ['P/P' => 'Prepaid by sender', 'F/C' => 'Receiver pays', 'T/P' => 'Third party'][$s->billing] ?? $s->billing }}</td>
    </tr>
</table>

<table class="lines" style="margin-top: 18pt">
    <thead><tr><th>Charge</th><th>Invoice</th><th>Status</th><th class="r">Amount (USD)</th></tr></thead>
    <tbody>
        <tr><td>Shipping: {{ $s->serviceName() }}</td><td class="muted">—</td><td><span class="tag tag-paid">PAID</span></td><td class="r">{{ number_format((float) $s->shipping_charge, 2) }}</td></tr>
        @foreach ($s->charges as $c)
            <tr>
                <td>{{ $c->description }}@if ($c->reference)<br><span class="muted">Ref {{ $c->reference }}</span>@endif</td>
                <td class="muted">{{ $c->number }}</td>
                <td>@if ($c->status === 'paid')<span class="tag tag-paid">PAID</span>@else<span class="tag tag-due">DUE</span>@endif</td>
                <td class="r">{{ number_format((float) $c->amount, 2) }}</td>
            </tr>
        @endforeach
        <tr class="total"><td colspan="3">Total</td><td class="r">{{ number_format($total, 2) }}</td></tr>
        @if ($due > 0)<tr class="total"><td colspan="3" style="color: #92400e">Balance due</td><td class="r" style="color: #92400e">{{ number_format($due, 2) }}</td></tr>@endif
    </tbody>
</table>

<div class="foot">
    {{ $b['brand_legal_name'] }}@if ($b['brand_phone']) · {{ $b['brand_phone'] }}@endif @if ($b['brand_email']) · {{ $b['brand_email'] }}@endif · Track at {{ preg_replace('#^https?://#', '', config('app.url')) }}/track
</div>
</body>
</html>
