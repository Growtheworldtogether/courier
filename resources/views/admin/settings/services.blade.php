@extends('layouts.admin')
@section('title', 'Services')
@section('content')
<div class="top">
    <div>
        <h1>Services</h1>
        <p class="muted">Names and delivery times shown to customers, and the wording printed on labels.</p>
    </div>
</div>
@foreach (['domestic' => 'Domestic', 'international' => 'International'] as $region => $title)
    <div class="card" style="margin-bottom: 18px">
        <div class="card-h"><h2>{{ $title }}</h2></div>
        @foreach ($services->where('region', $region) as $svc)
            <details class="card-b" style="border-bottom: 1px solid var(--line)" @if ($errors->any() && old('_svc') == $svc->id) open @endif>
                <summary style="cursor: pointer; display: flex; justify-content: space-between; gap: 12px; list-style: none">
                    <span><strong>{{ $svc->name }}</strong> <span class="muted small">· {{ $svc->transit }}</span>@unless ($svc->active) <span class="chip">Hidden</span>@endunless</span>
                    <span class="small muted">Label: <span class="mono">{{ $svc->label_name }}</span>@if ($svc->label_mark) · {{ $svc->label_mark }}@endif · Edit</span>
                </summary>
                <form method="post" action="{{ route('admin.settings.services.update', $svc) }}" style="margin-top: 14px">
                    @csrf @method('put')
                    <input type="hidden" name="_svc" value="{{ $svc->id }}">
                    <div class="cols cols-3">
                        <div class="field"><label>Name</label><input class="input input-sm" name="name" maxlength="80" value="{{ old('_svc') == $svc->id ? old('name') : $svc->name }}" required></div>
                        <div class="field"><label>Label wording</label><input class="input input-sm mono" name="label_name" maxlength="28" value="{{ $svc->label_name }}" required></div>
                        <div class="field"><label>Label mark</label><input class="input input-sm mono" name="label_mark" maxlength="3" value="{{ $svc->label_mark }}" placeholder="e.g. 1"></div>
                    </div>
                    <div class="cols cols-4">
                        <div class="field"><label>Delivery time</label><input class="input input-sm" name="transit" maxlength="60" value="{{ $svc->transit }}" required></div>
                        <div class="field"><label>Fastest (days)</label><input class="input input-sm" type="number" min="0" max="60" name="transit_days_min" value="{{ $svc->transit_days_min }}" required></div>
                        <div class="field"><label>Slowest (days)</label><input class="input input-sm" type="number" min="0" max="60" name="transit_days_max" value="{{ $svc->transit_days_max }}" required></div>
                        <div class="field"><label>Minimum weight (lbs)</label><input class="input input-sm" type="number" step="0.01" min="0" name="min_weight_lb" value="{{ $svc->min_weight_lb }}"></div>
                    </div>
                    <div class="field"><label>Description</label><input class="input input-sm" name="delivery_note" maxlength="200" value="{{ $svc->delivery_note }}"></div>
                    <div class="hint" style="margin: -6px 0 12px">"Slowest" sets the planned route's length; 0 means same day.</div>
                    <div class="btn-row" style="justify-content: space-between">
                        <label class="check"><input type="checkbox" name="active" value="1" @checked($svc->active)> Offered to customers</label>
                        <button class="btn btn-sm btn-primary" type="submit">Save</button>
                    </div>
                </form>
            </details>
        @endforeach
    </div>
@endforeach
@endsection
