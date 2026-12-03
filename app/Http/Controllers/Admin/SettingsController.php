<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PaymentMethod;
use App\Models\Rate;
use App\Support\RateImporter;
use App\Models\Service;
use App\Models\Setting;
use App\Support\TrackingNumber;
use App\Support\Zones;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Storage;

class SettingsController extends Controller
{
    public function branding()
    {
        return view('admin.settings.branding', ['b' => Setting::allValues()]);
    }

    public function saveBranding(Request $request)
    {
        $data = $request->validate([
            'brand_name' => ['required', 'string', 'max:40'],
            'brand_legal_name' => ['required', 'string', 'max:120'],
            'brand_tagline' => ['nullable', 'string', 'max:160'],
            'brand_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'brand_accent' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'brand_address' => ['nullable', 'string', 'max:200'],
            'brand_phone' => ['nullable', 'string', 'max:40'],
            'brand_email' => ['nullable', 'email', 'max:120'],
            'brand_hours' => ['nullable', 'string', 'max:160'],
            'brand_dropoffs' => ['nullable', 'string', 'max:1500', function ($attr, $value, $fail) {
                foreach (preg_split('/\R/', (string) $value) as $line) {
                    if (trim($line) !== '' && ! preg_match('/(,\s*GA\b|\bGeorgia\b)/i', $line)) {
                        $fail('Drop-off locations must be in Georgia. Add ", GA" to: '.trim($line));
                        return;
                    }
                }
            }],
            'brand_alert' => ['nullable', 'string', 'max:300'],
            'social_facebook' => ['nullable', 'url', 'max:200'],
            'social_instagram' => ['nullable', 'url', 'max:200'],
            'social_x' => ['nullable', 'url', 'max:200'],
            'social_linkedin' => ['nullable', 'url', 'max:200'],
            'social_youtube' => ['nullable', 'url', 'max:200'],
            'tracking_prefix' => ['required', 'regex:/^[A-Za-z]{2}$/'],
            'logo' => ['nullable', 'file', 'mimes:png,jpg,jpeg', 'max:1024', 'dimensions:max_width=3000,max_height=3000'],
            'remove_logo' => ['nullable', 'boolean'],
        ], ['tracking_prefix.regex' => 'The prefix must be exactly two letters.']);

        $data['tracking_prefix'] = TrackingNumber::cleanPrefix($data['tracking_prefix']);
        $old = Setting::get('brand_logo');

        if ($request->hasFile('logo')) {
            $data['brand_logo'] = $request->file('logo')->store('brand', 'public');
            if ($old) {
                Storage::disk('public')->delete($old);
            }
        } elseif ($request->boolean('remove_logo') && $old) {
            Storage::disk('public')->delete($old);
            $data['brand_logo'] = null;
        }

        unset($data['logo'], $data['remove_logo']);
        Setting::put($data);

        return back()->with('ok', 'Branding saved. New tracking numbers will start with '.$data['tracking_prefix'].'.');
    }

    public function rates()
    {
        return view('admin.settings.rates', [
            'services' => Service::query()->orderBy('sort')->get(),
            'rates' => Rate::query()->get()->keyBy(fn ($r) => $r->service_code.'|'.$r->zone),
            'counts' => [
                'rates' => \DB::table('rate_rows')->count(),
                'zones' => \DB::table('country_zones')->distinct()->count('country'),
                'zip3' => \DB::table('zip3')->count(),
            ],
        ]);
    }

    public function saveRates(Request $request)
    {
        $request->validate([
            'rates' => ['array'],
            'rates.*.*.base' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'rates.*.*.per_lb' => ['nullable', 'numeric', 'min:0', 'max:100000'],
        ]);

        $services = Service::query()->get()->keyBy('code');
        foreach ((array) $request->input('rates', []) as $code => $zones) {
            $service = $services->get($code);
            if (! $service) {
                continue;
            }
            $allowed = $service->region === 'domestic' ? ['domestic'] : array_keys(Zones::international());
            foreach ($zones as $zone => $cell) {
                if (! in_array($zone, $allowed, true)) {
                    continue;
                }
                $base = $cell['base'] ?? null;
                if ($base === null || $base === '') {
                    Rate::query()->where('service_code', $code)->where('zone', $zone)->delete();

                    continue;
                }
                Rate::query()->updateOrCreate(
                    ['service_code' => $code, 'zone' => $zone],
                    ['base' => $base, 'per_lb' => ($cell['per_lb'] ?? '') === '' ? 0 : $cell['per_lb']],
                );
            }
        }

        return back()->with('ok', 'Rates saved.');
    }

    public function saveRateSources(Request $request)
    {
        $request->validate([
            'src' => ['array'],
            'src.*.table' => ['nullable', Rule::in(array_keys(RateImporter::TABLES))],
            'src.*.group' => ['nullable', Rule::in(RateImporter::GROUPS)],
            'src.*.surcharge' => ['nullable', 'numeric', 'min:0', 'max:100000'],
        ]);

        foreach (Service::query()->get() as $service) {
            $row = $request->input('src.'.$service->code);
            if (! is_array($row)) {
                continue;
            }
            $table = $row['table'] ?? null;
            $isUps = $table !== null && $table !== '';
            $service->update([
                'rate_table' => $isUps ? $table : null,
                'rate_group' => $isUps && $service->region === 'international' ? ($row['group'] ?? null) : null,
                'rate_surcharge' => $isUps ? ($row['surcharge'] ?? 0) ?: 0 : 0,
            ]);
        }

        return back()->with('ok', 'Pricing sources saved.');
    }

    public function importRates(Request $request)
    {
        $request->validate([
            'kind' => ['required', Rule::in(['rates', 'zones', 'zip3'])],
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:8192'],
        ]);

        try {
            $n = RateImporter::{$request->input('kind')}($request->file('file')->getRealPath());
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['file' => $e->getMessage()]);
        }

        return back()->with('ok', number_format($n).' rows loaded.');
    }

    public function services()
    {
        return view('admin.settings.services', ['services' => Service::query()->orderBy('sort')->get()]);
    }

    public function saveService(Request $request, Service $service)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'label_name' => ['required', 'string', 'max:28'],
            'label_mark' => ['nullable', 'string', 'max:3'],
            'transit' => ['required', 'string', 'max:60'],
            'delivery_note' => ['nullable', 'string', 'max:200'],
            'transit_days_min' => ['required', 'integer', 'min:0', 'max:60'],
            'transit_days_max' => ['required', 'integer', 'min:0', 'max:60', 'gte:transit_days_min'],
            'min_weight_lb' => ['nullable', 'numeric', 'min:0', 'max:100000'],
        ]);
        $data['label_name'] = mb_strtoupper($data['label_name']);
        $data['active'] = $request->boolean('active');
        $service->update($data);

        return back()->with('ok', "{$service->name} saved.");
    }

    public function payments()
    {
        $methods = PaymentMethod::query()->orderBy('sort')->get();

        return view('admin.settings.payments', [
            'methods' => $methods,
            'types' => PaymentMethod::TYPES,
            'legalName' => Setting::get('brand_legal_name'),
        ]);
    }

    public function savePayment(Request $request)
    {
        $type = $request->validate(['type' => ['required', 'in:'.implode(',', array_keys(PaymentMethod::TYPES))]])['type'];

        $rules = [
            'bank_name' => ['required', 'string', 'max:80'],
            'routing_number' => ['required', 'digits:9'],
            'account_number' => ['required', 'regex:/^[0-9]{4,17}$/'],
            'swift' => ['nullable', 'regex:/^[A-Za-z]{6}[A-Za-z0-9]{2}([A-Za-z0-9]{3})?$/'],
        ];
        $config = $request->validate($rules, [
            'account_number.regex' => 'The account number must be 4 to 17 digits.',
            'swift.regex' => 'That is not a valid SWIFT code (8 or 11 characters).',
        ]);
        $config['swift'] = isset($config['swift']) ? strtoupper($config['swift']) : null;

        $method = PaymentMethod::query()->firstOrNew(['type' => $type]);
        $method->config = $config;
        $method->enabled = $request->boolean('enabled');
        $method->save();

        return back()->with('ok', PaymentMethod::TYPES[$type]['name'].' saved.');
    }
}
