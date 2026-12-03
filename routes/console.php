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

Schedule::command('courier:move')->everyMinute()->withoutOverlapping();
