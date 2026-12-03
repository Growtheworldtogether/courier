@extends('layouts.site')
@section('content')
<section class="hero">
    <img class="hero-img" src="{{ asset('img/site/hero.webp') }}" alt="" fetchpriority="high">
    <div class="wrap">
        <div class="rise">
            <h1>Shipping from Atlanta to your door and around the world</h1>
            <p class="lead">Express parcels, air cargo, ocean freight and same-day local delivery, for people, online sellers and businesses.</p>
            <div class="hero-facts">
                <span>@include('site._icon', ['name' => 'check'])Same-day delivery in Atlanta</span>
                <span>@include('site._icon', ['name' => 'check'])Africa, Europe, the Americas</span>
                <span>@include('site._icon', ['name' => 'check'])Our own drivers</span>
            </div>
        </div>
        <div class="track-card rise rise-2">
            <div class="tabs" role="tablist">
                <a class="on" href="{{ route('track') }}" aria-current="page">@include('site._icon', ['name' => 'search'])Track</a>
                <a href="{{ route('shipping') }}#create">@include('site._icon', ['name' => 'box'])Ship</a>
                <a href="{{ route('shipping') }}">@include('site._icon', ['name' => 'clock'])Delivery times</a>
            </div>
            <form class="track-body" method="get" action="{{ route('track') }}">
                <label for="number">Tracking number</label>
                <div class="track-row">
                    <input class="input mono" id="number" name="number" placeholder="e.g. {{ $brand['tracking_prefix'] }} 4829 1736 5021 8374" autocomplete="off" autocapitalize="characters" spellcheck="false" required maxlength="40">
                    <button class="btn btn-accent" type="submit">Track</button>
                </div>
                <p class="hint">Find it on your receipt or label. You can also scan the QR code on the label.</p>
            </form>
        </div>
    </div>
</section>

<div class="quick">
    <div class="wrap">
        <a href="{{ route('shipping') }}#create">@include('site._icon', ['name' => 'box'])<div>Create a shipment<span>Book online, pay at drop-off</span></div></a>
        <a href="{{ route('shipping') }}">@include('site._icon', ['name' => 'clock'])<div>Delivery times<span>Domestic and international</span></div></a>
        <a href="{{ route('services') }}">@include('site._icon', ['name' => 'building'])<div>For businesses<span>Regular shipping, freight</span></div></a>
        <a href="#visit">@include('site._icon', ['name' => 'pin'])<div>Visit our hub<span>{{ $brand['brand_address'] ?: 'Atlanta, GA' }}</span></div></a>
    </div>
</div>

<section class="section">
    <div class="wrap">
        <div class="section-head">
            <div>
                <div class="eyebrow">What we do</div>
                <h2>One courier for every kind of shipment</h2>
                <p class="lead">From a single envelope across town to a container across the Atlantic.</p>
            </div>
            <a class="link-arrow" href="{{ route('services') }}">All products and services</a>
        </div>
        <div class="cards">
            @foreach ([
                ['express', 'Express parcels', 'Documents and parcels, door to door, inside the US and worldwide in 1 to 3 business days.'],
                ['air', 'Air cargo', 'Heavier and palletised shipments on scheduled flights, with customs paperwork handled.'],
                ['ocean', 'Ocean freight', 'Full containers, shared containers and barrels by sea, for moving home or stocking a business.'],
                ['local', 'Local delivery', 'Same-day and next-day delivery across metro Atlanta by our own drivers.'],
            ] as [$key, $title, $text])
                <a class="card" href="{{ route('services') }}#{{ $key }}">
                    <div class="card-img"><img src="{{ asset('img/site/'.$key.'.webp') }}" alt="" loading="lazy"></div>
                    <div class="card-b">
                        <h3>{{ $title }}</h3>
                        <p>{{ $text }}</p>
                        <span class="link-arrow">Learn more</span>
                    </div>
                </a>
            @endforeach
        </div>
    </div>
</section>

<section class="section section-soft">
    <div class="wrap">
        <div class="section-head">
            <div>
                <div class="eyebrow">Delivery times</div>
                <h2>Choose how fast it gets there</h2>
            </div>
            <a class="link-arrow" href="{{ route('shipping') }}">Compare all options</a>
        </div>
        <div class="speeds">
            @foreach (['domestic' => ['Within the US', 'truck'], 'international' => ['International', 'globe']] as $region => [$title, $icon])
                <div class="speed-box">
                    <h3>@include('site._icon', ['name' => $icon]){{ $title }}</h3>
                    <ul class="speed-list">
                        @foreach ($services->where('region', $region)->take(5) as $svc)
                            <li><strong>{{ $svc->name }}</strong><span class="t">{{ $svc->transit }}</span></li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </div>
    </div>
</section>

<section class="section section-brand">
    <div class="wrap">
        <div class="section-head">
            <div>
                <div class="eyebrow" style="color: var(--accent)">Where we ship</div>
                <h2>From Atlanta to four corners of the world</h2>
                <p class="lead" style="color: rgba(255,255,255,.75)">We send to and receive from these regions every week, and deliver anywhere in the United States.</p>
            </div>
        </div>
        <div class="regions">
            <div class="region"><div class="count">West Africa</div><h3>Nigeria, Ghana and neighbours</h3><p>Nigeria, Ghana, Senegal, Côte d'Ivoire, Liberia, Sierra Leone and more.</p></div>
            <div class="region"><div class="count">Rest of Africa</div><h3>East, central and southern Africa</h3><p>Kenya, South Africa, Ethiopia, Uganda, Cameroon, Zimbabwe and more.</p></div>
            <div class="region"><div class="count">Europe and the UK</div><h3>United Kingdom and the EU</h3><p>London, Manchester, Paris, Berlin, Amsterdam, Madrid and the rest of Europe.</p></div>
            <div class="region"><div class="count">Latin America and the Caribbean</div><h3>Caribbean, Central and South America</h3><p>Jamaica, Haiti, Trinidad, Dominican Republic, Mexico, Brazil and more.</p></div>
        </div>
        <div class="lanes">
            <span class="lane">@include('site._icon', ['name' => 'arrow'])From the US to abroad</span>
            <span class="lane">@include('site._icon', ['name' => 'arrow'])From abroad to the US</span>
            <span class="lane">@include('site._icon', ['name' => 'arrow'])Anywhere within the US</span>
        </div>
    </div>
</section>

<section class="section">
    <div class="wrap">
        <div class="section-head">
            <div>
                <div class="eyebrow">How it works</div>
                <h2>Four steps from your hands to theirs</h2>
            </div>
        </div>
        <div class="steps">
            <div class="step"><div class="step-n">1</div><h3>Book online</h3><p>Enter the addresses and package details and choose a delivery time. You get a tracking number straight away.</p></div>
            <div class="step"><div class="step-n">2</div><h3>Drop off or get picked up</h3><p>Bring it to our Atlanta hub, or one of our drivers collects it from you.</p></div>
            <div class="step"><div class="step-n">3</div><h3>Track every step</h3><p>Follow it from our hub through customs to the destination, on any phone.</p></div>
            <div class="step"><div class="step-n">4</div><h3>Delivered</h3><p>It arrives at the door, and the tracking page shows when and where.</p></div>
        </div>
    </div>
</section>

<section class="section section-soft" id="visit">
    <div class="wrap">
        <div class="visit">
            <div class="visit-img"><img src="{{ asset('img/site/hub.webp') }}" alt="" loading="lazy"></div>
            <div class="visit-b">
                <div class="eyebrow">Visit our hub</div>
                <h2>Drop off in Atlanta</h2>
                <dl>
                    <div><dt>Address</dt><dd>{{ $brand['brand_address'] ?: 'Atlanta, GA' }}</dd></div>
                    @if ($brand['brand_hours'])<div><dt>Opening hours</dt><dd>{{ $brand['brand_hours'] }}</dd></div>@endif
                    @if ($brand['brand_phone'])<div><dt>Phone</dt><dd><a href="tel:{{ preg_replace('/[^0-9+]/', '', $brand['brand_phone']) }}">{{ $brand['brand_phone'] }}</a></dd></div>@endif
                    @if ($brand['brand_email'])<div><dt>Email</dt><dd><a href="mailto:{{ $brand['brand_email'] }}">{{ $brand['brand_email'] }}</a></dd></div>@endif
                </dl>
                <div style="display: flex; gap: 12px; flex-wrap: wrap">
                    <a class="btn btn-brand" href="https://www.google.com/maps/search/?api=1&query={{ urlencode($brand['brand_legal_name'].' '.($brand['brand_address'] ?: 'Atlanta, GA')) }}" target="_blank" rel="noopener">Get directions</a>
                    <a class="btn btn-line" href="{{ route('shipping') }}#create">Book before you come</a>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
