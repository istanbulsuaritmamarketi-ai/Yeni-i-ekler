<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('price_snapshots')) {
            Schema::create('price_snapshots', function (Blueprint $table) {
                $table->id();
                $table->string('title');
                $table->string('special_occasion')->nullable(); // sevgililer_gunu, anneler_gunu, etc.
                $table->enum('action_type', ['percentage', 'fixed'])->default('percentage');
                $table->decimal('action_value', 8, 2); // e.g. 20.00 for 20% or 100.00 for +100 TL
                $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
                $table->json('snapshot_data'); // Original and modified prices per product
                $table->enum('status', ['active', 'rolled_back'])->default('active');
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('applied_at');
                $table->timestamp('rolled_back_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('price_snapshots');
    }
};
