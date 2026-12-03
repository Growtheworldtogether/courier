<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rates', function (Blueprint $table) {
            $table->id();
            $table->string('service_code', 40);
            $table->string('zone', 20);
            $table->decimal('base', 10, 2);
            $table->decimal('per_lb', 10, 2)->default(0);
            $table->timestamps();
            $table->unique(['service_code', 'zone']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rates');
    }
};
