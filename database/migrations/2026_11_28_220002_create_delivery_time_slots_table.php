<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('delivery_time_slots')) {
            Schema::create('delivery_time_slots', function (Blueprint $table) {
                $table->id();
                $table->string('title', 80);
                $table->string('start_time', 10);
                $table->string('end_time', 10);
                $table->decimal('extra_fee', 8, 2)->default(0.00);
                $table->boolean('is_vip')->default(false);
                $table->boolean('is_active')->default(true)->index();
                $table->unsignedInteger('sort_order')->default(0)->index();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('delivery_time_slots');
    }
};
