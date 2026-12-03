@extends('layouts.site')
@section('title', 'Create a Shipment')
@section('description', 'Create a shipment online with '.$brand['brand_name'].'. Get your tracking number straight away.')
@section('content')
<div class="page ship">
    <div class="wrap">
        <div class="ship-top">
            <h1 class="page-title title-rule">Create a Shipment</h1>
            <a class="link-chev" href="{{ route('services') }}">Delivery Times and Services</a>
        </div>
        <p class="req">* Indicates required field</p>

        @if ($errors->any())
            <div class="alert alert-err" role="alert">Please check the {{ Str::plural('field', $errors->count()) }} marked below.</div>
        @endif

        <form method="post" action="{{ route('shipping.store') }}" class="ship-grid" id="create" novalidate>
            @csrf
            <div class="hp" aria-hidden="true"><label>Website <input name="website" tabindex="-1" autocomplete="off"></label></div>
            <input type="hidden" name="t" value="{{ time() }}">

            <div class="ship-steps-wrap">
                <ol class="ship-steps" aria-label="Progress">
                    <li class="on"><a href="#s-details">Shipping Details</a></li>
                    <li><a href="#s-service">Service Selection</a></li>
                    <li><a href="#s-extra">Additional Details</a></li>
                    <li><a href="#s-pay">Payment</a></li>
                    <li><a href="#s-submit">Confirmation</a></li>
                </ol>
                <div class="steps-m" aria-hidden="true"><p>Step <span id="sn">1</span> of 5</p><h2 id="sname">Shipping Details</h2></div>
            </div>

            <div class="ship-main">
                <div data-step="1" id="s-details">
                <section class="sc">
                    <h2>Ship From</h2>
                    @include('site._party', ['p' => 'sender'])
                </section>

                <section class="sc">
                    <h2>Ship To</h2>
                    @include('site._party', ['p' => 'receiver'])
                </section>

                <section class="sc">
                    <h2>Packaging</h2>
                    <p class="sc-note">Weight is for the whole shipment. Length, width and height are for one package. We confirm the final price when the package reaches us.</p>
                    <div class="box-art" aria-hidden="true">
                        <svg viewBox="0 0 320 210" width="320" height="210" role="img">
                            <polygon points="70,70 150,28 232,70 150,112" fill="#e0a43c"/>
                            <polygon points="70,70 150,112 150,190 70,146" fill="#b9791d"/>
                            <polygon points="150,112 232,70 232,146 150,190" fill="#8a5410"/>
                            <polygon points="112,49 192,91 210,81 130,39" fill="#fff6dc" opacity=".92"/>
                            <g stroke="#9a8f80" stroke-width="1.3" stroke-dasharray="3 4" fill="none" stroke-linecap="round">
                                <line x1="262" y1="62" x2="262" y2="150"/><line x1="74" y1="168" x2="132" y2="198"/><line x1="170" y1="198" x2="228" y2="170"/>
                            </g>
                            <g font-family="Roboto, Arial, sans-serif" font-size="16" fill="#333"><text x="276" y="112">H</text><text x="92" y="206">L</text><text x="196" y="206">W</text></g>
                        </svg>
                    </div>
                    <div class="fl-row fl-row3">
                        @include('site._fl', ['name' => 'weight_lb', 'label' => 'Weight', 'required' => true, 'type' => 'number', 'step' => '0.1', 'min' => '0.1', 'unit' => 'lbs', 'max' => 10])
                        @include('site._fl', ['name' => 'pieces', 'label' => 'Packages', 'required' => true, 'type' => 'number', 'step' => '1', 'min' => '1', 'default' => 1, 'max' => 3])
                        @include('site._fl', ['name' => 'declared_value', 'label' => 'Value in USD', 'type' => 'number', 'step' => '0.01', 'min' => '0', 'max' => 12])
                    </div>
                    <div class="fl-row fl-row3">
                        @include('site._fl', ['name' => 'length_in', 'label' => 'Length', 'type' => 'number', 'step' => '0.1', 'unit' => 'in', 'max' => 8])
                        @include('site._fl', ['name' => 'width_in', 'label' => 'Width', 'type' => 'number', 'step' => '0.1', 'unit' => 'in', 'max' => 8])
                        @include('site._fl', ['name' => 'height_in', 'label' => 'Height', 'type' => 'number', 'step' => '0.1', 'unit' => 'in', 'max' => 8])
                    </div>
                    @include('site._fl', ['name' => 'contents', 'label' => 'What is inside', 'required' => true, 'max' => 200, 'class' => 'fl-full'])
                    <p class="sc-note" style="margin: -6px 0 0">Customs needs this for international shipments. Some items cannot be shipped, such as loose batteries, aerosols and anything flammable.</p>
                </section>

                <p class="step-nav"><button type="button" class="btn btn-accent" data-next>Select a Service</button></p>
                </div>

                <div data-step="2" id="s-service">
                <section class="sc">
                    <h2>Delivery Option</h2>
                    <p class="sc-note" id="svc-note">Choose how fast it should arrive. Options match the countries you picked above.</p>
                    <div class="service-pick" id="service-pick">
                        @foreach ($services as $svc)
                            <label data-region="{{ $svc->region }}" data-code="{{ $svc->code }}" data-name="{{ $svc->name }}" data-transit="{{ $svc->transit }}">
                                <input type="radio" name="service" value="{{ $svc->code }}" @checked(old('service') === $svc->code) required>
                                <span><strong>{{ $svc->name }}</strong>@if ($svc->delivery_note)<small>{{ $svc->delivery_note }}</small>@endif</span>
                                <span class="t"><span class="price"></span>{{ $svc->transit }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('service')<div class="err">{{ $message }}</div>@enderror
                </section>

                <p class="step-nav"><button type="button" class="btn btn-accent" data-next>Additional Details</button><button type="button" class="btn btn-outline no-chev" data-back>Back</button></p>
                </div>

                <div data-step="3" id="s-extra">
                <section class="sc">
                    <h2>Additional Details</h2>
                    <div class="service-pick" style="margin-bottom: 20px">
                        <label><input type="radio" name="handover" value="dropoff" @checked(old('handover', 'dropoff') === 'dropoff')><span><strong>I will drop it off</strong><small>{{ $dropoffs ? 'At one of our drop-off locations in Georgia' : 'Drop-off is in Georgia only; we confirm your location after you book' }}</small></span><span></span></label>
                        <label><input type="radio" name="handover" value="pickup" @checked(old('handover') === 'pickup')><span><strong>Pick it up from me</strong><small>We call you to arrange a time</small></span><span></span></label>
                    </div>
                    <div class="fl fl-full fl-area">
                        <textarea class="fl-input" id="notes" name="notes" maxlength="500" placeholder=" " rows="3">{{ old('notes') }}</textarea>
                        <label for="notes">Anything we should know?</label>
                    </div>
                </section>

                <p class="step-nav"><button type="button" class="btn btn-accent" data-next>Payment</button><button type="button" class="btn btn-outline no-chev" data-back>Back</button></p>
                </div>

                <div data-step="4" id="s-pay">
                <section class="sc">
                    <h2>Payment</h2>
                    <div id="pay-priced">
                        <div class="due"><span>Amount due</span><b id="pay-amount">$0.00</b></div>
                        <p class="sc-note" id="pay-line" style="margin: 10px 0 18px"></p>
                        @forelse ($methods as $m)
                            <div class="pay-box">
                                <h3>Pay by {{ $m->typeName() }}</h3>
                                <dl>
                                    <dt>Account name</dt><dd>{{ $brand['brand_legal_name'] }}</dd>
                                    @foreach ($m->fields() as $key => $label)
                                        @if (! empty($m->config[$key]))<dt>{{ $label }}</dt><dd>{{ $m->config[$key] }}</dd>@endif
                                    @endforeach
                                </dl>
                            </div>
                        @empty
                            <p class="sc-note">We send you payment instructions on your tracking page as soon as you create the shipment.</p>
                        @endforelse
                        <p class="sc-note" style="margin: 14px 0 18px">Your payment reference appears on the next page, after you create the shipment. Your package starts moving once your payment reaches us.</p>
                        <label class="check"><input type="checkbox" name="accept" value="1" id="accept" @checked(old('accept'))> <span>I understand I need to pay this amount for my shipment to start moving.</span></label>
                        @error('accept')<div class="err">{{ $message }}</div>@enderror
                    </div>
                    <p class="sc-note" id="pay-unpriced" hidden style="margin: 0">We confirm the price for this shipment after reviewing it. Your payment instructions appear on your tracking page once the price is set.</p>
                </section>
                <p class="step-nav"><button type="button" class="btn btn-accent" data-next>Review Shipment</button><button type="button" class="btn btn-outline no-chev" data-back>Back</button></p>
                </div>

                <div data-step="5" id="s-submit">
                <section class="sc">
                    <h2>Review and Confirm</h2>
                    <dl class="review" id="review"></dl>
                    <p class="sc-note" style="margin: 18px 0 0">You get your tracking number as soon as you create the shipment. We confirm the price when we receive the package, and you pay then.</p>
                </section>
                <p class="step-nav"><button class="btn btn-accent no-chev" type="submit">Create Shipment</button><button type="button" class="btn btn-outline no-chev" data-back>Back</button></p>
                </div>
            </div>

            <aside class="sc summary" aria-live="polite">
                <h2>Shipping Summary</h2>
                <p class="summary-empty" id="sum-empty">Check back here after entering more information</p>
                <dl class="summary-list" id="sum-list" hidden>
                    <div><dt>From</dt><dd id="sum-from"></dd></div>
                    <div><dt>To</dt><dd id="sum-to"></dd></div>
                    <div><dt>Weight</dt><dd id="sum-weight"></dd></div>
                    <div><dt>Delivery</dt><dd id="sum-service"></dd></div>
                    <div><dt>Price</dt><dd id="sum-price"></dd></div>
                </dl>
            </aside>
        </form>
    </div>
</div>
@push('scripts')
<script>
(function () {
    var $ = function (id) { return document.getElementById(id); };
    var from = $('sender_country'), to = $('receiver_country');
    var options = document.querySelectorAll('#service-pick label');
    var cname = function (sel) { return sel.options[sel.selectedIndex].text; };
    var QUOTE_URL = @json(route('shipping.quote'));
    var QUOTES = {}, qSeq = 0;
    var money = function (n) { return '$' + n.toFixed(2); };
    function quote(code) { var q = QUOTES[code]; return q && q.state === 'ok' ? q.price : null; }
    function unavailable(code) { var q = QUOTES[code]; return !!q && q.state === 'unavailable'; }
    function fetchQuotes(done) {
        var w = parseFloat($('weight_lb').value);
        if (!w) { QUOTES = {}; prices(); summary(); if (done) done(); return; }
        var u = new URLSearchParams({ from: from.value, to: to.value, from_zip: $('sender_postcode').value, to_zip: $('receiver_postcode').value,
            weight: w, pieces: $('pieces').value || 1, l: $('length_in').value, w: $('width_in').value, h: $('height_in').value });
        ['from_zip', 'to_zip', 'l', 'w', 'h'].forEach(function (k) { if (!u.get(k)) u.delete(k); });
        var seq = ++qSeq;
        fetch(QUOTE_URL + '?' + u.toString(), { headers: { Accept: 'application/json' } })
            .then(function (r) { return r.ok ? r.json() : {}; })
            .catch(function () { return {}; })
            .then(function (j) { if (seq !== qSeq) return; QUOTES = j || {}; prices(); summary(); if (done) done(); });
    }
    function prices() {
        var region = from.value !== to.value ? 'international' : 'domestic';
        options.forEach(function (l) {
            var code = l.dataset.code, q = QUOTES[code], el = l.querySelector('.price');
            var show = l.dataset.region === region && !unavailable(code);
            l.hidden = !show;
            var input = l.querySelector('input');
            if (!show && input.checked) input.checked = false;
            el.textContent = q && q.state === 'ok' ? money(q.price) : (q && q.state === 'on_request' ? 'Price on request' : '');
            el.classList.toggle('muted-price', !!q && q.state === 'on_request');
        });
    }
    function sync() { prices(); summary(); }
    function summary() {
        var chosen = document.querySelector('#service-pick input:checked');
        var w = $('weight_lb').value, p = $('pieces').value || 1;
        var lines = {
            'sum-from': [$('sender_city').value, cname(from)].filter(Boolean).join(', '),
            'sum-to': [$('receiver_city').value, cname(to)].filter(Boolean).join(', '),
            'sum-weight': w ? w + ' lbs' + (p > 1 ? ', ' + p + ' packages' : '') : '',
            'sum-service': chosen ? chosen.closest('label').dataset.name + ' (' + chosen.closest('label').dataset.transit + ')' : '',
            'sum-price': chosen && quote(chosen.closest('label').dataset.code) !== null ? money(quote(chosen.closest('label').dataset.code)) : ''
        };
        var any = !!(w || chosen || $('sender_city').value || $('receiver_city').value);
        Object.keys(lines).forEach(function (k) {
            $(k).textContent = any ? lines[k] : '';
            $(k).parentNode.hidden = !any || !lines[k];
        });
        $('sum-list').hidden = !any;
        $('sum-empty').hidden = any;
    }
    function zipRule(sel, zipId) {
        var us = sel.value === 'US', z = $(zipId);
        z.required = us;
        z.nextElementSibling.textContent = (us ? 'ZIP Code' : 'Postal Code') + (us ? '*' : '');
        z.maxLength = us ? 10 : 20;
    }
    zipRule(from, 'sender_postcode'); zipRule(to, 'receiver_postcode');
    from.addEventListener('change', function () { zipRule(from, 'sender_postcode'); sync(); });
    to.addEventListener('change', function () { zipRule(to, 'receiver_postcode'); sync(); });
    document.getElementById('create').addEventListener('input', function () { prices(); summary(); });
    document.getElementById('create').addEventListener('change', function () { prices(); summary(); });
    sync();

    // multi-step flow
    var form = $('create'), stepEls = form.querySelectorAll('[data-step]'), dots = document.querySelectorAll('.ship-steps li');
    var names = ['Shipping Details', 'Service Selection', 'Additional Details', 'Payment', 'Confirmation'], LAST = 5;
    var cur = 1, top = document.querySelector('.ship-top');

    function go(n, scroll) {
        cur = n;
        stepEls.forEach(function (el) { el.hidden = Number(el.dataset.step) !== n; });
        dots.forEach(function (li, i) { li.classList.toggle('on', i + 1 === n); li.classList.toggle('done', i + 1 < n); });
        $('sn').textContent = n; $('sname').textContent = names[n - 1];
        if (n === 2) fetchQuotes();
        if (n === 4) pay();
        if (n === 5) review();
        if (scroll !== false) top.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
    function valid(n) {
        var el = form.querySelector('[data-step="' + n + '"]'), bad = null;
        if (n === 4 && !$('pay-priced').hidden && !$('accept').checked) {
            var ac = $('accept'); ac.closest('.check').classList.add('is-bad');
            if (!ac.closest('div').querySelector('.err.js')) { var dd = document.createElement('div'); dd.className = 'err js'; dd.textContent = 'Please tick the box to continue.'; ac.closest('div').appendChild(dd); }
            bad = ac;
        }
        el.querySelectorAll('.fl-input[required]').forEach(function (i) {
            var empty = !i.value.trim();
            i.classList.toggle('is-bad', empty);
            var old = i.parentNode.querySelector('.err.js'); if (old) old.remove();
            if (empty) {
                var d = document.createElement('div'); d.className = 'err js'; d.textContent = 'This field is required.'; i.parentNode.appendChild(d);
                bad = bad || i;
            }
        });
        if (n === 2 && !form.querySelector('#service-pick input:checked')) {
            var note = $('svc-note'); note.textContent = 'Please choose a delivery option to continue.'; note.style.color = '#b42318';
            bad = bad || note;
        }
        if (bad) { bad.scrollIntoView({ behavior: 'smooth', block: 'center' }); if (bad.focus && bad.tagName !== 'P') bad.focus({ preventScroll: true }); }
        return !bad;
    }
    function pay() {
        var chosen = form.querySelector('#service-pick input:checked');
        var q = chosen ? quote(chosen.closest('label').dataset.code) : null;
        $('pay-priced').hidden = q === null; $('pay-unpriced').hidden = q !== null;
        $('accept').required = q !== null;
        if (q !== null) {
            $('pay-amount').textContent = money(q);
            $('pay-line').textContent = chosen.closest('label').dataset.name + ', ' + (parseFloat($('weight_lb').value) || 0) + ' lbs, ' + cname(from) + ' to ' + cname(to) + '.';
        }
    }
    function review() {
        var chosen = form.querySelector('#service-pick input:checked'), lab = chosen && chosen.closest('label');
        var v = function (id) { return ($(id) && $(id).value || '').trim(); };
        var party = function (p) {
            return [v(p + '_name') + (v(p + '_company') ? ' (' + v(p + '_company') + ')' : ''), v(p + '_address'),
                [v(p + '_city'), v(p + '_state'), v(p + '_postcode')].filter(Boolean).join(', '), cname($(p + '_country')), v(p + '_phone')].filter(Boolean);
        };
        var rows = [
            ['Ship From', party('sender')], ['Ship To', party('receiver')],
            ['Package', [v('weight_lb') + ' lbs' + (Number(v('pieces')) > 1 ? ', ' + v('pieces') + ' packages' : ''),
                [v('length_in'), v('width_in'), v('height_in')].filter(Boolean).length === 3 ? v('length_in') + ' x ' + v('width_in') + ' x ' + v('height_in') + ' in' : '', 'Contents: ' + v('contents')].filter(Boolean)],
            ['Delivery', lab ? [lab.dataset.name + ' (' + lab.dataset.transit + ')'] : []],
            ['Price', lab && quote(lab.dataset.code) !== null ? [money(quote(lab.dataset.code)) + ' USD, payable by bank transfer'] : ['Confirmed by us after review']],
            ['Handover', [form.querySelector('[name=handover]:checked').closest('label').querySelector('strong').textContent]]
        ];
        var dl = $('review'); dl.innerHTML = '';
        rows.forEach(function (r) {
            var wrap = document.createElement('div'), dt = document.createElement('dt'), dd = document.createElement('dd');
            dt.textContent = r[0]; r[1].forEach(function (line) { var s = document.createElement('span'); s.textContent = line; dd.appendChild(s); });
            wrap.appendChild(dt); wrap.appendChild(dd); dl.appendChild(wrap);
        });
    }
    form.addEventListener('click', function (e) {
        var next = e.target.closest('[data-next]'), back = e.target.closest('[data-back]');
        if (next && valid(cur)) go(cur + 1);
        if (back) go(cur - 1);
    });
    dots.forEach(function (li, i) {
        li.addEventListener('click', function (e) { e.preventDefault(); if (i + 1 < cur) go(i + 1); });
    });
    form.addEventListener('keydown', function (e) {   // Enter moves on instead of submitting early
        if (e.key === 'Enter' && cur < LAST && e.target.tagName !== 'TEXTAREA') { e.preventDefault(); if (valid(cur)) go(cur + 1); }
    });
    form.addEventListener('submit', function (e) { if (cur < LAST) { e.preventDefault(); if (valid(cur)) go(cur + 1); } });
    form.addEventListener('input', function (e) { if (e.target.classList) { e.target.classList.remove('is-bad'); var x = e.target.parentNode.querySelector('.err.js'); if (x) x.remove(); } });
    // after a server-side error, open the step that holds the first problem
    var firstBad = form.querySelector('.is-bad, .err');
    go(firstBad ? Number(firstBad.closest('[data-step]').dataset.step) : 1, false);
})();
</script>
@endpush
@endsection
