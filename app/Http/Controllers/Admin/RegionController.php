<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Region;
use App\Services\RegionShippingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RegionController extends Controller
{
    private function flushRegionCaches(): void
    {
        RegionShippingService::clearCaches();
    }
    /**
     * 30 Büyükşehir Listesi
     */
    protected array $metropolitanCities = [
        'Adana', 'Ankara', 'Antalya', 'Aydın', 'Balıkesir', 'Bursa', 'Denizli', 'Diyarbakır',
        'Erzurum', 'Eskişehir', 'Gaziantep', 'Hatay', 'İstanbul', 'İzmir', 'Kahramanmaraş',
        'Kayseri', 'Kocaeli', 'Konya', 'Malatya', 'Manisa', 'Mardin', 'Mersin', 'Muğla',
        'Ordu', 'Sakarya', 'Samsun', 'Şanlıurfa', 'Tekirdağ', 'Trabzon', 'Van',
    ];

    /**
     * İstanbul Merkezli Bölge, Teslimat Durumu & Kurye Tarifesi Yönetimi
     */
    public function index(Request $request)
    {
        $cityStats = Region::select(
            'city',
            DB::raw('COUNT(*) as total_count'),
            DB::raw('SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active_count')
        )
            ->groupBy('city')
            ->orderBy('city')
            ->get()
            ->keyBy('city');

        $showAllCities = $request->boolean('show_all_cities')
            || ($request->filled('city') && ! in_array($request->input('city'), ['İstanbul', 'all'], true))
            || $request->input('city') === 'all';

        // İstanbul özel sayaçları (ekran varsayılan olarak sadece İstanbul odaklı)
        $istanbulTotal = Region::where('city', 'İstanbul')->count();
        $istanbulActive = Region::where('city', 'İstanbul')->where('is_active', true)->count();
        $istanbulFreeCount = Region::where('city', 'İstanbul')->where('is_active', true)->where('delivery_fee', '<=', 0)->count();
        $istanbulPaidCount = Region::where('city', 'İstanbul')->where('is_active', true)->where('delivery_fee', '>', 0)->count();
        $outsideIstanbulCount = Region::where('city', '!=', 'İstanbul')->count();
        $outsideIstanbulActive = Region::where('city', '!=', 'İstanbul')->where('is_active', true)->count();

        $totalCities = $cityStats->count();
        $totalDistricts = Region::count();
        $activeDistricts = Region::where('is_active', true)->count();
        $inactiveDistricts = $totalDistricts - $activeDistricts;

        // Filtre parametreleri
        $search = trim((string) $request->input('q', ''));
        $statusFilter = $request->input('status', 'all');
        $quickFilter = $request->input('quick_filter', 'all');
        $selectedCity = $request->input('city');

        if (! $selectedCity && (! $search || ! $showAllCities)) {
            $selectedCity = 'İstanbul';
        }

        $query = Region::query();

        if (! $showAllCities) {
            $query->where('city', 'İstanbul');
        } elseif ($selectedCity && $selectedCity !== 'all' && ! $search) {
            $query->where('city', $selectedCity);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('city', 'like', "%{$search}%");
            });
        }

        if ($statusFilter === 'active') {
            $query->where('is_active', true);
        } elseif ($statusFilter === 'inactive') {
            $query->where('is_active', false);
        }

        match ($quickFilter) {
            'free' => $query->where('is_active', true)->where('delivery_fee', '<=', 0),
            'paid' => $query->where('is_active', true)->where('delivery_fee', '>', 0),
            'basaksehir' => $query->where('name', 'like', 'Başakşehir%'),
            'kucukcekmece' => $query->where('name', 'like', 'Küçükçekmece%'),
            'buyukcekmece' => $query->where('name', 'like', 'Büyükçekmece%'),
            'inactive' => $query->where('is_active', false),
            default => null,
        };

        $regions = $query
            ->orderByRaw('CASE WHEN is_active = 1 THEN 0 ELSE 1 END')
            ->orderBy('delivery_fee')
            ->orderBy('name')
            ->get();

        $shippingSlogan = RegionShippingService::slogan();
        $shippingDescription = RegionShippingService::description();

        return view('admin.regions.index', compact(
            'regions',
            'cityStats',
            'selectedCity',
            'search',
            'statusFilter',
            'quickFilter',
            'showAllCities',
            'istanbulTotal',
            'istanbulActive',
            'istanbulFreeCount',
            'istanbulPaidCount',
            'outsideIstanbulCount',
            'outsideIstanbulActive',
            'totalCities',
            'totalDistricts',
            'activeDistricts',
            'inactiveDistricts',
            'shippingSlogan',
            'shippingDescription'
        ));
    }

    /**
     * Tekil İlçe Aç/Kapat (AJAX ve Klasik İstek Desteği)
     */
    public function toggle(Request $request, Region $region)
    {
        if ($request->has('status')) {
            $region->is_active = $request->boolean('status');
        } else {
            $region->is_active = ! $region->is_active;
        }

        $region->save();

        $this->flushRegionCaches();

        $statusText = $region->is_active ? 'teslimata açıldı' : 'teslimata kapatıldı';
        $message = "{$region->city} / {$region->name} ilçesi {$statusText}.";

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'is_active' => $region->is_active,
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);
    }

    /**
     * Belirli Bir İlin Tüm İlçelerini Toplu Aç/Kapat
     */
    public function toggleCity(Request $request)
    {
        $request->validate([
            'city' => 'required|string|max:100',
            'status' => 'required|boolean',
        ]);

        $city = $request->input('city');
        $status = $request->boolean('status');

        $affected = Region::where('city', $city)->update(['is_active' => $status]);

        $this->flushRegionCaches();

        $statusText = $status ? 'teslimata açıldı' : 'teslimata kapatıldı';

        return back()->with('success', "{$city} iline ait {$affected} ilçe başarıyla {$statusText}.");
    }

    /**
     * Tüm Türkiye Genelinde Hızlı Hazır Ayarlar (Toplu İşlem)
     */
    public function toggleAll(Request $request)
    {
        $request->validate([
            'action' => 'required|in:all_active,all_inactive,metropolitan,only_istanbul',
        ]);

        $action = $request->input('action');

        switch ($action) {
            case 'only_istanbul':
                Region::where('city', 'İstanbul')->update(['is_active' => true]);
                Region::where('city', '!=', 'İstanbul')->update(['is_active' => false]);
                $message = 'Sadece İstanbul ilçeleri teslimata açıldı, diğer tüm iller kapatıldı.';
                break;

            case 'all_active':
                Region::query()->update(['is_active' => true]);
                $message = 'Tüm Türkiye genelindeki 81 il ve tüm ilçeler teslimata açıldı.';
                break;

            case 'all_inactive':
                Region::query()->update(['is_active' => false]);
                $message = 'Tüm Türkiye genelindeki ilçeler teslimata kapatıldı.';
                break;

            case 'metropolitan':
                Region::whereIn('city', $this->metropolitanCities)->update(['is_active' => true]);
                Region::whereNotIn('city', $this->metropolitanCities)->update(['is_active' => false]);
                $message = '30 Büyükşehir teslimata açıldı, diğer iller kapatıldı.';
                break;
        }

        $this->flushRegionCaches();

        return back()->with('success', $message);
    }

    /**
     * Yeni İlçe Ekle
     */
    public function store(Request $request)
    {
        $request->validate([
            'city' => 'required|string|max:100',
            'name' => 'required|string|max:100',
            'free_shipping_threshold' => 'nullable|numeric|min:0',
            'delivery_fee' => 'nullable|numeric|min:0',
            'courier_cost' => 'nullable|numeric|min:0',
        ]);

        $pricing = [
            'is_active' => true,
            'free_shipping_threshold' => (float) ($request->input('free_shipping_threshold') ?? 0),
            'delivery_fee' => (float) ($request->input('delivery_fee') ?? 0),
            'courier_cost' => (float) ($request->input('courier_cost') ?? 0),
        ];

        $region = Region::firstOrCreate(
            ['city' => $request->city, 'name' => $request->name],
            $pricing
        );

        if (! $region->wasRecentlyCreated) {
            $region->update($pricing);
        }

        $this->flushRegionCaches();

        return back()->with('success', "{$request->city} - {$request->name} bölgesi sisteme eklendi.");
    }

    /**
     * Bölge bazlı ücretsiz gönderim sınırı, müşteri ücreti ve kurye maliyetini güncelle
     */
    public function updatePricing(Request $request, Region $region)
    {
        $validated = $request->validate([
            'free_shipping_threshold' => 'required|numeric|min:0',
            'delivery_fee' => 'required|numeric|min:0',
            'courier_cost' => 'required|numeric|min:0',
        ]);

        $region->update([
            'free_shipping_threshold' => (float) $validated['free_shipping_threshold'],
            'delivery_fee' => (float) $validated['delivery_fee'],
            'courier_cost' => (float) $validated['courier_cost'],
        ]);

        $this->flushRegionCaches();

        $msg = "{$region->name} tarifesi güncellendi (Limit: ₺{$validated['free_shipping_threshold']}, Ücret: ₺{$validated['delivery_fee']}, Maliyet: ₺{$validated['courier_cost']}).";

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $msg,
                'region' => [
                    'id' => $region->id,
                    'free_shipping_threshold' => (float) $region->free_shipping_threshold,
                    'delivery_fee' => (float) $region->delivery_fee,
                    'courier_cost' => (float) $region->courier_cost,
                ],
            ]);
        }

        return back()->with('success', $msg);
    }

    /**
     * Ödeme Sayfası Gönderim Ücreti Slogan ve Açıklama Kaydet
     */
    public function saveShippingSlogan(Request $request)
    {
        $validated = $request->validate([
            'region_shipping_slogan' => 'required|string|max:255',
            'region_shipping_description' => 'required|string|max:1000',
        ]);

        \App\Models\Setting::set('region_shipping_slogan', trim($validated['region_shipping_slogan']));
        \App\Models\Setting::set('region_shipping_description', trim($validated['region_shipping_description']));

        return redirect()->route('admin.regions.index')->with('success', 'Gönderim ücreti slogan ve açıklaması güncellendi.');
    }

    /**
     * Eski Update Metodu (Geriye Uyumluluk İçin)
     */
    public function update(Request $request, Region $region)
    {
        $region->update([
            'is_active' => $request->has('is_active'),
        ]);

        $this->flushRegionCaches();

        return redirect()->route('admin.regions.index', ['city' => $region->city])->with('success', 'Bölge durumu güncellendi.');
    }

    /**
     * Hızlı Kurye / VIP Teslimat Ayarları ve Ek Ücretini Kaydet
     */
    public function saveExpressSettings(Request $request)
    {
        $request->validate([
            'express_courier_fee' => 'required|numeric|min:0',
            'express_courier_title' => 'required|string|max:255',
            'express_courier_subtitle' => 'nullable|string|max:500',
        ]);

        \App\Models\Setting::set('express_courier_active', $request->has('express_courier_active') ? '1' : '0');
        \App\Models\Setting::set('express_courier_fee', (string) $request->express_courier_fee);
        \App\Models\Setting::set('express_courier_title', $request->express_courier_title);
        \App\Models\Setting::set('express_courier_subtitle', $request->express_courier_subtitle ?? '');

        return redirect()->route('admin.regions.index')->with('success', 'Hızlı Kurye / VIP Teslimat ayarları ve ek ücreti başarıyla güncellendi.');
    }

    /**
     * İlçe Sil
     */
    public function destroy(Region $region)
    {
        $city = $region->city;
        $name = $region->name;

        $region->delete();

        $this->flushRegionCaches();

        return redirect()->route('admin.regions.index', ['city' => $city])->with('success', "{$city} / {$name} silindi.");
    }
}

