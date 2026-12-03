@php
    $color = $b['brand_color'];
    $accent = $b['brand_accent'] ?: '#ffb500';
    $total = (float) $s->shipping_charge + (float) $s->charges->sum('amount');
    $due = (float) $s->charges->where('status', 'unpaid')->sum('amount');
    $dims = $s->length_in ? (float) $s->length_in.' x '.(float) $s->width_in.' x '.(float) $s->height_in.' in' : null;
    $category = str_contains((string) $s->service, 'freight') ? 'Freight' : 'Package';
    $billing = ['P/P' => 'Prepaid by sender', 'F/C' => 'Receiver pays', 'T/P' => 'Third party'][$s->billing] ?? $s->billing;
@endphp
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<style>
    @page { margin: 34pt 46pt 50pt; }
    body { font-family: Helvetica, Arial, sans-serif; font-size: 10pt; color: #121212; }
    table { border-collapse: collapse; width: 100%; }
    td, th { vertical-align: top; }
    .muted { color: #6b6b6b; }
    .r { text-align: right; }
    .brand { font-size: 18pt; font-weight: bold; color: {{ $color }}; }
    .title { font-size: 24pt; line-height: 1; }
    .rule { width: 52pt; border-top: 3.5pt solid {{ $accent }}; margin: 8pt 0 0 auto; }
    .band { background: #dff0f0; padding: 10pt 16pt; margin-top: 16pt; }
    .band .lab { font-size: 8pt; color: #4a6b6b; }
    .band .num { font-size: 17pt; font-weight: bold; color: #064e4e; letter-spacing: 0.4pt; margin-top: 2pt; }
    .band .st { font-size: 15pt; color: #064e4e; }
    h2 { font-size: 13.5pt; font-weight: normal; margin: 14pt 0 0; padding-bottom: 5pt; border-bottom: 1pt solid #b9b9b9; }
    .grid td { width: 50%; padding: 7pt 14pt 0 0; }
    .grid .k { font-weight: bold; font-size: 9.5pt; margin-bottom: 3pt; }
    .grid .v { color: #555; line-height: 1.4; }
    .lines th { text-align: left; font-size: 8.5pt; font-weight: bold; background: #f2f1ef; padding: 7pt 8pt; }
    .lines td { padding: 7pt 8pt; border-bottom: 1pt solid #e3e1de; }
    .total td { font-weight: bold; font-size: 11pt; border-bottom: none; padding-top: 8pt; }
    .tag { font-size: 7.5pt; font-weight: bold; padding: 2pt 5pt; }
    .tag-paid { background: #dff0f0; color: #064e4e; }
    .tag-due { background: #fdf0d5; color: #8a5a00; }
    .note { margin-top: 10pt; padding: 10pt 12pt; background: #fdf0d5; color: #5c3b00; }
    .foot { position: fixed; bottom: -30pt; left: 0; right: 0; font-size: 8pt; color: #6b6b6b; border-top: 1pt solid #cfcfcf; padding-top: 7pt; }
</style>
</head>
<body>
<table>
    <tr>
        <td>
            @if ($logo)<img src="{{ $logo }}" style="max-height: 40pt; max-width: 190pt">@else<div class="brand">{{ $b['brand_name'] }}</div>@endif
            <div class="muted" style="margin-top: 5pt">{{ $b['brand_legal_name'] }}@if ($b['brand_address']) · {{ $b['brand_address'] }}@endif</div>
        </td>
        <td class="r">
            <div class="title">Shipment Receipt</div>
            <div class="rule"></div>
            <div class="muted" style="margin-top: 7pt">Issued {{ now()->format('F j, Y') }}</div>
        </td>
    </tr>
</table>

<div class="band">
    <table>
        <tr>
            <td>
                <div class="lab">Tracking Number</div>
                <div class="num">{{ $s->prettyNumber() }}</div>
            </td>
            <td class="r">
                <div class="lab">Status</div>
                <div class="st">{{ $s->statusName() }}</div>
            </td>
        </tr>
    </table>
</div>

<table style="margin-top: 10pt">
    <tr>
        <td><img src="{{ $bar }}" style="height: 30pt; width: 250pt"></td>
        <td class="r"><img src="{{ $qr }}" style="width: 56pt; height: 56pt"><br><span class="muted" style="font-size: 7.5pt">Scan to track</span></td>
    </tr>
</table>

<h2>Shipment Details</h2>
<table class="grid">
    <tr>
        <td>
            <div class="k">Ship From</div>
            <div class="v">{{ $s->sender_name }}@if ($s->sender_company)<br>{{ $s->sender_company }}@endif<br>{{ $s->sender_address }}<br>{{ trim($s->sender_city.($s->sender_state ? ', '.$s->sender_state : '').' '.$s->sender_postcode) }}<br>{{ $country($s->sender_country) }}@if ($s->sender_phone)<br>{{ $s->sender_phone }}@endif</div>
        </td>
        <td>
            <div class="k">Ship To</div>
            <div class="v">{{ $s->receiver_name }}@if ($s->receiver_company)<br>{{ $s->receiver_company }}@endif<br>{{ $s->receiver_address }}<br>{{ trim($s->receiver_city.($s->receiver_state ? ', '.$s->receiver_state : '').' '.$s->receiver_postcode) }}<br>{{ $country($s->receiver_country) }}@if ($s->receiver_phone)<br>{{ $s->receiver_phone }}@endif</div>
        </td>
    </tr>
    <tr>
        <td><div class="k">Service</div><div class="v">{{ $s->serviceName() }}@if ($s->serviceRow?->transit && ! str_contains(mb_strtolower($s->serviceName()), mb_strtolower($s->serviceRow->transit))) ({{ $s->serviceRow->transit }})@endif</div></td>
        <td><div class="k">Shipment Category</div><div class="v">{{ $category }}</div></td>
    </tr>
    <tr>
        <td><div class="k">Shipped / Billed On</div><div class="v">{{ $s->ship_date->format('m/d/Y') }}</div></td>
        <td><div class="k">Weight</div><div class="v">{{ rtrim(rtrim(number_format($s->weight_lb, 2), '0'), '.') }} lbs, {{ $s->pieces }} {{ \Illuminate\Support\Str::plural('package', $s->pieces) }}</div></td>
    </tr>
    <tr>
        <td><div class="k">Dimensions</div><div class="v">{{ $dims ?: '—' }}</div></td>
        <td><div class="k">Contents</div><div class="v">{{ $s->contents ?: '—' }}</div></td>
    </tr>
    <tr>
        <td><div class="k">Declared Value</div><div class="v">@if ($s->declared_value !== null)USD {{ number_format((float) $s->declared_value, 2) }}@else — @endif</div></td>
        <td><div class="k">Billing</div><div class="v">{{ $billing }}@if ($s->reference) · Ref {{ $s->reference }}@endif</div></td>
    </tr>
</table>

<h2>Charges</h2>
<table class="lines" style="margin-top: 10pt">
    <thead><tr><th>Description</th><th>Invoice</th><th>Status</th><th class="r">Amount (USD)</th></tr></thead>
    <tbody>
        @if ((float) $s->shipping_charge > 0)
            <tr><td>Shipping: {{ $s->serviceName() }}</td><td class="muted">—</td><td><span class="tag tag-paid">PAID</span></td><td class="r">{{ number_format((float) $s->shipping_charge, 2) }}</td></tr>
        @endif
        @forelse ($s->charges as $c)
            <tr>
                <td>{{ $c->description }}@if ($c->reference)<br><span class="muted">Ref {{ $c->reference }}</span>@endif</td>
                <td class="muted">{{ $c->number }}</td>
                <td>@if ($c->status === 'paid')<span class="tag tag-paid">PAID</span>@else<span class="tag tag-due">DUE</span>@endif</td>
                <td class="r">{{ number_format((float) $c->amount, 2) }}</td>
            </tr>
        @empty
            @if ((float) $s->shipping_charge <= 0)<tr><td colspan="4" class="muted">No charges yet.</td></tr>@endif
        @endforelse
        <tr class="total"><td colspan="3">Total</td><td class="r">{{ number_format($total, 2) }}</td></tr>
        @if ($due > 0)<tr class="total"><td colspan="3" style="color: #8a5a00">Balance Due</td><td class="r" style="color: #8a5a00">{{ number_format($due, 2) }}</td></tr>@endif
    </tbody>
</table>
@if ($due > 0)
    <div class="note">Pay by bank transfer and use the invoice number as your payment reference. We confirm your shipment once your payment is received.</div>
@endif

<div class="foot">
    {{ $b['brand_legal_name'] }}@if ($b['brand_phone']) · {{ $b['brand_phone'] }}@endif @if ($b['brand_email']) · {{ $b['brand_email'] }}@endif · Track at {{ preg_replace('#^https?://#', '', config('app.url')) }}/track
</div>
</body>
</html>
