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

    /**
     * Popüler hızlı teslimat noktaları (arama kutusu boşken gösterilir).
     */
    public function popularLocations(): array
    {
        $defaults = [
            ['label' => 'Caferağa / Moda, Kadıköy', 'subtitle' => 'Kadıköy / İstanbul', 'district' => 'Kadıköy', 'city' => 'İstanbul', 'type' => 'Semt'],
            ['label' => 'Nişantaşı, Şişli', 'subtitle' => 'Şişli / İstanbul', 'district' => 'Şişli', 'city' => 'İstanbul', 'type' => 'Semt'],
            ['label' => 'Etiler / Levent, Beşiktaş', 'subtitle' => 'Beşiktaş / İstanbul', 'district' => 'Beşiktaş', 'city' => 'İstanbul', 'type' => 'Semt'],
            ['label' => 'Acıbadem / Altunizade, Üsküdar', 'subtitle' => 'Üsküdar / İstanbul', 'district' => 'Üsküdar', 'city' => 'İstanbul', 'type' => 'Semt'],
            ['label' => 'Batı Ataşehir Finans Merkezi', 'subtitle' => 'Ataşehir / İstanbul', 'district' => 'Ataşehir', 'city' => 'İstanbul', 'type' => 'Plaza / İş Merkezi'],
            ['label' => 'Ataköy / Florya, Bakırköy', 'subtitle' => 'Bakırköy / İstanbul', 'district' => 'Bakırköy', 'city' => 'İstanbul', 'type' => 'Semt'],
        ];

        return collect($defaults)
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
                    'display_label' => $item['label'] . ', ' . $region->city,
                ];
            })
            ->filter()
            ->values()
            ->all();
    }

    /**
     * Hibrit arama:
     * 1) Yerel Mahalle/Hastane/AVM/Okul + 974 Aktif İlçe
     * 2) Cadde/sokak/adres aramalarında veya az eşleşmede Google Places API (varsa) veya hızlı Photon + Nominatim TR
     */
    public function search(string $rawQuery, bool $addressMode = false): array
    {
        $query = trim($rawQuery);
        if (mb_strlen($query) < 2) {
            return $this->popularLocations();
        }

        $normQ = self::normalize($query);
        $regions = $this->getActiveRegionsCached();
        $results = collect();

        // 1. Yerel POI & Mahalle indeksi eşleşmeleri
        foreach (config('turkish_pois.entries', []) as $poi) {
            $haystack = self::normalize($poi['label'] . ' ' . $poi['subtitle'] . ' ' . $poi['district'] . ' ' . $poi['city'] . ' ' . $poi['type']);
            if (str_contains($haystack, $normQ)) {
                $region = $this->matchRegion($regions, $poi['district'], $poi['city']);
                if ($region) {
                    $results->push([
                        'region_id' => $region->id,
                        'city' => $region->city,
                        'district' => $region->name,
                        'label' => $poi['label'],
                        'subtitle' => $poi['subtitle'],
                        'type' => $poi['type'],
                        'display_label' => $poi['label'] . ' — ' . $region->name . '/' . $region->city,
                        'full_address' => $poi['label'] . ', ' . $region->name . ' / ' . $region->city,
                        'source' => 'local',
                        'score' => str_starts_with(self::normalize($poi['label']), $normQ) ? 10 : 5,
                    ]);
                }
            }
        }

        // 2. Doğrudan İl / İlçe eşleşmeleri (974 ilçe - yinelenmeyen)
        $seenRegions = [];
        foreach ($regions as $reg) {
            $regKey = self::normalize($reg->name . '|' . $reg->city);
            if (isset($seenRegions[$regKey])) {
                continue;
            }
            $regNorm = self::normalize($reg->name . ' ' . $reg->city);
            if (str_contains($regNorm, $normQ)) {
                $seenRegions[$regKey] = true;
                $isIst = self::normalize($reg->city) === 'istanbul';
                $results->push([
                    'region_id' => $reg->id,
                    'city' => $reg->city,
                    'district' => $reg->name,
                    'label' => $reg->name . ' / ' . $reg->city,
                    'subtitle' => ($isIst ? 'İstanbul Tüm Mahalleler — Aynı Gün Kurye' : $reg->city . ' Teslimat Bölgesi'),
                    'type' => 'İlçe',
                    'display_label' => $reg->name . ', ' . $reg->city,
                    'full_address' => $reg->name . ' / ' . $reg->city,
                    'source' => 'local',
                    'score' => str_starts_with(self::normalize($reg->name), $normQ) ? 9 : 4,
                ]);
            }
        }

        $results = $results
            ->sortByDesc('score')
            ->unique(fn ($item) => self::normalize($item['display_label']))
            ->take(10)
            ->values();

        // 3. Cadde/sokak/adres araması veya az yerel sonuçta Google Places / hızlı Photon + Nominatim zenginleştirmesi
        $looksLikeStreetAddress = $addressMode
            || str_contains($normQ, ' ')
            || (bool) preg_match('/\d/', $normQ)
            || (bool) preg_match('/\b(mah|mahalle|cad|cadde|sok|sokak|sk|blv|bulvar|no|apt|site|plaza|hastane|avm|okul)\b/', $normQ);

        if (mb_strlen($query) >= 3 && ($looksLikeStreetAddress || $results->count() < 5)) {
            $external = $this->searchExternalWithCache($query, $regions);
            if ($addressMode && ! empty($external)) {
                $merged = collect($external)->concat($results);
                $results = $merged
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
        $regions = $this->getActiveRegionsCached();
        $googleKey = $this->resolveGoogleApiKey();
        $rLat = round($lat, 4);
        $rLng = round($lng, 4);
        $cacheKey = 'loc_rev_' . md5(($googleKey !== '' ? 'gp_' : 'osm_') . $rLat . '_' . $rLng);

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
        $cacheKey = 'loc_ext_v2_' . md5(($googleKey !== '' ? 'gp_' : 'osm_') . self::normalize($query));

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
                if (! $region) {
                    continue;
                }
                $cleanFull = preg_replace('/,\s*(Türkiye|Turkey)$/iu', '', $desc) ?: $desc;
                $mapped[] = [
                    'region_id' => $region->id,
                    'city' => $region->city,
                    'district' => $region->name,
                    'label' => $main,
                    'subtitle' => $secondary,
                    'type' => 'Google Haritalar',
                    'display_label' => $main . ' — ' . $region->name . '/' . $region->city,
                    'full_address' => trim($cleanFull),
                    'source' => 'google_places',
                    'score' => 8,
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
                    'limit' => 6,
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

                $streetPart = trim(implode(' ', array_filter([$props['street'] ?? null, $props['housenumber'] ?? null])));
                $mainLabel = trim((string) ($props['name'] ?? '')) ?: ($streetPart ?: $region->name);
                $fullParts = array_values(array_unique(array_filter([
                    $props['name'] ?? null,
                    $streetPart ?: null,
                    $props['district'] ?? null,
                    $region->name . ' / ' . $region->city,
                ])));

                $mapped[] = [
                    'region_id' => $region->id,
                    'city' => $region->city,
                    'district' => $region->name,
                    'label' => $mainLabel,
                    'subtitle' => trim(implode(', ', array_filter([$streetPart && $streetPart !== $mainLabel ? $streetPart : null, $region->name . ' / ' . $region->city]))),
                    'type' => $streetPart ? 'Cadde / Adres' : 'Harita Noktası',
                    'display_label' => $mainLabel . ', ' . $region->name . '/' . $region->city,
                    'full_address' => implode(', ', $fullParts),
                    'lat' => isset($coords[1]) ? (float) $coords[1] : null,
                    'lng' => isset($coords[0]) ? (float) $coords[0] : null,
                    'source' => 'photon',
                    'score' => 7,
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

            return [
                'region_id' => $region->id,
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
            ];
        } catch (\Throwable) {
            return null;
        }
    }

    private function reverseWithNominatim(float $lat, float $lng, Collection $regions): ?array
    {
        if (app()->runningUnitTests()) {
            $first = $regions->first();
            if (! $first) {
                return null;
            }

            return [
                'region_id' => $first->id,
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

            return [
                'region_id' => $region->id,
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
                ->withHeaders(['User-Agent' => 'TazeBuketler/1.0 (destek@tazebuketler.com)'])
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

                $localName = $addr['neighbourhood'] ?? $addr['suburb'] ?? $addr['quarter'] ?? $addr['road'] ?? ($row['name'] ?: $region->name);
                $typeLabel = match ($row['type'] ?? '') {
                    'hospital', 'clinic' => 'Hastane',
                    'mall', 'supermarket' => 'AVM',
                    'university', 'school', 'college' => 'Okul',
                    default => 'Mahalle / Nokta',
                };

                $mapped[] = [
                    'region_id' => $region->id,
                    'city' => $region->city,
                    'district' => $region->name,
                    'label' => $localName,
                    'subtitle' => $region->name . ' / ' . $region->city,
                    'type' => $typeLabel,
                    'display_label' => $localName . ', ' . $region->name . '/' . $region->city,
                    'score' => 3,
                ];
            }

            return $mapped;
        } catch (\Throwable $e) {
            return [];
        }
    }

    private function getActiveRegionsCached(): Collection
    {
        $rows = Cache::remember('active_regions_location_v2', 3600, function () {
            return Region::where('is_active', true)
                ->orderByRaw('CASE WHEN UPPER(SUBSTR(name, 1, 1)) = SUBSTR(name, 1, 1) THEN 0 ELSE 1 END')
                ->orderBy('city')
                ->orderBy('name')
                ->get(['id', 'city', 'name'])
                ->map(fn ($r) => [
                    'id' => (int) $r->id,
                    'city' => (string) $r->city,
                    'name' => (string) $r->name,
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

        return $regions->first(function ($r) use ($normText) {
            return mb_strlen($r->name) >= 3 && str_contains($normText, self::normalize($r->name));
        });
    }
}
