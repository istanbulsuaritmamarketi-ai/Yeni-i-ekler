<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('settings')) {
            DB::table('settings')->whereIn('key', [
                'google_ads_id',
                'google_analytics_id',
                'gtm_id',
                'meta_pixel_id',
                'google_ads_purchase_label',
                'google_ads_whatsapp_label',
                'google_ads_phone_label',
                'google_ads_add_to_cart_label',
                'google_ads_begin_checkout_label',
                'header_scripts',
                'body_scripts',
            ])->delete();
        }

        Cache::forget('tb_boot_settings_v1');
        Cache::forget('tb_boot_settings_v2');
    }

    public function down(): void
    {
        // Intentionally left empty; legacy tracking IDs are not restored.
    }
};
