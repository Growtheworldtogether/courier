@extends('layouts.site')
@php
    $business = [
        ['Schedule Regular Pickups', 'Daily or weekly collections from your shop, office or warehouse.', 'See Pickup Options', route('shipping').'#create'],
        ['Ship Pallets and Freight', 'Bulk & Freight for 150 lbs. and up, plus air and ocean cargo.', 'Explore Freight', route('services').'#air'],
        ['Same-Day Across Atlanta', 'Our own drivers get your orders to customers the same day.', 'Learn More', route('services').'#local'],
        ['Talk to Our Team', 'Tell us what you ship and we\'ll find the right service and rate.', 'Contact Us', '#help'],
    ];
    $personal = [
        ['Send a Package Today', 'Book online in minutes and get your tracking number straight away.', 'Create a Shipment', route('shipping').'#create'],
        ['Ship to Family Abroad', 'Boxes, barrels and gifts to Africa, Europe and the Caribbean.', 'See Destinations', route('services').'#ocean'],
        ['Drop Off Near You', 'Bring your package to one of our drop-off locations, or we come to you.', 'Find a Drop-Off', '#help'],
        ['Follow Every Step', 'Track your package from drop-off to your door on any phone.', 'Track a Package', route('track')],
    ];
    $faqs = [
        ['What can\'t I ship?', 'We can\'t accept anything flammable, explosive or illegal, loose lithium batteries, aerosols, perishable food without approval, cash or firearms. If you\'re not sure about an item, ask us before you book.'],
        ['How long does customs take?', 'Most shipments clear customs within one to three business days. If customs needs documents or duties from you, your tracking page will show exactly what to do.'],
        ['How do I pay for my shipment?', 'You pay when we receive your package at one of our drop-off locations or when our driver picks it up. Duties and taxes for international shipments are shown on your tracking page if they are due.'],
        ['Can you pick up from my home or business?', 'Yes. Choose "Pick it up from me" when you create your shipment and we\'ll call you to arrange a time.'],
        ['Do you deliver on Saturdays?', 'Saturday delivery is available with Worldwide Standard for most regions, and our local drivers run Saturday deliveries across metro Atlanta.'],
        ['How do I know a message is really from us?', 'We will only ask you to pay into an account in the name '.$brand['brand_legal_name'].'. We never ask for gift cards, cryptocurrency or payment to a personal account.'],
    ];
@endphp
@section('content')
<section class="hero">
    <img class="hero-img" src="{{ asset('img/site/hero.webp') }}" alt="" fetchpriority="high">
    <div class="wrap">
        <h1 class="hero-h">@include('site._art', ['name' => 'hero', 'fallback' => 'box', 'class' => 'hero-art'])<span>Ship Across the US and Around the World</span></h1>
        <p>Express parcels, air cargo, ocean freight and same-day local delivery, with drop-off locations and pickups available. Track a package below, or ship one in minutes.</p>
    </div>
    <svg class="hero-curve" viewBox="0 0 1440 140" preserveAspectRatio="none" aria-hidden="true"><path d="M0 140V95C420 40 980 10 1440 70v70Z" fill="#fff"/></svg>
</section>

<div class="track-zone">
    <div class="wrap">
        <div class="track-main">
            <h2>@include('site._art', ['name' => 'tracking', 'fallback' => 'pin', 'class' => 'track-art'])Tracking</h2>
            <form class="track-form" method="get" action="{{ route('track') }}">
                <input class="input" name="number" aria-label="Tracking number" placeholder="Tracking Number" autocomplete="off" autocapitalize="characters" spellcheck="false" maxlength="40" required>
                <button class="btn btn-accent" type="submit">Track</button>
            </form>
            <p class="track-help">Can't find your tracking number? <a href="#help">Get Help</a></p>
            <div class="track-links">
                <a href="{{ route('shipping') }}#create">@include('site._solid', ['name' => 'box'])Create a Shipment</a>
                <a href="{{ route('services') }}#delivery">@include('site._solid', ['name' => 'clock'])Delivery Times</a>
                <a href="#help">@include('site._solid', ['name' => 'help'])Get Support</a>
            </div>
        </div>
        <div class="tiles">
            <a class="tile" href="{{ route('shipping') }}">@include('site._art', ['name' => 'shipping', 'fallback' => 'truck', 'class' => 'tile-art'])<span>Shipping</span></a>
            <a class="tile" href="#help">@include('site._art', ['name' => 'help', 'fallback' => 'help', 'class' => 'tile-art'])<span>How Can We Help You?</span></a>
        </div>
    </div>
</div>

<section class="sec" style="padding-top: 72px">
    <div class="wrap promo">
        <h2 class="promo-h title-rule">Send Home for Less by Sea</h2>
        <div class="promo-img"><img src="{{ asset('img/site/ocean.webp') }}" alt="" loading="lazy"></div>
        <div class="promo-t">
            <p>Barrels, boxes and full containers to West Africa, the Caribbean and Europe, cleared through customs and delivered to the door.</p>
            <a class="btn btn-accent" href="{{ route('services') }}#ocean">See Ocean Freight</a>
        </div>
    </div>
</section>

<section class="sec" style="padding-top: 24px">
    <div class="wrap" style="text-align: center">
        <h2 class="title title-rule title-center">Shipping Made Simple</h2>
        <div style="text-align: left">
            <div class="switch" role="group" aria-label="Show options for">
                <button type="button" aria-pressed="true" data-set="business">Business</button>
                <button type="button" aria-pressed="false" data-set="personal">Personal</button>
            </div>
        </div>
        @foreach (['business' => $business, 'personal' => $personal] as $set => $cards)
            <div class="cards4" data-cards="{{ $set }}" @if ($set === 'personal') hidden @endif style="text-align: left">
                @foreach ($cards as [$t, $d, $cta, $href])
                    <div class="card">
                        <h3>{{ $t }}</h3>
                        <p>{{ $d }}</p>
                        <a class="link" href="{{ $href }}">{{ $cta }}</a>
                    </div>
                @endforeach
            </div>
        @endforeach
    </div>
</section>

<section class="band">
    <img class="band-img" src="{{ asset('img/site/hub.webp') }}" alt="" loading="lazy">
    <div class="wrap">
        <div class="band-card">
            @include('site._art', ['name' => 'booking', 'fallback' => 'calendar', 'class' => 'band-art'])
            <div>
                <h2>Book Online, Get Your Tracking Number Instantly</h2>
                <p>Enter the addresses and package details, pick a delivery time, and drop off or get picked up.</p>
            </div>
            <a class="btn btn-accent" href="{{ route('shipping') }}#create">Create a Shipment</a>
        </div>
    </div>
</section>

<section class="sec">
    <div class="wrap stats">
        <div>
            <h2>Based in Atlanta, Shipping Worldwide</h2>
            <div class="stat"><b>4 Regions</b><span>Africa, Europe and the UK, Latin America and the Caribbean</span></div>
            <div class="stat"><b>13 Options</b><span>Delivery speeds from same day to ocean freight</span></div>
            <div class="stat"><b>Same Day</b><span>Delivery across metro Atlanta by our own drivers</span></div>
        </div>
        <div class="stats-img">
            <img src="{{ asset('img/site/local.webp') }}" alt="" loading="lazy">
            <div class="cap"><span>Our own drivers, our own vans, every delivery tracked from pickup to doorstep.</span><a class="btn btn-accent no-chev" href="{{ route('services') }}#local" aria-label="Local delivery" style="min-height: 40px; width: 40px; padding: 0">›</a></div>
        </div>
    </div>
</section>

<section class="sec" style="padding-top: 24px">
    <div class="wrap">
        <h2 class="title title-rule title-center">Why Ship With {{ $brand['brand_name'] }}</h2>
        <div class="feats">
            <div class="feat">@include('site._art', ['name' => 'drivers', 'fallback' => 'truck', 'class' => 'feat-art'])<div><h3>Our Own Drivers</h3><p>Local pickups and deliveries are made by our employees, not contractors.</p></div></div>
            <div class="feat">@include('site._art', ['name' => 'customs', 'fallback' => 'shield', 'class' => 'feat-art'])<div><h3>Customs Paperwork Handled</h3><p>We prepare export and import documents with you for every international shipment.</p></div></div>
            <div class="feat">@include('site._art', ['name' => 'track-steps', 'fallback' => 'search', 'class' => 'feat-art'])<div><h3>Tracking at Every Step</h3><p>Every scan, from pickup to customs to the door, shows on your tracking page.</p></div></div>
            <div class="feat">@include('site._art', ['name' => 'pay', 'fallback' => 'card', 'class' => 'feat-art'])<div><h3>Pay at Drop-Off</h3><p>No payment online to book. You pay when your package reaches us.</p></div></div>
        </div>
        <div style="text-align: center; margin-top: 50px"><a class="btn btn-accent" href="{{ route('shipping') }}#create">Ship Now</a></div>
    </div>
</section>

<section class="sec" id="help" style="padding-top: 24px">
    <div class="wrap">
        <h2 class="title title-rule title-center">Shipping Questions</h2>
        <div class="faq">
            @foreach ($faqs as [$q, $a])
                <details><summary>{{ $q }}</summary><p>{{ $a }}</p></details>
            @endforeach
            @php
                $contact = 'Our headquarters is at '.($brand['brand_address'] ?: 'Atlanta, GA').($brand['brand_hours'] ? ' ('.$brand['brand_hours'].')' : '')
                    .($dropoffs ? '. Drop-off locations: '.implode('; ', $dropoffs) : '')
                    .($brand['brand_phone'] ? ', call '.$brand['brand_phone'] : '').($brand['brand_email'] ? ', or email '.$brand['brand_email'] : '').'.';
            @endphp
            <details><summary>How do I contact you?</summary><p>{{ $contact }}</p></details>
        </div>
    </div>
</section>
@push('scripts')
<script>
document.querySelectorAll('[data-set]').forEach(function (b) {
    b.addEventListener('click', function () {
        document.querySelectorAll('[data-set]').forEach(function (x) { x.setAttribute('aria-pressed', x === b); });
        document.querySelectorAll('[data-cards]').forEach(function (c) { c.hidden = c.dataset.cards !== b.dataset.set; });
    });
});
</script>
@endpush
@endsection
