<?php

namespace App\Support;

use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Picqer\Barcode\BarcodeGeneratorPNG;

/** Scannable codes as data URIs, for PDFs and pages. */
class Codes
{
    public static function code128(string $value, int $barWidth = 3, int $height = 120): string
    {
        $png = (new BarcodeGeneratorPNG)->getBarcode($value, BarcodeGeneratorPNG::TYPE_CODE_128, $barWidth, $height);

        return 'data:image/png;base64,'.base64_encode($png);
    }

    public static function qr(string $value, int $scale = 8): string
    {
        $options = new QROptions([
            'outputInterface' => QRGdImagePNG::class,
            'outputBase64' => true,
            'scale' => $scale,
            'addQuietzone' => false,
            'eccLevel' => \chillerlan\QRCode\Common\EccLevel::M,
        ]);

        return (new QRCode($options))->render($value);
    }
}
