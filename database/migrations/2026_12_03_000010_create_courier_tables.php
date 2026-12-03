<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_admin')->default(false)->after('password');
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('shipments', function (Blueprint $table) {
            $table->id();
            $table->string('tracking_number', 32)->unique();
            $table->string('service', 40);

            $table->string('sender_name');
            $table->string('sender_company')->nullable();
            $table->string('sender_phone', 40)->nullable();
            $table->string('sender_address');
            $table->string('sender_city', 80);
            $table->string('sender_state', 40)->nullable();
            $table->string('sender_postcode', 20)->nullable();
            $table->string('sender_country', 2)->default('US');

            $table->string('receiver_name');
            $table->string('receiver_company')->nullable();
            $table->string('receiver_phone', 40)->nullable();
            $table->string('receiver_address');
            $table->string('receiver_city', 80);
            $table->string('receiver_state', 40)->nullable();
            $table->string('receiver_postcode', 20)->nullable();
            $table->string('receiver_country', 2)->default('US');

            $table->unsignedSmallInteger('pieces')->default(1);
            $table->decimal('weight_lb', 9, 2);
            $table->decimal('length_in', 7, 1)->nullable();
            $table->decimal('width_in', 7, 1)->nullable();
            $table->decimal('height_in', 7, 1)->nullable();
            $table->string('contents')->nullable();
            $table->decimal('declared_value', 12, 2)->nullable();
            $table->string('reference', 60)->nullable();
            $table->string('billing', 20)->default('P/P');

            $table->decimal('shipping_charge', 12, 2)->default(0);
            $table->date('ship_date');
            $table->dateTime('estimated_delivery')->nullable();

            $table->string('status', 24)->default('booked');
            $table->boolean('auto_advance')->default(true);
            $table->dateTime('held_at')->nullable();
            $table->string('hold_reason')->nullable();
            $table->text('hold_instructions')->nullable();
            $table->dateTime('delivered_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'auto_advance']);
        });

        Schema::create('shipment_stops', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->string('location');
            $table->string('status', 24);
            $table->string('description');
            $table->dateTime('planned_at');
            $table->dateTime('reached_at')->nullable();
            $table->timestamps();

            $table->index(['shipment_id', 'position']);
        });

        Schema::create('tracking_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('stop_id')->nullable()->constrained('shipment_stops')->nullOnDelete();
            $table->dateTime('occurred_at');
            $table->string('location')->nullable();
            $table->string('status', 24);
            $table->string('description');
            $table->string('source', 12)->default('manual');
            $table->timestamps();

            $table->index(['shipment_id', 'occurred_at']);
        });

        Schema::create('payment_methods', function (Blueprint $table) {
            $table->id();
            $table->string('type', 30);
            $table->boolean('enabled')->default(true);
            $table->text('config')->nullable();
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('charges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shipment_id')->constrained()->cascadeOnDelete();
            $table->string('number', 20)->unique();
            $table->string('type', 30);
            $table->string('description');
            $table->string('reference', 60)->nullable();
            $table->decimal('amount', 12, 2);
            $table->string('status', 12)->default('unpaid');
            $table->foreignId('payment_method_id')->nullable()->constrained()->nullOnDelete();
            $table->dateTime('paid_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('charges');
        Schema::dropIfExists('payment_methods');
        Schema::dropIfExists('tracking_events');
        Schema::dropIfExists('shipment_stops');
        Schema::dropIfExists('shipments');
        Schema::dropIfExists('settings');
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('is_admin'));
    }
};
