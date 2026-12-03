<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /** Moves the old navy and amber defaults to brown and gold; colours you chose yourself are left alone. */
    public function up(): void
    {
        DB::table('settings')->where('key', 'brand_color')->where('value', '#14213d')->update(['value' => '#351c15']);
        DB::table('settings')->where('key', 'brand_accent')->where('value', '#f59e0b')->update(['value' => '#ffb500']);
    }

    public function down(): void
    {
        DB::table('settings')->where('key', 'brand_color')->where('value', '#351c15')->update(['value' => '#14213d']);
        DB::table('settings')->where('key', 'brand_accent')->where('value', '#ffb500')->update(['value' => '#f59e0b']);
    }
};
