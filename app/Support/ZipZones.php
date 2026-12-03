<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * UPS domestic zones (2 to 8) grow with the distance between the two ZIP codes.
 * We measure the straight-line distance between 3-digit ZIP centres and use these bands.
 */
class ZipZones
{
    private const BANDS = [150 => 2, 300 => 3, 600 => 4, 1000 => 5, 1400 => 6, 1800 => 7];

    public static function normalise(?string $zip): ?string
    {
        return preg_match('/^(\d{5})(-\d{4})?$/', trim((string) $zip), $m) ? $m[1] : null;
    }

    /** @return object{lat:float,lon:float,state:string}|null */
    private static function centre(string $zip5): ?object
    {
        static $cache = [];

        return $cache[substr($zip5, 0, 3)] ??= DB::table('zip3')->where('zip3', substr($zip5, 0, 3))->first();
    }

    public static function miles(string $a, string $b): ?float
    {
        $p = self::centre($a);
        $q = self::centre($b);
        if (! $p || ! $q) {
            return null;
        }
        $rad = M_PI / 180;
        $d = sin(($q->lat - $p->lat) * $rad / 2) ** 2 + cos($p->lat * $rad) * cos($q->lat * $rad) * sin(($q->lon - $p->lon) * $rad / 2) ** 2;

        return 3958.8 * 2 * asin(min(1, sqrt($d)));
    }

    /** Zone 2 to 8, or null for unknown ZIPs and Alaska, Hawaii and Puerto Rico (priced by us). */
    public static function zone(?string $from, ?string $to): ?int
    {
        $from = self::normalise($from);
        $to = self::normalise($to);
        if (! $from || ! $to) {
            return null;
        }
        foreach ([$from, $to] as $z) {
            $c = self::centre($z);
            if (! $c || in_array($c->state, ['AK', 'HI', 'PR', 'VI', 'GU'], true)) {
                return null;
            }
        }
        $miles = self::miles($from, $to);
        foreach (self::BANDS as $limit => $zone) {
            if ($miles <= $limit) {
                return $zone;
            }
        }

        return 8;
    }
}
