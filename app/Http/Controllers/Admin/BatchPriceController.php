<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Middleware\GuestPageCache;
use App\Models\Category;
use App\Models\PriceSnapshot;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BatchPriceController extends Controller
{
    private const MIN_PRICE_FLOOR = 1.0;

    public function index(): View
    {
        $activeSnapshot = PriceSnapshot::with(['category', 'user'])
            ->where('status', 'active')
            ->latest('id')
            ->first();

        $snapshots = PriceSnapshot::with(['category', 'user'])
            ->latest('id')
            ->paginate(15);

        $categories = Category::query()
            ->orderBy('name')
            ->get();

        $totalProductCount = Product::count();

        $catalogProducts = Product::with('category:id,name')
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get()
            ->map(fn (Product $product) => [
                'id' => (int) $product->id,
                'name' => $product->name,
                'category_id' => $product->category_id ? (int) $product->category_id : null,
                'category_name' => $product->category?->name ?? 'Genel',
                'price' => (float) ($product->price ?? $product->base_price ?? 0),
                'campaign_price' => $product->campaign_price !== null ? (float) $product->campaign_price : null,
                'is_active' => (bool) $product->is_active,
                'image_url' => $product->featured_thumb_url,
            ])
            ->values();

        return view('admin.prices.index', compact(
            'activeSnapshot',
            'snapshots',
            'categories',
            'totalProductCount',
            'catalogProducts'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'special_occasion' => ['nullable', 'string', 'max:100'],
            'direction' => ['nullable', 'in:increase,decrease'],
            'action_type' => ['required', 'in:percentage,fixed'],
            'action_value' => ['required', 'numeric', 'min:0.01', 'max:50000'],
            'show_discount' => ['nullable', 'boolean'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'scope_label' => ['nullable', 'string', 'max:180'],
            'search_query' => ['nullable', 'string', 'max:120'],
            'has_product_selection' => ['nullable', 'boolean'],
            'selected_product_ids' => ['nullable', 'array'],
            'selected_product_ids.*' => ['integer', 'exists:products,id'],
            'selected_product_ids_csv' => ['nullable', 'string'],
            'excluded_product_ids' => ['nullable', 'array'],
            'excluded_product_ids.*' => ['integer'],
        ], [
            'title.required' => 'Lütfen bu fiyat değişikliği için bir başlık giriniz (Örn: Anneler Günü %20 Zam veya Kış İndirimi %15).',
            'action_value.required' => 'Lütfen artış veya indirim miktarını/yüzdesini giriniz.',
        ]);

        $direction = $validated['direction'] ?? 'increase';
        $actionType = $validated['action_type'];
        $actionValue = (float) $validated['action_value'];
        $showDiscount = $direction === 'decrease'
            ? $request->boolean('show_discount', true)
            : false;

        if ($direction === 'decrease' && $actionType === 'percentage' && $actionValue >= 100) {
            return back()
                ->withInput()
                ->withErrors(['action_value' => 'Yüzdelik indirim oranı %100 veya daha büyük olamaz (en fazla %99 girilebilir).']);
        }

        // Halihazırda aktif bir snapshot varsa uyar
        $existingActive = PriceSnapshot::where('status', 'active')->first();
        if ($existingActive) {
            return back()->withErrors([
                'title' => "Şu anda '{$existingActive->title}' isimli aktif bir özel gün fiyatlandırması devrededir. Yeni bir fiyat değişikliği uygulamadan önce lütfen mevcut fiyatları geri alınız.",
            ]);
        }

        $selectedIds = $this->resolveProductIdList(
            $validated['selected_product_ids'] ?? null,
            $validated['selected_product_ids_csv'] ?? null
        );
        $excludedIds = collect($validated['excluded_product_ids'] ?? [])
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->values()
            ->all();

        $hasExplicitSelection = $request->boolean('has_product_selection')
            || $request->has('selected_product_ids')
            || $request->has('selected_product_ids_csv');

        if ($hasExplicitSelection) {
            $effectiveSelectedIds = empty($excludedIds)
                ? $selectedIds
                : array_values(array_diff($selectedIds, $excludedIds));

            if (empty($effectiveSelectedIds)) {
                return back()
                    ->withInput()
                    ->withErrors(['selected_product_ids' => 'Fiyat değişikliği uygulanacak en az 1 ürün seçili olmalıdır.']);
            }

            $query = Product::query()->whereIn('id', $effectiveSelectedIds);
        } else {
            $query = Product::query();
            if (! empty($validated['category_id'])) {
                $query->where('category_id', $validated['category_id']);
            }
            $searchQuery = trim((string) ($validated['search_query'] ?? ''));
            if ($searchQuery !== '') {
                $query->where(function ($q) use ($searchQuery) {
                    $q->where('name', 'like', '%' . $searchQuery . '%')
                        ->orWhereHas('category', fn ($catQ) => $catQ->where('name', 'like', '%' . $searchQuery . '%'));
                });
            }
            if (! empty($excludedIds)) {
                $query->whereNotIn('id', $excludedIds);
            }
        }

        $products = $query->get();

        if ($products->isEmpty()) {
            return back()
                ->withInput()
                ->withErrors(['category_id' => 'Seçilen arama, kategori veya hariç tutma kriterine uygun ürün bulunamadı.']);
        }

        $resolvedScopeLabel = trim((string) ($validated['scope_label'] ?? ''));
        if ($resolvedScopeLabel === '') {
            if (! empty($validated['search_query'])) {
                $resolvedScopeLabel = 'Arama: "' . trim((string) $validated['search_query']) . '" (' . $products->count() . ' Ürün)';
            } elseif (! empty($excludedIds) || $hasExplicitSelection) {
                $catName = ! empty($validated['category_id'])
                    ? (Category::where('id', $validated['category_id'])->value('name') ?? 'Kategori')
                    : 'Özel Seçim';
                $resolvedScopeLabel = $catName . ' (' . $products->count() . ' Ürün)';
            }
        }

        DB::transaction(function () use ($validated, $products, $direction, $actionType, $actionValue, $showDiscount, $resolvedScopeLabel) {
            $snapshotData = [];

            foreach ($products as $product) {
                $oldBase = (float) ($product->price ?? $product->base_price ?? 0);
                $oldCamp = $product->campaign_price !== null ? (float) $product->campaign_price : null;

                [$newBase, $newCamp] = $this->computeAdjustedPricePair(
                    $oldBase,
                    $oldCamp,
                    $direction,
                    $actionType,
                    $actionValue,
                    $showDiscount
                );

                $oldVariants = is_array($product->variants) ? $product->variants : null;
                $newVariants = $this->adjustVariants(
                    $oldVariants,
                    $direction,
                    $actionType,
                    $actionValue,
                    $showDiscount
                );

                $snapshotData[] = [
                    'product_id' => $product->id,
                    'name' => $product->name,
                    'old_base_price' => $oldBase,
                    'old_campaign_price' => $oldCamp,
                    'new_base_price' => $newBase,
                    'new_campaign_price' => $newCamp,
                    'old_variants' => $oldVariants,
                    'new_variants' => $newVariants,
                ];

                $updateData = ['campaign_price' => $newCamp];
                if (isset($product->price)) {
                    $updateData['price'] = $newBase;
                }
                if (isset($product->base_price)) {
                    $updateData['base_price'] = $newBase;
                }
                if ($oldVariants !== null) {
                    $updateData['variants'] = $newVariants;
                }

                $product->update($updateData);
            }

            PriceSnapshot::create([
                'title' => $validated['title'],
                'special_occasion' => $validated['special_occasion'] ?? null,
                'action_type' => $actionType,
                'direction' => $direction,
                'show_discount' => $showDiscount,
                'action_value' => $actionValue,
                'category_id' => $validated['category_id'] ?? null,
                'scope_label' => $resolvedScopeLabel !== '' ? $resolvedScopeLabel : null,
                'snapshot_data' => $snapshotData,
                'status' => 'active',
                'user_id' => auth()->id(),
                'applied_at' => now(),
            ]);
        });

        $this->flushPricingCaches();

        $statusMessage = match (true) {
            $direction === 'decrease' && $showDiscount => '🏷️ Toplu indirim (vitrinlerde indirim rozeti ve çizili fiyat açık) başarıyla uygulandı.',
            $direction === 'decrease' => '💸 Toplu fiyat düşüşü (indirim etiketi gizli, net fiyat) başarıyla uygulandı.',
            default => '🌸 Özel gün fiyat artışı başarıyla uygulandı ve kayıt altına alındı.',
        };

        return redirect()
            ->route('admin.prices.index')
            ->with('status', $statusMessage);
    }

    public function rollback(PriceSnapshot $snapshot): RedirectResponse
    {
        if ($snapshot->status !== 'active') {
            return back()->withErrors(['general' => 'Bu fiyat kaydı zaten geri alınmış.']);
        }

        DB::transaction(function () use ($snapshot) {
            $items = $snapshot->snapshot_data ?? [];

            foreach ($items as $item) {
                $product = Product::find($item['product_id']);
                if ($product) {
                    $updateData = ['campaign_price' => $item['old_campaign_price']];
                    if (isset($product->price)) {
                        $updateData['price'] = $item['old_base_price'];
                    }
                    if (isset($product->base_price)) {
                        $updateData['base_price'] = $item['old_base_price'];
                    }
                    if (array_key_exists('old_variants', $item)) {
                        $updateData['variants'] = $item['old_variants'];
                    }
                    $product->update($updateData);
                }
            }

            $snapshot->update([
                'status' => 'rolled_back',
                'rolled_back_at' => now(),
            ]);
        });

        $this->flushPricingCaches();

        return redirect()
            ->route('admin.prices.index')
            ->with('status', "'{$snapshot->title}' fiyat değişikliği geri alındı, eski fiyatlar başarıyla yüklendi.");
    }

    /**
     * Compute updated list/campaign price pair for either product or variant.
     *
     * @return array{0: float, 1: ?float}
     */
    private function computeAdjustedPricePair(
        float $oldBase,
        ?float $oldCamp,
        string $direction,
        string $actionType,
        float $actionValue,
        bool $showDiscount
    ): array {
        if ($direction === 'increase') {
            $newBase = $this->adjustPriceAmount($oldBase, 'increase', $actionType, $actionValue);
            $newCamp = $oldCamp !== null
                ? $this->adjustPriceAmount($oldCamp, 'increase', $actionType, $actionValue)
                : null;

            return [$newBase, $newCamp];
        }

        $hasValidCamp = $oldCamp !== null && $oldCamp > 0 && $oldCamp < $oldBase;
        $currentSelling = $hasValidCamp ? (float) $oldCamp : $oldBase;
        $discounted = $this->adjustPriceAmount($currentSelling, 'decrease', $actionType, $actionValue);

        if ($showDiscount) {
            $newBase = round(max($oldBase, self::MIN_PRICE_FLOOR), 2);
            $newCamp = $discounted < $newBase ? $discounted : null;

            return [$newBase, $newCamp];
        }

        return [$discounted, null];
    }

    private function adjustPriceAmount(
        float $amount,
        string $direction,
        string $actionType,
        float $actionValue
    ): float {
        if ($actionType === 'percentage') {
            $multiplier = $direction === 'decrease'
                ? (1 - ($actionValue / 100))
                : (1 + ($actionValue / 100));

            $result = round($amount * $multiplier, 2);
        } else {
            $delta = $direction === 'decrease' ? -$actionValue : $actionValue;
            $result = round($amount + $delta, 2);
        }

        return max(self::MIN_PRICE_FLOOR, $result);
    }

    private function adjustVariants(
        ?array $variants,
        string $direction,
        string $actionType,
        float $actionValue,
        bool $showDiscount
    ): ?array {
        if ($variants === null || empty($variants)) {
            return $variants;
        }

        return array_map(function ($variant) use ($direction, $actionType, $actionValue, $showDiscount) {
            if (! is_array($variant) || ! isset($variant['price']) || ! is_numeric($variant['price'])) {
                return $variant;
            }

            $vBase = (float) $variant['price'];
            if ($vBase <= 0) {
                return $variant;
            }

            $vCamp = isset($variant['campaign_price']) && $variant['campaign_price'] !== '' && $variant['campaign_price'] !== null
                ? (float) $variant['campaign_price']
                : null;

            [$newBase, $newCamp] = $this->computeAdjustedPricePair(
                $vBase,
                $vCamp,
                $direction,
                $actionType,
                $actionValue,
                $showDiscount
            );

            $variant['price'] = $newBase;
            $variant['campaign_price'] = $newCamp;

            return $variant;
        }, $variants);
    }

    /**
     * @param  array<int, mixed>|null  $idArray
     * @return array<int, int>
     */
    private function resolveProductIdList(?array $idArray, ?string $idCsv): array
    {
        $source = is_array($idArray) && ! empty($idArray)
            ? $idArray
            : array_filter(array_map('trim', explode(',', (string) $idCsv)), fn ($v) => $v !== '');

        return collect($source)
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->values()
            ->all();
    }

    private function flushPricingCaches(): void
    {
        Cache::forget('flash_deal_widget_products');
        Cache::forget('search_preview_popular');
        GuestPageCache::flushAll();
    }
}
