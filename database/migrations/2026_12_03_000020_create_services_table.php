<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('region', 14); // domestic | international
            $table->string('name');
            $table->string('label_name', 28);
            $table->string('label_mark', 3)->nullable();
            $table->string('transit');
            $table->string('delivery_note')->nullable();
            $table->decimal('min_weight_lb', 8, 2)->nullable();
            $table->unsignedSmallInteger('transit_days_min')->default(1);
            $table->unsignedSmallInteger('transit_days_max')->default(1);
            $table->unsignedSmallInteger('sort')->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        $rows = [
            // Domestic
            ['dom_budget', 'domestic', 'Budget-Friendly', 'BUDGET', null, '1-5 days', 'Our lowest price for shipments that are not in a hurry', null, 1, 5],
            ['dom_accelerated', 'domestic', 'Accelerated', 'ACCELERATED', '2', '2-3 days', 'Faster than budget, without the overnight price', null, 2, 3],
            ['dom_urgent', 'domestic', 'Urgent (Overnight)', 'URGENT OVERNIGHT', '1', 'Overnight', 'Delivered the next business day', null, 1, 1],
            ['dom_same_day', 'domestic', 'Same Day Delivery', 'SAME DAY', 'S', 'Same day', 'Picked up and delivered the same day', null, 0, 0],
            ['dom_freight', 'domestic', 'Bulk & Freight (150+ lbs.)', 'FREIGHT', 'F', 'By arrangement', 'For heavy and palletised shipments of 150 lbs. or more', 150, 2, 7],
            // International: same day
            ['intl_same_day', 'international', 'Same Day Delivery', 'INTL SAME DAY', 'S', 'Same day', 'Next flight out, delivered the same day where available', null, 0, 0],
            // International: 1-3 business days
            ['intl_early', 'international', 'Worldwide Early', 'WORLDWIDE EARLY', '1+', '1-3 business days', 'Typically delivered by 8:30 or 9:00 a.m.', null, 1, 3],
            ['intl_priority', 'international', 'Worldwide Priority', 'WORLDWIDE PRIORITY', '1', '1-3 business days', 'Typically delivered by 10:30 a.m. or noon', null, 1, 3],
            ['intl_freight_midday', 'international', 'Worldwide Freight Midday', 'WW FREIGHT MIDDAY', '1F', '1-3 business days', 'Typically delivered by noon or 2:00 p.m.', null, 1, 3],
            ['intl_freight', 'international', 'Worldwide Freight', 'WORLDWIDE FREIGHT', 'F', '1-3 business days', 'Typically delivered by end of day', null, 1, 3],
            ['intl_value', 'international', 'Worldwide Value', 'WORLDWIDE VALUE', '1V', '1-3 business days', 'Typically delivered by end of day', null, 1, 3],
            // International: 2+ business days
            ['intl_deferred', 'international', 'Worldwide Deferred', 'WORLDWIDE DEFERRED', '2', '2-5 business days', 'For important but not critical shipments; typically delivered by end of day', null, 2, 5],
            ['intl_standard', 'international', 'Worldwide Standard', 'WORLDWIDE STANDARD', '3', '2-7 business days', 'Day-definite, typically by 10:30 a.m. or noon. Saturday delivery available for most regions.', null, 2, 7],
        ];

        $now = now();
        foreach ($rows as $i => [$code, $region, $name, $label, $mark, $transit, $note, $min, $dmin, $dmax]) {
            DB::table('services')->insert([
                'code' => $code, 'region' => $region, 'name' => $name, 'label_name' => $label, 'label_mark' => $mark,
                'transit' => $transit, 'delivery_note' => $note, 'min_weight_lb' => $min,
                'transit_days_min' => $dmin, 'transit_days_max' => $dmax, 'sort' => $i, 'active' => true,
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('services');
    }
};
