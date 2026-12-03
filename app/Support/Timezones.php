<?php

namespace App\Support;

use DateTimeZone;

/** Picks the local time zone of a shipment's recipient from their country (and state or province). */
class Timezones
{
    private const US = [
        'America/New_York' => 'CT DE DC FL GA IN KY ME MD MA MI NH NJ NY NC OH PA RI SC VT VA WV',
        'America/Chicago' => 'AL AR IL IA KS LA MN MS MO NE ND OK SD TN TX WI',
        'America/Denver' => 'CO ID MT NM UT WY',
        'America/Phoenix' => 'AZ',
        'America/Los_Angeles' => 'CA NV OR WA',
        'America/Anchorage' => 'AK',
        'Pacific/Honolulu' => 'HI',
        'America/Puerto_Rico' => 'PR VI',
    ];

    private const CA = [
        'America/Vancouver' => 'BC', 'America/Edmonton' => 'AB', 'America/Regina' => 'SK', 'America/Winnipeg' => 'MB',
        'America/Toronto' => 'ON QC', 'America/Halifax' => 'NB NS PE', 'America/St_Johns' => 'NL',
        'America/Whitehorse' => 'YT', 'America/Yellowknife' => 'NT', 'America/Iqaluit' => 'NU',
    ];

    private const AU = [
        'Australia/Sydney' => 'NSW ACT', 'Australia/Melbourne' => 'VIC', 'Australia/Hobart' => 'TAS',
        'Australia/Brisbane' => 'QLD', 'Australia/Adelaide' => 'SA', 'Australia/Perth' => 'WA', 'Australia/Darwin' => 'NT',
    ];

    /** Countries with several zones, where the first one in PHP's list is not the usual choice. */
    private const MAIN = [
        'US' => 'America/New_York', 'CA' => 'America/Toronto', 'MX' => 'America/Mexico_City', 'BR' => 'America/Sao_Paulo',
        'RU' => 'Europe/Moscow', 'AU' => 'Australia/Sydney', 'ID' => 'Asia/Jakarta', 'KZ' => 'Asia/Almaty',
        'CD' => 'Africa/Kinshasa', 'EC' => 'America/Guayaquil', 'ES' => 'Europe/Madrid', 'PT' => 'Europe/Lisbon',
        'CL' => 'America/Santiago', 'MY' => 'Asia/Kuala_Lumpur', 'MN' => 'Asia/Ulaanbaatar', 'AR' => 'America/Argentina/Buenos_Aires',
        'GB' => 'Europe/London', 'DE' => 'Europe/Berlin', 'FR' => 'Europe/Paris', 'NZ' => 'Pacific/Auckland',
    ];

    /** Lowercase ASCII letters and digits, "saint" written "st", so spellings match. */
    public static function norm(string $name): string
    {
        $n = $name;
        if (class_exists(\Transliterator::class) && ($t = \Transliterator::create('Any-Latin; Latin-ASCII; Lower()'))) {
            $n = $t->transliterate($n) ?: $n;
        } elseif (function_exists('iconv')) {
            $n = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $n) ?: $n;
        }
        $n = preg_replace('/\bsaint\b/', 'st', strtolower($n));

        return preg_replace('/[^a-z0-9]/', '', $n);
    }

    /** Time zone of the recipient: their city when we know it, else their state or province, else their country. */
    public static function for(?string $country, ?string $state = null, ?string $city = null): string
    {
        $c = strtoupper(trim((string) $country));
        $name = self::norm((string) $city);
        if ($name !== '' && strlen($c) === 2) {
            static $cities;
            $cities ??= require dirname(__DIR__, 2).'/database/data/city_timezones.php';
            $st = strtoupper(preg_replace('/[^A-Za-z]/', '', (string) $state));
            $hit = $c === 'US' ? (strlen($st) === 2 ? ($cities["US|$st|$name"] ?? null) : null) : ($cities["$c|$name"] ?? null);
            if ($hit) {
                return $hit;
            }
        }

        return self::byRegion($c, $state);
    }

    public static function byRegion(string $c, ?string $state = null): string
    {
        $st = strtoupper(preg_replace('/[^A-Za-z]/', '', (string) $state));

        $table = ['US' => self::US, 'CA' => self::CA, 'AU' => self::AU][$c] ?? null;
        if ($table && $st !== '') {
            foreach ($table as $zone => $codes) {
                if (in_array($st, explode(' ', $codes), true)) {
                    return $zone;
                }
            }
        }
        if (isset(self::MAIN[$c])) {
            return self::MAIN[$c];
        }
        if (strlen($c) === 2) {
            $list = DateTimeZone::listIdentifiers(DateTimeZone::PER_COUNTRY, $c);
            if ($list) {
                return $list[0];
            }
        }

        return 'UTC';
    }
}
