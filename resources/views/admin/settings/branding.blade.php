@extends('layouts.admin')
@section('title', 'Branding')
@section('content')
<div class="top">
    <div>
        <h1>Branding</h1>
        <p class="muted">Used on the website, the admin, labels and receipts.</p>
    </div>
</div>
<form method="post" enctype="multipart/form-data" class="grid-2">
    @csrf
    <div class="stack">
        <div class="card"><div class="card-b">
            <fieldset>
                <legend>Company</legend>
                <div class="cols cols-2">
                    <div class="field">
                        <label for="brand_name">Brand name</label>
                        <input class="input" id="brand_name" name="brand_name" maxlength="40" value="{{ old('brand_name', $b['brand_name']) }}" required>
                        <div class="hint">Printed on labels, e.g. "{{ mb_strtoupper($b['brand_name']) }} EXPRESS".</div>
                        @error('brand_name')<div class="err">{{ $message }}</div>@enderror
                    </div>
                    <div class="field">
                        <label for="brand_legal_name">Legal company name</label>
                        <input class="input" id="brand_legal_name" name="brand_legal_name" maxlength="120" value="{{ old('brand_legal_name', $b['brand_legal_name']) }}" required>
                        <div class="hint">Shown with bank details, so customers know who they pay.</div>
                    </div>
                </div>
                <div class="field">
                    <label for="brand_tagline">Tagline</label>
                    <input class="input" id="brand_tagline" name="brand_tagline" maxlength="160" value="{{ old('brand_tagline', $b['brand_tagline']) }}">
                </div>
                <div class="field">
                    <label for="brand_address">Address</label>
                    <input class="input" id="brand_address" name="brand_address" maxlength="200" value="{{ old('brand_address', $b['brand_address']) }}">
                </div>
                <div class="field">
                    <label for="brand_hours">Opening hours</label>
                    <input class="input" id="brand_hours" name="brand_hours" maxlength="160" value="{{ old('brand_hours', $b['brand_hours']) }}">
                    <div class="hint">Shown on the website, e.g. "Mon-Fri 8:00 am - 6:00 pm · Sat 9:00 am - 1:00 pm".</div>
                <div class="field">
                    <label for="brand_alert">Service alert</label>
                    <input class="input" id="brand_alert" name="brand_alert" maxlength="300" value="{{ old('brand_alert', $b['brand_alert']) }}" placeholder="e.g. Winter weather may delay deliveries in the Northeast.">
                    <div class="hint">Shown under "Service Alerts" in the top bar, with a red 1 on the icon. Leave empty when there is nothing to report.</div>
                </div>
                <div class="field">
                    <label for="brand_dropoffs">Drop-off locations</label>
                    <textarea class="input" id="brand_dropoffs" name="brand_dropoffs" rows="6" maxlength="3000" placeholder="One per line, e.g. 1234 Main St, Dallas, TX 75201">{{ old('brand_dropoffs', $b['brand_dropoffs']) }}</textarea>
                    <p class="hint">Add as many as you have, in any state. Customers can search them by ZIP code, city or state in the top bar, and they are shown on the Support page. Your headquarters address above is separate.</p>
                </div>
                </div>
                <div class="field">
                    <label>Social links <span class="muted">(optional)</span></label>
                    <div class="hint" style="margin-bottom:8px">Shown as icons in the website footer. Leave blank to hide an icon.</div>
                    <div class="cols cols-2">
                        <div class="field"><label for="social_facebook" style="font-weight:500">Facebook</label><input class="input input-sm" id="social_facebook" name="social_facebook" value="{{ old('social_facebook', $b['social_facebook']) }}" placeholder="https://facebook.com/...">@error('social_facebook')<div class="err">{{ $message }}</div>@enderror</div>
                        <div class="field"><label for="social_instagram" style="font-weight:500">Instagram</label><input class="input input-sm" id="social_instagram" name="social_instagram" value="{{ old('social_instagram', $b['social_instagram']) }}" placeholder="https://instagram.com/...">@error('social_instagram')<div class="err">{{ $message }}</div>@enderror</div>
                        <div class="field"><label for="social_x" style="font-weight:500">X (Twitter)</label><input class="input input-sm" id="social_x" name="social_x" value="{{ old('social_x', $b['social_x']) }}" placeholder="https://x.com/...">@error('social_x')<div class="err">{{ $message }}</div>@enderror</div>
                        <div class="field"><label for="social_linkedin" style="font-weight:500">LinkedIn</label><input class="input input-sm" id="social_linkedin" name="social_linkedin" value="{{ old('social_linkedin', $b['social_linkedin']) }}" placeholder="https://linkedin.com/...">@error('social_linkedin')<div class="err">{{ $message }}</div>@enderror</div>
                        <div class="field"><label for="social_youtube" style="font-weight:500">YouTube</label><input class="input input-sm" id="social_youtube" name="social_youtube" value="{{ old('social_youtube', $b['social_youtube']) }}" placeholder="https://youtube.com/...">@error('social_youtube')<div class="err">{{ $message }}</div>@enderror</div>
                    </div>
                </div>
                <div class="cols cols-2">
                    <div class="field"><label for="brand_phone">Phone</label><input class="input" id="brand_phone" name="brand_phone" maxlength="40" value="{{ old('brand_phone', $b['brand_phone']) }}"></div>
                    <div class="field">
                        <label for="brand_email">Email</label><input class="input" id="brand_email" type="email" name="brand_email" maxlength="120" value="{{ old('brand_email', $b['brand_email']) }}">
                        @error('brand_email')<div class="err">{{ $message }}</div>@enderror
                    </div>
                </div>
            </fieldset>
        </div></div>
    </div>
    <div class="stack">
        <div class="card"><div class="card-b">
            <fieldset>
                <legend>Logo and colours</legend>
                <div class="field">
                    <label for="logo">Logo</label>
                    @if ($b['brand_logo'])
                        <div style="background: var(--soft); border-radius: 6px; padding: 12px; margin-bottom: 8px"><img src="{{ route('brand.logo') }}?v={{ md5($b['brand_logo']) }}" alt="Current logo" style="max-height: 48px; max-width: 220px; display: block"></div>
                        <label class="check" style="margin-bottom: 8px"><input type="checkbox" name="remove_logo" value="1"> Remove logo</label>
                    @endif
                    <input class="input" id="logo" type="file" name="logo" accept="image/png,image/jpeg" style="padding-top: 7px">
                    <div class="hint">PNG or JPG, up to 1 MB. A wide logo on a white or transparent background works best.</div>
                    @error('logo')<div class="err">{{ $message }}</div>@enderror
                </div>
                <div class="cols cols-2">
                    <div class="field">
                        <label for="brand_color">Main colour</label>
                        <div class="swatch"><input type="color" id="brand_color" name="brand_color" value="{{ old('brand_color', $b['brand_color']) }}"><span class="mono small">{{ $b['brand_color'] }}</span></div>
                    </div>
                    <div class="field">
                        <label for="brand_accent">Accent colour</label>
                        <div class="swatch"><input type="color" id="brand_accent" name="brand_accent" value="{{ old('brand_accent', $b['brand_accent']) }}"><span class="mono small">{{ $b['brand_accent'] }}</span></div>
                    </div>
                </div>
            </fieldset>
        </div></div>
        <div class="card"><div class="card-b">
            <fieldset>
                <legend>Tracking numbers</legend>
                <div class="field" style="margin-bottom: 6px">
                    <label for="tracking_prefix">Prefix</label>
                    <input class="input mono" id="tracking_prefix" name="tracking_prefix" maxlength="5" value="{{ old('tracking_prefix', $b['tracking_prefix']) }}" required style="width: 90px; text-transform: uppercase; font-size: 16px">
                    @error('tracking_prefix')<div class="err">{{ $message }}</div>@enderror
                </div>
                <div class="hint">2 to 5 letters or numbers (for example GW, 1Z or GW7), followed by 16 characters, e.g. <span class="mono">{{ $b['tracking_prefix'] }}K4829173M5021837</span>. Changing it only affects new shipments.</div>
            </fieldset>
        </div></div>
        <button class="btn btn-primary" type="submit" style="height: 42px">Save branding</button>
    </div>
</form>
@endsection
