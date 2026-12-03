{{-- 3D icon from public/img/icons/{name}.png when it exists, otherwise a drawn stand-in. --}}
@php $file = 'img/icons/'.$name.'.png'; @endphp
@if (is_file(public_path($file)))
    <img class="art {{ $class ?? '' }}" src="{{ asset($file) }}?v={{ filemtime(public_path($file)) }}" alt="" aria-hidden="true">
@else
    <span class="ico {{ $class ?? '' }}">@include('site._icon', ['name' => $fallback ?? 'box'])</span>
@endif
