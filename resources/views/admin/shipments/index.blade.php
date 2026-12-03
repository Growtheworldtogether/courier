@extends('layouts.admin')
@section('title', 'Shipments')
@section('content')
<div class="top">
    <div>
        <h1>Shipments</h1>
        <p class="muted">{{ $shipments->total() }} {{ Str::plural('shipment', $shipments->total()) }}{{ $q !== '' || $status ? ' found' : '' }}@if ($requests && $status !== 'requested') · <a href="?status=requested" style="color: #1d4ed8; font-weight: 600">{{ $requests }} new website {{ Str::plural('request', $requests) }}</a>@endif</p>
    </div>
    <a class="btn btn-primary" href="{{ route('admin.shipments.create') }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>New shipment</a>
</div>

<div class="card">
    <form class="card-h filters" method="get" role="search">
        <input class="input input-sm" type="search" name="q" value="{{ $q }}" placeholder="Tracking number, name or reference" aria-label="Search shipments">
        <select class="input input-sm" name="status" aria-label="Status" style="width: auto" onchange="this.form.submit()">
            <option value="">All statuses</option>
            @foreach (\App\Models\Shipment::STATUSES as $key => $name)
                <option value="{{ $key }}" @selected($status === $key)>{{ $name }}</option>
            @endforeach
        </select>
        <button class="btn btn-sm" type="submit">Search</button>
        @if ($q !== '' || $status)<a class="btn btn-sm btn-link" href="{{ route('admin.shipments.index') }}">Clear</a>@endif
    </form>

    @if ($shipments->isEmpty())
        <div class="empty">
            @if ($q !== '' || $status)
                No shipments match that search.
            @else
                <p style="margin: 0 0 12px">No shipments yet.</p>
                <a class="btn btn-primary" href="{{ route('admin.shipments.create') }}">Create the first shipment</a>
            @endif
        </div>
    @else
        <div style="overflow-x: auto">
        <table class="table">
            <thead>
                <tr>
                    <th>Tracking number</th>
                    <th>Status</th>
                    <th class="hide-sm">Route</th>
                    <th class="hide-sm">Service</th>
                    <th class="hide-sm">Created</th>
                </tr>
            </thead>
            <tbody>
            @foreach ($shipments as $s)
                <tr class="link" onclick="location.href='{{ route('admin.shipments.show', $s) }}'">
                    <td>
                        <a class="row-link mono" href="{{ route('admin.shipments.show', $s) }}">{{ $s->prettyNumber() }}</a>
                        <div class="small muted">{{ $s->receiver_name }}</div>
                    </td>
                    <td><span class="chip chip-{{ $s->status }}">{{ $s->statusName() }}</span>@if ($s->source === 'website')<div class="small muted" style="margin-top: 3px">From website</div>@endif</td>
                    <td class="hide-sm small">{{ $s->sender_city }}, {{ $s->sender_country }} <span class="muted">→</span> {{ $s->receiver_city }}, {{ $s->receiver_country }}</td>
                    <td class="hide-sm small">{{ $s->serviceName() }}</td>
                    <td class="hide-sm small muted">{{ $s->created_at->format('M j, g:i a') }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
        </div>
        @if ($shipments->hasPages())
            <div class="pager">
                <span class="muted">Page {{ $shipments->currentPage() }} of {{ $shipments->lastPage() }}</span>
                <span class="btn-row">
                    @if ($shipments->previousPageUrl())<a class="btn btn-sm" href="{{ $shipments->previousPageUrl() }}">Previous</a>@endif
                    @if ($shipments->nextPageUrl())<a class="btn btn-sm" href="{{ $shipments->nextPageUrl() }}">Next</a>@endif
                </span>
            </div>
        @endif
    @endif
</div>
@endsection
