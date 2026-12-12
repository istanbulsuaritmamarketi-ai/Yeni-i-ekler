<?php

use App\Http\Middleware\GuestPageCache;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('settings')) {
            return;
        }

        $targetTitle = 'TazeBuketler.com — Taze Çiçekler & En Uygun Buketler';
        $targetDesc = "Taze buket, en uygun çiçekler ve en uygun buketler TazeBuketler.com'da! Gül, orkide ve papatyalar aynı gün ücretsiz teslimat ve foto onayıyla kapıda.";
        $legacyTitles = [
            '',
            'TazeBuketler.com — Aynı Gün Taze Çiçek & Hediye Siparişi',
            'Tazecicekler.com — Aynı Gün Taze Çiçek & Hediye Siparişi',
        ];
        $legacyDescs = [
            '',
            'TazeBuketler.com ile aynı gün taze çiçek ve hediye siparişi verin. Gül buketi, orkide ve papatya çeşitleri fotoğraflı onay garantisiyle hızlı teslim edilir.',
        ];

        foreach (['site_title', 'seo_title'] as $key) {
            $existing = DB::table('settings')->where('key', $key)->first();
            $currentVal = $existing ? trim((string) $existing->value) : '';

            if (! $existing) {
                DB::table('settings')->insert([
                    'key' => $key,
                    'value' => $targetTitle,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } elseif (in_array($currentVal, $legacyTitles, true)) {
                DB::table('settings')->where('key', $key)->update([
                    'value' => $targetTitle,
                    'updated_at' => now(),
                ]);
            }
        }

        $existingDesc = DB::table('settings')->where('key', 'seo_description')->first();
        $currentDescVal = $existingDesc ? trim((string) $existingDesc->value) : '';
        if (! $existingDesc) {
            DB::table('settings')->insert([
                'key' => 'seo_description',
                'value' => $targetDesc,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } elseif (in_array($currentDescVal, $legacyDescs, true)) {
            DB::table('settings')->where('key', 'seo_description')->update([
                'value' => $targetDesc,
                'updated_at' => now(),
            ]);
        }

        $existingKeywords = DB::table('settings')->where('key', 'seo_keywords')->first();
        $targetKeywords = 'taze buket, taze çiçekler, en uygun çiçekler, en uygun buketler, aynı gün çiçek siparişi, istanbul çiçekçi';
        if (! $existingKeywords) {
            DB::table('settings')->insert([
                'key' => 'seo_keywords',
                'value' => $targetKeywords,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } elseif (trim((string) $existingKeywords->value) === '') {
            DB::table('settings')->where('key', 'seo_keywords')->update([
                'value' => $targetKeywords,
                'updated_at' => now(),
            ]);
        }

        Cache::forget('tb_boot_settings_v1');
        Cache::forget('tb_boot_settings_v2');
        GuestPageCache::flushAll();
    }

    public function down(): void
    {
        // Intentionally left non-destructive for live SEO metadata.
    }
};
