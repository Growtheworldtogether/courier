@extends('layouts.admin')
@section('title', 'Rates')
@section('content')
<div class="top">
    <div>
        <h1>Rates</h1>
        <p class="muted">What customers pay when they book online. Price = base + per-lb x billable pounds (the heavier of actual weight and length x width x height / 139). Leave the base empty if you do not offer that service to that zone: the customer is then told the price is confirmed after review.</p>
    </div>
</div>
<form method="post" action="{{ route('admin.settings.rates') }}">
    @csrf
    @foreach (['domestic' => 'Domestic', 'international' => 'International'] as $region => $title)
        @php $zones = $region === 'domestic' ? ['domestic' => \App\Support\Zones::LABELS['domestic']] : \App\Support\Zones::international(); @endphp
        <div class="card" style="margin-bottom: 18px">
            <div class="card-h"><h2>{{ $title }} (USD)</h2></div>
            <div class="card-b" style="overflow-x: auto">
                <table class="table" style="min-width: {{ 220 + count($zones) * 190 }}px">
                    <thead>
                        <tr>
                            <th>Service</th>
                            @foreach ($zones as $label)<th>{{ $label }}<div class="muted small" style="font-weight: 400">Base / per lb</div></th>@endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($services->where('region', $region) as $svc)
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
