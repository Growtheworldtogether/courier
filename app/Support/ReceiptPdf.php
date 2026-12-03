<?php

namespace App\Support;

use App\Models\Setting;
use App\Models\Shipment;
use Barryvdh\DomPDF\Facade\Pdf;

class ReceiptPdf
{
    /** Letter-size receipt and waybill for the customer. */
    public static function make(Shipment $shipment)
    {
        $brand = Setting::allValues();

        return Pdf::loadView('pdf.receipt', [
            's' => $shipment,
            'b' => $brand,
            'logo' => LabelPdf::logo($brand['brand_logo'] ?? null),
            'qr' => Codes::qr(route('track.show', $shipment->tracking_number), 6),
            'bar' => Codes::code128($shipment->tracking_number, 2, 70),
            'country' => fn ($c) => RoutePlanner::countryName($c),
        ])->setPaper('letter');
    }
}
