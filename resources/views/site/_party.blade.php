@php $f = fn ($k) => $p.'_'.$k; $sender = $p === 'sender'; @endphp
<div class="fl fl-select fl-full">
    <select class="fl-input" id="{{ $f('country') }}" name="{{ $f('country') }}" required>
        @foreach ($countries as $code => $name)
            <option value="{{ $code }}" @selected(old($f('country'), 'US') === $code)>{{ $name }}</option>
        @endforeach
    </select>
    <label for="{{ $f('country') }}">Country or Territory</label>
    @error($f('country'))<div class="err">{{ $message }}</div>@enderror
</div>
<div class="fl-row">
    @include('site._fl', ['name' => $f('name'), 'label' => 'Full Name', 'required' => true, 'auto' => $sender ? 'name' : 'off'])
    @include('site._fl', ['name' => $f('company'), 'label' => 'Company Name'])
</div>
<div class="fl-row">
    @if ($sender)
        @include('site._fl', ['name' => 'sender_email', 'label' => 'Email', 'type' => 'email', 'auto' => 'email'])
    @endif
    @include('site._fl', ['name' => $f('phone'), 'label' => 'Phone', 'required' => true, 'max' => 40, 'mode' => 'tel', 'auto' => $sender ? 'tel' : 'off'])
</div>
@include('site._fl', ['name' => $f('address'), 'label' => 'Street Address', 'required' => true, 'max' => 200, 'class' => 'fl-full'])
<div class="fl-row fl-row3">
    @include('site._fl', ['name' => $f('city'), 'label' => 'City', 'required' => true, 'max' => 80])
    @include('site._fl', ['name' => $f('state'), 'label' => 'State / Region', 'max' => 40])
    @include('site._fl', ['name' => $f('postcode'), 'label' => 'ZIP Code', 'required' => old($f('country'), 'US') === 'US', 'max' => 20, 'mode' => 'numeric'])
</div>
