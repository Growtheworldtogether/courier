@extends('layouts.admin')
@section('title', $s->prettyNumber())
@php
    $nextStop = $s->stops->first(fn ($st) => ! $st->reached_at);
    $tz = $s->recipientTimezone();
    $tzNote = 'recipient time, '.now($tz)->format('T');
    $lt = fn ($d) => $s->localTime($d);
    $dt = fn ($d) => $lt($d)?->format('Y-m-d\TH:i');
    $statusSelect = function (string $name, ?string $value) use ($statuses) {
        $html = '<select class="input input-sm" name="'.$name.'" required>';
        foreach ($statuses as $k => $v) {
            $html .= '<option value="'.e($k).'"'.($k === $value ? ' selected' : '').'>'.e($v).'</option>';
        }
        return $html.'</select>';
    };
    $unpaid = $s->charges->where('status', 'unpaid');
@endphp
@section('content')
<div class="top">
    <div>
        <div class="trk-head">
            <span class="trk-num mono">{{ $s->prettyNumber() }}</span>
            <span class="chip chip-{{ $s->status }}">{{ $s->statusName() }}</span>
        </div>
        <p class="muted">{{ $s->serviceName() }} · {{ $s->serviceRow?->transit }} · created {{ $s->created_at->format('M j, Y g:i a') }}</p>
    </div>
    <div class="btn-row">
        <a class="btn" href="{{ route('admin.shipments.label', $s) }}" target="_blank"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9V3h12v6M6 18H4a1 1 0 0 1-1-1v-6a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v6a1 1 0 0 1-1 1h-2"/><path d="M6 14h12v7H6z"/></svg>Label</a>
        <a class="btn" href="{{ route('admin.shipments.receipt', $s) }}" target="_blank"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3h12v18l-3-2-3 2-3-2-3 2z"/><path d="M9 8h6M9 12h6"/></svg>Receipt</a>
        <a class="btn" href="{{ route('track.show', $s->tracking_number) }}" target="_blank">Tracking page</a>
        <a class="btn" href="{{ route('admin.shipments.edit', $s) }}">Edit details</a>
    </div>
</div>

<div class="card" style="margin-bottom: 18px">
    <dl class="facts" style="margin: 0">
        <div><dt>Weight</dt><dd>{{ rtrim(rtrim(number_format($s->weight_lb, 2), '0'), '.') }} lbs · {{ $s->pieces }} {{ Str::plural('piece', $s->pieces) }}</dd></div>
        <div><dt>Ship date</dt><dd>{{ $s->ship_date->format('M j, Y') }}</dd></div>
        <div><dt>Expected delivery</dt><dd>{{ $lt($s->stops->last()?->planned_at)?->format('M j, g:i a') ?? '—' }}</dd></div>
        <div><dt>Shipping charge</dt><dd class="money">${{ number_format((float) $s->shipping_charge, 2) }}</dd></div>
    </dl>
    <div class="addr">
        <div>
            <div class="small muted">From</div>
            <strong>{{ $s->sender_name }}</strong>@if ($s->sender_company) · {{ $s->sender_company }}@endif<br>
            <span class="small">{{ $s->sender_address }}, {{ $s->senderPlace() }} {{ $s->sender_postcode }}</span>
        </div>
        <div>
            <div class="small muted">To</div>
            <strong>{{ $s->receiver_name }}</strong>@if ($s->receiver_company) · {{ $s->receiver_company }}@endif<br>
            <span class="small">{{ $s->receiver_address }}, {{ $s->receiverPlace() }} {{ $s->receiver_postcode }}</span>
        </div>
    </div>
</div>

@if ($s->isRequest())
    <div class="hold-box" style="margin-bottom: 18px; background: #eef4ff; border-color: #c7d7fe">
        <h2 style="color: #1d4ed8">Website request, waiting for you</h2>
        <p style="margin-top: 6px">Sent {{ $s->created_at->format('M j, Y g:i a') }}. Check the details, set the shipping charge with <a href="{{ route('admin.shipments.edit', $s) }}">Edit details</a>, then confirm to start the route.</p>
        @if ($s->customer_notes)<p style="margin-top: 8px"><strong>From the customer:</strong> {{ $s->customer_notes }}</p>@endif
        @php $owed = $s->charges->where('status', 'unpaid')->where('type', 'shipping')->first(); @endphp
        @if ($owed)
            <p style="margin-top: 8px"><strong>Awaiting payment:</strong> ${{ number_format((float) $owed->amount, 2) }} ({{ $owed->number }}). The customer sees your payment details on their tracking page. Mark the invoice paid under Invoices below once the money arrives, then confirm.</p>
        @endif
        <div class="btn-row" style="margin-top: 14px">
            <form method="post" action="{{ route('admin.shipments.confirm', $s) }}" @if ($owed) data-confirm="No payment has been marked received for this shipment yet. Confirm and start the route anyway?" @endif>@csrf<button class="btn btn-ok" type="submit">Confirm and start route</button></form>
            <form method="post" action="{{ route('admin.shipments.decline', $s) }}" data-confirm="Decline this request? The customer's tracking number will stop working.">@csrf<button class="btn btn-danger" type="submit">Decline</button></form>
        </div>
    </div>
@endif

@if (! $s->isRequest() && ! $s->isShipping() && ! $s->delivered_at && $s->status !== 'cancelled')
    <div class="hold-box" style="margin-bottom: 18px; background: #eef4ff; border-color: #c7d7fe">
        <h2 style="color: #1d4ed8">Label created, not shipped yet</h2>
        <p style="margin-top: 6px">The tracking page shows <strong>Label Created</strong> with the shipment details, and nothing moves. When the package is with you, press Start shipping: it counts as picked up, and the rest of the route follows its planned times from that moment. You can still edit the route and set up holds before you start.</p>
        <div class="btn-row" style="margin-top: 14px">
            <form method="post" action="{{ route('admin.shipments.start', $s) }}">@csrf<button class="btn btn-primary" type="submit">Start shipping</button></form>
        </div>
    </div>
@endif

<div class="grid-2 controls-first">
    <div class="stack">
        {{-- Tracking history --}}
        <div class="card">
            <div class="card-h">
                <h2>Tracking history</h2>
                <span class="small muted">What customers see, newest first</span>
            </div>
            <div class="card-b">
                <details class="edit" style="margin: 0 0 16px">
                    <summary class="btn btn-sm" style="text-decoration: none; color: var(--ink)">+ Add tracking update</summary>
                    <form class="edit-form" method="post" action="{{ route('admin.shipments.events.store', $s) }}">
                        @csrf
                        <div class="cols cols-2">
                            <div class="field"><label>Date and time ({{ $tzNote }})</label><input class="input input-sm" type="datetime-local" name="occurred_at" value="{{ $dt(now()) }}" required></div>
                            <div class="field"><label>Status</label>{!! $statusSelect('status', $s->isHeld() ? 'on_hold' : $s->status) !!}</div>
                        </div>
                        <div class="field"><label>Location</label><input class="input input-sm" name="location" maxlength="120" placeholder="e.g. Atlanta, GA, US"></div>
                        <div class="field"><label>Update</label><input class="input input-sm" name="description" maxlength="200" required placeholder="e.g. Arrived at sort facility"></div>
                        <button class="btn btn-sm btn-primary" type="submit">Add update</button>
                    </form>
                </details>

                @if ($s->events->isEmpty())
                    <p class="muted" style="margin: 0">No updates yet. The first stop is reached at its planned time.</p>
                @else
                <ul class="timeline">
                    @foreach ($s->events as $i => $e)
                        <li @class(['first' => $i === 0, 'hold' => $e->status === 'on_hold'])>
                            <span class="dot"></span>
                            <div class="tl-row">
                                <div>
                                    <div class="tl-desc">{{ $e->description }}</div>
                                    <div class="tl-meta">{{ $lt($e->occurred_at)->format('D, M j, Y · g:i a') }}@if ($e->location) · {{ $e->location }}@endif</div>
                                </div>
                                <div class="tl-tools">
                                    <span class="src">{{ ['route' => 'route', 'manual' => 'manual', 'hold' => 'hold'][$e->source] ?? $e->source }}</span>
                                </div>
                            </div>
                            <details class="edit">
                                <summary>Edit</summary>
                                <form class="edit-form" method="post" action="{{ route('admin.shipments.events.update', [$s, $e]) }}">
                                    @csrf @method('put')
                                    <div class="cols cols-2">
                                        <div class="field"><label>Date and time ({{ $tzNote }})</label><input class="input input-sm" type="datetime-local" name="occurred_at" value="{{ $dt($e->occurred_at) }}" required></div>
                                        <div class="field"><label>Status</label>{!! $statusSelect('status', $e->status) !!}</div>
                                    </div>
                                    <div class="field"><label>Location</label><input class="input input-sm" name="location" maxlength="120" value="{{ $e->location }}"></div>
                                    <div class="field"><label>Update</label><input class="input input-sm" name="description" maxlength="200" value="{{ $e->description }}" required></div>
                                    <div class="btn-row">
                                        <button class="btn btn-sm btn-primary" type="submit">Save</button>
                                    </div>
                                </form>
                                <form method="post" action="{{ route('admin.shipments.events.destroy', [$s, $e]) }}" data-confirm="Remove this tracking update?" style="margin-top: 8px">
                                    @csrf @method('delete')
                                    <button class="btn btn-sm btn-danger" type="submit">Remove update</button>
                                </form>
                            </details>
                        </li>
                    @endforeach
                </ul>
                @endif
            </div>
        </div>

        {{-- Planned route --}}
        <div class="card">
            <div class="card-h">
                <h2>Planned route</h2>
                <form method="post" action="{{ route('admin.shipments.route.rebuild', $s) }}" data-confirm="Redraw the remaining stops from now? Stops already reached stay as they are.">
                    @csrf <button class="btn btn-sm" type="submit" @disabled($s->delivered_at)>Redraw from now</button>
                </form>
            </div>
            <div class="card-b">
                <datalist id="stop-hold-reasons">@foreach ($holdReasons as $r)<option value="{{ $r }}">@endforeach</datalist>
                <ul class="route">
                    @foreach ($s->stops as $st)
                        <li @class(['done' => $st->reached_at, 'next' => $nextStop && $nextStop->id === $st->id])>
                            <span class="tick"></span>
                            <div>
                                <div class="r-desc">{{ $st->description }}</div>
                                @if ($st->hold_reason && ! $st->reached_at)<div class="small"><span class="chip chip-on_hold">Will go on hold here</span> {{ $st->hold_reason }}</div>@endif
                                <div class="small muted">{{ $st->location }} · {{ $st->reached_at ? 'reached '.$lt($st->reached_at)->format('M j, g:i a') : 'planned '.$lt($st->planned_at)->format('M j, g:i a') }}</div>
                                @unless ($st->reached_at)
                                <details class="edit">
                                    <summary>Edit stop</summary>
                                    <form class="edit-form" method="post" action="{{ route('admin.shipments.stops.update', [$s, $st]) }}">
                                        @csrf @method('put')
                                        <div class="cols cols-2">
                                            <div class="field"><label>Planned time ({{ $tzNote }})</label><input class="input input-sm" type="datetime-local" name="planned_at" value="{{ $dt($st->planned_at) }}" required></div>
                                            <div class="field"><label>Status</label>{!! $statusSelect('status', $st->status) !!}</div>
                                        </div>
                                        <div class="field"><label>Location</label><input class="input input-sm" name="location" maxlength="120" value="{{ $st->location }}" required></div>
                                        <div class="field"><label>Update shown</label><input class="input input-sm" name="description" maxlength="200" value="{{ $st->description }}" required></div>
                                        <div class="field hold-plan">
                                            <label>Put on hold when it reaches this stop <span class="muted">(optional)</span></label>
                                            <input class="input input-sm" name="hold_reason" list="stop-hold-reasons" maxlength="160" value="{{ $st->hold_reason }}" placeholder="Reason, or leave empty for no hold">
                                            <textarea class="input" name="hold_instructions" maxlength="1500" rows="2" placeholder="What the recipient is told and what they need to do">{{ $st->hold_instructions }}</textarea>
                                        </div>
                                        <button class="btn btn-sm btn-primary" type="submit">Save stop</button>
                                    </form>
                                    <form method="post" action="{{ route('admin.shipments.stops.destroy', [$s, $st]) }}" data-confirm="Remove this stop from the route?" style="margin-top: 8px">
                                        @csrf @method('delete')
                                        <button class="btn btn-sm btn-danger" type="submit">Remove stop</button>
                                    </form>
                                </details>
                                @endunless
                            </div>
                            <div class="small muted">{{ $statuses[$st->status] ?? $st->status }}</div>
                        </li>
                    @endforeach
                </ul>
                @unless ($s->delivered_at)
                <details class="edit" style="margin-top: 14px">
                    <summary class="btn btn-sm" style="text-decoration: none; color: var(--ink)">+ Add stop</summary>
                    <form class="edit-form" method="post" action="{{ route('admin.shipments.stops.store', $s) }}">
                        @csrf
                        <div class="cols cols-2">
                            <div class="field"><label>Planned time ({{ $tzNote }})</label><input class="input input-sm" type="datetime-local" name="planned_at" value="{{ $dt(now()->addHours(2)) }}" required></div>
                            <div class="field"><label>Status</label>{!! $statusSelect('status', 'in_transit') !!}</div>
                        </div>
                        <div class="field"><label>Location</label><input class="input input-sm" name="location" maxlength="120" required></div>
                        <div class="field"><label>Update shown</label><input class="input input-sm" name="description" maxlength="200" required placeholder="e.g. Arrived at regional facility"></div>
                        <div class="field hold-plan">
                            <label>Put on hold when it reaches this stop <span class="muted">(optional)</span></label>
                            <input class="input input-sm" name="hold_reason" list="stop-hold-reasons" maxlength="160" placeholder="Reason, or leave empty for no hold">
                            <textarea class="input" name="hold_instructions" maxlength="1500" rows="2" placeholder="What the recipient is told and what they need to do"></textarea>
                        </div>
                        <div class="field">
                            <label>Place it before</label>
                            <select class="input input-sm" name="before_stop">
                                <option value="">The end of the route</option>
                                @foreach ($s->stops->whereNull('reached_at') as $st)
                                    <option value="{{ $st->id }}">{{ $st->description }}</option>
                                @endforeach
                            </select>
                        </div>
                        <button class="btn btn-sm btn-primary" type="submit">Add stop</button>
                    </form>
                </details>
                @endunless
            </div>
        </div>
    </div>

    <div class="stack">
        {{-- Movement --}}
        <div class="card">
            <div class="card-h"><h2>Movement</h2></div>
            <div class="card-b">
                @if ($s->isRequest() || $s->status === 'cancelled')
                    <p class="muted" style="margin: 0">{{ $s->isRequest() ? 'Starts once you confirm the request.' : 'This request was declined.' }}</p>
                @elseif ($s->delivered_at)
                    <p style="margin: 0"><strong>Delivered</strong> {{ $lt($s->delivered_at)->format('M j, Y g:i a') }}.</p>
                @else
                    <form class="toggle" method="post" action="{{ route('admin.shipments.auto', $s) }}">
                        @csrf
                        <div>
                            <strong>Move automatically</strong>
                            <div class="small muted">{{ $s->auto_advance ? 'Each stop is reached at its planned time.' : 'Off. Stops are reached only when you move it.' }}</div>
                        </div>
                        <label class="switch" aria-label="Move automatically">
                            <input type="hidden" name="auto_advance" value="0">
                            <input type="checkbox" name="auto_advance" value="1" @checked($s->auto_advance) onchange="this.form.submit()">
                            <span></span>
                        </label>
                    </form>
                    <div style="border-top: 1px solid var(--line); margin: 14px -18px 14px"></div>
                    <div class="small muted" style="margin-bottom: 8px">Next stop</div>
                    @if ($nextStop)
                        <div style="margin-bottom: 12px"><strong>{{ $nextStop->description }}</strong><br><span class="small muted">{{ $nextStop->location }} · planned {{ $lt($nextStop->planned_at)->format('M j, g:i a') }}</span></div>
                        <form method="post" action="{{ route('admin.shipments.advance', $s) }}">
                            @csrf
                            <button class="btn btn-primary" type="submit" @disabled($s->isHeld())>Move to next stop now</button>
                        </form>
                    @else
                        <p class="muted" style="margin: 0">No stops left on the route.</p>
                    @endif
                @endif
            </div>
        </div>

        {{-- Hold --}}
        @if ($s->isHeld())
            <div class="hold-box">
                <h2><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><rect x="6" y="5" width="4" height="14" rx="1"/><rect x="14" y="5" width="4" height="14" rx="1"/></svg>Stopped: {{ $s->hold_reason }}</h2>
                <div class="small" style="margin-top: 2px">Since {{ $lt($s->held_at)->format('M j, Y g:i a') }} ({{ $s->held_at->diffForHumans(short: true) }})</div>
                @if ($s->hold_instructions)<p><strong>Customer is told:</strong> {{ $s->hold_instructions }}</p>@endif
                <form method="post" action="{{ route('admin.shipments.resume', $s) }}" style="margin-top: 14px">
                    @csrf
                    <div class="field">
                        <label for="note">Update shown when it moves again</label>
                        <input class="input input-sm" id="note" name="note" maxlength="160" value="Released and moving again">
                    </div>
                    <button class="btn btn-ok" type="submit">Resume movement</button>
                </form>
                <details class="edit" style="margin-top: 12px">
                    <summary>Change the hold notice</summary>
                    <form class="edit-form" method="post" action="{{ route('admin.shipments.hold', $s) }}" style="background: #fff">
                        @csrf
                        <div class="field"><label>Reason</label><input class="input input-sm" name="reason" list="hold-reasons" maxlength="160" value="{{ $s->hold_reason }}" required></div>
                        <div class="field"><label>What the customer needs to do</label><textarea class="input" name="instructions" maxlength="1500">{{ $s->hold_instructions }}</textarea>
                            <div class="hint">The recipient sees both on the tracking page. A new reason is also added to their package history. A payment box shows only while an invoice is unpaid.</div></div>
                        <button class="btn btn-sm btn-primary" type="submit">Save notice</button>
                    </form>
                </details>
            </div>
        @elseif (! $s->delivered_at && ! $s->isRequest() && $s->status !== 'cancelled')
            <div class="card">
                <div class="card-h"><h2>Stop movement</h2></div>
                <form class="card-b" method="post" action="{{ route('admin.shipments.hold', $s) }}">
                    @csrf
                    <div class="field">
                        <label for="reason">Reason</label>
                        <input class="input" id="reason" name="reason" list="hold-reasons" maxlength="160" required placeholder="Pick one or type your own">
                        <datalist id="hold-reasons">@foreach ($holdReasons as $r)<option value="{{ $r }}">@endforeach</datalist>
                    </div>
                    <div class="field">
                        <label for="instructions">What the customer needs to do <span class="muted">(optional)</span></label>
                        <textarea class="input" id="instructions" name="instructions" maxlength="1500" placeholder="e.g. Customs needs a copy of the commercial invoice. Upload it or call us."></textarea>
                        <div class="hint">Shown on the tracking page. If a payment is needed, add an invoice below; customers pay it with your enabled payment methods.</div>
                    </div>
                    <div class="field">
                        <label for="location">Where it is held <span class="muted">(optional)</span></label>
                        <input class="input" id="location" name="location" maxlength="120" placeholder="{{ \App\Support\Mover::lastLocation($s) }}">
                    </div>
                    <button class="btn btn-warn" type="submit">Stop movement</button>
                </form>
            </div>
        @endif

        {{-- Charges --}}
        <div class="card">
            <div class="card-h">
                <h2>Invoices</h2>
                @if ($unpaid->isNotEmpty())<span class="chip chip-on_hold">${{ number_format((float) $unpaid->sum('amount'), 2) }} due</span>@endif
            </div>
            <div class="card-b">
                @forelse ($s->charges as $c)
                    <div class="inv">
                        <div>
                            <strong>{{ $c->description }}</strong>
                            <div class="small muted">{{ $c->number }}@if ($c->reference) · Ref {{ $c->reference }}@endif</div>
                        </div>
                        <div class="money" style="text-align: right"><strong>${{ number_format((float) $c->amount, 2) }}</strong></div>
                        <div class="small">
                            @if ($c->status === 'paid')
                                <span class="chip chip-delivered">Paid {{ $c->paid_at->format('M j') }}</span>
                            @else
                                <span class="chip chip-on_hold">Unpaid</span>
                            @endif
                        </div>
                        <div class="btn-row" style="justify-content: flex-end">
                            @if ($c->status !== 'paid')
                                <form method="post" action="{{ route('admin.shipments.charges.paid', [$s, $c]) }}" data-confirm="Mark invoice {{ $c->number }} as paid? Only do this once the money has arrived.">
                                    @csrf
                                    @if ($s->isHeld())<input type="hidden" name="resume" value="1">@endif
                                    <button class="btn btn-sm" type="submit">Mark paid{{ $s->isHeld() ? ' and resume' : '' }}</button>
                                </form>
                                <form method="post" action="{{ route('admin.shipments.charges.destroy', [$s, $c]) }}" data-confirm="Delete invoice {{ $c->number }}?">
                                    @csrf @method('delete')
                                    <button class="btn btn-sm btn-danger" type="submit" aria-label="Delete invoice">Delete</button>
                                </form>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="muted small" style="margin: 0 0 4px">No invoices. Add one when the customer needs to pay something, such as duties or storage.</p>
                @endforelse

                <details class="edit" style="margin-top: 12px">
                    <summary class="btn btn-sm" style="text-decoration: none; color: var(--ink)">+ Add invoice</summary>
                    <form class="edit-form" method="post" action="{{ route('admin.shipments.charges.store', $s) }}">
                        @csrf
                        <div class="field">
                            <label>Type</label>
                            <select class="input input-sm" name="type" required>
                                @foreach ($chargeTypes as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
                            </select>
                        </div>
                        <div class="cols cols-2">
                            <div class="field"><label>Amount ($)</label><input class="input input-sm" type="number" step="0.01" min="0.01" name="amount" required></div>
                            <div class="field"><label>Reference <span class="muted">(optional)</span></label><input class="input input-sm" name="reference" maxlength="60" placeholder="e.g. customs entry no."></div>
                        </div>
                        <div class="field"><label>Description <span class="muted">(optional)</span></label><input class="input input-sm" name="description" maxlength="200"></div>
                        <button class="btn btn-sm btn-primary" type="submit">Add invoice</button>
                    </form>
                </details>
            </div>
        </div>

        <form method="post" action="{{ route('admin.shipments.destroy', $s) }}" data-confirm="Delete shipment {{ $s->prettyNumber() }} and all its tracking? This cannot be undone." style="text-align: right">
            @csrf @method('delete')
            <button class="btn btn-sm btn-danger" type="submit">Delete shipment</button>
        </form>
    </div>
</div>
@endsection
