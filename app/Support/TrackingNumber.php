<?php

namespace App\Support;

use App\Models\Setting;
use App\Models\Shipment;
use Illuminate\Support\Str;

/**
 * Prefix (2 to 5 letters or numbers, set in admin) + 16 characters.
 * About half the numbers are all digits; the rest carry two letters:
 * one right after the prefix, one near the middle (7th-10th of the 16).
 */
class TrackingNumber
{
    public const LENGTH = 16;

    /** No I or O, so they are never misread as 1 or 0. */
    private const LETTERS = 'ABCDEFGHJKLMNPQRSTUVWXYZ';

    public static function prefix(): string
    {
        return static::cleanPrefix((string) Setting::get('tracking_prefix', 'GW'));
    }

    public static function cleanPrefix(string $prefix): string
    {
        $p = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $prefix));

        return strlen($p) >= 2 && strlen($p) <= 5 ? $p : 'GW';
    }

    public static function make(?string $prefix = null): string
    {
        $prefix = $prefix ? static::cleanPrefix($prefix) : static::prefix();

        for ($i = 0; $i < 20; $i++) {
            $number = $prefix.static::body();
            if (! Shipment::query()->where('tracking_number', $number)->exists()) {
                return $number;
            }
        }

        throw new \RuntimeException('Could not make a unique tracking number.');
    }

    public static function body(): string
    {
        $chars = [];
        for ($i = 0; $i < self::LENGTH; $i++) {
            $chars[] = (string) random_int(0, 9);
        }
        $chars[0] = (string) random_int(1, 9);

        if (random_int(0, 1) === 1) {
            $chars[0] = self::LETTERS[random_int(0, strlen(self::LETTERS) - 1)];
            $chars[random_int(6, 9)] = self::LETTERS[random_int(0, strlen(self::LETTERS) - 1)];
        }

        return implode('', $chars);
    }

    /** Shape check for the public tracking box: a 2 to 5 character prefix, then 16 digits or letters. */
    public static function normalise(string $input): ?string
    {
        $n = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $input));

        return preg_match('/^[A-Z0-9]{18,21}$/', $n) ? $n : null;
    }

    /** Groups for printing: GW K482 9173 M502 1837 */
    public static function pretty(string $number): string
    {
        $cut = max(2, strlen($number) - self::LENGTH);

        return substr($number, 0, $cut).' '.trim(chunk_split(substr($number, $cut), 4, ' '));
    }
}
