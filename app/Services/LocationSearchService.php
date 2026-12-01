<?php

namespace App\Services;

use App\Models\Region;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class LocationSearchService
{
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
     * 2) Az eşleşme varsa .env Google Places API (veya ücretsiz önbellekli Nominatim TR)
     */
    public function search(string $rawQuery): array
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
                    'score' => str_starts_with(self::normalize($reg->name), $normQ) ? 9 : 4,
                ]);
            }
        }

        $results = $results
            ->sortByDesc('score')
            ->unique(fn ($item) => self::normalize($item['display_label']))
            ->take(10)
            ->values();

        // 3. Google Places (opsiyonel) veya Nominatim (ücretsiz önbellekli) harici zenginleştirme
        if ($results->count() < 5 && mb_strlen($query) >= 3) {
            $external = $this->searchExternalWithCache($query, $regions);
            foreach ($external as $ext) {
                $exists = $results->contains(fn ($r) => self::normalize($r['display_label']) === self::normalize($ext['display_label']));
                if (! $exists && $results->count() < 12) {
                    $results->push($ext);
                }
            }
        }

        return $results->map(function ($item) {
            unset($item['score']);

            return $item;
        })->values()->all();
    }

    private function searchExternalWithCache(string $query, Collection $regions): array
    {
        $googleKey = config('services.google_places.key');
        $cacheKey = 'loc_ext_' . md5(($googleKey ? 'gp_' : 'nom_') . self::normalize($query));

        return Cache::remember($cacheKey, 86400, function () use ($query, $googleKey, $regions) {
            if ($googleKey) {
                return $this->queryGooglePlaces($query, $googleKey, $regions);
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
            foreach (array_slice($predictions, 0, 5) as $pred) {
                $desc = (string) ($pred['description'] ?? '');
                $main = (string) ($pred['structured_formatting']['main_text'] ?? $desc);
                $secondary = (string) ($pred['structured_formatting']['secondary_text'] ?? 'Türkiye');
                $region = $this->inferRegionFromText($regions, $desc);
                if (! $region) {
                    continue;
                }
                $mapped[] = [
                    'region_id' => $region->id,
                    'city' => $region->city,
                    'district' => $region->name,
                    'label' => $main,
                    'subtitle' => $secondary,
                    'type' => 'Adres Noktası',
                    'display_label' => $main . ' — ' . $region->name . '/' . $region->city,
                    'score' => 3,
                ];
            }

            return $mapped;
        } catch (\Throwable $e) {
            return [];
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
