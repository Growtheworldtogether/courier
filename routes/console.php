<?php

use App\Models\Shipment;
use App\Models\User;
use App\Support\Mover;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('courier:admin {email} {--name=Admin}', function (string $email) {
    if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return $this->error('That is not a valid email address.');
    }
    $password = $this->secret('Password (at least 10 characters)');
    if (strlen((string) $password) < 10) {
        return $this->error('Password must be at least 10 characters.');
    }

    $user = User::query()->updateOrCreate(['email' => strtolower($email)], [
        'name' => $this->option('name'),
        'password' => $password,
    ]);
    $user->forceFill(['is_admin' => true])->save();

    $this->info("Admin account ready: {$user->email}");
})->purpose('Create an admin account, or reset its password');

Artisan::command('courier:move', function () {
    $moved = 0;
    Shipment::query()->where('auto_advance', true)->whereNull('held_at')->whereNull('delivered_at')
        ->each(function (Shipment $s) use (&$moved) { $moved += Mover::catchUp($s); });
    $this->info("Stops reached: {$moved}");
})->purpose('Move every shipment along its planned route');

Artisan::command('courier:demo {--remove : Delete the demo shipments instead}', function () {
    \App\Models\Shipment::query()->where('source', 'demo')->get()->each(function (\App\Models\Shipment $s) {
        $s->events()->delete();
        $s->stops()->delete();
        $s->charges()->delete();
        $s->delete();
    });
    if ($this->option('remove')) {
        $this->info('Demo shipments removed.');

        return;
    }

    $make = function (array $data, \Carbon\Carbon $start, float $paid = 0) {
        $s = \App\Models\Shipment::create($data + ['source' => 'demo', 'ship_date' => $start, 'billing' => 'P/P', 'pieces' => 1, 'auto_advance' => true, 'status' => 'booked']);
        foreach (\App\Support\RoutePlanner::draft($s->load('serviceRow'), $start) as $i => $st) {
            $s->stops()->create([...$st, 'position' => $i]);
        }
        if ($paid > 0) {
            $c = $s->charges()->create(['type' => 'shipping', 'description' => 'Shipping charge', 'amount' => $paid]);
            $c->forceFill(['status' => 'paid', 'paid_at' => $start])->save();
        }
        \App\Support\Mover::catchUp($s);

        return $s->refresh();
    };

    $a = $make([
        'service' => 'dom_budget', 'sender_name' => 'Jordan Ellis', 'sender_address' => '210 Peachtree St NE', 'sender_city' => 'Atlanta', 'sender_state' => 'GA', 'sender_postcode' => '30303', 'sender_country' => 'US',
        'receiver_name' => 'Maya Brooks', 'receiver_address' => '4821 Oak Lawn Ave', 'receiver_city' => 'Dallas', 'receiver_state' => 'TX', 'receiver_postcode' => '75219', 'receiver_country' => 'US',
        'weight_lb' => 6.5, 'contents' => 'Books', 'shipping_charge' => 18.40,
    ], now()->subDays(8), 18.40);

    $b = $make([
        'service' => 'intl_priority', 'sender_name' => 'Jordan Ellis', 'sender_address' => '210 Peachtree St NE', 'sender_city' => 'Atlanta', 'sender_state' => 'GA', 'sender_postcode' => '30303', 'sender_country' => 'US',
        'receiver_name' => 'Chidi Okafor', 'receiver_address' => '14 Adeola Odeku St', 'receiver_city' => 'Lagos', 'receiver_country' => 'NG',
        'weight_lb' => 22, 'contents' => 'Clothing and gifts', 'declared_value' => 300, 'shipping_charge' => 164.00,
    ], now()->subHours(40), 164.00);

    $c = $make([
        'service' => 'dom_accelerated', 'sender_name' => 'Jordan Ellis', 'sender_address' => '210 Peachtree St NE', 'sender_city' => 'Atlanta', 'sender_state' => 'GA', 'sender_postcode' => '30303', 'sender_country' => 'US',
        'receiver_name' => 'Lena Walker', 'receiver_address' => '905 Pike St', 'receiver_city' => 'Seattle', 'receiver_state' => 'WA', 'receiver_postcode' => '98101', 'receiver_country' => 'US',
        'weight_lb' => 12, 'contents' => 'Kitchenware', 'shipping_charge' => 46.75,
    ], now()->subHours(30), 46.75);
    \App\Support\Mover::hold($c, 'Address needs correcting', 'The street number does not match the ZIP code. Please reply with the right address so we can continue.');
    $c->charges()->create(['type' => 'address_correction', 'description' => 'Address correction', 'amount' => 8.00]);

    foreach ([['Delivered', $a], ['On its way, in customs', $b], ['On hold, waiting for an address fix', $c]] as [$label, $s]) {
        $this->line(str_pad($s->tracking_number, 22).' '.str_pad($s->statusName(), 18).$label);
        $this->line('    '.url('/track/'.$s->tracking_number));
    }
    $this->info('Run "php artisan courier:demo --remove" to delete them.');
})->purpose('Create three sample shipments (delivered, in transit, on hold) to preview the tracking page');

Schedule::command('courier:move')->everyMinute()->withoutOverlapping();
