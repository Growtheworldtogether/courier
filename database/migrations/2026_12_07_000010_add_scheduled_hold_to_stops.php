<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** A stop can carry a hold that starts the moment the shipment reaches it. */
    public function up(): void
    {
        Schema::table('shipment_stops', function (Blueprint $table) {
            $table->string('hold_reason', 160)->nullable();
            $table->text('hold_instructions')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('shipment_stops', function (Blueprint $table) {
            $table->dropColumn(['hold_reason', 'hold_instructions']);
        });
    }
};
