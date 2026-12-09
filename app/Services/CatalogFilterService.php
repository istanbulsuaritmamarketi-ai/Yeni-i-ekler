<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class CatalogFilterService
{
    public const DESIGN_TYPES = [
        'buket' => ['label' => 'Çiçek Buketi', 'terms' => ['Buket']],
        'vazo' => ['label' => 'Vazoda Çiçek', 'terms' => ['Vazo', 'Cam']],
        'saksi' => ['label' => 'Saksı & Orkide', 'terms' => ['Saksı', 'Orkide']],
        'aranjman' => ['label' => 'Özel Aranjman', 'terms' => ['Aranjman', 'Tasarım', 'Kalp']],
        'set' => ['label' => 'Ayıcıklı Hediye Seti', 'terms' => ['Ayıcık', 'Peluş', 'Set']],
    ];

    public const OCCASIONS = [
        'ask' => ['label' => 'Sevgi & Aşk', 'terms' => ['Gül', 'Kalp', 'Aşk', 'Sevgi', 'Kırmızı']],
        'dogum-gunu' => ['label' => 'Doğum Günü', 'terms' => ['Papatya', 'Gerbera', 'Renkli', 'Orkide', 'Doğum', 'Kasımpatı']],
        'yeni-yil' => ['label' => 'Yeni Yıl & Kokina', 'terms' => ['Kokina', 'Yeni Yıl', 'Kozalak']],
        'yildonumu' => ['label' => 'Yıldönümü', 'terms' => ['Kırmızı Gül', 'VIP', 'Kalp', 'Orkide']],
        'yeni-is' => ['label' => 'Yeni İş & Terfi', 'terms' => ['Orkide', 'Kraliyet', 'Saksı', 'Yeni İş', 'Çelenk']],
        'gecmis-olsun' => ['label' => 'Geçmiş Olsun', 'terms' => ['Papatya', 'Beyaz', 'Kır', 'Lilyum', 'Geçmiş Olsun']],
        'tebrik' => ['label' => 'Açılış & Kutlama', 'terms' => ['Özel', 'VIP', 'Gül', 'Açılış', 'Çelenk']],
    ];

    public const COLORS = [
        'kirmizi' => ['label' => 'Kırmızı', 'swatch' => '#dc2626', 'terms' => ['Kırmızı']],
        'beyaz' => ['label' => 'Beyaz', 'swatch' => '#f8fafc', 'terms' => ['Beyaz']],
        'pembe' => ['label' => 'Pembe', 'swatch' => '#ec4899', 'terms' => ['Pembe', 'Fuşya']],
        'mor' => ['label' => 'Mor / Lila', 'swatch' => '#9333ea', 'terms' => ['Mor', 'Lila', 'Lavanta']],
        'turuncu' => ['label' => 'Turuncu / Sarı', 'swatch' => '#f59e0b', 'terms' => ['Portakal', 'Turuncu', 'Sarı']],
        'siyah' => ['label' => 'Siyah Gold Seri', 'swatch' => '#0f172a', 'terms' => ['Siyah', 'Gold']],
    ];

    public const BUDGET_PRESETS = [
        ['key' => '0-1500', 'label' => '0 - 1.500 ₺', 'min' => 0, 'max' => 1500],
        ['key' => '1500-2500', 'label' => '1.500 - 2.500 ₺', 'min' => 1500, 'max' => 2500],
        ['key' => '2500-4000', 'label' => '2.500 - 4.000 ₺', 'min' => 2500, 'max' => 4000],
        ['key' => '4000+', 'label' => '4.000 ₺+', 'min' => 4000, 'max' => null],
    ];

    public const POPULAR_SEARCH_TERMS = [
        'Orkide',
        'Kokina',
        'Gül Buketi',
        'Papatya',
        'Vazoda Gül',
        'Doğum Günü',
        'Çelenk',
    ];

    public const SORT_OPTIONS = [
        'popular' => 'Önerilen Sıralama',
        'price_desc' => 'Azalan Fiyat',
        'price_asc' => 'Artan Fiyat',
        'discount_desc' => 'En Yüksek İndirim',
        'newest' => 'En Yeniler',
        'best_selling' => 'Çok Satılanlar',
        'name' => 'İsme Göre (A-Z)',
    ];

    /**
     * Ortak katalog filtre ve sıralama sorgusunu uygular.
     */
    public function apply(Builder $query, Request $request, ?Category $lockedCategory = null): Builder
    {
        $query->with(['category', 'images'])
            ->withCount('approvedReviews as approved_reviews_count')
            ->withAvg('approvedReviews as approved_reviews_avg', 'rating');

        if ($request->filled('search')) {
            $term = trim((string) $request->input('search'));
            $query->where(function (Builder $q) use ($term) {
                $q->where('name', 'like', "%{$term}%")
                    ->orWhere('short_description', 'like', "%{$term}%")
                    ->orWhere('description', 'like', "%{$term}%")
                    ->orWhere('custom_badge', 'like', "%{$term}%")
                    ->orWhereHas('category', fn (Builder $cq) => $cq->where('name', 'like', "%{$term}%"));
            });
        }

        if (! $lockedCategory) {
            $categorySlugs = array_filter((array) $request->input('categories', []));
            if ($request->filled('category')) {
                $categorySlugs[] = (string) $request->input('category');
            }
            if (! empty($categorySlugs)) {
                $query->whereHas('category', fn (Builder $cq) => $cq->whereIn('slug', $categorySlugs));
            }
        }

        if ($request->filled('badge')) {
            $badge = (string) $request->input('badge');
            $query->where('custom_badge', 'like', "%{$badge}%");
        }

        $this->applyKeywordGroup($query, (array) $request->input('design_types', []), self::DESIGN_TYPES);
        $this->applyKeywordGroup($query, (array) $request->input('occasions', []), self::OCCASIONS);
        $this->applyKeywordGroup($query, (array) $request->input('colors', []), self::COLORS);

        if ($request->filled('min_price')) {
            $this->applyEffectivePriceBound($query, '>=', (float) $request->input('min_price'));
        }

        if ($request->filled('max_price')) {
            $this->applyEffectivePriceBound($query, '<=', (float) $request->input('max_price'));
        }

        if ($request->boolean('same_day')) {
            $query->where('in_stock', true)->where('same_day_delivery', true);
        }

        match ($request->get('sort', 'popular')) {
            'price_asc' => $query->orderByRaw('CAST(COALESCE(campaign_price, price) AS DECIMAL(12,2)) ASC'),
            'price_desc' => $query->orderByRaw('CAST(COALESCE(campaign_price, price) AS DECIMAL(12,2)) DESC'),
            'discount_desc' => $query->orderByRaw('CASE WHEN campaign_price IS NOT NULL AND campaign_price < price THEN (CAST(price AS DECIMAL(12,2)) - CAST(campaign_price AS DECIMAL(12,2))) / CAST(price AS DECIMAL(12,2)) ELSE 0 END DESC'),
            'best_selling' => $query->orderByRaw("CASE WHEN custom_badge LIKE '%Çok Satan%' THEN 0 ELSE 1 END ASC")->latest()->orderByDesc('id'),
            'name' => $query->orderBy('name', 'asc'),
            default => $query->latest()->orderByDesc('id'),
        };

        return $query;
    }

    /**
     * Filter by effective price using typed columns so SQLite text affinity never breaks numeric bounds.
     */
    private function applyEffectivePriceBound(Builder $query, string $operator, float $amount): void
    {
        $query->where(function (Builder $priceQuery) use ($operator, $amount) {
            $priceQuery->where(function (Builder $discounted) use ($operator, $amount) {
                $discounted->whereNotNull('campaign_price')
                    ->whereColumn('campaign_price', '<', 'price')
                    ->where('campaign_price', $operator, $amount);
            })->orWhere(function (Builder $regular) use ($operator, $amount) {
                $regular->where(function (Builder $noDiscount) {
                    $noDiscount->whereNull('campaign_price')
                        ->orWhereColumn('campaign_price', '>=', 'price');
                })->where('price', $operator, $amount);
            });
        });
    }

    private function applyKeywordGroup(Builder $query, array $selectedKeys, array $definitions): void
    {
        $terms = collect($selectedKeys)
            ->map(fn ($key) => $definitions[$key]['terms'] ?? [])
            ->flatten()
            ->unique()
            ->values();

        if ($terms->isEmpty()) {
            return;
        }

        $query->where(function (Builder $q) use ($terms) {
            foreach ($terms as $term) {
                $q->orWhere('name', 'like', "%{$term}%")
                    ->orWhere('short_description', 'like', "%{$term}%")
                    ->orWhereHas('category', fn (Builder $cq) => $cq->where('name', 'like', "%{$term}%"));
            }
        });
    }
}
