@extends('layouts.site')
@section('title', $doc['title'])
@section('description', $doc['intro'])
@section('content')
<div class="page">
    <div class="wrap">
        <nav class="crumbs-d" aria-label="Breadcrumb"><a href="{{ route('home') }}">Home</a><span>/</span>{{ $doc['title'] }}</nav>
        <h1 class="page-title title-rule">{{ $doc['title'] }}</h1>
        <div class="legal">
            <p class="legal-intro">{{ $doc['intro'] }}</p>
            @foreach ($doc['sections'] as [$head, $text])
                <h2>{{ $head }}</h2>
                <p>{{ $text }}</p>
            @endforeach
            @if ($page === 'cookies')
                <h2>Clear what is saved on this device</h2>
                <p>This removes your Recently Tracked list from this browser.</p>
                <p><button type="button" class="btn btn-outline no-chev" id="clear-recent">Clear Recently Tracked</button> <span class="muted" id="clear-done" hidden>Cleared.</span></p>
            @endif
        </div>
    </div>
</div>
@if ($page === 'cookies')
@push('scripts')
<script>
document.getElementById('clear-recent').addEventListener('click', function () {
    try { localStorage.removeItem('recent_tracked'); } catch (e) {}
    document.getElementById('clear-done').hidden = false;
});
</script>
@endpush
@endif
@endsection
