<?php

namespace App\Services;

use App\Models\Region;
use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class RegionShippingService
{
    public const DEFAULT_SLOGAN = 'Bayiden değil merkezden';

    public const DEFAULT_DESCRIPTION = 'Biz çiçeklerimizin ve ürünlerimizin tazeliğinden emin olmak için başka firmalarla çalışmıyoruz bizzat kendimiz hazırlıyoruz. Bu yüzden belli bir gönderim ücreti alıyoruz.';

    public const MAX_THRESHOLD_CACHE_KEY = 'region_shipping_max_threshold_v1';

    /**
     * Esenyurt Meydan merkezli İstanbul bölge teslimat ve maliyet tarifeleri.
     * free_shipping_threshold = 0 => Her tutarda ücretsiz teslimat.
     */
    public static function istanbulTariffs(): array
    {
        return [
            // Yakın / Merkez Bölgeler (Her tutarda ücretsiz)
            'Esenyurt' => ['is_active' => true, 'threshold' => 0, 'fee' => 0, 'cost' => 0],
            'Avcılar' => ['is_active' => true, 'threshold' => 0, 'fee' => 0, 'cost' => 0],
            'Beylikdüzü' => ['is_active' => true, 'threshold' => 0, 'fee' => 0, 'cost' => 0],
            'Büyükçekmece (Merkez)' => ['is_active' => true, 'threshold' => 0, 'fee' => 0, 'cost' => 0],
            'Başakşehir - Bahçeşehir (1. & 2. Kısım / Gölet)' => ['is_active' => true, 'threshold' => 0, 'fee' => 0, 'cost' => 0],
            'Başakşehir - Boğazköy' => ['is_active' => true, 'threshold' => 0, 'fee' => 0, 'cost' => 0],

            // Başakşehir Alt Bölgeleri
            'Başakşehir - İkitelli OSB / Mall of İstanbul' => ['is_active' => true, 'threshold' => 1500, 'fee' => 150, 'cost' => 227],
            'Başakşehir (Merkez / Etaplar)' => ['is_active' => true, 'threshold' => 1500, 'fee' => 180, 'cost' => 255],
            'Başakşehir - Altınşehir / Güvercintepe / Şahintepe' => ['is_active' => true, 'threshold' => 1500, 'fee' => 180, 'cost' => 255],
            'Başakşehir - Kayaşehir / Kayabaşı & Şamlar' => ['is_active' => true, 'threshold' => 1500, 'fee' => 180, 'cost' => 255],

            // Büyükçekmece Alt Bölgeleri
            'Büyükçekmece - Mimaroba' => ['is_active' => true, 'threshold' => 1500, 'fee' => 150, 'cost' => 249],
            'Büyükçekmece - Sinanoba' => ['is_active' => true, 'threshold' => 1500, 'fee' => 150, 'cost' => 249],
            'Büyükçekmece - Kumburgaz' => ['is_active' => true, 'threshold' => 1500, 'fee' => 200, 'cost' => 344],

            // Küçükçekmece Alt Bölgeleri
            'Küçükçekmece (Merkez)' => ['is_active' => true, 'threshold' => 1500, 'fee' => 150, 'cost' => 235],
            'Küçükçekmece - Sefaköy' => ['is_active' => true, 'threshold' => 1500, 'fee' => 175, 'cost' => 250],

            // Avrupa Yakası Diğer İlçeler
            'Bağcılar' => ['is_active' => true, 'threshold' => 1500, 'fee' => 180, 'cost' => 279],
            'Esenler' => ['is_active' => true, 'threshold' => 1500, 'fee' => 180, 'cost' => 279],
            'Bakırköy' => ['is_active' => true, 'threshold' => 1500, 'fee' => 200, 'cost' => 331],
            'Bahçelievler' => ['is_active' => true, 'threshold' => 1500, 'fee' => 200, 'cost' => 279],
            'Güngören' => ['is_active' => true, 'threshold' => 1500, 'fee' => 200, 'cost' => 306],
            'Gaziosmanpaşa' => ['is_active' => true, 'threshold' => 1500, 'fee' => 200, 'cost' => 332],
            'Sultangazi' => ['is_active' => true, 'threshold' => 1500, 'fee' => 200, 'cost' => 319],
            'Bayrampaşa' => ['is_active' => true, 'threshold' => 1500, 'fee' => 200, 'cost' => 311],
            'Zeytinburnu' => ['is_active' => true, 'threshold' => 1500, 'fee' => 230, 'cost' => 348],
            'Fatih' => ['is_active' => true, 'threshold' => 1500, 'fee' => 230, 'cost' => 365],
            'Eyüpsultan' => ['is_active' => true, 'threshold' => 1500, 'fee' => 230, 'cost' => 360],
            'Kağıthane' => ['is_active' => true, 'threshold' => 1500, 'fee' => 250, 'cost' => 396],
            'Şişli' => ['is_active' => true, 'threshold' => 1500, 'fee' => 250, 'cost' => 400],
            'Beşiktaş' => ['is_active' => true, 'threshold' => 1500, 'fee' => 250, 'cost' => 445],
            'Sarıyer' => ['is_active' => true, 'threshold' => 1500, 'fee' => 300, 'cost' => 527],
            'Beyoğlu' => ['is_active' => true, 'threshold' => 1500, 'fee' => 300, 'cost' => 550],
            'Arnavutköy' => ['is_active' => true, 'threshold' => 1500, 'fee' => 300, 'cost' => 500],
            'Silivri' => ['is_active' => true, 'threshold' => 1500, 'fee' => 400, 'cost' => 539],
            'Çatalca' => ['is_active' => false, 'threshold' => 0, 'fee' => 0, 'cost' => 0],

            // Anadolu Yakası Açık İlçeler
            'Kadıköy' => ['is_active' => true, 'threshold' => 1500, 'fee' => 350, 'cost' => 483],
            'Üsküdar' => ['is_active' => true, 'threshold' => 1500, 'fee' => 350, 'cost' => 479],
            'Ümraniye' => ['is_active' => true, 'threshold' => 1500, 'fee' => 380, 'cost' => 543],
            'Maltepe' => ['is_active' => true, 'threshold' => 2000, 'fee' => 450, 'cost' => 659],
            'Kartal' => ['is_active' => true, 'threshold' => 2000, 'fee' => 500, 'cost' => 729],
            'Beykoz' => ['is_active' => true, 'threshold' => 2000, 'fee' => 500, 'cost' => 702],
            'Sancaktepe' => ['is_active' => true, 'threshold' => 2000, 'fee' => 500, 'cost' => 724],
            'Çekmeköy' => ['is_active' => true, 'threshold' => 2000, 'fee' => 500, 'cost' => 673],

            // Anadolu Yakası Kapalı İlçeler
            'Ataşehir' => ['is_active' => false, 'threshold' => 0, 'fee' => 0, 'cost' => 0],
            'Pendik' => ['is_active' => false, 'threshold' => 0, 'fee' => 0, 'cost' => 0],
            'Tuzla' => ['is_active' => false, 'threshold' => 0, 'fee' => 0, 'cost' => 0],
            'Sultanbeyli' => ['is_active' => false, 'threshold' => 0, 'fee' => 0, 'cost' => 0],
            'Şile' => ['is_active' => false, 'threshold' => 0, 'fee' => 0, 'cost' => 0],
            'Adalar' => ['is_active' => false, 'threshold' => 0, 'fee' => 0, 'cost' => 0],
        ];
    }

    public static function slogan(): string
    {
        try {
            $val = trim((string) Setting::get('region_shipping_slogan', self::DEFAULT_SLOGAN));

            return $val !== '' ? $val : self::DEFAULT_SLOGAN;
        } catch (\Throwable) {
            return self::DEFAULT_SLOGAN;
        }
    }

    public static function description(): string
    {
        try {
            $val = trim((string) Setting::get('region_shipping_description', self::DEFAULT_DESCRIPTION));

            return $val !== '' ? $val : self::DEFAULT_DESCRIPTION;
        } catch (\Throwable) {
            return self::DEFAULT_DESCRIPTION;
        }
    }

    public static function maxActiveThreshold(): float
    {
        try {
            if (! Schema::hasTable('regions') || ! Schema::hasColumn('regions', 'free_shipping_threshold')) {
                return 0.0;
            }

            return (float) Cache::remember(self::MAX_THRESHOLD_CACHE_KEY, 1800, function () {
                return (float) (Region::where('is_active', true)
                    ->where('delivery_fee', '>', 0)
                    ->max('free_shipping_threshold') ?? 0);
            });
        } catch (\Throwable) {
            return 0.0;
        }
    }

    public static function hasAnyPaidActiveRegion(): bool
    {
        try {
            if (! Schema::hasTable('regions') || ! Schema::hasColumn('regions', 'delivery_fee')) {
                return false;
            }

            return (bool) Cache::remember('region_shipping_has_paid_v1', 1800, function () {
                return Region::where('is_active', true)
                    ->where('delivery_fee', '>', 0)
                    ->exists();
            });
        } catch (\Throwable) {
            return false;
        }
    }

    public static function clearCaches(): void
    {
        Cache::forget(self::MAX_THRESHOLD_CACHE_KEY);
        Cache::forget('region_shipping_has_paid_v1');
        Cache::forget('turkey_locations_all');
        LocationSearchService::clearRegionCache();
    }

    public static function shippingMetaForRegion(?Region $region, float $amount): array
    {
        if (! $region) {
            $maxThreshold = self::maxActiveThreshold();
            $hasPaid = self::hasAnyPaidActiveRegion();
            $guaranteedFree = ! $hasPaid || ($maxThreshold > 0 && $amount >= $maxThreshold);

            return [
                'fee' => 0.0,
                'threshold' => $maxThreshold,
                'is_free' => $guaranteedFree,
                'guaranteed_free' => $guaranteedFree,
                'remaining_for_free' => 0.0,
                'courier_cost' => 0.0,
            ];
        }

        $baseFee = max(0.0, (float) ($region->delivery_fee ?? 0));
        $threshold = max(0.0, (float) ($region->free_shipping_threshold ?? 0));
        $fee = $region->calculateShippingFee($amount);
        $isFree = $fee <= 0.0;
        $remaining = (! $isFree && $threshold > 0) ? max(0.0, round($threshold - $amount, 2)) : 0.0;

        return [
            'fee' => $fee,
            'threshold' => $threshold,
            'is_free' => $isFree,
            'guaranteed_free' => $isFree,
            'remaining_for_free' => $remaining,
            'courier_cost' => max(0.0, (float) ($region->courier_cost ?? 0)),
        ];
    }

    /**
     * İstanbul ilçe/semtlerini oluşturur/birleştirir, tarifeleri uygular ve İstanbul dışını pasife çeker.
     */
    public static function syncIstanbulTariffs(): void
    {
        if (! Schema::hasTable('regions')) {
            return;
        }

        // Eksik city değerlerini İstanbul yap
        Region::whereNull('city')->orWhere('city', '')->update(['city' => 'İstanbul']);

        // Küçük harf tekrarlarını (avcılar / beylikdüzü) yabancı anahtarları koruyarak birleştir
        self::mergeDuplicateIstanbulRegion('avcılar', 'Avcılar');
        self::mergeDuplicateIstanbulRegion('beylikdüzü', 'Beylikdüzü');

        // Eski tekil ilçe adlarını Merkez alt bölgelerine dönüştür
        self::renameLegacyIstanbulRegion('Başakşehir', 'Başakşehir (Merkez / Etaplar)');
        self::renameLegacyIstanbulRegion('Küçükçekmece', 'Küçükçekmece (Merkez)');
        self::renameLegacyIstanbulRegion('Büyükçekmece', 'Büyükçekmece (Merkez)');

        $hasPricingCols = Schema::hasColumn('regions', 'free_shipping_threshold')
            && Schema::hasColumn('regions', 'delivery_fee')
            && Schema::hasColumn('regions', 'courier_cost');

        foreach (self::istanbulTariffs() as $name => $tariff) {
            $region = Region::where('city', 'İstanbul')->where('name', $name)->first();
            $attrs = ['is_active' => (bool) $tariff['is_active']];
            if ($hasPricingCols) {
                $attrs['free_shipping_threshold'] = (float) $tariff['threshold'];
                $attrs['delivery_fee'] = (float) $tariff['fee'];
                $attrs['courier_cost'] = (float) $tariff['cost'];
            }

            if ($region) {
                $region->update($attrs);
            } else {
                Region::create(array_merge(['city' => 'İstanbul', 'name' => $name], $attrs));
            }
        }

        // İstanbul dışındaki 80 ili silmeden pasife al
        Region::where('city', '!=', 'İstanbul')->update(['is_active' => false]);

        if (Schema::hasTable('settings')) {
            if (! Setting::where('key', 'region_shipping_slogan')->exists()) {
                Setting::set('region_shipping_slogan', self::DEFAULT_SLOGAN);
            }
            if (! Setting::where('key', 'region_shipping_description')->exists()) {
                Setting::set('region_shipping_description', self::DEFAULT_DESCRIPTION);
            }
        }

        self::clearCaches();
    }

    private static function renameLegacyIstanbulRegion(string $legacyName, string $targetName): void
    {
        $legacy = Region::where('city', 'İstanbul')->where('name', $legacyName)->first();
        if (! $legacy) {
            return;
        }

        $target = Region::where('city', 'İstanbul')->where('name', $targetName)->first();
        if (! $target) {
            $legacy->update(['name' => $targetName]);

            return;
        }

        self::reassignRegionReferences($legacy->id, $target->id);
        $legacy->delete();
    }

    private static function mergeDuplicateIstanbulRegion(string $duplicateExactName, string $canonicalName): void
    {
        $needle = LocationSearchService::normalize($duplicateExactName);
        $dups = Region::where('city', 'İstanbul')
            ->orderBy('id')
            ->get()
            ->filter(fn (Region $r) => LocationSearchService::normalize((string) $r->name) === $needle)
            ->values();

        if ($dups->count() <= 1) {
            return;
        }

        $canonical = $dups->first(fn (Region $r) => $r->name === $canonicalName) ?: $dups->last();
        if ($canonical->name !== $canonicalName) {
            $canonical->update(['name' => $canonicalName]);
        }

        foreach ($dups as $dup) {
            if ((int) $dup->id === (int) $canonical->id) {
                continue;
            }
            self::reassignRegionReferences($dup->id, $canonical->id);
            $dup->delete();
        }
    }

    private static function reassignRegionReferences(int $fromId, int $toId): void
    {
        foreach (['orders', 'customers', 'service_requests'] as $table) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, 'region_id')) {
                DB::table($table)->where('region_id', $fromId)->update(['region_id' => $toId]);
            }
        }
    }
}
