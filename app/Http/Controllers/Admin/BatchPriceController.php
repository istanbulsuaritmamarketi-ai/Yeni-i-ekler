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

        return view('admin.prices.index', compact('activeSnapshot', 'snapshots', 'categories', 'totalProductCount'));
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

        $query = Product::query();
        if (! empty($validated['category_id'])) {
            $query->where('category_id', $validated['category_id']);
        }

        $products = $query->get();

        if ($products->isEmpty()) {
            return back()->withErrors(['category_id' => 'Seçilen kritere uygun aktif ürün bulunamadı.']);
        }

        DB::transaction(function () use ($validated, $products, $direction, $actionType, $actionValue, $showDiscount) {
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

    private function flushPricingCaches(): void
    {
        Cache::forget('flash_deal_widget_products');
        Cache::forget('search_preview_popular');
        GuestPageCache::flushAll();
    }
}
