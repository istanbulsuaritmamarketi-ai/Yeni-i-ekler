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
        'ask' => ['label' => 'Sevgi & Aşk', 'terms' => ['Gül', 'Kalp', 'Aşk', 'Kırmızı']],
        'dogum-gunu' => ['label' => 'Doğum Günü', 'terms' => ['Papatya', 'Gerbera', 'Renkli', 'Orkide', 'Doğum']],
        'yildonumu' => ['label' => 'Yıldönümü', 'terms' => ['Kırmızı Gül', 'VIP', 'Kalp', 'Orkide']],
        'yeni-is' => ['label' => 'Yeni İş & Terfi', 'terms' => ['Orkide', 'Kraliyet', 'Saksı']],
        'gecmis-olsun' => ['label' => 'Geçmiş Olsun', 'terms' => ['Papatya', 'Beyaz', 'Kır']],
        'tebrik' => ['label' => 'Açılış & Kutlama', 'terms' => ['Özel', 'VIP', 'Gül']],
    ];

    public const COLORS = [
        'kirmizi' => ['label' => 'Kırmızı', 'swatch' => '#dc2626', 'terms' => ['Kırmızı']],
        'beyaz' => ['label' => 'Beyaz', 'swatch' => '#f8fafc', 'terms' => ['Beyaz']],
        'pembe' => ['label' => 'Pembe', 'swatch' => '#ec4899', 'terms' => ['Pembe', 'Fuşya']],
        'mor' => ['label' => 'Mor / Lila', 'swatch' => '#9333ea', 'terms' => ['Mor', 'Lila', 'Lavanta']],
        'turuncu' => ['label' => 'Turuncu / Sarı', 'swatch' => '#f59e0b', 'terms' => ['Portakal', 'Turuncu', 'Sarı']],
        'siyah' => ['label' => 'Siyah Gold Seri', 'swatch' => '#0f172a', 'terms' => ['Siyah', 'Gold']],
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
        $query->with('category')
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
            $min = (float) $request->input('min_price');
            $query->whereRaw('COALESCE(campaign_price, price) >= ?', [$min]);
        }

        if ($request->filled('max_price')) {
            $max = (float) $request->input('max_price');
            $query->whereRaw('COALESCE(campaign_price, price) <= ?', [$max]);
        }

        match ($request->get('sort', 'popular')) {
            'price_asc' => $query->orderByRaw('COALESCE(campaign_price, price) ASC'),
            'price_desc' => $query->orderByRaw('COALESCE(campaign_price, price) DESC'),
            'discount_desc' => $query->orderByRaw('CASE WHEN campaign_price IS NOT NULL AND campaign_price < price THEN (price - campaign_price) / price ELSE 0 END DESC'),
            'best_selling' => $query->orderByRaw("CASE WHEN custom_badge LIKE '%Çok Satan%' THEN 0 ELSE 1 END ASC")->latest(),
            'name' => $query->orderBy('name', 'asc'),
            default => $query->latest(),
        };

        return $query;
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
