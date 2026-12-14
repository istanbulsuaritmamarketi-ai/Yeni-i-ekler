<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('regions')) {
            Schema::table('regions', function (Blueprint $table) {
                if (! Schema::hasColumn('regions', 'free_shipping_threshold')) {
                    $table->decimal('free_shipping_threshold', 10, 2)->default(0)->after('is_active');
                }
                if (! Schema::hasColumn('regions', 'delivery_fee')) {
                    $table->decimal('delivery_fee', 10, 2)->default(0)->after('free_shipping_threshold');
                }
                if (! Schema::hasColumn('regions', 'courier_cost')) {
                    $table->decimal('courier_cost', 10, 2)->default(0)->after('delivery_fee');
                }
            });
        }

        if (Schema::hasTable('orders')) {
            Schema::table('orders', function (Blueprint $table) {
                if (! Schema::hasColumn('orders', 'region_shipping_fee')) {
                    $table->decimal('region_shipping_fee', 10, 2)->default(0)->after('delivery_fee');
                }
                if (! Schema::hasColumn('orders', 'region_courier_cost')) {
                    $table->decimal('region_courier_cost', 10, 2)->default(0)->after('region_shipping_fee');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('regions')) {
            Schema::table('regions', function (Blueprint $table) {
                $drops = array_values(array_filter([
                    Schema::hasColumn('regions', 'courier_cost') ? 'courier_cost' : null,
                    Schema::hasColumn('regions', 'delivery_fee') ? 'delivery_fee' : null,
                    Schema::hasColumn('regions', 'free_shipping_threshold') ? 'free_shipping_threshold' : null,
                ]));
                if (! empty($drops)) {
                    $table->dropColumn($drops);
                }
            });
        }

        if (Schema::hasTable('orders')) {
            Schema::table('orders', function (Blueprint $table) {
                $drops = array_values(array_filter([
                    Schema::hasColumn('orders', 'region_courier_cost') ? 'region_courier_cost' : null,
                    Schema::hasColumn('orders', 'region_shipping_fee') ? 'region_shipping_fee' : null,
                ]));
                if (! empty($drops)) {
                    $table->dropColumn($drops);
                }
            });
        }
    }
};
