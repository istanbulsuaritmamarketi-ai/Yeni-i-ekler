<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            if (! Schema::hasColumn('products', 'variants')) {
                $table->json('variants')->nullable()->after('campaign_price');
            }
            if (! Schema::hasColumn('products', 'same_day_delivery')) {
                $table->boolean('same_day_delivery')->default(true)->after('in_stock');
            }
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $drops = [];
            if (Schema::hasColumn('products', 'variants')) {
                $drops[] = 'variants';
            }
            if (Schema::hasColumn('products', 'same_day_delivery')) {
                $drops[] = 'same_day_delivery';
            }
            if (! empty($drops)) {
                $table->dropColumn($drops);
            }
        });
    }
};
