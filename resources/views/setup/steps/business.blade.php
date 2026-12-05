@php $b = $d['business'] ?? []; $v = fn ($k, $def = '') => old($k, $b[$k] ?? $def); @endphp
<h1>Your business</h1>
<p class="lead">These appear on the website, labels and receipts. You can change every one later in Admin, then Branding. The logo is uploaded there too.</p>
<div class="grid">
    <label>Business name<input name="name" value="{{ $v('name', $defaults['brand_name']) }}" required maxlength="40" autofocus>@error('name')<span class="err">{{ $message }}</span>@enderror</label>
    <label>Legal name<input name="legal_name" value="{{ $v('legal_name', $defaults['brand_legal_name']) }}" required maxlength="120">@error('legal_name')<span class="err">{{ $message }}</span>@enderror</label>
    <label class="wide">Tagline<input name="tagline" value="{{ $v('tagline', $defaults['brand_tagline']) }}" maxlength="160">@error('tagline')<span class="err">{{ $message }}</span>@enderror</label>
    <label class="wide">Web address of the site<input name="url" value="{{ old('url', $d['url'] ?? $suggestedUrl) }}" required placeholder="https://www.example.com"><small>Used in emails and links. Use the address customers will type.</small>@error('url')<span class="err">{{ $message }}</span>@enderror</label>
    <label>Email<input type="email" name="email" value="{{ $v('email') }}" required>@error('email')<span class="err">{{ $message }}</span>@enderror</label>
    <label>Phone (optional)<input name="phone" value="{{ $v('phone') }}" placeholder="404-555-0100">@error('phone')<span class="err">{{ $message }}</span>@enderror</label>
    <label class="wide">Address (optional)<input name="address" value="{{ $v('address', $defaults['brand_address']) }}" maxlength="200">@error('address')<span class="err">{{ $message }}</span>@enderror</label>
    <label class="wide">Hours (optional)<input name="hours" value="{{ $v('hours', $defaults['brand_hours']) }}" maxlength="160">@error('hours')<span class="err">{{ $message }}</span>@enderror</label>
    <label>Main colour<input type="color" name="brand_color" value="{{ $v('brand_color', $defaults['brand_color']) }}" required>@error('brand_color')<span class="err">{{ $message }}</span>@enderror</label>
    <label>Accent colour<input type="color" name="brand_accent" value="{{ $v('brand_accent', $defaults['brand_accent']) }}" required>@error('brand_accent')<span class="err">{{ $message }}</span>@enderror</label>
    <label>Tracking number prefix<input name="tracking_prefix" value="{{ $v('tracking_prefix', $defaults['tracking_prefix']) }}" required maxlength="5" style="width:100px;text-transform:uppercase"><small>2 to 5 letters or numbers that start every tracking number, such as GW, 1Z or GW7.</small>@error('tracking_prefix')<span class="err">{{ $message }}</span>@enderror</label>
</div>
<div class="actions"><button class="btn">Continue</button><a class="btn ghost" href="{{ route('setup', 'check') }}">Back</a></div>
