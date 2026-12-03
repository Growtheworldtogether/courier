<?php

namespace App\Providers;

use App\Models\Setting;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        View::composer(['layouts.*', 'admin.*', 'site.*'], function ($view) {
            $view->with('brand', Setting::allValues());
        });

        RateLimiter::for('shipment-requests', fn (Request $request) => [
            Limit::perMinutes(10, 5)->by($request->ip()),
            Limit::perDay(30)->by($request->ip()),
        ]);
    }
}
