{{-- Sender or receiver fields. $p = 'sender' | 'receiver' --}}
@php $f = fn ($k) => $p.'_'.$k; @endphp
<div class="cols cols-2">
    <div class="field">
        <label for="{{ $f('name') }}">Full name</label>
        <input class="input" id="{{ $f('name') }}" name="{{ $f('name') }}" value="{{ old($f('name'), $shipment->{$f('name')}) }}" required maxlength="120">
        @error($f('name'))<div class="err">{{ $message }}</div>@enderror
    </div>
    <div class="field">
        <label for="{{ $f('company') }}">Company <span class="muted">(optional)</span></label>
        <input class="input" id="{{ $f('company') }}" name="{{ $f('company') }}" value="{{ old($f('company'), $shipment->{$f('company')}) }}" maxlength="120">
    </div>
</div>
<div class="field">
    <label for="{{ $f('address') }}">Street address</label>
    <input class="input" id="{{ $f('address') }}" name="{{ $f('address') }}" value="{{ old($f('address'), $shipment->{$f('address')}) }}" required maxlength="200">
    @error($f('address'))<div class="err">{{ $message }}</div>@enderror
</div>
<div class="cols cols-3">
    <div class="field">
        <label for="{{ $f('city') }}">City</label>
        <input class="input" id="{{ $f('city') }}" name="{{ $f('city') }}" value="{{ old($f('city'), $shipment->{$f('city')}) }}" required maxlength="80">
        @error($f('city'))<div class="err">{{ $message }}</div>@enderror
    </div>
    <div class="field">
        <label for="{{ $f('state') }}">State / region</label>
        <input class="input" id="{{ $f('state') }}" name="{{ $f('state') }}" value="{{ old($f('state'), $shipment->{$f('state')}) }}" maxlength="40">
    </div>
    <div class="field">
        <label for="{{ $f('postcode') }}">ZIP / postcode</label>
        <input class="input" id="{{ $f('postcode') }}" name="{{ $f('postcode') }}" value="{{ old($f('postcode'), $shipment->{$f('postcode')}) }}" maxlength="20">
    </div>
</div>
<div class="cols cols-2">
    <div class="field">
        <label for="{{ $f('country') }}">Country</label>
        <select class="input" id="{{ $f('country') }}" name="{{ $f('country') }}" data-country required>
            @foreach ($countries as $code => $name)
                <option value="{{ $code }}" @selected(old($f('country'), $shipment->{$f('country')}) === $code)>{{ $name }}</option>
            @endforeach
        </select>
        @error($f('country'))<div class="err">{{ $message }}</div>@enderror
    </div>
    <div class="field">
        <label for="{{ $f('phone') }}">Phone <span class="muted">(optional)</span></label>
        <input class="input" id="{{ $f('phone') }}" name="{{ $f('phone') }}" value="{{ old($f('phone'), $shipment->{$f('phone')}) }}" maxlength="40" inputmode="tel">
    </div>
</div>
