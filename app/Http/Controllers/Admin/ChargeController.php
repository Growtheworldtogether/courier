<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Charge;
use App\Models\PaymentMethod;
use App\Models\Shipment;
use App\Support\Mover;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ChargeController extends Controller
{
    public function store(Request $request, Shipment $shipment)
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(Charge::TYPES))],
            'description' => ['nullable', 'string', 'max:200'],
            'reference' => ['nullable', 'string', 'max:60'],
            'amount' => ['required', 'numeric', 'min:0.01', 'max:1000000'],
        ]);
        $data['description'] = ($data['description'] ?? null) ?: Charge::TYPES[$data['type']];

        $charge = $shipment->charges()->create($data);

        return back()->with('ok', "Invoice {$charge->number} added. The customer sees it on the tracking page.");
    }

    public function paid(Request $request, Shipment $shipment, Charge $charge)
    {
        abort_unless($charge->shipment_id === $shipment->id, 404);
        $data = $request->validate([
            'payment_method_id' => ['nullable', Rule::exists('payment_methods', 'id')],
            'resume' => ['nullable', 'boolean'],
        ]);

        $charge->forceFill([
            'status' => 'paid',
            'paid_at' => now(),
            'payment_method_id' => $data['payment_method_id'] ?? PaymentMethod::query()->where('enabled', true)->value('id'),
        ])->save();

        $resumed = false;
        if ($request->boolean('resume') && $shipment->isHeld() && $shipment->charges()->where('status', 'unpaid')->doesntExist()) {
            Mover::resume($shipment, 'Payment received; released and moving again');
            $resumed = true;
        }

        return back()->with('ok', "Invoice {$charge->number} marked paid.".($resumed ? ' The shipment is moving again.' : ''));
    }

    public function destroy(Shipment $shipment, Charge $charge)
    {
        abort_unless($charge->shipment_id === $shipment->id, 404);
        if ($charge->status === 'paid') {
            return back()->with('error', 'A paid invoice cannot be deleted.');
        }
        $charge->delete();

        return back()->with('ok', 'Invoice removed.');
    }
}
