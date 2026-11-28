<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\PriceSnapshot;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BatchPriceController extends Controller
{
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
            'action_type' => ['required', 'in:percentage,fixed'],
            'action_value' => ['required', 'numeric', 'min:0.01', 'max:10000'],
            'category_id' => ['nullable', 'exists:categories,id'],
        ], [
            'title.required' => 'Lütfen bu fiyat değişikliği için bir başlık giriniz (Örn: Anneler Günü %20 Zam).',
            'action_value.required' => 'Lütfen artış miktarını veya yüzdesini giriniz.',
        ]);

        // Halihazırda aktif bir snapshot varsa uyar
        $existingActive = PriceSnapshot::where('status', 'active')->first();
        if ($existingActive) {
            return back()->withErrors([
                'title' => "Şu anda '{$existingActive->title}' isimli aktif bir özel gün fiyatlandırması devrededir. Yeni bir fiyat artışı uygulamadan önce lütfen mevcut fiyatları geri alınız.",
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

        $actionType = $validated['action_type'];
        $actionValue = (float) $validated['action_value'];

        DB::transaction(function () use ($validated, $products, $actionType, $actionValue) {
            $snapshotData = [];

            foreach ($products as $product) {
                // Destek: price veya base_price sütun kontrolü
                $oldBase = (float) ($product->price ?? $product->base_price ?? 0);
                $oldCamp = $product->campaign_price !== null ? (float) $product->campaign_price : null;

                if ($actionType === 'percentage') {
                    $multiplier = 1 + ($actionValue / 100);
                    $newBase = round($oldBase * $multiplier, 2);
                    $newCamp = $oldCamp !== null ? round($oldCamp * $multiplier, 2) : null;
                } else {
                    $newBase = round($oldBase + $actionValue, 2);
                    $newCamp = $oldCamp !== null ? round($oldCamp + $actionValue, 2) : null;
                }

                $snapshotData[] = [
                    'product_id' => $product->id,
                    'name' => $product->name,
                    'old_base_price' => $oldBase,
                    'old_campaign_price' => $oldCamp,
                    'new_base_price' => $newBase,
                    'new_campaign_price' => $newCamp,
                ];

                $updateData = ['campaign_price' => $newCamp];
                if (isset($product->price)) {
                    $updateData['price'] = $newBase;
                }
                if (isset($product->base_price)) {
                    $updateData['base_price'] = $newBase;
                }

                $product->update($updateData);
            }

            PriceSnapshot::create([
                'title' => $validated['title'],
                'special_occasion' => $validated['special_occasion'] ?? null,
                'action_type' => $actionType,
                'action_value' => $actionValue,
                'category_id' => $validated['category_id'] ?? null,
                'snapshot_data' => $snapshotData,
                'status' => 'active',
                'user_id' => auth()->id(),
                'applied_at' => now(),
            ]);
        });

        return redirect()
            ->route('admin.prices.index')
            ->with('status', '🌸 Özel gün fiyat artışı başarıyla uygulandı ve kayıt altına alındı.');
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
                    $product->update($updateData);
                }
            }

            $snapshot->update([
                'status' => 'rolled_back',
                'rolled_back_at' => now(),
            ]);
        });

        return redirect()
            ->route('admin.prices.index')
            ->with('status', "'{$snapshot->title}' fiyat artışı geri alındı, eski fiyatlar başarıyla yüklendi.");
    }
}
