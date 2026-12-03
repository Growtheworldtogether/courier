@extends('layouts.admin')
@php $editing = $shipment->exists; @endphp
@section('title', $editing ? 'Edit '.$shipment->prettyNumber() : 'New shipment')
@section('inline-errors', '1')
@section('content')
<div class="top">
    <div>
        <h1>{{ $editing ? 'Edit shipment' : 'New shipment' }}</h1>
        <p class="muted">{{ $editing ? $shipment->prettyNumber() : 'A tracking number, label and planned route are created when you save.' }}</p>
    </div>
    @if ($editing)<a class="btn" href="{{ route('admin.shipments.show', $shipment) }}">Back to shipment</a>@endif
</div>

@if ($errors->any())
    <div class="flash flash-error" role="alert">Please fix the {{ Str::plural('field', $errors->count()) }} marked below.</div>
@endif

<form method="post" action="{{ $editing ? route('admin.shipments.update', $shipment) : route('admin.shipments.store') }}">
    @csrf
    @if ($editing) @method('put') @endif

    <div class="grid-2">
        <div class="stack">
            <div class="card"><div class="card-b">
                <fieldset><legend>Sender</legend>@include('admin.shipments._party', ['p' => 'sender'])</fieldset>
            </div></div>
            <div class="card"><div class="card-b">
                <fieldset><legend>Receiver</legend>@include('admin.shipments._party', ['p' => 'receiver'])</fieldset>
            </div></div>
            <div class="card"><div class="card-b">
                <fieldset>
                    <legend>Package</legend>
                    <div class="cols cols-4">
                        <div class="field">
                            <label for="pieces">Pieces</label>
                            <input class="input" id="pieces" type="number" name="pieces" min="1" max="999" value="{{ old('pieces', $shipment->pieces ?? 1) }}" required>
                        </div>
                        <div class="field">
                            <label for="weight_lb">Weight (lbs)</label>
                            <input class="input" id="weight_lb" type="number" step="0.01" min="0.01" name="weight_lb" value="{{ old('weight_lb', $shipment->weight_lb) }}" required>
                            @error('weight_lb')<div class="err">{{ $message }}</div>@enderror
                        </div>
                        <div class="field">
                            <label for="declared_value">Declared value ($)</label>
                            <input class="input" id="declared_value" type="number" step="0.01" min="0" name="declared_value" value="{{ old('declared_value', $shipment->declared_value) }}">
                        </div>
                        <div class="field">
                            <label for="reference">Reference</label>
                            <input class="input" id="reference" name="reference" maxlength="60" value="{{ old('reference', $shipment->reference) }}">
                        </div>
                    </div>
                    <div class="cols cols-3">
                        <div class="field"><label for="length_in">Length (in)</label><input class="input" id="length_in" type="number" step="0.1" min="0" name="length_in" value="{{ old('length_in', $shipment->length_in) }}"></div>
                        <div class="field"><label for="width_in">Width (in)</label><input class="input" id="width_in" type="number" step="0.1" min="0" name="width_in" value="{{ old('width_in', $shipment->width_in) }}"></div>
                        <div class="field"><label for="height_in">Height (in)</label><input class="input" id="height_in" type="number" step="0.1" min="0" name="height_in" value="{{ old('height_in', $shipment->height_in) }}"></div>
                    </div>
                    <div class="field" style="margin-bottom: 0">
                        <label for="contents">Contents</label>
                        <input class="input" id="contents" name="contents" maxlength="200" value="{{ old('contents', $shipment->contents) }}" placeholder="e.g. Clothing and shoes">
                        <div class="hint">Required by customs for international shipments.</div>
                    </div>
                </fieldset>
            </div></div>
        </div>

        <div class="stack" style="position: sticky; top: 20px">
            <div class="card"><div class="card-b">
                <fieldset>
                    <legend>Service</legend>
                    <div class="field">
                        <label for="service">Shipping service</label>
                        <select class="input" id="service" name="service" required>
                            <option value="">Choose a service</option>
                            @foreach (['domestic' => 'Domestic (within the US)', 'international' => 'International'] as $region => $title)
                                <optgroup label="{{ $title }}" data-region="{{ $region }}">
                                    @foreach ($services->where('region', $region) as $svc)
                                        <option value="{{ $svc->code }}" data-region="{{ $region }}" data-transit="{{ $svc->transit }}{{ $svc->delivery_note ? ' · '.$svc->delivery_note : '' }}" @selected(old('service', $shipment->service) === $svc->code) @disabled(! $svc->active)>{{ $svc->name }} ({{ $svc->transit }})</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                        <div class="hint" id="service-note"></div>
                        @error('service')<div class="err">{{ $message }}</div>@enderror
                    </div>
                    <div class="cols cols-2">
                        <div class="field">
                            <label for="ship_date">Ship date</label>
                            <input class="input" id="ship_date" type="date" name="ship_date" value="{{ old('ship_date', $shipment->ship_date?->format('Y-m-d')) }}" required>
                        </div>
                        <div class="field">
                            <label for="estimated_delivery">Delivery by <span class="muted">(optional)</span></label>
                            <input class="input" id="estimated_delivery" type="datetime-local" name="estimated_delivery" value="{{ old('estimated_delivery', $shipment->estimated_delivery?->format('Y-m-d\TH:i')) }}">
                            @error('estimated_delivery')<div class="err">{{ $message }}</div>@enderror
                        </div>
                    </div>
                    <div class="hint" style="margin: -6px 0 14px">Leave "Delivery by" empty to use the service's usual delivery time.</div>
                    <div class="cols cols-2">
                        <div class="field">
                            <label for="shipping_charge">Shipping charge ($)</label>
                            <input class="input" id="shipping_charge" type="number" step="0.01" min="0" name="shipping_charge" value="{{ old('shipping_charge', $shipment->shipping_charge) }}">
                        </div>
                        <div class="field">
                            <label for="billing">Billing</label>
                            <select class="input" id="billing" name="billing">
                                @foreach (['P/P' => 'Prepaid by sender', 'F/C' => 'Receiver pays', 'T/P' => 'Third party'] as $k => $v)
                                    <option value="{{ $k }}" @selected(old('billing', $shipment->billing ?? 'P/P') === $k)>{{ $v }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <label class="check"><input type="checkbox" name="auto_advance" value="1" @checked(old('auto_advance', $shipment->auto_advance ?? true))> Move automatically along the planned route</label>
                </fieldset>
            </div></div>
            <button class="btn btn-primary" type="submit" style="height: 42px">{{ $editing ? 'Save changes' : 'Create shipment' }}</button>
        </div>
    </div>
</form>

<script>
(function () {
    var svc = document.getElementById('service'), note = document.getElementById('service-note');
    var from = document.getElementById('sender_country'), to = document.getElementById('receiver_country');
    function sync() {
        var intl = from.value !== to.value;
        Array.prototype.forEach.call(svc.querySelectorAll('optgroup'), function (g) {
            var match = (g.dataset.region === 'international') === intl;
            g.hidden = !match;
            Array.prototype.forEach.call(g.children, function (o) { o.hidden = !match; });
        });
        var picked = svc.selectedOptions[0];
        if (picked && picked.hidden) svc.value = '';
        picked = svc.selectedOptions[0];
        note.textContent = picked && picked.dataset.transit ? picked.dataset.transit : (intl ? 'International services are shown.' : 'Domestic services are shown.');
    }
    [svc, from, to].forEach(function (el) { el.addEventListener('change', sync); });
    sync();
})();
</script>
@endsection
