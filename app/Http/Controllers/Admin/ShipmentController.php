<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Models\Shipment;
use App\Support\Countries;
use App\Support\LabelPdf;
use App\Support\Mover;
use App\Support\ReceiptPdf;
use App\Support\RoutePlanner;
use App\Support\TrackingNumber;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ShipmentController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $status = $request->query('status');

        $shipments = Shipment::query()
            ->with('serviceRow')
            ->when($q !== '', function ($query) use ($q) {
                $number = TrackingNumber::normalise($q);
                $query->where(function ($w) use ($q, $number) {
                    $w->where('tracking_number', $number ?? strtoupper(preg_replace('/\s+/', '', $q)))
                        ->orWhere('tracking_number', 'like', '%'.strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $q)).'%')
                        ->orWhere('receiver_name', 'like', '%'.$q.'%')
                        ->orWhere('sender_name', 'like', '%'.$q.'%')
                        ->orWhere('reference', 'like', '%'.$q.'%');
                });
            })
            ->when($status && isset(Shipment::STATUSES[$status]), fn ($w) => $w->where('status', $status))
            ->latest()
            ->paginate(25)
            ->withQueryString();

        $shipments->getCollection()->each(fn (Shipment $s) => Mover::catchUp($s));

        $requests = Shipment::query()->where('status', 'requested')->count();

        return view('admin.shipments.index', compact('shipments', 'q', 'status', 'requests'));
    }

    public function create()
    {
        return view('admin.shipments.form', [
            'shipment' => new Shipment([
                'ship_date' => now(), 'sender_country' => 'US', 'receiver_country' => 'US',
                'pieces' => 1, 'billing' => 'P/P', 'auto_advance' => true,
            ]),
            'services' => Service::active()->get(),
            'countries' => Countries::all(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        $shipment = DB::transaction(function () use ($data) {
            $shipment = Shipment::create($data);
            $shipment->load('serviceRow');

            $start = $shipment->ship_date->isToday() ? now() : $shipment->ship_date->copy()->setTime(9, 0);
            foreach (RoutePlanner::draft($shipment, $start) as $i => $stop) {
                $shipment->stops()->create([...$stop, 'position' => $i]);
            }

            return $shipment;
        });

        Mover::labelCreated($shipment);

        return redirect()->route('admin.shipments.show', $shipment)
            ->with('ok', 'Shipment created: '.$shipment->prettyNumber().'. Tracking shows Label Created. Press Start shipping when the package is with you.');
    }

    public function show(Shipment $shipment)
    {
        Mover::catchUp($shipment);
        $shipment->load(['serviceRow', 'stops', 'events', 'charges.paymentMethod']);

        return view('admin.shipments.show', [
            's' => $shipment,
            'statuses' => Shipment::STATUSES,
            'chargeTypes' => \App\Models\Charge::TYPES,
            'holdReasons' => static::HOLD_REASONS,
        ]);
    }

    public function edit(Shipment $shipment)
    {
        return view('admin.shipments.form', [
            'shipment' => $shipment,
            'services' => Service::query()->orderBy('sort')->get(),
            'countries' => Countries::all(),
        ]);
    }

    public function update(Request $request, Shipment $shipment)
    {
        $shipment->update($this->validated($request, $shipment));

        return redirect()->route('admin.shipments.show', $shipment)->with('ok', 'Shipment details saved.');
    }

    public function destroy(Shipment $shipment)
    {
        $number = $shipment->prettyNumber();
        $shipment->delete();

        return redirect()->route('admin.shipments.index')->with('ok', "Shipment {$number} deleted.");
    }

    public function label(Shipment $shipment)
    {
        return LabelPdf::make($shipment->load('serviceRow'))->stream('label-'.$shipment->tracking_number.'.pdf');
    }

    public function receipt(Shipment $shipment)
    {
        return ReceiptPdf::make($shipment->load(['serviceRow', 'charges']))->stream('receipt-'.$shipment->tracking_number.'.pdf');
    }

    public const HOLD_REASONS = [
        'Held at customs',
        'Awaiting payment of charges',
        'Address incomplete or incorrect',
        'Recipient not available',
        'Weather delay',
        'Awaiting documents',
        'Security inspection',
        'Operational delay',
    ];

    private function validated(Request $request, ?Shipment $shipment = null): array
    {
        $country = ['required', 'string', 'size:2', Rule::in(array_keys(Countries::all()))];
        $text = fn (int $max, bool $required = false) => [$required ? 'required' : 'nullable', 'string', 'max:'.$max];

        $data = $request->validate([
            'service' => ['required', Rule::exists('services', 'code')->where('active', true)],
            'sender_name' => $text(120, true),
            'sender_company' => $text(120),
            'sender_phone' => $text(40),
            'sender_address' => $text(200, true),
            'sender_city' => $text(80, true),
            'sender_state' => $text(40),
            'sender_postcode' => $text(20),
            'sender_country' => $country,
            'receiver_name' => $text(120, true),
            'receiver_company' => $text(120),
            'receiver_phone' => $text(40),
            'receiver_address' => $text(200, true),
            'receiver_city' => $text(80, true),
            'receiver_state' => $text(40),
            'receiver_postcode' => $text(20),
            'receiver_country' => $country,
            'pieces' => ['required', 'integer', 'min:1', 'max:999'],
            'weight_lb' => ['required', 'numeric', 'min:0.01', 'max:100000'],
            'length_in' => ['nullable', 'numeric', 'min:0', 'max:10000'],
            'width_in' => ['nullable', 'numeric', 'min:0', 'max:10000'],
            'height_in' => ['nullable', 'numeric', 'min:0', 'max:10000'],
            'contents' => $text(200),
            'declared_value' => ['nullable', 'numeric', 'min:0', 'max:100000000'],
            'reference' => $text(60),
            'billing' => ['required', Rule::in(['P/P', 'F/C', 'T/P'])],
            'shipping_charge' => ['nullable', 'numeric', 'min:0', 'max:10000000'],
            'ship_date' => ['required', 'date'],
            'estimated_delivery' => ['nullable', 'date', 'after_or_equal:ship_date'],
        ]);

        $service = Service::query()->where('code', $data['service'])->first();
        if ($service->min_weight_lb && $data['weight_lb'] < $service->min_weight_lb) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'weight_lb' => "{$service->name} needs at least {$service->min_weight_lb} lbs.",
            ]);
        }
        $international = $data['sender_country'] !== $data['receiver_country'];
        if ($international !== ($service->region === 'international')) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'service' => $international ? 'Choose an international service for a shipment between countries.' : 'Choose a domestic service for a shipment within one country.',
            ]);
        }
        if ($data['sender_country'] !== 'US' && $data['receiver_country'] !== 'US') {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'receiver_country' => 'Shipments must start or end in the United States.',
            ]);
        }

        $data['shipping_charge'] ??= 0;
        $data['auto_advance'] = $request->boolean('auto_advance');

        return $data;
    }
}
