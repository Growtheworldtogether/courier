<?php

namespace App\Http\Controllers;

use App\Models\Charge;
use App\Models\PaymentMethod;
use App\Models\Service;
use App\Models\Shipment;
use App\Support\Countries;
use App\Support\Mover;
use App\Support\RoutePlanner;
use App\Support\TrackingNumber;
use App\Support\Pricing;
use App\Support\ZipZones;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SiteController extends Controller
{
    public function home()
    {
        return view('site.home', ['services' => Service::active()->get()]);
    }

    public function services()
    {
        return view('site.services', ['services' => Service::active()->get()]);
    }

    public function support()
    {
        return view('site.support');
    }

    public function legal(string $page)
    {
        abort_unless(isset(\App\Support\LegalText::PAGES[$page]), 404);

        return view('site.legal', ['page' => $page, 'doc' => \App\Support\LegalText::get($page, \App\Models\Setting::allValues())]);
    }

    public function track(Request $request)
    {
        $input = (string) $request->query('number', '');
        if (trim($input) === '') {
            return view('site.track');
        }

        // One number goes straight to its page; several (one per line) show a list.
        if ($single = TrackingNumber::normalise($input)) {
            return redirect()->route('track.show', $single);
        }

        $lines = array_values(array_unique(array_filter(array_map('trim', preg_split('/[\r\n,;]+/', $input)))));
        if (count($lines) > 25) {
            return view('site.track', ['input' => $input, 'problem' => 'You can track up to 25 numbers at a time.']);
        }
        if (count($lines) < 2) {
            return view('site.track', ['input' => $input, 'problem' => 'That doesn\'t look like a tracking number. It starts with a short code, then 16 numbers or letters.']);
        }

        $rows = [];
        foreach ($lines as $line) {
            $number = TrackingNumber::normalise($line);
            $shipment = $number ? Shipment::query()->where('tracking_number', $number)->first() : null;
            if (! $shipment || $shipment->status === 'cancelled') {
                $rows[] = ['label' => $line, 'found' => false];

                continue;
            }
            Mover::catchUp($shipment);
            $shipment->load('events');
            $latest = $shipment->events->first();
            $rows[] = [
                'label' => $shipment->tracking_number, 'found' => true, 'status' => static::headline($shipment),
                'update' => $latest ? $latest->description : null,
                'when' => $shipment->localTime($latest?->occurred_at),
            ];
        }

        return view('site.track-list', ['rows' => $rows]);
    }

    public static function headline(Shipment $s): string
    {
        return match (true) {
            $s->isRequest() => 'Request Received',
            $s->isHeld() => 'On Hold',
            default => [
                'booked' => 'Label Created', 'picked_up' => 'Picked Up', 'in_transit' => 'On the Way',
                'customs' => 'In Customs', 'out_for_delivery' => 'Out for Delivery', 'delivered' => 'Delivered',
                'exception' => 'Delivery Exception',
            ][$s->status] ?? $s->statusName(),
        };
    }

    public function trackShow(string $number)
    {
        $normal = TrackingNumber::normalise($number);
        if ($normal && $normal !== $number) {
            return redirect()->route('track.show', $normal);
        }

        $shipment = $normal ? Shipment::query()->where('tracking_number', $normal)->first() : null;
        if (! $shipment || $shipment->status === 'cancelled') {
            return response()->view('site.track', [
                'input' => $number,
                'problem' => 'We couldn\'t find a shipment with that number. Check it against your receipt or label and try again.',
            ], 404);
        }

        Mover::catchUp($shipment);
        $shipment->load(['serviceRow', 'events', 'stops', 'charges']);

        $unpaid = ($shipment->isHeld() || $shipment->isRequest()) ? $shipment->charges->where('status', 'unpaid') : collect();

        return view('site.track-show', [
            's' => $shipment,
            'unpaid' => $unpaid,
            'methods' => $unpaid->isNotEmpty() ? PaymentMethod::query()->where('enabled', true)->orderBy('sort')->get() : collect(),
            'step' => static::progressStep($shipment),
            'eta' => $shipment->delivered_at ? null : $shipment->localTime($shipment->isShipping() ? $shipment->stops->last()?->planned_at : $shipment->estimated_delivery),
        ]);
    }

    public function shipping()
    {
        return view('site.shipping', [
            'services' => Service::active()->get(),
            'countries' => Countries::all(),
            'methods' => PaymentMethod::query()->where('enabled', true)->orderBy('sort')->get(),
        ]);
    }

    /** Prices every active service for a route and weight; the shipping form calls this as the customer fills it in. */
    public function quote(Request $request)
    {
        $q = $request->validate([
            'from' => ['required', 'string', 'size:2'], 'to' => ['required', 'string', 'size:2'],
            'from_zip' => ['nullable', 'string', 'max:12'], 'to_zip' => ['nullable', 'string', 'max:12'],
            'weight' => ['required', 'numeric', 'min:0.1', 'max:50000'], 'pieces' => ['nullable', 'integer', 'min:1', 'max:99'],
            'l' => ['nullable', 'numeric', 'min:0', 'max:1000'], 'w' => ['nullable', 'numeric', 'min:0', 'max:1000'], 'h' => ['nullable', 'numeric', 'min:0', 'max:1000'],
        ]);

        $out = [];
        foreach (Service::active()->get() as $svc) {
            $out[$svc->code] = Pricing::quote($svc, $q['from'], $q['to'], $q['from_zip'] ?? null, $q['to_zip'] ?? null, (float) $q['weight'], (int) ($q['pieces'] ?? 1),
                isset($q['l']) ? (float) $q['l'] : null, isset($q['w']) ? (float) $q['w'] : null, isset($q['h']) ? (float) $q['h'] : null);
        }

        return response()->json($out);
    }

    public function storeShipment(Request $request)
    {
        // Bots fill hidden fields and submit instantly.
        if ($request->filled('website') || (int) $request->input('t', 0) > time() - 3) {
            throw ValidationException::withMessages(['sender_name' => 'Please try again.']);
        }

        $text = fn (int $max, bool $required = false) => [$required ? 'required' : 'nullable', 'string', 'max:'.$max];
        $country = ['required', 'string', 'size:2', Rule::in(array_keys(Countries::all()))];

        $data = $request->validate([
            'service' => ['required', Rule::exists('services', 'code')->where('active', true)],
            'sender_name' => $text(120, true), 'sender_company' => $text(120), 'sender_phone' => $text(40, true),
            'sender_email' => ['nullable', 'email', 'max:120'],
            'sender_address' => $text(200, true), 'sender_city' => $text(80, true), 'sender_state' => $text(40),
            'sender_postcode' => ['required_if:sender_country,US', 'nullable', 'string', 'max:20'], 'sender_country' => $country,
            'receiver_name' => $text(120, true), 'receiver_company' => $text(120), 'receiver_phone' => $text(40, true),
            'receiver_address' => $text(200, true), 'receiver_city' => $text(80, true), 'receiver_state' => $text(40),
            'receiver_postcode' => ['required_if:receiver_country,US', 'nullable', 'string', 'max:20'], 'receiver_country' => $country,
            'pieces' => ['required', 'integer', 'min:1', 'max:99'],
            'weight_lb' => ['required', 'numeric', 'min:0.1', 'max:50000'],
            'length_in' => ['nullable', 'numeric', 'min:0', 'max:1000'],
            'width_in' => ['nullable', 'numeric', 'min:0', 'max:1000'],
            'height_in' => ['nullable', 'numeric', 'min:0', 'max:1000'],
            'contents' => $text(200, true),
            'declared_value' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'handover' => ['required', Rule::in(['dropoff', 'pickup'])],
            'notes' => $text(500),
        ], [], ['sender_phone' => 'sender phone', 'receiver_phone' => 'receiver phone']);

        foreach (['sender', 'receiver'] as $side) {
            if ($data[$side.'_country'] === 'US' && ! ZipZones::normalise($data[$side.'_postcode'] ?? null)) {
                throw ValidationException::withMessages([$side.'_postcode' => 'Enter a 5-digit ZIP code.']);
            }
        }

        $service = Service::query()->where('code', $data['service'])->first();
        $international = $data['sender_country'] !== $data['receiver_country'];
        if ($international !== ($service->region === 'international')) {
            throw ValidationException::withMessages(['service' => $international
                ? 'Choose an international service for a shipment between countries.'
                : 'Choose a domestic service for a shipment within the US.']);
        }
        if ($data['sender_country'] !== 'US' && $data['receiver_country'] !== 'US') {
            throw ValidationException::withMessages(['receiver_country' => 'Shipments must start or end in the United States.']);
        }
        if ($service->min_weight_lb && $data['weight_lb'] < $service->min_weight_lb) {
            throw ValidationException::withMessages(['weight_lb' => "{$service->name} is for shipments of {$service->min_weight_lb} lbs or more."]);
        }

        $quote = Pricing::quote($service, $data['sender_country'], $data['receiver_country'], $data['sender_postcode'] ?? null, $data['receiver_postcode'] ?? null, (float) $data['weight_lb'], (int) $data['pieces'],
            isset($data['length_in']) ? (float) $data['length_in'] : null, isset($data['width_in']) ? (float) $data['width_in'] : null, isset($data['height_in']) ? (float) $data['height_in'] : null);
        if ($quote['state'] === 'unavailable') {
            throw ValidationException::withMessages(['service' => "{$service->name} is not available for this shipment. Please choose another delivery option."]);
        }
        $price = $quote['price'];
        if ($price !== null && ! $request->boolean('accept')) {
            throw ValidationException::withMessages(['accept' => 'Please confirm you understand how payment works.']);
        }

        $notes = trim(implode("\n", array_filter([
            $data['handover'] === 'pickup' ? 'Customer wants a pickup.' : 'Customer will drop off at one of our locations.',
            ! empty($data['sender_email']) ? 'Sender email: '.$data['sender_email'] : null,
            $data['notes'] ?? null,
        ])));
        unset($data['handover'], $data['notes'], $data['sender_email']);

        $shipment = Shipment::create([
            ...$data,
            'status' => 'requested',
            'auto_advance' => true,
            'ship_date' => now()->toDateString(),
            'customer_notes' => $notes,
            'source' => 'website',
        ]);

        if ($price !== null) {
            $shipment->charges()->create([
                'type' => 'shipping',
                'description' => Charge::TYPES['shipping'].': '.$service->name,
                'amount' => $price,
            ]);
        }

        $shipment->events()->create([
            'occurred_at' => now(),
            'location' => $shipment->senderPlace(),
            'status' => 'requested',
            'description' => 'Shipment request received; waiting for '.($request->input('handover') === 'pickup' ? 'pickup to be arranged' : 'drop-off at one of our locations'),
            'source' => 'website',
        ]);

        return redirect()->route('track.show', $shipment->tracking_number)->with('created', true);
    }

    /** 0 label created · 1 picked up · 2 at our hub · 3 on the way · 4 out for delivery · 5 delivered */
    public static function progressStep(Shipment $s): int
    {
        $last = $s->events->firstWhere(fn ($e) => $e->status !== 'on_hold');
        $status = $s->status === 'on_hold' ? ($last->status ?? 'in_transit') : $s->status;

        return match ($status) {
            'requested', 'booked' => 0,
            'picked_up' => 1,
            'in_transit' => str_starts_with((string) $last?->description, 'Arrived at sort facility') ? 2 : 3,
            'customs', 'exception' => 3,
            'out_for_delivery' => 4,
            'delivered' => 5,
            default => 3,
        };
    }
}
