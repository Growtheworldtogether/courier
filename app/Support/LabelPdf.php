<?php

namespace App\Support;

use App\Models\Setting;
use App\Models\Shipment;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

class LabelPdf
{
    /** 4 x 6 inch thermal label. */
    public static function make(Shipment $shipment)
    {
        $brand = Setting::allValues();
        $service = $shipment->serviceRow;
        $post = preg_replace('/[^A-Za-z0-9]/', '', (string) $shipment->receiver_postcode) ?: $shipment->receiver_country;

        return Pdf::loadView('pdf.label', [
            'shipment' => $shipment,
            'brand' => $brand,
            'logo' => static::logo($brand['brand_logo'] ?? null),
            'qr' => Codes::qr(route('track.show', $shipment->tracking_number)),
            'bar' => Codes::code128($shipment->tracking_number, 3, 160),
            'routeBar' => Codes::code128('420'.strtoupper($post), 2, 60),
            'serviceLine' => $service?->label_name ?? strtoupper($shipment->service),
            'serviceDigit' => $service?->label_mark,
        ])->setPaper([0, 0, 288, 432]);
    }

    /** Logos are stored on the public disk; embed them so the PDF needs no web access. */
    public static function logo(?string $path): ?string
    {
        if (! $path || ! Storage::disk('public')->exists($path)) {
            return null;
        }
        $mime = Storage::disk('public')->mimeType($path);
        if (! in_array($mime, ['image/png', 'image/jpeg'], true)) {
            return null;
        }

        return 'data:'.$mime.';base64,'.base64_encode(Storage::disk('public')->get($path));
    }
}
