@extends('layouts.admin')
@section('title', 'Rates')
@section('content')
<div class="top">
    <div>
        <h1>Rates</h1>
        <p class="muted">Customers see these prices while booking. Services linked to a rate table are priced automatically from the weight (the heavier of actual weight and length x width x height, divided by 166 inside the US or 139 for export), the ZIP codes (domestic zone) or the destination country (export zone). Anything else you price by hand below.</p>
    </div>
</div>

<div class="card" style="margin-bottom: 18px">
    <div class="card-h"><h2>Rate data loaded</h2></div>
    <div class="card-b">
        <p>{{ number_format($counts['rates']) }} price rows, {{ $counts['zones'] }} countries with zones, {{ $counts['zip3'] }} ZIP areas. Built from the UPS Daily Rates, effective September 7, 2026.</p>
        <form method="post" action="{{ route('admin.settings.rates.import') }}" enctype="multipart/form-data" style="display: flex; gap: 8px; flex-wrap: wrap; align-items: center">
            @csrf
            <select class="input input-sm" name="kind" aria-label="What the file contains">
                <option value="rates">Price rows (table_key,zone,kind,weight,price)</option>
                <option value="zones">Country zones (country,service_group,zone)</option>
                <option value="zip3">ZIP areas (zip3,lat,lon,state)</option>
            </select>
            <input class="input input-sm" type="file" name="file" accept=".csv,.txt" required aria-label="CSV file">
            <button class="btn" type="submit">Replace data</button>
        </form>
        @error('file')<p class="error">{{ $message }}</p>@enderror
        <p class="muted small" style="margin-top: 8px">A new file replaces that whole data set. The first row must be the header shown above.</p>
    </div>
</div>

<form method="post" action="{{ route('admin.settings.rates.sources') }}">
    @csrf
    <div class="card" style="margin-bottom: 18px">
        <div class="card-h"><h2>How each service is priced</h2></div>
        <div class="card-b" style="overflow-x: auto">
            <table class="table">
                <thead><tr><th>Service</th><th>Priced from</th><th>Zone chart (export)</th><th>Added to every price (USD)</th></tr></thead>
                <tbody>
                @foreach ($services as $svc)
                    <tr>
                        <td><strong>{{ $svc->name }}</strong><div class="muted small">{{ ucfirst($svc->region) }}</div></td>
                        <td>
                            <select class="input input-sm" name="src[{{ $svc->code }}][table]" aria-label="{{ $svc->name }} rate table">
                                <option value="">By hand (grid below)</option>
                                @foreach (\App\Support\RateImporter::TABLES as $key => $label)
                                    <option value="{{ $key }}" @selected($svc->rate_table === $key)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </td>
                        <td>
                            @if ($svc->region === 'international')
                                <select class="input input-sm" name="src[{{ $svc->code }}][group]" aria-label="{{ $svc->name }} zone chart">
                                    @foreach (\App\Support\RateImporter::GROUPS as $g)
                                        <option value="{{ $g }}" @selected($svc->rate_group === $g)>{{ str_replace('_', ' ', $g) }}</option>
                                    @endforeach
                                </select>
                            @else
                                <span class="muted small">Distance between ZIP codes</span>
                            @endif
                        </td>
                        <td><input class="input input-sm" style="width: 90px" type="number" step="0.01" min="0" name="src[{{ $svc->code }}][surcharge]" value="{{ $svc->rate_surcharge + 0 }}" aria-label="{{ $svc->name }} added amount"></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
    <button class="btn btn-primary" type="submit" style="margin-bottom: 28px">Save pricing sources</button>
</form>

<p class="muted">Price = base + per-lb x billable pounds. Leave the base empty if you do not offer that service on that route: the customer is then told the price is confirmed after review.</p>
<form method="post" action="{{ route('admin.settings.rates') }}">
    @csrf
    @foreach (['domestic' => 'Domestic', 'international' => 'International'] as $region => $title)
        @php $zones = $region === 'domestic' ? ['domestic' => \App\Support\Zones::LABELS['domestic']] : \App\Support\Zones::international(); @endphp
        <div class="card" style="margin-bottom: 18px">
            <div class="card-h"><h2>Priced by hand: {{ $title }} (USD)</h2></div>
            <div class="card-b" style="overflow-x: auto">
                <table class="table" style="min-width: {{ 220 + count($zones) * 190 }}px">
                    <thead>
                        <tr>
                            <th>Service</th>
                            @foreach ($zones as $label)<th>{{ $label }}<div class="muted small" style="font-weight: 400">Base / per lb</div></th>@endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($services->where('region', $region)->whereNull('rate_table') as $svc)
                            <tr>
                                <td><strong>{{ $svc->name }}</strong><div class="muted small">{{ $svc->transit }}</div></td>
                                @foreach ($zones as $zone => $label)
                                    @php $r = $rates->get($svc->code.'|'.$zone); @endphp
                                    <td>
                                        <div style="display: flex; gap: 6px">
                                            <input class="input input-sm" style="width: 84px" type="number" step="0.01" min="0" name="rates[{{ $svc->code }}][{{ $zone }}][base]" value="{{ old("rates.{$svc->code}.{$zone}.base", $r?->base) }}" placeholder="Base" aria-label="{{ $svc->name }} {{ $label }} base price">
                                            <input class="input input-sm" style="width: 84px" type="number" step="0.01" min="0" name="rates[{{ $svc->code }}][{{ $zone }}][per_lb]" value="{{ old("rates.{$svc->code}.{$zone}.per_lb", $r?->per_lb) }}" placeholder="Per lb" aria-label="{{ $svc->name }} {{ $label }} price per pound">
                                        </div>
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endforeach
    <button class="btn btn-primary" type="submit">Save rates</button>
</form>
@endsection
