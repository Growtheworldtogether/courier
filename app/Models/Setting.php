<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $primaryKey = 'key';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['key', 'value'];

    /** Defaults used until the admin saves branding. */
    public const DEFAULTS = [
        'brand_name' => 'Your Courier',
        'brand_legal_name' => 'Your Courier LLC',
        'brand_tagline' => 'Express, air, ocean and local delivery, worldwide',
        'brand_color' => '#14213d',
        'brand_accent' => '#f59e0b',
        'brand_logo' => null,
        'brand_address' => 'Atlanta, GA',
        'brand_phone' => null,
        'brand_email' => null,
        'brand_dropoffs' => null,
        'brand_alert' => null,
        'brand_hours' => 'Mon-Fri 8:00 am - 6:00 pm · Sat 9:00 am - 1:00 pm',
        'social_facebook' => null,
        'social_instagram' => null,
        'social_x' => null,
        'social_linkedin' => null,
        'social_youtube' => null,
        'tracking_prefix' => 'GW',
    ];

    public static function allValues(): array
    {
        $saved = Cache::rememberForever('settings', function () {
            $saved = static::query()->pluck('value', 'key')->all();

            return array_filter($saved, fn ($v) => $v !== null && $v !== '');
        });

        // Defaults are merged on every read (not cached), so a stale cache
        // from before a new key was added can never cause "Undefined array key".
        return array_merge(self::DEFAULTS, is_array($saved) ? $saved : []);
    }

    public static function get(string $key, $default = null)
    {
        return static::allValues()[$key] ?? $default;
    }

    public static function put(array $values): void
    {
        foreach ($values as $key => $value) {
            static::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        }
        Cache::forget('settings');
    }
}
