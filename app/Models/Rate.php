<?php

namespace App\Models;

use App\Support\Zones;
use Illuminate\Database\Eloquent\Model;

/** Price for one service in one zone: base + per_lb for each billable pound. */
class Rate extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['base' => 'decimal:2', 'per_lb' => 'decimal:2'];
    }

    /** Weight we charge for: the heavier of actual and dimensional (L x W x H / 139 per package). */
    public static function billableWeight(float $weightLb, int $pieces = 1, ?float $l = null, ?float $w = null, ?float $h = null): int
    {
        $dim = ($l && $w && $h) ? ($l * $w * $h / 139) * max(1, $pieces) : 0;

        return (int) max(1, ceil(max($weightLb, $dim)));
    }

    /** Price in dollars, or null when no rate is set for this service and route. */
    public static function quote(string $serviceCode, string $from, string $to, float $weightLb, int $pieces = 1, ?float $l = null, ?float $w = null, ?float $h = null): ?float
    {
        $rate = static::query()->where('service_code', $serviceCode)->where('zone', Zones::for($from, $to))->first();
        if (! $rate) {
            return null;
        }

        return round((float) $rate->base + (float) $rate->per_lb * static::billableWeight($weightLb, $pieces, $l, $w, $h), 2);
    }
}
