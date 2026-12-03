<?php

namespace App\Support;

class Zones
{
    public const LABELS = [
        'domestic' => 'Within the United States',
        'west_africa' => 'West Africa',
        'africa' => 'Rest of Africa',
        'europe' => 'Europe and UK',
        'latam' => 'Latin America and Caribbean',
        'world' => 'Rest of the world',
    ];

    private const WEST_AFRICA = ['BJ', 'BF', 'CV', 'CI', 'GM', 'GH', 'GN', 'GW', 'LR', 'ML', 'MR', 'NE', 'NG', 'SN', 'SL', 'TG'];
    private const AFRICA = ['DZ', 'AO', 'BW', 'BI', 'CM', 'CF', 'TD', 'KM', 'CG', 'CD', 'DJ', 'EG', 'GQ', 'ER', 'SZ', 'ET', 'GA', 'KE', 'LS', 'LY', 'MG', 'MW', 'MU', 'MA', 'MZ', 'NA', 'RW', 'ST', 'SC', 'SO', 'ZA', 'SS', 'SD', 'TZ', 'TN', 'UG', 'ZM', 'ZW'];
    private const EUROPE = ['AL', 'AD', 'AT', 'BY', 'BE', 'BA', 'BG', 'HR', 'CY', 'CZ', 'DK', 'EE', 'FI', 'FR', 'DE', 'GR', 'HU', 'IS', 'IE', 'IT', 'XK', 'LV', 'LI', 'LT', 'LU', 'MT', 'MD', 'MC', 'ME', 'NL', 'MK', 'NO', 'PL', 'PT', 'RO', 'RU', 'SM', 'RS', 'SK', 'SI', 'ES', 'SE', 'CH', 'UA', 'GB', 'VA', 'TR'];
    private const LATAM = ['AR', 'AG', 'BS', 'BB', 'BZ', 'BO', 'BR', 'CL', 'CO', 'CR', 'CU', 'DM', 'DO', 'EC', 'SV', 'GD', 'GT', 'GY', 'HT', 'HN', 'JM', 'MX', 'NI', 'PA', 'PY', 'PE', 'PR', 'KN', 'LC', 'VC', 'SR', 'TT', 'UY', 'VE'];

    /** Pricing zone of a country that is not the US. */
    public static function ofCountry(string $code): string
    {
        $code = strtoupper($code);

        return match (true) {
            in_array($code, self::WEST_AFRICA, true) => 'west_africa',
            in_array($code, self::AFRICA, true) => 'africa',
            in_array($code, self::EUROPE, true) => 'europe',
            in_array($code, self::LATAM, true) => 'latam',
            default => 'world',
        };
    }

    /** Pricing zone of a route. The non-US end decides it (shipments always touch the US). */
    public static function for(string $from, string $to): string
    {
        $from = strtoupper($from);
        $to = strtoupper($to);
        if ($from === 'US' && $to === 'US') {
            return 'domestic';
        }

        return self::ofCountry($from === 'US' ? $to : $from);
    }

    /** Zones that apply to international services. */
    public static function international(): array
    {
        return array_diff_key(self::LABELS, ['domestic' => 1]);
    }
}
