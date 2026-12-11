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
            foreach (['seo_footer_tags', 'seo_keywords', 'seo_title', 'seo_description'] as $key) {
                $val = (string) (DB::table('settings')->where('key', $key)->value('value') ?? '');
                if ($val !== '' && preg_match('/su arıtma|su aritma|membran|filtre|cihaz|yigit ajans/i', $val)) {
                    DB::table('settings')->where('key', $key)->delete();
                }
            }
        }

        Cache::forget('tb_boot_settings_v1');
        Cache::forget('tb_boot_settings_v2');
    }

    public function down(): void
    {
        // Intentionally left empty.
    }
};
