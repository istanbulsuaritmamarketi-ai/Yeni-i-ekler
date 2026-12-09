<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Collection;

class PopularShowcaseService
{
    public const SETTING_ACTIVE = 'popular_showcase_active';

    public const SETTING_EYEBROW = 'popular_showcase_eyebrow';

    public const SETTING_TITLE = 'popular_showcase_title';

    public const SETTING_COUNT = 'popular_showcase_count';

    public const SETTING_IDS = 'popular_showcase_product_ids';

    public const SETTING_SLUGS = 'popular_showcase_product_slugs';

    public static function sanitizeCount(mixed $raw, int $default = 10): int
    {
        if ($raw === null || $raw === '') {
            return $default;
        }

        return max(1, min(20, (int) $raw));
    }

    /**
     * Resolve configured showcase product IDs (using slugs as fallback if some products
     * were seeded after the migration ran, e.g. during RefreshDatabase).
     *
     * @param  array<string, mixed>  $settings
     * @return array<int, int>
     */
    public static function extractConfiguredIds(array $settings): array
    {
        $rawIds = json_decode((string) ($settings[self::SETTING_IDS] ?? '[]'), true);
        $ids = is_array($rawIds)
            ? array_values(array_unique(array_filter(array_map('intval', $rawIds), fn (int $id) => $id > 0)))
            : [];

        $rawSlugs = json_decode((string) ($settings[self::SETTING_SLUGS] ?? '[]'), true);
        if (is_array($rawSlugs) && ! empty($rawSlugs)) {
            $slugs = array_values(array_unique(array_filter(array_map('strval', $rawSlugs))));
            if (! empty($slugs)) {
                $bySlug = Product::where('is_active', true)->whereIn('slug', $slugs)->pluck('id', 'slug');
                $resolved = [];
                foreach ($slugs as $slug) {
                    if ($bySlug->has($slug)) {
                        $resolved[] = (int) $bySlug->get($slug);
                    }
                }
                if (! empty($resolved)) {
                    return array_values(array_unique($resolved));
                }
            }
        }

        return $ids;
    }

    /**
     * Resolve popular homepage showcase products in exact admin-curated order,
     * falling back to a balanced non-wreath bouquet/orchid/vase selection.
     *
     * @param  callable():\Illuminate\Database\Eloquent\Builder  $baseProductQuery
     * @param  array<string, mixed>  $settings
     */
    public static function resolveProducts(callable $baseProductQuery, array $settings): Collection
    {
        $count = self::sanitizeCount($settings[self::SETTING_COUNT] ?? 10);
        $configuredIds = array_slice(self::extractConfiguredIds($settings), 0, $count);

        $chosen = collect();
        if (! empty($configuredIds)) {
            $byId = $baseProductQuery()->whereIn('id', $configuredIds)->get()->keyBy('id');
            foreach ($configuredIds as $id) {
                if ($byId->has($id)) {
                    $chosen->push($byId->get($id));
                }
            }
        }

        if ($chosen->count() >= $count) {
            return $chosen->take($count)->values();
        }

        // Fill remaining slots with balanced non-wreath designs across main florist categories
        $needed = $count - $chosen->count();
        $excludeIds = $chosen->pluck('id')->all();
        $balanced = self::pickBalancedDefaults($baseProductQuery, $needed, $excludeIds);

        return $chosen->concat($balanced)->take($count)->values();
    }

    /**
     * Pick a visually diverse default set across bouquets, orchids, vases and seasonal flowers,
     * excluding funeral/ceremony wreaths (`acilis-ve-merasim-celenkleri`) unless nothing else exists.
     *
     * @param  callable():\Illuminate\Database\Eloquent\Builder  $baseProductQuery
     * @param  array<int, int>  $excludeIds
     */
    public static function pickBalancedDefaults(callable $baseProductQuery, int $limit, array $excludeIds = []): Collection
    {
        if ($limit <= 0) {
            return collect();
        }

        $preferredSlugs = [
            'gul-buketleri',
            'orkideler',
            'vazoda-ve-kutuda-cicekler',
            'papatya-ve-mevsim-buketleri',
            'yeni-yil',
        ];

        $categoriesBySlug = Category::whereIn('slug', $preferredSlugs)->get()->keyBy('slug');
        $pools = [];
        foreach ($preferredSlugs as $slug) {
            $cat = $categoriesBySlug->get($slug);
            if (! $cat) {
                continue;
            }
            $pools[] = $cat->scopeMatchingProductsQuery($baseProductQuery())
                ->when(! empty($excludeIds), fn ($q) => $q->whereNotIn('id', $excludeIds))
                ->orderByDesc('in_stock')
                ->orderByRaw('CASE WHEN campaign_price IS NOT NULL AND campaign_price < price THEN 0 ELSE 1 END')
                ->orderByDesc('id')
                ->take(max(4, $limit))
                ->get()
                ->values();
        }

        $picked = collect();
        $seen = array_flip($excludeIds);
        $round = 0;

        while ($picked->count() < $limit && $round < 20) {
            $addedThisRound = false;
            foreach ($pools as $pool) {
                if ($picked->count() >= $limit) {
                    break;
                }
                if (isset($pool[$round])) {
                    $prod = $pool[$round];
                    if (! isset($seen[$prod->id])) {
                        $seen[$prod->id] = true;
                        $picked->push($prod);
                        $addedThisRound = true;
                    }
                }
            }
            if (! $addedThisRound) {
                break;
            }
            $round++;
        }

        if ($picked->count() < $limit) {
            $wreathCategoryIds = Category::where('slug', 'acilis-ve-merasim-celenkleri')->pluck('id')->all();
            $fallback = $baseProductQuery()
                ->when(! empty($seen), fn ($q) => $q->whereNotIn('id', array_keys($seen)))
                ->when(! empty($wreathCategoryIds), fn ($q) => $q->orderByRaw('CASE WHEN category_id IN ('.implode(',', array_map('intval', $wreathCategoryIds)).') THEN 1 ELSE 0 END'))
                ->orderByDesc('id')
                ->take($limit - $picked->count())
                ->get();
            $picked = $picked->concat($fallback);
        }

        return $picked->take($limit)->values();
    }
}
