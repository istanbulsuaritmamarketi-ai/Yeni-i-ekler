<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Region;
use App\Services\CatalogFilterService;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index(Request $request, CatalogFilterService $filterService)
    {
        $categories = Category::where('is_active', true)->orderBy('sort_order')->get();

        $query = $filterService->apply(Product::where('is_active', true), $request);
        $products = $query->paginate(20)->withQueryString();

        return view('products', compact('products', 'categories'));
    }

    public function setDeliveryRegion(Request $request)
    {
        $request->validate([
            'region_id' => ['required', 'integer', \Illuminate\Validation\Rule::exists('regions', 'id')->where('is_active', true)],
        ]);

        $region = Region::findOrFail($request->region_id);
        $flowerDelivery = session()->get('flower_delivery', []);
        $flowerDelivery['region_id'] = $region->id;
        $flowerDelivery['recipient_district'] = $region->name . ', ' . ($region->city ?: 'İstanbul');
        session()->put('flower_delivery', $flowerDelivery);

        if ($request->wantsJson()) {
            return response()->json([
                'status' => 'success',
                'region_id' => $region->id,
                'label' => $flowerDelivery['recipient_district'],
            ]);
        }

        return back()->with('success', 'Teslimat bölgesi güncellendi: ' . $flowerDelivery['recipient_district']);
    }

    public function favorites()
    {
        return view('favorites');
    }

    public function searchPreview(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $popularTerms = ['Orkide', 'Gül Buketi', 'Papatya', 'Vazoda Gül', 'Aynı Gün', 'VIP Buket'];

        if (mb_strlen($q) >= 2) {
            $products = Product::where('is_active', true)
                ->with('category')
                ->where(function ($sub) use ($q) {
                    $sub->where('name', 'like', '%'.$q.'%')
                        ->orWhere('short_description', 'like', '%'.$q.'%')
                        ->orWhere('custom_badge', 'like', '%'.$q.'%')
                        ->orWhereHas('category', fn ($cq) => $cq->where('name', 'like', '%'.$q.'%'));
                })
                ->latest()
                ->take(8)
                ->get();
        } else {
            $products = \Illuminate\Support\Facades\Cache::remember('search_preview_popular', 300, function () {
                return Product::where('is_active', true)
                    ->with('category')
                    ->orderByRaw('CASE WHEN campaign_price IS NOT NULL THEN 0 ELSE 1 END')
                    ->latest()
                    ->take(8)
                    ->get();
            });
        }

        return response()->json([
            'popular_terms' => $popularTerms,
            'products' => $products->map(fn (Product $p) => $this->formatProductSummary($p))->values(),
        ]);
    }

    public function byIds(Request $request)
    {
        $raw = $request->query('ids', '');
        $ids = collect(is_array($raw) ? $raw : explode(',', (string) $raw))
            ->map(fn ($id) => (int) trim((string) $id))
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->take(40)
            ->values();

        if ($ids->isEmpty()) {
            return response()->json(['products' => []]);
        }

        $products = Product::where('is_active', true)
            ->with('category')
            ->whereIn('id', $ids->all())
            ->get()
            ->sortBy(fn (Product $p) => $ids->search($p->id))
            ->values();

        return response()->json([
            'products' => $products->map(fn (Product $p) => $this->formatProductSummary($p))->values(),
        ]);
    }

    private function formatProductSummary(Product $p): array
    {
        return [
            'id' => $p->id,
            'name' => $p->name,
            'slug' => $p->slug,
            'url' => route('product.show', $p->slug),
            'image_url' => $p->image_url,
            'category_name' => $p->category->name ?? 'Taze Çiçek',
            'badge' => $p->custom_badge,
            'price' => (float) $p->price,
            'campaign_price' => $p->campaign_price ? (float) $p->campaign_price : null,
            'effective_price' => (float) $p->effective_price,
            'discount_percent' => $p->discount_percent,
        ];
    }
}
