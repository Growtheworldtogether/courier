@extends('layouts.admin')
@section('title', 'Payment methods')
@section('content')
<div class="top">
    <div>
        <h1>Payment methods</h1>
        <p class="muted">How customers pay invoices on held shipments.</p>
    </div>
</div>
<div class="grid-2">
    <div class="stack">
        @foreach ($types as $type => $def)
            @php $m = $methods->firstWhere('type', $type); $cfg = $m?->config ?? []; @endphp
            <div class="card">
                <div class="card-h">
                    <h2>{{ $def['name'] }}</h2>
                    @if ($m?->enabled)<span class="chip chip-delivered">On</span>@else<span class="chip">Off</span>@endif
                </div>
                <form class="card-b" method="post">
                    @csrf
                    <input type="hidden" name="type" value="{{ $type }}">
                    <div class="field">
                        <label>Account name</label>
                        <input class="input" value="{{ $legalName }}" disabled>
                        <div class="hint">Always your legal company name from <a href="{{ route('admin.settings.branding') }}">Branding</a>. Use a business account in that name.</div>
                    </div>
                    @foreach ($def['fields'] as $key => $label)
                        <div class="field">
                            <label for="{{ $key }}">{{ $label }}</label>
                            <input class="input mono" id="{{ $key }}" name="{{ $key }}" value="{{ old($key, $cfg[$key] ?? '') }}" @if ($key !== 'swift') required @endif autocomplete="off">
                            @error($key)<div class="err">{{ $message }}</div>@enderror
                        </div>
                    @endforeach
                    <div class="btn-row" style="justify-content: space-between">
                        <label class="check"><input type="checkbox" name="enabled" value="1" @checked($m?->enabled ?? true)> Offer this to customers</label>
                        <button class="btn btn-primary" type="submit">Save</button>
                    </div>
                </form>
            </div>
        @endforeach
    </div>
    <div class="card"><div class="card-b small">
        <h2 style="margin-bottom: 8px">How invoices are paid</h2>
        <p style="margin-top: 0">When a held shipment has an unpaid invoice, the tracking page shows the amount, the invoice number and the details of each method that is on. The invoice number is the payment reference.</p>
        <p>When the money arrives, open the shipment and click <strong>Mark paid</strong>. If it was held, it starts moving again.</p>
        <p class="muted" style="margin-bottom: 0">More payment types (cards, PayPal and others) can be added to this list as business accounts with them are set up.</p>
    </div></div>
</div>
@endsection
