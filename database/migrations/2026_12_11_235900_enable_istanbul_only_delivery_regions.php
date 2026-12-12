<?php

use App\Models\Region;
use App\Services\LocationSearchService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('regions')) {
            return;
        }

        // Yalnızca İstanbul'daki tüm 39 ilçeyi açık bırak, İstanbul dışındaki tüm illeri kapat.
        Region::where('city', 'İstanbul')->update(['is_active' => true]);
        Region::where('city', '!=', 'İstanbul')->update(['is_active' => false]);

        Cache::forget('turkey_locations_all');
        LocationSearchService::clearRegionCache();
    }

    public function down(): void
    {
        // Geri almada yalnızca önbelleği temizle (önceki ilçe durumları korunur).
        Cache::forget('turkey_locations_all');
        LocationSearchService::clearRegionCache();
    }
};
