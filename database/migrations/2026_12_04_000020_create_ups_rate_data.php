<?php

use App\Support\RateImporter;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rate_rows', function (Blueprint $table) {
            $table->id();
            $table->string('table_key', 24);
            $table->string('zone', 4);
            $table->string('kind', 2);   // w weight step, p per lb above 150, m minimum, f1/f2 pallet freight tiers
            $table->unsignedSmallInteger('weight')->default(0);
            $table->decimal('price', 10, 2);
            $table->index(['table_key', 'zone', 'kind', 'weight']);
        });

        Schema::create('country_zones', function (Blueprint $table) {
            $table->id();
            $table->string('country', 2);
            $table->string('service_group', 20);
            $table->string('zone', 4);
            $table->index(['country', 'service_group']);
        });

        Schema::create('zip3', function (Blueprint $table) {
            $table->string('zip3', 3)->primary();
            $table->double('lat');
            $table->double('lon');
            $table->string('state', 2);
        });

        Schema::table('services', function (Blueprint $table) {
            $table->string('rate_table', 24)->nullable()->after('min_weight_lb');
            $table->string('rate_group', 20)->nullable()->after('rate_table');
            $table->decimal('rate_surcharge', 8, 2)->default(0)->after('rate_group');
        });

        // Which UPS table prices each service. Services not listed here are priced by hand in admin.
        $map = [
            'dom_budget' => ['ground', null, 0],
            'dom_accelerated' => ['3ds', null, 0],
            'dom_urgent' => ['nda', null, 0],
            'dom_freight' => ['ground', null, 0],
            'intl_early' => ['ww_express', 'express_plus', 40],
            'intl_priority' => ['ww_express', 'express', 0],
            'intl_freight_midday' => ['ww_freight_midday', 'freight_midday', 0],
            'intl_freight' => ['ww_freight', 'freight', 0],
            'intl_value' => ['ww_saver', 'saver', 0],
            'intl_deferred' => ['ww_expedited', 'expedited_east', 0],
        ];
        foreach ($map as $code => [$table, $group, $surcharge]) {
            DB::table('services')->where('code', $code)->update(['rate_table' => $table, 'rate_group' => $group, 'rate_surcharge' => $surcharge]);
        }

        $dir = database_path('rates/');
        RateImporter::rates($dir.'ups-daily-2026.csv');
        RateImporter::zones($dir.'ups-country-zones.csv');
        RateImporter::zip3($dir.'us-zip3.csv');
    }

    public function down(): void
    {
        Schema::table('services', fn (Blueprint $t) => $t->dropColumn(['rate_table', 'rate_group', 'rate_surcharge']));
        Schema::dropIfExists('zip3');
        Schema::dropIfExists('country_zones');
        Schema::dropIfExists('rate_rows');
    }
};
