<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Models\ShipmentStop;
use App\Models\TrackingEvent;
use App\Support\Mover;
use App\Support\RoutePlanner;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/** Admin controls for movement, tracking history, the planned route and holds. */
class TrackingController extends Controller
{
    /** Website request accepted: the planned route starts now. */
    public function confirm(Shipment $shipment)
    {
        abort_unless($shipment->isRequest(), 404);

        $shipment->update(['status' => 'booked', 'ship_date' => now()->toDateString()]);
        $shipment->load('serviceRow');
        foreach (RoutePlanner::draft($shipment, now()) as $i => $stop) {
            $shipment->stops()->create([...$stop, 'position' => $i]);
        }
        Mover::labelCreated($shipment);

        return back()->with('ok', 'Request confirmed. Tracking shows Label Created. Press Start shipping when the package is with you.');
    }

    public function decline(Shipment $shipment)
    {
        abort_unless($shipment->isRequest(), 404);
        $shipment->update(['status' => 'cancelled', 'auto_advance' => false]);

        return redirect()->route('admin.shipments.index')->with('ok', 'Request '.$shipment->prettyNumber().' declined.');
    }

    public function start(Shipment $shipment)
    {
        $started = Mover::start($shipment);

        return back()->with($started ? 'ok' : 'error', $started
            ? 'Shipping started. The package is now picked up and the rest of the route follows its planned times.'
            : 'This shipment cannot be started.');
    }

    public function advance(Shipment $shipment)
    {
        $stop = Mover::advance($shipment);

        return back()->with($stop ? 'ok' : 'error', $stop
            ? 'Moved to: '.$stop->description
            : ($shipment->isHeld() ? 'Resume the shipment before moving it.' : 'There are no more stops on the route.'));
    }

    public function auto(Request $request, Shipment $shipment)
    {
        Mover::catchUp($shipment);
        $on = $request->boolean('auto_advance');

        if ($on && ! $shipment->auto_advance) {
            // Turning it back on: anything overdue is pushed to start from now, not jumped through at once.
            $overdue = $shipment->stops()->whereNull('reached_at')->where('planned_at', '<', now())->get();
            if ($overdue->isNotEmpty()) {
                $shift = (int) $overdue->first()->planned_at->diffInSeconds(now()) + 60;
                foreach ($shipment->stops()->whereNull('reached_at')->get() as $stop) {
                    $stop->update(['planned_at' => $stop->planned_at->copy()->addSeconds($shift)]);
                }
            }
        }

        $shipment->update(['auto_advance' => $on]);

        return back()->with('ok', $on ? 'Automatic movement is on.' : 'Automatic movement is off. Use "Move to next stop" to move it by hand.');
    }

    public function hold(Request $request, Shipment $shipment)
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:160'],
            'instructions' => ['nullable', 'string', 'max:1500'],
            'location' => ['nullable', 'string', 'max:120'],
        ]);

        if ($shipment->isHeld()) {
            $changed = $shipment->hold_reason !== $data['reason'];
            $shipment->update(['hold_reason' => $data['reason'], 'hold_instructions' => $data['instructions']]);
            if ($changed) {
                // A new reason is a new entry in the package history, so the recipient sees the change and when it happened.
                $shipment->events()->create([
                    'occurred_at' => now(),
                    'location' => $data['location'] ?? Mover::lastLocation($shipment),
                    'status' => 'on_hold',
                    'description' => 'On hold: '.$data['reason'],
                    'source' => 'hold',
                ]);
            }

            return back()->with('ok', $changed ? 'Hold notice updated. The new reason now shows in the package history.' : 'Hold notice updated.');
        }

        Mover::hold($shipment, $data['reason'], $data['instructions'] ?? null, $data['location'] ?? null);

        return back()->with('ok', 'Shipment stopped. The tracking page now shows the hold notice.');
    }

    public function resume(Request $request, Shipment $shipment)
    {
        $data = $request->validate(['note' => ['nullable', 'string', 'max:160']]);
        Mover::resume($shipment, $data['note'] ?: 'Released and moving again');

        return back()->with('ok', 'Shipment is moving again. The remaining stops were pushed back by the time it was held.');
    }

    public function storeEvent(Request $request, Shipment $shipment)
    {
        $shipment->events()->create([...$this->eventData($request, $shipment), 'source' => 'manual']);
        Mover::refreshStatus($shipment);

        return back()->with('ok', 'Tracking update added.');
    }

    public function updateEvent(Request $request, Shipment $shipment, TrackingEvent $event)
    {
        abort_unless($event->shipment_id === $shipment->id, 404);
        $event->update($this->eventData($request, $shipment));
        Mover::refreshStatus($shipment);

        return back()->with('ok', 'Tracking update saved.');
    }

    public function destroyEvent(Shipment $shipment, TrackingEvent $event)
    {
        abort_unless($event->shipment_id === $shipment->id, 404);
        $event->delete();
        Mover::refreshStatus($shipment);

        return back()->with('ok', 'Tracking update removed.');
    }

    public function storeStop(Request $request, Shipment $shipment)
    {
        $data = $this->stopData($request, $shipment);
        $before = $request->integer('before_stop');
        $target = $before ? $shipment->stops()->whereKey($before)->first() : null;
        $position = $target ? $target->position : ((int) $shipment->stops()->max('position') + 1);

        $shipment->stops()->where('position', '>=', $position)->increment('position');
        $shipment->stops()->create([...$data, 'position' => $position]);

        return back()->with('ok', 'Stop added to the route.');
    }

    public function updateStop(Request $request, Shipment $shipment, ShipmentStop $stop)
    {
        abort_unless($stop->shipment_id === $shipment->id, 404);
        $stop->update($this->stopData($request, $shipment));

        return back()->with('ok', 'Stop saved.');
    }

    public function destroyStop(Shipment $shipment, ShipmentStop $stop)
    {
        abort_unless($stop->shipment_id === $shipment->id, 404);
        if ($stop->reached_at) {
            return back()->with('error', 'That stop is already reached. Remove its update from the tracking history instead.');
        }
        $stop->delete();

        return back()->with('ok', 'Stop removed from the route.');
    }

    public function rebuild(Shipment $shipment)
    {
        $holds = $shipment->stops()->whereNull('reached_at')->whereNotNull('hold_reason')->get()->keyBy('description');
        $shipment->stops()->whereNull('reached_at')->delete();
        $reached = $shipment->stops()->whereNotNull('reached_at')->pluck('description')->all();
        $position = (int) $shipment->stops()->max('position') + 1;

        foreach (RoutePlanner::draft($shipment->load('serviceRow'), now()) as $stop) {
            if (in_array($stop['description'], $reached, true)) {
                continue;
            }
            $hold = $holds->get($stop['description']);   // holds set up in advance carry over to the redrawn stops
            $shipment->stops()->create([...$stop, 'position' => $position++, 'hold_reason' => $hold?->hold_reason, 'hold_instructions' => $hold?->hold_instructions]);
        }

        return back()->with('ok', 'Remaining route redrawn from now.');
    }

    /** Times typed in admin are the recipient's local time; they are stored in UTC. */
    private function eventData(Request $request, Shipment $shipment): array
    {
        $data = $request->validate([
            'occurred_at' => ['required', 'date'],
            'location' => ['nullable', 'string', 'max:120'],
            'status' => ['required', Rule::in(array_keys(Shipment::STATUSES))],
            'description' => ['required', 'string', 'max:200'],
        ]);
        $data['occurred_at'] = Carbon::parse($data['occurred_at'], $shipment->recipientTimezone())->utc();

        return $data;
    }

    private function stopData(Request $request, Shipment $shipment): array
    {
        $data = $request->validate([
            'planned_at' => ['required', 'date'],
            'location' => ['required', 'string', 'max:120'],
            'status' => ['required', Rule::in(array_keys(Shipment::STATUSES))],
            'description' => ['required', 'string', 'max:200'],
            'hold_reason' => ['nullable', 'string', 'max:160'],
            'hold_instructions' => ['nullable', 'string', 'max:1500'],
        ]);
        $data['planned_at'] = Carbon::parse($data['planned_at'], $shipment->recipientTimezone())->utc();
        if (blank($data['hold_reason'] ?? null) || $data['status'] === 'delivered') {
            $data['hold_reason'] = $data['hold_instructions'] = null;   // no hold, and a delivered stop cannot hold
        }

        return $data;
    }
}
