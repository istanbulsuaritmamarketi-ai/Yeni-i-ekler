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

    /**
     * Determine whether a product belongs to the Part3 external catalog import (`s146.webp` and above).
     */
    public static function isPart3Product(Product $product): bool
    {
        if (preg_match('/(?:^|\/)s(\d+)\.webp$/i', (string) $product->image_path, $matches)) {
            return (int) $matches[1] >= 146;
        }

        return false;
    }

    /**
     * Extract short studio image code (e.g. `s124`) for stable cross-environment product matching.
     */
    public static function extractStudioCode(?string $imagePath): ?string
    {
        if (preg_match('/(?:^|\/)(s\d+)\.webp$/i', (string) $imagePath, $matches)) {
            return strtolower($matches[1]);
        }

        return null;
    }

    /**
     * Interleave own workshop/admin products first alongside external Part3 items up to a strict limit.
     *
     * @param  Collection<int, Product>  $products
     * @return Collection<int, Product>
     */
    public static function interleaveOwnAndPart3(Collection $products, int $limit, int $ownTarget): Collection
    {
        $own = $products->filter(fn (Product $p) => ! self::isPart3Product($p))->values();
        $part3 = $products->filter(fn (Product $p) => self::isPart3Product($p))->values();

        $ownQuota = min($ownTarget, $own->count());
        $part3Quota = min(max(0, $limit - $ownQuota), $part3->count());

        $ownPool = $own->take($ownQuota)->values();
        $part3Pool = $part3->take($part3Quota)->values();

        // Fill shortfall if one side has fewer items than requested
        $remaining = $limit - ($ownPool->count() + $part3Pool->count());
        if ($remaining > 0) {
            if ($own->count() > $ownPool->count()) {
                $ownPool = $ownPool->concat($own->slice($ownPool->count(), $remaining))->values();
                $remaining = $limit - ($ownPool->count() + $part3Pool->count());
            }
            if ($remaining > 0 && $part3->count() > $part3Pool->count()) {
                $part3Pool = $part3Pool->concat($part3->slice($part3Pool->count(), $remaining))->values();
            }
        }

        $result = collect();
        $oi = 0;
        $pi = 0;
        $ownPerPart3 = $part3Pool->isNotEmpty()
            ? max(1, (int) ceil($ownPool->count() / $part3Pool->count()))
            : $limit;

        while ($result->count() < $limit && ($oi < $ownPool->count() || $pi < $part3Pool->count())) {
            for ($k = 0; $k < $ownPerPart3 && $oi < $ownPool->count() && $result->count() < $limit; $k++) {
                $result->push($ownPool[$oi++]);
            }
            if ($pi < $part3Pool->count() && $result->count() < $limit) {
                $result->push($part3Pool[$pi++]);
            }
        }

        return $result->take($limit)->values();
    }

    /**
     * Build a balanced 20-product homepage showcase (12 own/admin products + 8 popular Part3 entries),
     * matching across live title/slug edits via studio image codes and custom uploads.
     *
     * @return Collection<int, Product>
     */
    public static function pickBalancedOwnAndPart3Showcase(int $limit = 20, int $ownTarget = 12): Collection
    {
        $wreathIds = Category::where('slug', 'acilis-ve-merasim-celenkleri')->pluck('id')->all();

        $all = Product::where('is_active', true)
            ->when(! empty($wreathIds), fn ($q) => $q->whereNotIn('category_id', $wreathIds))
            ->get();

        $preferredOwnCodes = array_flip([
            's124', 's101', 's123', 's005', 's126', 's042',
            's105', 's122', 's018', 's102', 's119', 's049',
        ]);
        $preferredPart3Codes = array_flip([
            's209', 's205', 's186', 's200', 's146', 's216', 's210', 's212',
        ]);

        $sortedOwn = $all
            ->filter(fn (Product $p) => ! self::isPart3Product($p))
            ->sort(function (Product $a, Product $b) use ($preferredOwnCodes): int {
                $aCustom = ! str_starts_with((string) $a->image_path, 'studio-products/');
                $bCustom = ! str_starts_with((string) $b->image_path, 'studio-products/');
                if ($aCustom !== $bCustom) {
                    return $aCustom ? -1 : 1;
                }

                $aCode = self::extractStudioCode($a->image_path);
                $bCode = self::extractStudioCode($b->image_path);
                $aRank = $aCode !== null && isset($preferredOwnCodes[$aCode]) ? $preferredOwnCodes[$aCode] : 999;
                $bRank = $bCode !== null && isset($preferredOwnCodes[$bCode]) ? $preferredOwnCodes[$bCode] : 999;
                if ($aRank !== $bRank) {
                    return $aRank <=> $bRank;
                }

                $aExpensive = (float) $a->price >= 4000 ? 1 : 0;
                $bExpensive = (float) $b->price >= 4000 ? 1 : 0;
                if ($aExpensive !== $bExpensive) {
                    return $aExpensive <=> $bExpensive;
                }

                return $b->id <=> $a->id;
            })
            ->values();

        $sortedPart3 = $all
            ->filter(fn (Product $p) => self::isPart3Product($p))
            ->sort(function (Product $a, Product $b) use ($preferredPart3Codes): int {
                $aCode = self::extractStudioCode($a->image_path);
                $bCode = self::extractStudioCode($b->image_path);
                $aRank = $aCode !== null && isset($preferredPart3Codes[$aCode]) ? $preferredPart3Codes[$aCode] : 999;
                $bRank = $bCode !== null && isset($preferredPart3Codes[$bCode]) ? $preferredPart3Codes[$bCode] : 999;
                if ($aRank !== $bRank) {
                    return $aRank <=> $bRank;
                }

                return (float) $a->price <=> (float) $b->price;
            })
            ->values();

        return self::interleaveOwnAndPart3($sortedOwn->concat($sortedPart3), $limit, $ownTarget);
    }
}
