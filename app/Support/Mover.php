<?php

namespace App\Support;

use App\Models\Shipment;
use App\Models\ShipmentStop;
use App\Models\TrackingEvent;
use Illuminate\Support\Facades\DB;

/**
 * Moves shipments along their planned stops, and handles holds.
 *
 * Moving does not depend on a cron job: catchUp() runs whenever a shipment is
 * viewed (tracking page or admin), and reaches every stop whose time has come,
 * dated at its planned time. The scheduler command does the same for all
 * shipments, for servers that have cron.
 */
class Mover
{
    public static function catchUp(Shipment $s): int
    {
        if (! $s->auto_advance || $s->isHeld() || $s->delivered_at || in_array($s->status, ['requested', 'cancelled'], true)) {
            return 0;
        }

        $reached = 0;
        DB::transaction(function () use ($s, &$reached) {
            $due = $s->stops()->whereNull('reached_at')->where('planned_at', '<=', now())->lockForUpdate()->get();
            foreach ($due as $stop) {
                static::reach($s, $stop, $stop->planned_at);
                $reached++;
                if ($stop->status === 'delivered') {
                    break;
                }
                if (static::holdIfScheduled($s, $stop, $stop->planned_at)) {
                    break;   // the stops after it wait until the hold is released
                }
            }
        });

        if ($reached) {
            static::refreshStatus($s);
        }

        return $reached;
    }

    /** Admin "move to next stop": reached now, whatever its planned time. */
    public static function advance(Shipment $s): ?ShipmentStop
    {
        if ($s->isHeld() || $s->delivered_at || in_array($s->status, ['requested', 'cancelled'], true)) {
            return null;
        }
        static::catchUp($s);

        $next = $s->stops()->whereNull('reached_at')->first();
        if (! $next) {
            return null;
        }

        $at = now()->max($s->events()->max('occurred_at') ?? now());
        static::reach($s, $next, $at);
        static::holdIfScheduled($s, $next, $at);
        static::refreshStatus($s);

        return $next;
    }

    public static function hold(Shipment $s, string $reason, ?string $instructions, ?string $location = null): void
    {
        if ($s->delivered_at || in_array($s->status, ['requested', 'cancelled'], true)) {
            return;
        }
        static::catchUp($s);
        static::placeHold($s, $reason, $instructions, $location, now());
    }

    /** A hold that was set up in advance on a stop starts the moment the shipment reaches that stop. */
    private static function holdIfScheduled(Shipment $s, ShipmentStop $stop, $at): bool
    {
        if (! $stop->hold_reason || $s->isHeld()) {
            return false;
        }
        $reason = $stop->hold_reason;
        $instructions = $stop->hold_instructions;
        $stop->update(['hold_reason' => null, 'hold_instructions' => null]);   // used once
        static::placeHold($s, $reason, $instructions, $stop->location, $at);

        return true;
    }

    private static function placeHold(Shipment $s, string $reason, ?string $instructions, ?string $location, $at): void
    {
        $s->update([
            'held_at' => $at,
            'hold_reason' => $reason,
            'hold_instructions' => $instructions,
            'status' => 'on_hold',
        ]);

        $s->events()->create([
            'occurred_at' => $at,
            'location' => $location ?: static::lastLocation($s),
            'status' => 'on_hold',
            'description' => 'On hold: '.$reason,
            'source' => 'hold',
        ]);
    }

    /** Releases a hold; the rest of the route is pushed back by however long it was held. */
    public static function resume(Shipment $s, string $note = 'Released and moving again'): void
    {
        if (! $s->isHeld()) {
            return;
        }

        $seconds = (int) $s->held_at->diffInSeconds(now());
        foreach ($s->stops()->whereNull('reached_at')->get() as $stop) {
            $stop->update(['planned_at' => $stop->planned_at->copy()->addSeconds($seconds)]);
        }

        $s->update(['held_at' => null, 'hold_reason' => null, 'hold_instructions' => null]);

        $s->events()->create([
            'occurred_at' => now(),
            'location' => static::lastLocation($s),
            'status' => 'in_transit',
            'description' => $note,
            'source' => 'hold',
        ]);

        static::refreshStatus($s);
    }

    /** Status follows the newest event, unless the shipment is held. */
    public static function refreshStatus(Shipment $s): void
    {
        $s->refresh();
        $latest = $s->events()->first();
        $delivered = $s->events()->where('status', 'delivered')->first();

        $s->update([
            'status' => $s->isHeld() ? 'on_hold' : ($latest->status ?? 'booked'),
            'delivered_at' => $delivered?->occurred_at,
        ]);
    }

    public static function lastLocation(Shipment $s): ?string
    {
        return $s->events()->whereNotNull('location')->value('location') ?? $s->senderPlace();
    }

    private static function reach(Shipment $s, ShipmentStop $stop, $at): void
    {
        $stop->update(['reached_at' => $at]);
        TrackingEvent::create([
            'shipment_id' => $s->id,
            'stop_id' => $stop->id,
            'occurred_at' => $at,
            'location' => $stop->location,
            'status' => $stop->status,
            'description' => $stop->description,
            'source' => 'route',
        ]);
    }
}
