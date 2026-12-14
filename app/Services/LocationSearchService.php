<?php

namespace App\Services;

use App\Models\Region;
use App\Models\Setting;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class LocationSearchService
{
    /**
     * Resolve Google Places / Maps API key from Admin Settings first, then .env config.
     */
    public function resolveGoogleApiKey(): string
    {
        try {
            $dbKey = trim((string) (Setting::where('key', 'google_places_api_key')->value('value') ?? ''));
            if ($dbKey !== '') {
                return $dbKey;
            }
        } catch (\Throwable) {
            // DB unavailable during early boot
        }

        return trim((string) config('services.google_places.key', ''));
    }

    public function activeProvider(): string
    {
        return $this->resolveGoogleApiKey() !== '' ? 'google_places' : 'hybrid_free_maps';
    }
    /**
     * Türkçe karakterleri arama karşılaştırması için normalize eder.
     */
    public static function normalize(string $value): string
    {
        $map = [
            'İ' => 'i', 'I' => 'i', 'ı' => 'i',
            'Ş' => 's', 'ş' => 's',
            'Ğ' => 'g', 'ğ' => 'g',
            'Ü' => 'u', 'ü' => 'u',
            'Ö' => 'o', 'ö' => 'o',
            'Ç' => 'c', 'ç' => 'c',
        ];

        return mb_strtolower(strtr(trim($value), $map));
    }

    private const REGION_CACHE_VERSION_KEY = 'location_regions_version';

    public static function cacheVersion(): int
    {
        return (int) Cache::get(self::REGION_CACHE_VERSION_KEY, 1);
    }

    public static function clearRegionCache(): void
    {
        Cache::forget('active_regions_location_v2');
        Cache::forget('all_regions_location_v2');
        Cache::forever(self::REGION_CACHE_VERSION_KEY, self::cacheVersion() + 1);
    }

    /**
     * Popüler hızlı teslimat noktaları (arama kutusu boşken gösterilir — yalnızca açık bölgeler).
     */
    public function popularLocations(): array
    {
        $defaults = [
            ['label' => 'Esenyurt / İstanbul', 'subtitle' => 'Esenyurt / İstanbul', 'district' => 'Esenyurt', 'city' => 'İstanbul', 'type' => 'İlçe'],
            ['label' => 'Beylikdüzü / İstanbul', 'subtitle' => 'Beylikdüzü / İstanbul', 'district' => 'Beylikdüzü', 'city' => 'İstanbul', 'type' => 'İlçe'],
            ['label' => 'Avcılar / İstanbul', 'subtitle' => 'Avcılar / İstanbul', 'district' => 'Avcılar', 'city' => 'İstanbul', 'type' => 'İlçe'],
            ['label' => 'Bahçeşehir (1. & 2. Kısım / Gölet)', 'subtitle' => 'Başakşehir / İstanbul', 'district' => 'Başakşehir - Bahçeşehir (1. & 2. Kısım / Gölet)', 'city' => 'İstanbul', 'type' => 'Semt'],
            ['label' => 'Büyükçekmece / İstanbul', 'subtitle' => 'Büyükçekmece (Merkez) / İstanbul', 'district' => 'Büyükçekmece (Merkez)', 'city' => 'İstanbul', 'type' => 'İlçe'],
            ['label' => 'Caferağa / Moda, Kadıköy', 'subtitle' => 'Kadıköy / İstanbul', 'district' => 'Kadıköy', 'city' => 'İstanbul', 'type' => 'Semt'],
            ['label' => 'Etiler / Levent, Beşiktaş', 'subtitle' => 'Beşiktaş / İstanbul', 'district' => 'Beşiktaş', 'city' => 'İstanbul', 'type' => 'Semt'],
            ['label' => 'Nişantaşı, Şişli', 'subtitle' => 'Şişli / İstanbul', 'district' => 'Şişli', 'city' => 'İstanbul', 'type' => 'Semt'],
            ['label' => 'Acıbadem / Altunizade, Üsküdar', 'subtitle' => 'Üsküdar / İstanbul', 'district' => 'Üsküdar', 'city' => 'İstanbul', 'type' => 'Semt'],
            ['label' => 'Ataköy / Florya, Bakırköy', 'subtitle' => 'Bakırköy / İstanbul', 'district' => 'Bakırköy', 'city' => 'İstanbul', 'type' => 'Semt'],
        ];

        $items = collect($defaults)
            ->map(function ($item) {
                $region = $this->findRegionByNameAndCity($item['district'], $item['city']);
                if (! $region) {
                    return null;
                }

                return [
                    'region_id' => $region->id,
                    'city' => $region->city,
                    'district' => $region->name,
                    'label' => $item['label'],
                    'subtitle' => $item['subtitle'],
                    'type' => $item['type'],
                    'display_label' => $item['label'],
                    'full_address' => $item['label'],
                    'deliverable' => true,
                    'unavailable_reason' => null,
                    'delivery_fee' => (float) ($region->delivery_fee ?? 0),
                    'free_shipping_threshold' => (float) ($region->free_shipping_threshold ?? 0),
                ];
            })
            ->filter()
            ->take(6)
            ->values();

        if ($items->count() < 6) {
            $usedIds = $items->pluck('region_id')->all();
            foreach ($this->getActiveRegionsCached() as $region) {
                if (in_array($region->id, $usedIds, true)) {
                    continue;
                }
                $items->push([
                    'region_id' => $region->id,
                    'city' => $region->city,
                    'district' => $region->name,
                    'label' => $region->name . ' / ' . $region->city,
                    'subtitle' => self::normalize($region->city) === 'istanbul'
                        ? 'İstanbul Tüm Mahalleler — Aynı Gün Kurye'
                        : $region->city . ' Teslimat Bölgesi',
                    'type' => 'İlçe',
                    'display_label' => $region->name . ', ' . $region->city,
                    'full_address' => $region->name . ' / ' . $region->city,
                    'deliverable' => true,
                    'unavailable_reason' => null,
                    'delivery_fee' => (float) ($region->delivery_fee ?? 0),
                    'free_shipping_threshold' => (float) ($region->free_shipping_threshold ?? 0),
                ]);
                $usedIds[] = $region->id;
                if ($items->count() >= 6) {
                    break;
                }
            }
        }

        return $items->values()->all();
    }

    /**
     * Hibrit arama:
     * 1) Yerel Mahalle/Hastane/AVM/Okul + Açık & Kapalı İlçeler
     * 2) Cadde/sokak/adres aramalarında Google Places API (varsa) veya hızlı Photon + Nominatim TR
     *    Kapalı bölge adresleri de haritada gösterilir ancak deliverable=false ile siparişe kapatılır.
     */
    public function search(string $rawQuery, bool $addressMode = false): array
    {
        $query = trim($rawQuery);
        if (mb_strlen($query) < 2) {
            return $this->popularLocations();
        }

        $normQ = self::normalize($query);
        $activeRegions = $this->getActiveRegionsCached();
        $allRegions = $this->getAllRegionsCached();
        $results = collect();

        // 1. Yerel POI & Mahalle indeksi eşleşmeleri
        foreach (config('turkish_pois.entries', []) as $poi) {
            $haystack = self::normalize($poi['label'] . ' ' . $poi['subtitle'] . ' ' . $poi['district'] . ' ' . $poi['city'] . ' ' . $poi['type']);
            if (str_contains($haystack, $normQ)) {
                $region = $this->matchRegion($allRegions, $poi['district'], $poi['city']);
                if ($region) {
                    $deliverable = (bool) $region->is_active;
                    $results->push([
                        'region_id' => $region->id,
                        'city' => $region->city,
                        'district' => $region->name,
                        'label' => $poi['label'],
                        'subtitle' => $deliverable ? $poi['subtitle'] : ($poi['subtitle'] . ' • Teslimata Kapalı'),
                        'type' => $poi['type'],
                        'display_label' => $poi['label'] . ' — ' . $region->name . '/' . $region->city,
                        'full_address' => $poi['label'] . ', ' . $region->name . ' / ' . $region->city,
                        'source' => 'local',
                        'deliverable' => $deliverable,
                        'unavailable_reason' => $deliverable ? null : ($region->name . ' / ' . $region->city . ' bölgesi şu anda teslimata kapalıdır.'),
                        'delivery_fee' => (float) ($region->delivery_fee ?? 0),
                        'free_shipping_threshold' => (float) ($region->free_shipping_threshold ?? 0),
                        'score' => ($deliverable ? 100 : 0) + (str_starts_with(self::normalize($poi['label']), $normQ) ? 10 : 5),
                    ]);
                }
            }
        }

        // 2. Doğrudan İl / İlçe eşleşmeleri (açık ilçeler önde, kapalı ilçeler teslimat dışı etiketiyle)
        $seenRegions = [];
        foreach ($allRegions as $reg) {
            $regKey = self::normalize($reg->name . '|' . $reg->city);
            if (isset($seenRegions[$regKey])) {
                continue;
            }
            $regNorm = self::normalize($reg->name . ' ' . $reg->city);
            if (str_contains($regNorm, $normQ)) {
                $seenRegions[$regKey] = true;
                $isIst = self::normalize($reg->city) === 'istanbul';
                $deliverable = (bool) $reg->is_active;
                $exactDistrict = self::normalize($reg->name) === $normQ;
                $prefixDistrict = str_starts_with(self::normalize($reg->name), $normQ);
                $baseScore = $exactDistrict ? 12 : ($prefixDistrict ? 9 : 4);
                $results->push([
                    'region_id' => $reg->id,
                    'city' => $reg->city,
                    'district' => $reg->name,
                    'label' => $reg->name . ' / ' . $reg->city,
                    'subtitle' => $deliverable
                        ? ($isIst ? 'İstanbul Tüm Mahalleler — Aynı Gün Kurye' : $reg->city . ' Teslimat Bölgesi')
                        : ($reg->city . ' — Teslimata Kapalı Bölge'),
                    'type' => $deliverable ? 'İlçe' : 'Teslimata Kapalı',
                    'display_label' => $reg->name . ', ' . $reg->city,
                    'full_address' => $reg->name . ' / ' . $reg->city,
                    'source' => 'local',
                    'deliverable' => $deliverable,
                    'unavailable_reason' => $deliverable ? null : ($reg->name . ' / ' . $reg->city . ' bölgesi şu anda teslimata ve siparişe kapalıdır.'),
                    'delivery_fee' => (float) ($reg->delivery_fee ?? 0),
                    'free_shipping_threshold' => (float) ($reg->free_shipping_threshold ?? 0),
                    'score' => ($deliverable ? 100 : 0) + ($isIst ? 5 : 0) + $baseScore,
                ]);
            }
        }

        $results = $results
            ->sortByDesc('score')
            ->unique(fn ($item) => self::normalize($item['display_label']))
            ->take(10)
            ->values();

        // 3. Cadde/sokak/adres araması veya az açık yerel sonuçta Google Places / Photon + Nominatim zenginleştirmesi
        $looksLikeStreetAddress = $addressMode
            || str_contains($normQ, ' ')
            || (bool) preg_match('/\d/', $normQ)
            || (bool) preg_match('/\b(mah|mahalle|cad|cadde|sok|sokak|sk|blv|bulvar|no|apt|site|plaza|hastane|avm|okul)\b/', $normQ);

        $openLocalCount = $results->where('deliverable', true)->count();
        if (mb_strlen($query) >= 3 && ($looksLikeStreetAddress || $openLocalCount === 0 || $results->count() < 5)) {
            $external = $this->searchExternalWithCache($query, $allRegions);
            if ($addressMode && ! empty($external)) {
                $merged = $results->where('deliverable', true)
                    ->concat($external)
                    ->concat($results->where('deliverable', false));
                $results = $merged
                    ->sortByDesc('score')
                    ->unique(fn ($item) => self::normalize($item['full_address'] ?? $item['display_label']))
                    ->take(12)
                    ->values();
            } else {
                foreach ($external as $ext) {
                    $exists = $results->contains(fn ($r) => self::normalize($r['display_label']) === self::normalize($ext['display_label']));
                    if (! $exists && $results->count() < 12) {
                        $results->push($ext);
                    }
                }
                $results = $results->sortByDesc('score')->values();
            }
        }

        return $results->map(function ($item) {
            unset($item['score']);

            return $item;
        })->values()->all();
    }

    /**
     * GPS koordinatlarından (enlem/boylam) otomatik ilçe ve açık adres üretir.
     */
    public function reverseGeocode(float $lat, float $lng): ?array
    {
        $regions = $this->getAllRegionsCached();
        $googleKey = $this->resolveGoogleApiKey();
        $rLat = round($lat, 4);
        $rLng = round($lng, 4);
        $cacheKey = 'loc_rev_v' . self::cacheVersion() . '_' . md5(($googleKey !== '' ? 'gp_' : 'osm_') . $rLat . '_' . $rLng);

        return Cache::remember($cacheKey, 86400, function () use ($lat, $lng, $googleKey, $regions) {
            if ($googleKey !== '') {
                $gp = $this->reverseWithGoogle($lat, $lng, $googleKey, $regions);
                if ($gp) {
                    return $gp;
                }
            }

            return $this->reverseWithNominatim($lat, $lng, $regions);
        });
    }

    private function searchExternalWithCache(string $query, Collection $regions): array
    {
        $googleKey = $this->resolveGoogleApiKey();
        $cacheKey = 'loc_ext_v' . self::cacheVersion() . '_' . md5(($googleKey !== '' ? 'gp_' : 'osm_') . self::normalize($query));

        return Cache::remember($cacheKey, 86400, function () use ($query, $googleKey, $regions) {
            if ($googleKey !== '') {
                $gp = $this->queryGooglePlaces($query, $googleKey, $regions);
                if (! empty($gp)) {
                    return $gp;
                }
            }

            $photon = $this->queryPhoton($query, $regions);
            if (! empty($photon)) {
                return $photon;
            }

            return $this->queryNominatim($query, $regions);
        });
    }

    private function queryGooglePlaces(string $query, string $apiKey, Collection $regions): array
    {
        try {
            $response = Http::timeout(2)->get('https://maps.googleapis.com/maps/api/place/autocomplete/json', [
                'input' => $query,
                'components' => 'country:tr',
                'location' => '41.0082,28.9784',
                'radius' => 60000,
                'language' => 'tr',
                'key' => $apiKey,
            ]);

            if (! $response->successful()) {
                return [];
            }

            $predictions = $response->json('predictions', []);
            $mapped = [];
            foreach (array_slice($predictions, 0, 6) as $pred) {
                $desc = (string) ($pred['description'] ?? '');
                $main = (string) ($pred['structured_formatting']['main_text'] ?? $desc);
                $secondary = (string) ($pred['structured_formatting']['secondary_text'] ?? 'Türkiye');
                $region = $this->inferRegionFromText($regions, $desc);
                $cleanFull = trim(preg_replace('/,\s*(Türkiye|Turkey)$/iu', '', $desc) ?: $desc);
                $deliverable = $region ? (bool) ($region->is_active ?? false) : false;

                $mapped[] = [
                    'region_id' => $region?->id,
                    'city' => $region->city ?? '',
                    'district' => $region->name ?? '',
                    'label' => $main,
                    'subtitle' => $deliverable ? $secondary : ($secondary . ' • Teslimata Kapalı'),
                    'type' => $deliverable ? 'Google Haritalar' : 'Teslimata Kapalı',
                    'display_label' => $region ? ($main . ' — ' . $region->name . '/' . $region->city) : $cleanFull,
                    'full_address' => $cleanFull,
                    'source' => 'google_places',
                    'deliverable' => $deliverable,
                    'unavailable_reason' => $deliverable
                        ? null
                        : ($region
                            ? ($region->name . ' / ' . $region->city . ' bölgesi şu anda teslimata ve siparişe kapalıdır.')
                            : 'Bu adres açık teslimat bölgelerimiz dışındadır.'),
                    'delivery_fee' => (float) ($region->delivery_fee ?? 0),
                    'free_shipping_threshold' => (float) ($region->free_shipping_threshold ?? 0),
                    'score' => $deliverable ? 88 : 2,
                ];
            }

            return $mapped;
        } catch (\Throwable $e) {
            return [];
        }
    }

    private function queryPhoton(string $query, Collection $regions): array
    {
        if (app()->runningUnitTests()) {
            return [];
        }

        try {
            $response = Http::timeout(1.8)
                ->withHeaders(['User-Agent' => 'TazeBuketler/1.0 (tazebuketler@gmail.com)'])
                ->get('https://photon.komoot.io/api', [
                    'q' => $query,
                    'limit' => 8,
                    'lat' => 41.01,
                    'lon' => 28.97,
                    'bbox' => '25.6,35.8,44.8,42.2',
                ]);

            if (! $response->successful()) {
                return [];
            }

            $features = $response->json('features', []);
            $mapped = [];
            foreach ($features as $feat) {
                $props = $feat['properties'] ?? [];
                $coords = $feat['geometry']['coordinates'] ?? [];
                $country = strtolower((string) ($props['countrycode'] ?? ''));
                if ($country !== '' && $country !== 'tr') {
                    continue;
                }

                $districtHint = (string) ($props['district'] ?? $props['county'] ?? $props['city'] ?? '');
                $cityHint = (string) ($props['state'] ?? $props['city'] ?? '');
                $haystack = implode(', ', array_filter([
                    $props['name'] ?? null,
                    $props['street'] ?? null,
                    $props['district'] ?? null,
                    $props['county'] ?? null,
                    $props['city'] ?? null,
                    $props['state'] ?? null,
                ]));

                $region = $this->matchRegion($regions, $districtHint, $cityHint)
                    ?: $this->inferRegionFromText($regions, $haystack);

                if (! $region) {
                    continue;
                }

                $deliverable = (bool) ($region->is_active ?? false);
                $streetPart = trim(implode(' ', array_filter([$props['street'] ?? null, $props['housenumber'] ?? null])));
                $mainLabel = trim((string) ($props['name'] ?? '')) ?: ($streetPart ?: $region->name);
                $fullParts = array_values(array_unique(array_filter([
                    $props['name'] ?? null,
                    $streetPart ?: null,
                    $props['district'] ?? null,
                    $region->name . ' / ' . $region->city,
                ])));
                $sub = trim(implode(', ', array_filter([$streetPart && $streetPart !== $mainLabel ? $streetPart : null, $region->name . ' / ' . $region->city])));

                $mapped[] = [
                    'region_id' => $region->id,
                    'city' => $region->city,
                    'district' => $region->name,
                    'label' => $mainLabel,
                    'subtitle' => $deliverable ? $sub : ($sub . ' • Teslimata Kapalı'),
                    'type' => $deliverable ? ($streetPart ? 'Cadde / Adres' : 'Harita Noktası') : 'Teslimata Kapalı',
                    'display_label' => $mainLabel . ', ' . $region->name . '/' . $region->city,
                    'full_address' => implode(', ', $fullParts),
                    'lat' => isset($coords[1]) ? (float) $coords[1] : null,
                    'lng' => isset($coords[0]) ? (float) $coords[0] : null,
                    'source' => 'photon',
                    'deliverable' => $deliverable,
                    'unavailable_reason' => $deliverable ? null : ($region->name . ' / ' . $region->city . ' bölgesi şu anda teslimata ve siparişe kapalıdır.'),
                    'delivery_fee' => (float) ($region->delivery_fee ?? 0),
                    'free_shipping_threshold' => (float) ($region->free_shipping_threshold ?? 0),
                    'score' => $deliverable ? 85 : 1,
                ];
            }

            return $mapped;
        } catch (\Throwable) {
            return [];
        }
    }

    private function reverseWithGoogle(float $lat, float $lng, string $apiKey, Collection $regions): ?array
    {
        try {
            $response = Http::timeout(2.5)->get('https://maps.googleapis.com/maps/api/geocode/json', [
                'latlng' => $lat . ',' . $lng,
                'language' => 'tr',
                'key' => $apiKey,
            ]);

            if (! $response->successful()) {
                return null;
            }

            $first = $response->json('results.0');
            if (! is_array($first)) {
                return null;
            }

            $formatted = (string) ($first['formatted_address'] ?? '');
            $districtHint = '';
            $cityHint = '';
            $neighborhood = '';
            foreach ($first['address_components'] ?? [] as $comp) {
                $types = $comp['types'] ?? [];
                if (in_array('administrative_area_level_2', $types, true)) {
                    $districtHint = (string) ($comp['long_name'] ?? '');
                } elseif (in_array('administrative_area_level_1', $types, true)) {
                    $cityHint = (string) ($comp['long_name'] ?? '');
                } elseif (in_array('administrative_area_level_4', $types, true) || in_array('sublocality_level_1', $types, true)) {
                    $neighborhood = (string) ($comp['long_name'] ?? '');
                }
            }

            $region = $this->matchRegion($regions, $districtHint, $cityHint)
                ?: $this->inferRegionFromText($regions, $formatted);
            if (! $region) {
                return null;
            }

            $cleanFull = trim(preg_replace('/,\s*(Türkiye|Turkey)$/iu', '', $formatted) ?: $formatted);
            $shortLabel = $neighborhood !== '' ? $neighborhood : $region->name;
            $deliverable = (bool) ($region->is_active ?? false);

            return [
                'region_id' => $deliverable ? $region->id : null,
                'city' => $region->city,
                'district' => $region->name,
                'label' => $shortLabel,
                'subtitle' => $region->name . ' / ' . $region->city,
                'type' => 'GPS Konumu',
                'display_label' => $shortLabel . ', ' . $region->name . '/' . $region->city,
                'full_address' => $cleanFull,
                'lat' => $lat,
                'lng' => $lng,
                'source' => 'google_places',
                'deliverable' => $deliverable,
                'unavailable_reason' => $deliverable ? null : ($region->name . ' / ' . $region->city . ' bölgesi şu anda teslimata kapalıdır.'),
                'delivery_fee' => (float) ($region->delivery_fee ?? 0),
                'free_shipping_threshold' => (float) ($region->free_shipping_threshold ?? 0),
            ];
        } catch (\Throwable) {
            return null;
        }
    }

    private function reverseWithNominatim(float $lat, float $lng, Collection $regions): ?array
    {
        if (app()->runningUnitTests()) {
            $first = $regions->firstWhere('is_active', true) ?: $regions->first();
            if (! $first) {
                return null;
            }

            return [
                'region_id' => $first->is_active ? $first->id : null,
                'city' => $first->city,
                'district' => $first->name,
                'label' => 'Test Konum',
                'subtitle' => $first->name . ' / ' . $first->city,
                'type' => 'GPS Konumu',
                'display_label' => 'Test Konum, ' . $first->name . '/' . $first->city,
                'full_address' => 'Test Mah. Test Cad. No:1, ' . $first->name . ' / ' . $first->city,
                'lat' => $lat,
                'lng' => $lng,
                'source' => 'osm',
                'deliverable' => (bool) $first->is_active,
                'unavailable_reason' => $first->is_active ? null : ($first->name . ' / ' . $first->city . ' bölgesi şu anda teslimata kapalıdır.'),
                'delivery_fee' => (float) ($first->delivery_fee ?? 0),
                'free_shipping_threshold' => (float) ($first->free_shipping_threshold ?? 0),
            ];
        }

        try {
            $response = Http::timeout(2.5)
                ->withHeaders(['User-Agent' => 'TazeBuketler/1.0 (tazebuketler@gmail.com)'])
                ->get('https://nominatim.openstreetmap.org/reverse', [
                    'format' => 'jsonv2',
                    'lat' => $lat,
                    'lon' => $lng,
                    'accept-language' => 'tr',
                    'addressdetails' => 1,
                ]);

            if (! $response->successful()) {
                return null;
            }

            $row = $response->json();
            $addr = $row['address'] ?? [];
            $districtHint = (string) ($addr['town'] ?? $addr['county'] ?? $addr['city_district'] ?? $addr['district'] ?? '');
            $cityHint = (string) ($addr['province'] ?? $addr['city'] ?? $addr['state'] ?? '');
            $region = $this->matchRegion($regions, $districtHint, $cityHint)
                ?: $this->inferRegionFromText($regions, (string) ($row['display_name'] ?? ''));

            if (! $region) {
                return null;
            }

            $neighborhood = (string) ($addr['neighbourhood'] ?? $addr['suburb'] ?? $addr['quarter'] ?? '');
            $road = trim(implode(' ', array_filter([$addr['road'] ?? null, isset($addr['house_number']) ? 'No:' . $addr['house_number'] : null])));
            $fullParts = array_values(array_unique(array_filter([
                $neighborhood ?: null,
                $road ?: null,
                $region->name . ' / ' . $region->city,
            ])));
            $shortLabel = $neighborhood ?: ($road ?: $region->name);
            $deliverable = (bool) ($region->is_active ?? false);

            return [
                'region_id' => $deliverable ? $region->id : null,
                'city' => $region->city,
                'district' => $region->name,
                'label' => $shortLabel,
                'subtitle' => $region->name . ' / ' . $region->city,
                'type' => 'GPS Konumu',
                'display_label' => $shortLabel . ', ' . $region->name . '/' . $region->city,
                'full_address' => implode(', ', $fullParts),
                'lat' => $lat,
                'lng' => $lng,
                'source' => 'osm',
                'deliverable' => $deliverable,
                'unavailable_reason' => $deliverable ? null : ($region->name . ' / ' . $region->city . ' bölgesi şu anda teslimata kapalıdır.'),
                'delivery_fee' => (float) ($region->delivery_fee ?? 0),
                'free_shipping_threshold' => (float) ($region->free_shipping_threshold ?? 0),
            ];
        } catch (\Throwable) {
            return null;
        }
    }

    private function queryNominatim(string $query, Collection $regions): array
    {
        if (app()->runningUnitTests()) {
            return [];
        }

        try {
            $response = Http::timeout(1.5)
                ->withHeaders(['User-Agent' => 'TazeBuketler/1.0 (tazebuketler@gmail.com)'])
                ->get('https://nominatim.openstreetmap.org/search', [
                    'q' => $query,
                    'format' => 'jsonv2',
                    'addressdetails' => 1,
                    'countrycodes' => 'tr',
                    'accept-language' => 'tr',
                    'limit' => 6,
                ]);

            if (! $response->successful()) {
                return [];
            }

            $mapped = [];
            foreach ($response->json() as $row) {
                $addr = $row['address'] ?? [];
                $districtHint = $addr['town'] ?? $addr['county'] ?? $addr['city_district'] ?? $addr['district'] ?? '';
                $cityHint = $addr['province'] ?? $addr['city'] ?? $addr['state'] ?? '';
                $region = $this->matchRegion($regions, (string) $districtHint, (string) $cityHint)
                    ?: $this->inferRegionFromText($regions, (string) ($row['display_name'] ?? ''));

                if (! $region) {
                    continue;
                }

                $deliverable = (bool) ($region->is_active ?? false);
                $localName = $addr['neighbourhood'] ?? $addr['suburb'] ?? $addr['quarter'] ?? $addr['road'] ?? ($row['name'] ?: $region->name);
                $typeLabel = match ($row['type'] ?? '') {
                    'hospital', 'clinic' => 'Hastane',
                    'mall', 'supermarket' => 'AVM',
                    'university', 'school', 'college' => 'Okul',
                    default => 'Mahalle / Nokta',
                };
                $sub = $region->name . ' / ' . $region->city;

                $mapped[] = [
                    'region_id' => $region->id,
                    'city' => $region->city,
                    'district' => $region->name,
                    'label' => $localName,
                    'subtitle' => $deliverable ? $sub : ($sub . ' • Teslimata Kapalı'),
                    'type' => $deliverable ? $typeLabel : 'Teslimata Kapalı',
                    'display_label' => $localName . ', ' . $region->name . '/' . $region->city,
                    'full_address' => $localName . ', ' . $sub,
                    'deliverable' => $deliverable,
                    'unavailable_reason' => $deliverable ? null : ($sub . ' bölgesi şu anda teslimata ve siparişe kapalıdır.'),
                    'delivery_fee' => (float) ($region->delivery_fee ?? 0),
                    'free_shipping_threshold' => (float) ($region->free_shipping_threshold ?? 0),
                    'score' => $deliverable ? 80 : 1,
                ];
            }

            return $mapped;
        } catch (\Throwable $e) {
            return [];
        }
    }

    private function getActiveRegionsCached(): Collection
    {
        return $this->getAllRegionsCached()
            ->filter(fn ($r) => (bool) $r->is_active)
            ->values();
    }

    private function getAllRegionsCached(): Collection
    {
        $rows = Cache::remember('all_regions_location_v2', 3600, function () {
            return Region::orderByRaw('CASE WHEN is_active = 1 THEN 0 ELSE 1 END')
                ->orderByRaw("CASE WHEN city = 'İstanbul' THEN 0 ELSE 1 END")
                ->orderBy('city')
                ->orderBy('name')
                ->get(['id', 'city', 'name', 'is_active', 'free_shipping_threshold', 'delivery_fee'])
                ->map(fn ($r) => [
                    'id' => (int) $r->id,
                    'city' => (string) $r->city,
                    'name' => (string) $r->name,
                    'is_active' => (bool) $r->is_active,
                    'free_shipping_threshold' => (float) ($r->free_shipping_threshold ?? 0),
                    'delivery_fee' => (float) ($r->delivery_fee ?? 0),
                ])
                ->all();
        });

        return collect($rows)->map(fn ($r) => (object) $r);
    }

    private function findRegionByNameAndCity(string $district, string $city): ?object
    {
        return $this->matchRegion($this->getActiveRegionsCached(), $district, $city);
    }

    private function matchRegion(Collection $regions, string $district, string $city = ''): ?object
    {
        $normD = self::normalize($district);
        $normC = self::normalize($city);

        if ($normD === '') {
            return null;
        }

        if ($normC !== '') {
            $exact = $regions->first(fn ($r) => self::normalize($r->name) === $normD && str_contains(self::normalize($r->city), $normC));
            if ($exact) {
                return $exact;
            }
        }

        return $regions->first(fn ($r) => self::normalize($r->name) === $normD);
    }

    private function inferRegionFromText(Collection $regions, string $text): ?object
    {
        $normText = self::normalize($text);
        if ($normText === '') {
            return null;
        }

        $boundaryMatch = static function (string $haystack, string $needle): bool {
            if ($needle === '' || mb_strlen($needle) < 3) {
                return false;
            }

            return (bool) preg_match('/(?:^|[^a-z0-9])' . preg_quote($needle, '/') . '(?:$|[^a-z0-9])/u', $haystack);
        };

        // 1. Önce il adı da metinde geçiyorsa il + ilçe tam eşleşmesini ara (ör. Kadıköy, İstanbul)
        $cityMatched = $regions->first(function ($r) use ($normText, $boundaryMatch) {
            return $boundaryMatch($normText, self::normalize($r->city))
                && $boundaryMatch($normText, self::normalize($r->name));
        });
        if ($cityMatched) {
            return $cityMatched;
        }

        if ($basaksehirSub = $this->inferBasaksehirSubRegion($regions, $normText, $boundaryMatch)) {
            return $basaksehirSub;
        }

        // 2. Sadece ilçe adı kelime sınırıyla eşleşen ilk bölge (aktifler & İstanbul üst sırada)
        return $regions->first(fn ($r) => $boundaryMatch($normText, self::normalize($r->name)));
    }

    /**
     * Başakşehir alt bölgelerini mahalle/semt/önemli nokta bazında kesinleştirir.
     */
    private function inferBasaksehirSubRegion(Collection $regions, string $normText, callable $boundaryMatch): ?object
    {
        $hasKeyword = static function (array $needles) use ($normText, $boundaryMatch): ?string {
            foreach ($needles as $needle) {
                if ($boundaryMatch($normText, $needle)) {
                    return $needle;
                }
            }

            return null;
        };

        $findSub = static function (string $targetName) use ($regions): ?object {
            $normTarget = self::normalize($targetName);

            return $regions->first(
                fn ($r) => self::normalize((string) $r->name) === $normTarget
                    && str_contains(self::normalize((string) $r->city), 'istanbul')
            );
        };

        // 1. Boğazköy (Bahçeşehir metniyle birlikte geçse dahi öncelikli)
        if ($hasKeyword(['bogazkoy istiklal', 'bogazkoy'])) {
            return $findSub('Başakşehir - Boğazköy');
        }

        // 2. Bahçeşehir 1. & 2. Kısım / Gölet (Beşiktaş Bahçeşehir Üniversitesi istisnası korunur)
        $isBahcesehirUnivOutside = ! str_contains($normText, 'basaksehir')
            && (str_contains($normText, 'besiktas') || str_contains($normText, 'universite'));
        if (! $isBahcesehirUnivOutside && $hasKeyword([
            'bahcesehir 1 kisim',
            'bahcesehir 2 kisim',
            'bahcesehir golet',
            'pazarturk',
            'eston sehir',
            'vaditepe',
            'bahcesehir',
        ])) {
            return $findSub('Başakşehir - Bahçeşehir (1. & 2. Kısım / Gölet)');
        }

        // 3. Kayaşehir / Kayabaşı & Şamlar
        if ($hasKeyword(['kayasehir', 'kayabasi', 'fenertepe', 'samlar', 'kuzey yakasi', 'ibn haldun'])) {
            return $findSub('Başakşehir - Kayaşehir / Kayabaşı & Şamlar');
        }

        // 4. İkitelli OSB / Mall of İstanbul (Küçükçekmece İkitelli Atatürk Mah. karışmamalı)
        $isKucukcekmeceIkitelli = str_contains($normText, 'kucukcekmece') && ! str_contains($normText, 'basaksehir');
        if ($hasKeyword(['mall of istanbul', 'ikitelli osb', 'ikitelli organize', 'ziya gokalp', 'masko', 'deposite'])
            || (! $isKucukcekmeceIkitelli && $hasKeyword(['ikitelli']))) {
            return $findSub('Başakşehir - İkitelli OSB / Mall of İstanbul');
        }

        // 5. Altınşehir / Güvercintepe / Şahintepe
        if ($hasKeyword(['altinsehir', 'guvercintepe', 'sahintepe', 'yarimburgaz'])) {
            return $findSub('Başakşehir - Altınşehir / Güvercintepe / Şahintepe');
        }

        // 6. Başakşehir Merkez / Etaplar & Çam ve Sakura Şehir Hastanesi (genel fallback)
        if ($hasKeyword([
            'cam ve sakura',
            'basak mah',
            'metrokent',
            'onurkent',
            'oyakkent',
            'olimpa',
            'basaksehir 1 etap',
            'basaksehir 2 etap',
            'basaksehir 4 etap',
            'basaksehir 5 etap',
            'basaksehir mah',
            'basaksehir',
        ])) {
            return $findSub('Başakşehir (Merkez / Etaplar)');
        }

        // 7. Küçükçekmece alt bölgeleri (Sefaköy vs Merkez)
        if ($hasKeyword(['sefakoy', 'armonipark'])
            || (str_contains($normText, 'kucukcekmece') && $hasKeyword(['kartaltepe', 'kemalpasa', 'tevfikbey', 'besyol', 'feyzullah', 'inonu mah', 'sultan murat', 'sogutlucesme']))) {
            return $findSub('Küçükçekmece - Sefaköy');
        }
        if ($hasKeyword(['kucukcekmece', 'halkali', 'cennet mah', 'kanarya mah'])
            || (str_contains($normText, 'kucukcekmece') && $hasKeyword(['atakent', 'istasyon mah', 'cumhuriyet mah']))) {
            return $findSub('Küçükçekmece (Merkez)');
        }

        // 8. Büyükçekmece alt bölgeleri (Mimaroba, Sinanoba, Kumburgaz, Merkez)
        if ($hasKeyword(['mimaroba', 'ekinoba'])) {
            return $findSub('Büyükçekmece - Mimaroba');
        }
        if ($hasKeyword(['sinanoba'])) {
            return $findSub('Büyükçekmece - Sinanoba');
        }
        if ($hasKeyword(['kumburgaz', 'celaliye', 'kamiloba'])) {
            return $findSub('Büyükçekmece - Kumburgaz');
        }
        if ($hasKeyword(['buyukcekmece', 'dizdariye', 'atirus', 'alkent 2000', 'mimarsinan', 'tepecik', 'guzelce'])) {
            return $findSub('Büyükçekmece (Merkez)');
        }

        return null;
    }
}
