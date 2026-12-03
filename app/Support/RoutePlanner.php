<?php

namespace App\Support;

use App\Models\Shipment;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Drafts the planned stops for a new shipment from its service and countries.
 * Admin can edit, add or remove stops afterwards.
 */
class RoutePlanner
{
    /** Every shipment from or into the US passes through this hub. */
    public const HUB = 'Sparta, TN, US';

    /** @return array<int, array{location: string, status: string, description: string, planned_at: Carbon}> */
    public static function draft(Shipment $s, ?CarbonInterface $start = null): array
    {
        $service = $s->serviceRow;
        $origin = $s->senderPlace();
        $dest = $s->receiverPlace();
        $destCountry = static::countryName($s->receiver_country);
        $originCountry = static::countryName($s->sender_country);
        $sameDay = $service && $service->transit_days_max === 0;

        $steps = [['booked', $origin, 'Shipment information received']];
        $steps[] = ['picked_up', $origin, 'Picked up'];

        if ($s->sender_country === 'US' && $s->receiver_country === 'US') {
            if (! $sameDay) {
                $steps[] = ['in_transit', self::HUB, 'Arrived at sort facility'];
                $steps[] = ['in_transit', self::HUB, 'Departed sort facility'];
                $steps[] = ['in_transit', $dest, 'Arrived at destination facility'];
            }
        } elseif ($s->sender_country === 'US') {
            $steps[] = ['in_transit', self::HUB, 'Arrived at sort facility'];
            $steps[] = ['in_transit', self::HUB, 'Export clearance completed'];
            $steps[] = ['in_transit', self::HUB, 'Departed United States'];
            $steps[] = ['in_transit', $dest, 'Arrived in '.$destCountry];
            $steps[] = ['customs', $dest, 'Import customs clearance in progress'];
            $steps[] = ['in_transit', $dest, 'Cleared customs'];
        } else {
            $steps[] = ['in_transit', $origin, 'Departed '.$originCountry];
            $steps[] = ['in_transit', self::HUB, 'Arrived in United States'];
            $steps[] = ['customs', self::HUB, 'Import customs clearance in progress'];
            $steps[] = ['in_transit', self::HUB, 'Cleared customs'];
            if ($s->receiver_city && $dest !== self::HUB) {
                $steps[] = ['in_transit', $dest, 'Arrived at destination facility'];
            }
        }

        $steps[] = ['out_for_delivery', $dest, 'Out for delivery'];
        $steps[] = ['delivered', $dest, 'Delivered'];

        $start = Carbon::instance($start ?? now());
        $end = static::deliveryTime($s, $start);
        $gap = max(1, $start->diffInSeconds($end)) / (count($steps) - 1);

        $out = [];
        foreach ($steps as $i => [$status, $location, $description]) {
            $at = $i === count($steps) - 1 ? $end->copy() : $start->copy()->addSeconds((int) round($gap * $i));
            if ($i > 0 && $i < count($steps) - 1) {
                $at->addSeconds(random_int((int) -($gap * 0.2), (int) ($gap * 0.2)));
            }
            $out[] = ['location' => $location, 'status' => $status, 'description' => $description, 'planned_at' => $at];
        }

        return $out;
    }

    public static function deliveryTime(Shipment $s, CarbonInterface $start): Carbon
    {
        if ($s->estimated_delivery && $s->estimated_delivery->greaterThan($start)) {
            return Carbon::instance($s->estimated_delivery);
        }

        $days = $s->serviceRow?->transit_days_max ?? 3;

        return $days === 0
            ? Carbon::instance($start)->addHours(6)
            : Carbon::instance($start)->addWeekdays($days)->setTime(17, 0);
    }

    public static function countryName(string $code): string
    {
        if ($code === 'US') {
            return 'United States';
        }

        return (class_exists(\Locale::class) ? \Locale::getDisplayRegion('-'.$code, 'en') : null) ?: $code;
    }
}
