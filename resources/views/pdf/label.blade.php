@php
    $s = $shipment;
    $b = $brand;
    $dims = $s->length_in && $s->width_in && $s->height_in
        ? rtrim(rtrim(number_format($s->length_in, 1), '0'), '.').'x'.rtrim(rtrim(number_format($s->width_in, 1), '0'), '.').'x'.rtrim(rtrim(number_format($s->height_in, 1), '0'), '.').' IN'
        : null;
    $up = fn ($v) => mb_strtoupper((string) $v);
@endphp
<!doctype html>
<html>
<head>
<meta charset="utf-8">
<style>
    @page { margin: 0; }
    * { box-sizing: border-box; }
    body { margin: 0; font-family: Helvetica, Arial, sans-serif; color: #000; }
    .label { position: absolute; left: 9pt; top: 9pt; width: 270pt; height: 414pt; border: 2pt solid #000; }
    table { border-collapse: collapse; width: 100%; }
    td { vertical-align: top; padding: 0; }
    .row { border-bottom: 2pt solid #000; }
    .small { font-size: 6.6pt; line-height: 1.22; }
    .from { padding: 4pt 5pt 3pt; }
    .meta { text-align: right; padding: 4pt 5pt 3pt; font-size: 6.6pt; line-height: 1.3; }
    .meta b { font-size: 8.5pt; }
    .to { padding: 3pt 5pt 4pt; height: 80pt; }
    .to-label { font-size: 7.5pt; font-weight: bold; }
    .to-lines { padding-left: 22pt; font-size: 10.5pt; line-height: 1.22; }
    .to-city { padding-left: 22pt; font-size: 16.5pt; font-weight: bold; line-height: 1.15; margin-top: 1pt; }
    .code2d { width: 80pt; padding: 4pt; border-right: 2pt solid #000; text-align: center; }
    .route { padding: 4pt 6pt 4pt; }
    .route-code { font-size: 26pt; font-weight: bold; letter-spacing: 0.5pt; line-height: 1; white-space: nowrap; }
    .route-bar { margin-top: 5pt; }
    .svc { padding: 4pt 5pt 0; }
    .svc-name { font-size: 15.5pt; font-weight: bold; line-height: 1.05; white-space: nowrap; padding-top: 3pt; }
    .svc-num { font-size: 27pt; font-weight: bold; text-align: right; padding: 1pt 6pt 0 0; line-height: 1; }
    .trk { font-size: 9.5pt; margin-top: 3pt; letter-spacing: 0.2pt; }
    .bar { padding: 5pt 12pt 4pt; text-align: center; height: 70pt; }
    .bar img { width: 100%; height: 58pt; }
    .thick { border-bottom: 4pt solid #000; }
    .bill { padding: 4pt 5pt 0; font-size: 8.5pt; font-weight: bold; }
    .deliv { padding: 0 5pt 2pt; font-size: 7.6pt; }
    .refs { padding: 2pt 5pt 0; font-size: 7pt; line-height: 1.35; }
    .foot { position: absolute; left: 0; right: 0; bottom: 0; height: 20pt; border-top: 2pt solid #000; padding: 6pt 8pt 0; font-size: 6.8pt; }
    .brand { position: absolute; bottom: 5pt; right: 8pt; text-align: right; }
    .brand-name { font-size: 9pt; font-weight: bold; letter-spacing: 0.4pt; }
    .brand img { max-height: 20pt; max-width: 80pt; }
</style>
</head>
<body>
<div class="label">

    <table class="row">
        <tr>
            <td class="from small">
                {{ $up($s->sender_name) }}<br>
                @if ($s->sender_phone){{ $s->sender_phone }}<br>@endif
                @if ($s->sender_company){{ $up($s->sender_company) }}<br>@endif
                {{ $up($s->sender_address) }}<br>
                {{ $up($s->sender_city) }} {{ $up($s->sender_state) }} {{ $up($s->sender_postcode) }}
                @if ($s->sender_country !== 'US') {{ $s->sender_country }}@endif
            </td>
            <td class="meta">
                <b>{{ rtrim(rtrim(number_format($s->weight_lb, 2), '0'), '.') }} LBS</b> &nbsp; <b>1 OF {{ $s->pieces ?? 1 }}</b><br>
                @if ($dims)DIMS: {{ $dims }}<br>@endif
                SHP DATE: {{ $up($s->ship_date->format('d M Y')) }}
            </td>
        </tr>
    </table>

    <div class="row to">
        <div class="to-label">SHIP TO:</div>
        <div class="to-lines">
            {{ $up($s->receiver_name) }}<br>
            @if ($s->receiver_company){{ $up($s->receiver_company) }}<br>@endif
            @if ($s->receiver_phone){{ $s->receiver_phone }}<br>@endif
            {{ $up($s->receiver_address) }}
        </div>
        <div class="to-city">
            {{ $up($s->receiver_city) }} {{ $up($s->receiver_state) }} {{ $up($s->receiver_postcode) }}
            @if ($s->isInternational())<br>{{ $up(\Locale::getDisplayRegion('-'.$s->receiver_country, 'en') ?: $s->receiver_country) }}@endif
        </div>
    </div>

    <table class="row">
        <tr>
            <td class="code2d"><img src="{{ $qr }}" style="width:70pt;height:70pt"></td>
            <td class="route">
                <div class="route-code">{{ $s->routingCode() }}</div>
                <img class="route-bar" src="{{ $routeBar }}" style="width:150pt;height:36pt">
            </td>
        </tr>
    </table>

    <table class="row" style="table-layout: fixed">
        <colgroup><col style="width: 218pt"><col style="width: 49pt"></colgroup>
        <tr>
            <td class="svc">
                @php $svcText = mb_strtoupper($b['brand_name']).' '.$serviceLine; $len = mb_strlen($svcText); $svcSize = $len > 28 ? 10.5 : ($len > 23 ? 12.5 : ($len > 19 ? 14 : 15.5)); @endphp
                <div class="svc-name" style="font-size: {{ $svcSize }}pt">{{ $svcText }}</div>
            </td>
            <td class="svc-num">{{ $serviceDigit }}</td>
        </tr>
        <tr><td colspan="2" class="trk" style="padding: 0 5pt 5pt; white-space: nowrap">TRACKING: {{ $s->prettyNumber() }}</td></tr>
    </table>

    <div class="row bar thick"><img src="{{ $bar }}"></div>

    <div class="bill">BILLING: {{ $up($s->billing ?? 'P/P') }}</div>
    @if ($s->receiver_postcode)<div class="deliv">DELIVERY {{ $s->receiver_country === 'US' ? 'ZIPCODE' : 'POSTCODE' }}: {{ $up($s->receiver_postcode) }}</div>@endif
    <div class="refs">
        @if ($s->reference)REF: {{ $up($s->reference) }}<br>@endif
        @if ($s->contents)DESC: {{ $up(\Illuminate\Support\Str::limit($s->contents, 60)) }}<br>@endif
        @if ($s->isInternational())DECLARED VALUE: USD {{ number_format((float) $s->declared_value, 2) }}@endif
    </div>

    <div class="foot">{{ $up($b['brand_legal_name']) }} {{ now()->format('y.m.d') }} {{ substr(md5($s->tracking_number), 0, 6) }}</div>
    <div class="brand">
        @if ($logo)<img src="{{ $logo }}">@else<span class="brand-name">{{ $up($b['brand_name']) }}</span>@endif
    </div>
</div>
</body>
</html>
