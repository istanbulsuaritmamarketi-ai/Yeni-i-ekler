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

        $merkezName = 'Başakşehir (Merkez / Etaplar)';
        $subRegions = [
            'Başakşehir - Altınşehir / Güvercintepe / Şahintepe',
            'Başakşehir - Bahçeşehir (1. & 2. Kısım / Gölet)',
            'Başakşehir - Boğazköy',
            'Başakşehir - İkitelli OSB / Mall of İstanbul',
            'Başakşehir - Kayaşehir / Kayabaşı & Şamlar',
        ];

        $parent = Region::where('name', 'Başakşehir')
            ->where(function ($q) {
                $q->where('city', 'İstanbul')
                    ->orWhereNull('city')
                    ->orWhere('city', '');
            })
            ->first();

        $merkez = Region::where('city', 'İstanbul')
            ->where('name', $merkezName)
            ->first();

        $hasIstanbul = Region::where('city', 'İstanbul')->exists();

        if (! $parent && ! $merkez && ! $hasIstanbul) {
            // Fresh unseeded database: TurkeyLocationsSeeder handles initial population.
            return;
        }

        $baseActive = (bool) ($parent?->is_active ?? $merkez?->is_active ?? false);

        // Mevcut Başakşehir kaydını silmeden (orders.region_id cascade güvenliği) Merkez alt bölgesine dönüştür.
        if ($parent && ! $merkez) {
            $parent->update([
                'city' => 'İstanbul',
                'name' => $merkezName,
            ]);
            $merkez = $parent;
        } elseif (! $merkez) {
            $merkez = Region::create([
                'city' => 'İstanbul',
                'name' => $merkezName,
                'is_active' => $baseActive,
            ]);
        }

        foreach ($subRegions as $subName) {
            Region::firstOrCreate(
                ['city' => 'İstanbul', 'name' => $subName],
                ['is_active' => $baseActive]
            );
        }

        Cache::forget('turkey_locations_all');
        LocationSearchService::clearRegionCache();
    }

    public function down(): void
    {
        // Mevcut sipariş ilişkileri (orders.region_id cascade) korunması için kayıt silinmez.
        Cache::forget('turkey_locations_all');
        LocationSearchService::clearRegionCache();
    }
};
