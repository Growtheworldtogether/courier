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
                    <li><a href="#s-submit">Confirmation</a></li>
                </ol>
                <div class="steps-m" aria-hidden="true"><p>Step <span id="sn">1</span> of 4</p><h2 id="sname">Shipping Details</h2></div>
            </div>

            <div class="ship-main">
                <section class="sc" id="s-details">
                    <h2>Ship From</h2>
                    @include('site._party', ['p' => 'sender'])
                </section>

                <section class="sc">
                    <h2>Ship To</h2>
                    @include('site._party', ['p' => 'receiver'])
                </section>

                <section class="sc">
                    <h2>Packaging</h2>
                    <p class="sc-note">For the most accurate pricing, give us the weight and all three measurements. We confirm the final price when the package reaches us.</p>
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

                <section class="sc" id="s-service">
                    <h2>Delivery Option</h2>
                    <p class="sc-note" id="svc-note">Choose how fast it should arrive. Options match the countries you picked above.</p>
                    <div class="service-pick" id="service-pick">
                        @foreach ($services as $svc)
                            <label data-region="{{ $svc->region }}" data-name="{{ $svc->name }}" data-transit="{{ $svc->transit }}">
                                <input type="radio" name="service" value="{{ $svc->code }}" @checked(old('service') === $svc->code) required>
                                <span><strong>{{ $svc->name }}</strong>@if ($svc->delivery_note)<small>{{ $svc->delivery_note }}</small>@endif</span>
                                <span class="t">{{ $svc->transit }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('service')<div class="err">{{ $message }}</div>@enderror
                </section>

                <section class="sc" id="s-extra">
                    <h2>Additional Details</h2>
                    <div class="service-pick" style="margin-bottom: 20px">
                        <label><input type="radio" name="handover" value="dropoff" @checked(old('handover', 'dropoff') === 'dropoff')><span><strong>I will drop it off</strong><small>{{ $dropoffs ? 'At one of our drop-off locations' : 'We confirm your nearest drop-off location after you book' }}</small></span><span></span></label>
                        <label><input type="radio" name="handover" value="pickup" @checked(old('handover') === 'pickup')><span><strong>Pick it up from me</strong><small>We call you to arrange a time</small></span><span></span></label>
                    </div>
                    <div class="fl fl-full fl-area">
                        <textarea class="fl-input" id="notes" name="notes" maxlength="500" placeholder=" " rows="3">{{ old('notes') }}</textarea>
                        <label for="notes">Anything we should know?</label>
                    </div>
                </section>

                <div class="ship-submit" id="s-submit">
                    <button class="btn btn-accent" type="submit">Create Shipment</button>
                    <p class="hint">You get your tracking number straight away. You pay when we receive the package.</p>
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

    function sync() {
        var region = from.value !== to.value ? 'international' : 'domestic';
        options.forEach(function (l) {
            var show = l.dataset.region === region;
            l.hidden = !show;
            var input = l.querySelector('input');
            if (!show && input.checked) input.checked = false;
        });
        summary();
    }
    function summary() {
        var chosen = document.querySelector('#service-pick input:checked');
        var w = $('weight_lb').value, p = $('pieces').value || 1;
        var lines = {
            'sum-from': [$('sender_city').value, cname(from)].filter(Boolean).join(', '),
            'sum-to': [$('receiver_city').value, cname(to)].filter(Boolean).join(', '),
            'sum-weight': w ? w + ' lbs' + (p > 1 ? ', ' + p + ' packages' : '') : '',
            'sum-service': chosen ? chosen.closest('label').dataset.name + ' (' + chosen.closest('label').dataset.transit + ')' : ''
        };
        var any = !!(w || chosen || $('sender_city').value || $('receiver_city').value);
        Object.keys(lines).forEach(function (k) {
            $(k).textContent = any ? lines[k] : '';
            $(k).parentNode.hidden = !any || !lines[k];
        });
        $('sum-list').hidden = !any;
        $('sum-empty').hidden = any;
    }
    from.addEventListener('change', sync); to.addEventListener('change', sync);
    document.getElementById('create').addEventListener('input', summary);
    document.getElementById('create').addEventListener('change', summary);
    sync();

    // step list follows the section in view
    var steps = document.querySelectorAll(".ship-steps li");
    var map = [['s-details'], ['s-service'], ['s-extra'], ['s-submit']];
    function spy() {
        var y = window.scrollY + window.innerHeight * 0.35, cur = 0;
        map.forEach(function (m, i) { var el = $(m[0]); if (el && el.getBoundingClientRect().top + window.scrollY <= y) cur = i; });
        steps.forEach(function (li, i) { li.classList.toggle('on', i === cur); li.classList.toggle('done', i < cur); });
        $('sn').textContent = cur + 1; $('sname').textContent = steps[cur].textContent.trim();
    }
    window.addEventListener('scroll', spy, { passive: true }); spy();
})();
</script>
@endpush
@endsection
