<?php

namespace App\Support;

use App\Models\Rate;
use App\Models\Service;
use Illuminate\Support\Facades\DB;

/**
 * Prices a shipment from the loaded rate tables.
 * Result: ['state' => 'ok'|'on_request'|'unavailable', 'price' => ?float]
 *  - ok: a price was worked out
 *  - on_request: bookable, but we confirm the price after review (no rate set)
 *  - unavailable: this service is not offered on this route
 */
class Pricing
{
    private const DOMESTIC_BASE = ['ground' => 0, 'nda_early' => 100, 'nda' => 100, 'nda_saver' => 130, '2da_am' => 240, '2da' => 200, '3ds' => 300];

    public static function quote(Service $svc, string $from, string $to, ?string $fromZip, ?string $toZip, float $weight, int $pieces = 1, ?float $l = null, ?float $w = null, ?float $h = null): array
    {
        $from = strtoupper($from);
        $to = strtoupper($to);
        $pieces = max(1, $pieces);
        $isDomesticRoute = $from === 'US' && $to === 'US';
        if (($svc->region === 'domestic') !== $isDomesticRoute) {
            return ['state' => 'unavailable', 'price' => null];
        }

        // Services with a minimum weight (e.g. Ground with Freight Pricing, 150 lbs and up) are not offered below it.
        if ($svc->min_weight_lb && $weight < (float) $svc->min_weight_lb) {
            return ['state' => 'unavailable', 'price' => null];
        }

        if (! $svc->rate_table) {
            $price = Rate::quote($svc->code, $from, $to, $weight, $pieces, $l, $w, $h);

            return $price === null ? ['state' => 'on_request', 'price' => null] : ['state' => 'ok', 'price' => $price];
        }

        $price = isset(self::DOMESTIC_BASE[$svc->rate_table])
            ? self::domestic($svc->rate_table, $fromZip, $toZip, $weight, $pieces, $l, $w, $h)
            : self::export($svc, $from, $to, $weight, $pieces, $l, $w, $h);

        if ($price === 'unavailable') {
            return ['state' => 'unavailable', 'price' => null];
        }

        return $price === null ? ['state' => 'on_request', 'price' => null]
            : ['state' => 'ok', 'price' => round($price + (float) $svc->rate_surcharge, 2)];
    }

    private static function billable(float $weight, ?float $l, ?float $w, ?float $h, int $divisor): int
    {
        $dim = ($l && $w && $h) ? $l * $w * $h / $divisor : 0;

        return (int) max(1, ceil(max($weight, $dim)));
    }

    /** First weight break at or above $lbs, for one zone. */
    private static function step(string $table, string $zone, int $lbs): ?float
    {
        $p = DB::table('rate_rows')->where('table_key', $table)->where('zone', $zone)->where('kind', 'w')->where('weight', '>=', $lbs)->orderBy('weight')->value('price');

        return $p === null ? null : (float) $p;
    }

    private static function extra(string $table, string $zone, string $kind): ?float
    {
        $p = DB::table('rate_rows')->where('table_key', $table)->where('zone', $zone)->where('kind', $kind)->value('price');

        return $p === null ? null : (float) $p;
    }

    private static function domestic(string $table, ?string $fromZip, ?string $toZip, float $weight, int $pieces, ?float $l, ?float $w, ?float $h): ?float
    {
        $n = ZipZones::zone($fromZip, $toZip);
        if ($n === null) {
            return null; // unknown ZIP, Alaska, Hawaii or Puerto Rico: we confirm the price
        }
        $zone = (string) (self::DOMESTIC_BASE[$table] + $n);
        $perPackage = self::billable($weight / $pieces, $l, $w, $h, 166);
        if ($perPackage <= 150) {
            $price = self::step($table, $zone, $perPackage);
        } else {
            $perLb = self::extra($table, $zone, 'p');
            $price = $perLb === null ? null : $perLb * $perPackage;
        }

        return $price === null ? null : $price * $pieces;
    }

    /** @return float|string|null string 'unavailable' when the destination is not served by this service */
    private static function export(Service $svc, string $from, string $to, float $weight, int $pieces, ?float $l, ?float $w, ?float $h): float|string|null
    {
        if ($from !== 'US') {
            return null; // inbound rates are confirmed by us
        }
        $zone = DB::table('country_zones')->where('country', $to)->where('service_group', $svc->rate_group)->value('zone');
        if (! $zone) {
            return 'unavailable';
        }
        $table = $svc->rate_table;
        $perPackage = self::billable($weight / $pieces, $l, $w, $h, 139);
        $total = self::billable($weight, $l && $w && $h ? $l : null, $w, $h, 139);
        $total = max($total, $perPackage * $pieces);

        if (in_array($table, ['ww_freight', 'ww_freight_midday'], true)) {
            if ($total < 151) {
                return 'unavailable'; // pallet freight starts above 150 lbs
            }
            $perLb = self::extra($table, $zone, $total >= 1000 ? 'f2' : 'f1');
            $min = self::extra($table, $zone, 'm');

            return $perLb === null ? null : max($perLb * $total, (float) $min);
        }

        if ($total > 150) {
            $perLb = self::extra($table, $zone, 'p');
            $min = self::extra($table, $zone, 'm');

            return $perLb === null ? null : max($perLb * $total, (float) $min);
        }
        $price = self::step($table, $zone, $perPackage);

        return $price === null ? null : $price * $pieces;
    }
}
