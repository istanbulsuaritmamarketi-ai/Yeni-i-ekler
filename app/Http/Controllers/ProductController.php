<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Region;
use App\Services\CatalogFilterService;
use App\Services\LocationSearchService;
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

    public function locationSearch(Request $request, LocationSearchService $locationSearch)
    {
        $q = (string) $request->query('q', '');
        $addressMode = $request->query('mode') === 'address';

        return response()->json([
            'results' => $locationSearch->search($q, $addressMode),
            'provider' => $locationSearch->activeProvider(),
        ]);
    }

    public function locationReverse(Request $request, LocationSearchService $locationSearch)
    {
        $validated = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $result = $locationSearch->reverseGeocode((float) $validated['lat'], (float) $validated['lng']);
        if (! $result || ($result['deliverable'] ?? true) === false) {
            return response()->json([
                'ok' => false,
                'deliverable' => false,
                'message' => $result['unavailable_reason'] ?? 'Konumunuza uygun teslimat bölgesi eşleştirilemedi.',
            ], 404);
        }

        return response()->json([
            'ok' => true,
            'result' => $result,
        ]);
    }

    public function setDeliveryRegion(Request $request)
    {
        $request->validate([
            'region_id' => ['required', 'integer', \Illuminate\Validation\Rule::exists('regions', 'id')->where('is_active', true)],
            'display_label' => ['nullable', 'string', 'max:255'],
            'neighborhood' => ['nullable', 'string', 'max:255'],
            'full_address' => ['nullable', 'string', 'max:500'],
        ], [
            'region_id.exists' => 'Seçilen ilçe veya adres şu anda teslimata ve siparişe kapalıdır.',
        ]);

        $region = Region::findOrFail($request->region_id);
        $defaultLabel = $region->name . '/' . ($region->city ?: 'İstanbul');
        $displayLabel = trim((string) $request->input('display_label')) ?: $defaultLabel;

        $flowerDelivery = session()->get('flower_delivery', []);
        $flowerDelivery['region_id'] = $region->id;
        $flowerDelivery['city'] = $region->city ?: 'İstanbul';
        $flowerDelivery['district'] = $region->name;
        $flowerDelivery['recipient_district'] = $displayLabel;
        if ($request->filled('neighborhood')) {
            $flowerDelivery['neighborhood'] = trim((string) $request->input('neighborhood'));
        }
        if ($request->filled('full_address')) {
            $flowerDelivery['full_address'] = trim((string) $request->input('full_address'));
        }
        session()->put('flower_delivery', $flowerDelivery);

        if ($request->wantsJson()) {
            return response()->json([
                'status' => 'success',
                'region_id' => $region->id,
                'label' => $displayLabel,
                'city' => $flowerDelivery['city'],
                'district' => $flowerDelivery['district'],
                'delivery_fee' => (float) ($region->delivery_fee ?? 0),
                'free_shipping_threshold' => (float) ($region->free_shipping_threshold ?? 0),
            ]);
        }

        return back()->with('success', 'Teslimat bölgesi güncellendi: ' . $displayLabel);
    }

    public function favorites()
    {
        return view('favorites');
    }

    public function searchPreview(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $popularTerms = CatalogFilterService::POPULAR_SEARCH_TERMS;

        if (mb_strlen($q) >= 2) {
            $products = Product::where('is_active', true)
                ->with(['category', 'images'])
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
                    ->with(['category', 'images'])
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
            ->with(['category', 'images'])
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
            'image_url' => $p->featured_card_src,
            'category_name' => $p->category->name ?? 'Taze Çiçek',
            'badge' => $p->custom_badge,
            'price' => (float) $p->price,
            'campaign_price' => $p->campaign_price ? (float) $p->campaign_price : null,
            'effective_price' => (float) $p->effective_price,
            'discount_percent' => $p->discount_percent,
        ];
    }
}
