@php
    $id = $name;
    $val = old($name, $default ?? '');
@endphp
<div class="fl {{ $class ?? '' }}">
    <input class="fl-input @error($name) is-bad @enderror" id="{{ $id }}" name="{{ $name }}" type="{{ $type ?? 'text' }}" value="{{ $val }}" placeholder=" "
           @if (! empty($required)) required @endif maxlength="{{ $max ?? 120 }}"
           @isset($auto) autocomplete="{{ $auto }}" @endisset
           @isset($mode) inputmode="{{ $mode }}" @endisset
           @isset($step) step="{{ $step }}" min="{{ $min ?? 0 }}" @endisset>
    <label for="{{ $id }}">{{ $label }}@if (! empty($required))*@endif</label>
    @isset($unit)<span class="fl-unit">{{ $unit }}</span>@endisset
    @error($name)<div class="err">{{ $message }}</div>@enderror
</div>
