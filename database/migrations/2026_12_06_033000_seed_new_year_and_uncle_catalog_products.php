<?php

use Database\Seeders\UncleCatalogExpansionSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('categories') || ! Schema::hasTable('products')) {
            return;
        }

        (new UncleCatalogExpansionSeeder())->run();
        Cache::forget('flash_deal_widget_products');
    }

    public function down(): void
    {
        // Katalog genislemesi geri alinmaz
    }
};
