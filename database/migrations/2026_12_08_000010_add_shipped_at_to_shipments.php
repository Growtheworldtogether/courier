<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** A new shipment shows "Label Created" and waits; shipped_at is when you pressed Start shipping. */
    public function up(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->timestamp('shipped_at')->nullable();
        });

        // Shipments that already exist keep moving exactly as before.
        DB::table('shipments')->where('status', '!=', 'requested')->update(['shipped_at' => DB::raw('created_at')]);
    }

    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->dropColumn('shipped_at');
        });
    }
};
