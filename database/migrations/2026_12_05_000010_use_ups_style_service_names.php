<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Service names follow the familiar express-carrier line-up, and the domestic services that
 * have rates in the Daily Rates data (Next Day Air Early, Next Day Air Saver, 2nd Day Air
 * A.M., 2nd Day Air) are now offered. Existing services keep their codes, so shipments are unaffected.
 */
return new class extends Migration
{
    public function up(): void
    {
        // code => [region, name, label_name, label_mark, transit, delivery_note, min_weight, days_min, days_max, sort, rate_table, rate_group, surcharge]
        $rows = [
            'dom_nda_early' => ['domestic', 'Next Day Air Early', 'NEXT DAY AIR EARLY', '1', 'Next business day', 'Delivered the next business day, earliest in the morning', null, 1, 1, 0, 'nda_early', null, 0],
            'dom_urgent' => ['domestic', 'Next Day Air', 'NEXT DAY AIR', '1', 'Next business day', 'Delivered the next business day, in the morning', null, 1, 1, 1, 'nda', null, 0],
            'dom_nda_saver' => ['domestic', 'Next Day Air Saver', 'NEXT DAY AIR SAVER', '5', 'Next business day', 'Delivered the next business day, by end of day', null, 1, 1, 2, 'nda_saver', null, 0],
            'dom_2da_am' => ['domestic', '2nd Day Air A.M.', '2ND DAY AIR AM', '2', '2 business days', 'Delivered in two business days, in the morning', null, 2, 2, 3, '2da_am', null, 0],
            'dom_2da' => ['domestic', '2nd Day Air', '2ND DAY AIR', '2', '2 business days', 'Delivered in two business days, by end of day', null, 2, 2, 4, '2da', null, 0],
            'dom_accelerated' => ['domestic', '3 Day Select', '3 DAY SELECT', '3', '3 business days', 'Delivered within three business days', null, 3, 3, 5, '3ds', null, 0],
            'dom_budget' => ['domestic', 'Ground', 'GROUND', null, '1-5 business days', 'Reliable delivery for shipments that are not in a hurry', null, 1, 5, 6, 'ground', null, 0],
            'dom_same_day' => ['domestic', 'Same Day Delivery', 'SAME DAY', 'S', 'Same day', 'Picked up and delivered the same day', null, 0, 0, 7, null, null, 0],
            'dom_freight' => ['domestic', 'Ground with Freight Pricing', 'GROUND FREIGHT PRICING', 'F', 'By arrangement', 'Savings on shipments of 150 lbs. or more, including pallets', 150, 2, 7, 8, 'ground', null, 0],
            'intl_same_day' => ['international', 'Same Day Delivery', 'INTL SAME DAY', 'S', 'Same day', 'Next flight out, delivered the same day where available', null, 0, 0, 9, null, null, 0],
            'intl_early' => ['international', 'Worldwide Express Plus', 'WW EXPRESS PLUS', '1+', '1-3 business days', 'Typically delivered by 8:30 or 9:00 a.m.', null, 1, 3, 10, 'ww_express', 'express_plus', 40],
            'intl_priority' => ['international', 'Worldwide Express', 'WORLDWIDE EXPRESS', '1', '1-3 business days', 'Typically delivered by 10:30 a.m. or noon', null, 1, 3, 11, 'ww_express', 'express', 0],
            'intl_freight_midday' => ['international', 'Worldwide Express Freight Midday', 'WW EXPRESS FREIGHT MIDDAY', '1F', '1-3 business days', 'Typically delivered by noon or 2:00 p.m.', null, 1, 3, 12, 'ww_freight_midday', 'freight_midday', 0],
            'intl_freight' => ['international', 'Worldwide Express Freight', 'WW EXPRESS FREIGHT', 'F', '1-3 business days', 'Typically delivered by end of day', null, 1, 3, 13, 'ww_freight', 'freight', 0],
            'intl_value' => ['international', 'Worldwide Saver', 'WORLDWIDE SAVER', '1V', '1-3 business days', 'Typically delivered by end of day', null, 1, 3, 14, 'ww_saver', 'saver', 0],
            'intl_deferred' => ['international', 'Worldwide Expedited', 'WORLDWIDE EXPEDITED', '2', '2-5 business days', 'For important but not critical shipments; typically delivered by end of day', null, 2, 5, 15, 'ww_expedited', 'expedited_east', 0],
            'intl_standard' => ['international', 'Standard', 'STANDARD', '3', '2-7 business days', 'Day-definite, typically by 10:30 a.m. or noon. Saturday delivery available for most regions.', null, 2, 7, 16, null, null, 0],
        ];

        $now = now();
        foreach ($rows as $code => [$region, $name, $label, $mark, $transit, $note, $min, $dmin, $dmax, $sort, $table, $group, $surcharge]) {
            $values = [
                'region' => $region, 'name' => $name, 'label_name' => $label, 'label_mark' => $mark, 'transit' => $transit,
                'delivery_note' => $note, 'min_weight_lb' => $min, 'transit_days_min' => $dmin, 'transit_days_max' => $dmax,
                'sort' => $sort, 'updated_at' => $now,
            ];
            if (DB::table('services')->where('code', $code)->exists()) {
                // Existing services keep their pricing source and on/off setting; only the names and order change.
                DB::table('services')->where('code', $code)->update($values);
            } else {
                DB::table('services')->insert($values + ['code' => $code, 'active' => true, 'created_at' => $now,
                    'rate_table' => $table, 'rate_group' => $group, 'rate_surcharge' => $surcharge]);
            }
        }
    }

    public function down(): void
    {
        DB::table('services')->whereIn('code', ['dom_nda_early', 'dom_nda_saver', 'dom_2da_am', 'dom_2da'])->delete();
    }
};
