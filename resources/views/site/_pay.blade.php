                                @if ($unpaid->isNotEmpty())
                                    <div class="inv">
                                        @foreach ($unpaid as $c)
                                            <div class="inv-row"><div><strong>{{ $c->description }}</strong><div class="muted" style="font-size: 14px">Invoice {{ $c->number }}@if ($c->reference) · Ref {{ $c->reference }}@endif</div></div><strong>${{ number_format((float) $c->amount, 2) }}</strong></div>
                                        @endforeach
                                        <div class="inv-row inv-total"><span>Amount Due</span><span>${{ number_format((float) $unpaid->sum('amount'), 2) }} USD</span></div>
                                    </div>
                                    @php $ref = $unpaid->count() === 1 ? $unpaid->first()->number : $s->tracking_number; @endphp
                                    @forelse ($methods as $m)
                                        <div class="pay">
                                            <h4>Pay by {{ $m->typeName() }}</h4>
                                            <dl>
                                                <dt>Account name</dt><dd>{{ $brand['brand_legal_name'] }}</dd>
                                                @foreach ($m->fields() as $key => $label)
                                                    @if (! empty($m->config[$key]))<dt>{{ $label }}</dt><dd>{{ $m->config[$key] }}<button class="copybtn" type="button" data-copy="{{ $m->config[$key] }}">Copy</button></dd>@endif
                                                @endforeach
                                                <dt>Payment reference</dt><dd>{{ $ref }}<button class="copybtn" type="button" data-copy="{{ $ref }}">Copy</button></dd>
                                            </dl>
                                        </div>
                                    @empty
                                        <p>To pay, contact us @if ($brand['brand_email'])at <a href="mailto:{{ $brand['brand_email'] }}">{{ $brand['brand_email'] }}</a>@if ($brand['brand_phone']) or on {{ $brand['brand_phone'] }}@endif @elseif ($brand['brand_phone'])on {{ $brand['brand_phone'] }} @endif and tell us your invoice number.</p>
                                    @endforelse
                                    <p style="font-size: 14.5px">{{ $s->isRequest() ? 'Your shipment is confirmed and starts moving' : 'Your package moves again' }} once your payment reaches us.</p>
                                @endif
