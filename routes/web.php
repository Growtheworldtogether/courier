<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\ChargeController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\SystemController;
use App\Http\Controllers\SetupController;
use App\Http\Controllers\Admin\ShipmentController;
use App\Http\Controllers\Admin\TrackingController;
use App\Http\Controllers\SiteController;
use App\Models\Setting;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::get('/setup/{step?}', [SetupController::class, 'show'])->name('setup');
Route::post('/setup/{step}', [SetupController::class, 'save'])->name('setup.save');

Route::get('/', [SiteController::class, 'home'])->name('home');
Route::get('/shipping', [SiteController::class, 'shipping'])->name('shipping');
Route::get('/shipping/quote', [SiteController::class, 'quote'])->middleware('throttle:60,1')->name('shipping.quote');
Route::post('/shipping', [SiteController::class, 'storeShipment'])->middleware('throttle:shipment-requests')->name('shipping.store');
Route::get('/services', [SiteController::class, 'services'])->name('services');
Route::get('/support', [SiteController::class, 'support'])->name('support');
Route::get('/terms', fn () => app(SiteController::class)->legal('terms'))->name('terms');
Route::get('/privacy', fn () => app(SiteController::class)->legal('privacy'))->name('privacy');
Route::get('/cookies', fn () => app(SiteController::class)->legal('cookies'))->name('cookies');
Route::get('/track', [SiteController::class, 'track'])->middleware('throttle:60,1')->name('track');
Route::get('/track/{number}', [SiteController::class, 'trackShow'])->middleware('throttle:60,1')->where('number', '[A-Za-z0-9 -]{1,40}')->name('track.show');

Route::get('/brand/logo', function () {
    $path = Setting::get('brand_logo');
    abort_unless($path && Storage::disk('public')->exists($path), 404);

    return response(Storage::disk('public')->get($path), 200, [
        'Content-Type' => Storage::disk('public')->mimeType($path),
        'Cache-Control' => 'public, max-age=300',
        'X-Content-Type-Options' => 'nosniff',
    ]);
})->name('brand.logo');

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('login', [AuthController::class, 'show'])->name('login');
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:20,1')->name('login.post');
    Route::post('logout', [AuthController::class, 'logout'])->name('logout');

    Route::middleware(['auth', 'admin'])->group(function () {
        Route::get('/', fn () => redirect()->route('admin.shipments.index'));

        Route::resource('shipments', ShipmentController::class);
        Route::get('shipments/{shipment}/label', [ShipmentController::class, 'label'])->name('shipments.label');
        Route::get('shipments/{shipment}/receipt', [ShipmentController::class, 'receipt'])->name('shipments.receipt');

        Route::controller(TrackingController::class)->prefix('shipments/{shipment}')->name('shipments.')->group(function () {
            Route::post('confirm', 'confirm')->name('confirm');
            Route::post('decline', 'decline')->name('decline');
            Route::post('advance', 'advance')->name('advance');
            Route::post('auto', 'auto')->name('auto');
            Route::post('start', 'start')->name('start');
            Route::post('hold', 'hold')->name('hold');
            Route::post('resume', 'resume')->name('resume');
            Route::post('events', 'storeEvent')->name('events.store');
            Route::put('events/{event}', 'updateEvent')->name('events.update');
            Route::delete('events/{event}', 'destroyEvent')->name('events.destroy');
            Route::post('stops', 'storeStop')->name('stops.store');
            Route::put('stops/{stop}', 'updateStop')->name('stops.update');
            Route::delete('stops/{stop}', 'destroyStop')->name('stops.destroy');
            Route::post('route/rebuild', 'rebuild')->name('route.rebuild');
        });

        Route::post('shipments/{shipment}/charges', [ChargeController::class, 'store'])->name('shipments.charges.store');
        Route::post('shipments/{shipment}/charges/{charge}/paid', [ChargeController::class, 'paid'])->name('shipments.charges.paid');
        Route::delete('shipments/{shipment}/charges/{charge}', [ChargeController::class, 'destroy'])->name('shipments.charges.destroy');

        Route::get('settings/branding', [SettingsController::class, 'branding'])->name('settings.branding');
        Route::post('settings/branding', [SettingsController::class, 'saveBranding']);
        Route::get('settings/services', [SettingsController::class, 'services'])->name('settings.services');
        Route::put('settings/services/{service}', [SettingsController::class, 'saveService'])->name('settings.services.update');
        Route::get('settings/rates', [SettingsController::class, 'rates'])->name('settings.rates');
        Route::post('settings/rates', [SettingsController::class, 'saveRates']);
        Route::post('settings/rates/sources', [SettingsController::class, 'saveRateSources'])->name('settings.rates.sources');
        Route::post('settings/rates/import', [SettingsController::class, 'importRates'])->name('settings.rates.import');
        Route::get('system', [SystemController::class, 'show'])->name('system');
        Route::post('system/check', [SystemController::class, 'check'])->middleware('throttle:10,1')->name('system.check');
        Route::post('system/update', [SystemController::class, 'install'])->middleware('throttle:5,1')->name('system.update');
        Route::get('system/progress', [SystemController::class, 'progress'])->name('system.progress');
        Route::post('system/restore', [SystemController::class, 'restore'])->middleware('throttle:5,1')->name('system.restore');
        Route::post('system/cancel', [SystemController::class, 'cancel'])->name('system.cancel');

        Route::get('settings/payments', [SettingsController::class, 'payments'])->name('settings.payments');
        Route::post('settings/payments', [SettingsController::class, 'savePayment']);
    });
});
