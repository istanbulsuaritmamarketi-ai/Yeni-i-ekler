<?php

namespace Tests\Feature;

use App\Models\FeatureFlag;
use App\Models\Order;
use App\Models\Product;
use App\Models\Region;
use App\Models\Setting;
use App\Models\User;
use App\Services\LocationSearchService;
use App\Services\RegionShippingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RegionShippingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        FeatureFlag::updateOrCreate(['key' => 'online_sales'], ['name' => 'Online Satış', 'is_enabled' => true]);
    }

    public function test_only_configured_istanbul_regions_are_active_and_tariffs_match_pdf(): void
    {
        $this->assertSame(0, Region::where('city', '!=', 'İstanbul')->where('is_active', true)->count());
        $this->assertGreaterThan(800, Region::where('city', '!=', 'İstanbul')->count());

        // Kapalı olması gereken İstanbul ilçeleri
        foreach (['Çatalca', 'Ataşehir', 'Pendik', 'Tuzla', 'Sultanbeyli', 'Şile', 'Adalar'] as $closedName) {
            $reg = Region::where('city', 'İstanbul')->where('name', $closedName)->firstOrFail();
            $this->assertFalse((bool) $reg->is_active, "{$closedName} teslimata kapalı olmalıdır.");
        }

        // Esenyurt merkez ve yakın komşular her tutarda ücretsiz
        foreach ([
            'Esenyurt',
            'Avcılar',
            'Beylikdüzü',
            'Büyükçekmece (Merkez)',
            'Başakşehir - Bahçeşehir (1. & 2. Kısım / Gölet)',
            'Başakşehir - Boğazköy',
        ] as $freeName) {
            $reg = Region::where('city', 'İstanbul')->where('name', $freeName)->firstOrFail();
            $this->assertTrue((bool) $reg->is_active);
            $this->assertSame(0.0, $reg->calculateShippingFee(450));
            $this->assertSame(0.0, $reg->calculateShippingFee(2500));
        }

        // PDF & Esenler / alt semt tarifeleri ve >= limit kuralı
        $checks = [
            ['Küçükçekmece (Merkez)', 1500, 150, 235],
            ['Küçükçekmece - Sefaköy', 1500, 175, 250],
            ['Başakşehir (Merkez / Etaplar)', 1500, 180, 255],
            ['Başakşehir - İkitelli OSB / Mall of İstanbul', 1500, 150, 227],
            ['Büyükçekmece - Mimaroba', 1500, 150, 249],
            ['Büyükçekmece - Sinanoba', 1500, 150, 249],
            ['Büyükçekmece - Kumburgaz', 1500, 200, 344],
            ['Esenler', 1500, 180, 279],
            ['Kadıköy', 1500, 350, 483],
            ['Ümraniye', 1500, 380, 543],
            ['Maltepe', 2000, 450, 659],
            ['Kartal', 2000, 500, 729],
            ['Beykoz', 2000, 500, 702],
            ['Sancaktepe', 2000, 500, 724],
            ['Çekmeköy', 2000, 500, 673],
        ];

        foreach ($checks as [$name, $threshold, $fee, $cost]) {
            $reg = Region::where('city', 'İstanbul')->where('name', $name)->firstOrFail();
            $this->assertTrue((bool) $reg->is_active);
            $this->assertSame((float) $cost, (float) $reg->courier_cost);
            $this->assertSame((float) $fee, $reg->calculateShippingFee($threshold - 1));
            $this->assertSame(0.0, $reg->calculateShippingFee($threshold));
        }
    }

    public function test_checkout_charges_region_shipping_and_express_and_shows_slogan_only_on_checkout(): void
    {
        $product = Product::where('is_active', true)->where('in_stock', true)->firstOrFail();
        $kadikoy = Region::where('city', 'İstanbul')->where('name', 'Kadıköy')->firstOrFail();
        $admin = User::where('is_admin', true)->firstOrFail();

        // Ürün ve sepet sayfasında slogan görünmemeli ve limit altındayken "Ücretsiz" yazmamalı
        $productHtml = $this->withSession([
            'flower_delivery' => [
                'region_id' => $kadikoy->id,
                'recipient_district' => 'Kadıköy / İstanbul',
            ],
        ])->get(route('product.show', $product->slug))
            ->assertStatus(200)
            ->getContent();
        $this->assertStringNotContainsString(RegionShippingService::DEFAULT_SLOGAN, $productHtml);

        $cartHtml = $this->withSession([
            'cart' => [
                $product->id => [
                    'id' => $product->id,
                    'name' => $product->name,
                    'price' => 1000.00,
                    'quantity' => 1,
                    'image' => $product->image_path,
                ],
            ],
            'flower_delivery' => [
                'region_id' => $kadikoy->id,
                'recipient_district' => 'Kadıköy / İstanbul',
            ],
        ])->get(route('cart.index'))
            ->assertStatus(200)
            ->getContent();
        $this->assertStringNotContainsString(RegionShippingService::DEFAULT_SLOGAN, $cartHtml);
        $this->assertStringNotContainsString('ÜCRETSİZ', $cartHtml);

        // Ödeme sayfasında slogan ve açıklama görünmeli
        $checkoutHtml = $this->withSession([
            'checkout_guest' => true,
            'cart' => [
                $product->id => [
                    'id' => $product->id,
                    'name' => $product->name,
                    'price' => 1000.00,
                    'quantity' => 1,
                    'image' => $product->image_path,
                ],
            ],
            'flower_delivery' => [
                'region_id' => $kadikoy->id,
                'recipient_district' => 'Kadıköy / İstanbul',
            ],
        ])->get(route('checkout'))
            ->assertStatus(200)
            ->getContent();
        $this->assertStringContainsString(RegionShippingService::DEFAULT_SLOGAN, $checkoutHtml);
        $this->assertStringContainsString('bizzat kendimiz hazırlıyoruz', $checkoutHtml);

        // Kadıköy 1000 TL (< 1500) + VIP Hızlı Kurye (+150) => 350 bölge + 150 VIP = toplam 1500 TL
        Setting::set('express_courier_active', '1');
        Setting::set('express_courier_fee', '150');

        $this->withSession([
            'checkout_guest' => true,
            'cart' => [
                $product->id => [
                    'id' => $product->id,
                    'name' => $product->name,
                    'price' => 1000.00,
                    'quantity' => 1,
                    'image' => $product->image_path,
                ],
            ],
        ])->post(route('checkout.process'), [
            'customer_name' => 'Kadikoy Alicisi',
            'customer_phone' => '05321112233',
            'address' => 'Moda Cad. No: 12',
            'region_id' => $kadikoy->id,
            'delivery_type' => 'express',
            'payment_method' => 'paytr',
        ])->assertRedirect();

        $paidOrder = Order::where('customer_name', 'Kadikoy Alicisi')->latest()->firstOrFail();
        $this->assertSame(350.0, (float) $paidOrder->region_shipping_fee);
        $this->assertSame(150.0, (float) $paidOrder->delivery_fee);
        $this->assertSame(483.0, (float) $paidOrder->region_courier_cost);
        $this->assertSame(1500.0, (float) $paidOrder->total_amount);

        // Admin sipariş detayında iç kurye maliyeti görünmeli, müşteri takip ekranında görünmemeli
        $this->actingAs($admin)->get(route('admin.orders.show', $paidOrder))
            ->assertStatus(200)
            ->assertSee('483,00');

        $this->get(route('order.track', ['order_number' => $paidOrder->order_number]))
            ->assertStatus(200)
            ->assertSee('350')
            ->assertDontSee('483');

        // Tam 1500 TL eşik değerinde Kadıköy bölge gönderim ücreti 0 olmalı (dahil)
        $this->withSession([
            'checkout_guest' => true,
            'cart' => [
                $product->id => [
                    'id' => $product->id,
                    'name' => $product->name,
                    'price' => 1500.00,
                    'quantity' => 1,
                    'image' => $product->image_path,
                ],
            ],
        ])->post(route('checkout.process'), [
            'customer_name' => 'Esik Ustası',
            'customer_phone' => '05324445566',
            'address' => 'Moda Cad. No: 20',
            'region_id' => $kadikoy->id,
            'delivery_type' => 'standard',
            'payment_method' => 'paytr',
        ])->assertRedirect();

        $thresholdOrder = Order::where('customer_name', 'Esik Ustası')->latest()->firstOrFail();
        $this->assertSame(0.0, (float) $thresholdOrder->region_shipping_fee);
        $this->assertSame(1500.0, (float) $thresholdOrder->total_amount);
    }

    public function test_new_istanbul_subregions_resolve_accurately_and_admin_can_edit_tariffs(): void
    {
        $sefakoy = Region::where('city', 'İstanbul')->where('name', 'Küçükçekmece - Sefaköy')->firstOrFail();
        $mimaroba = Region::where('city', 'İstanbul')->where('name', 'Büyükçekmece - Mimaroba')->firstOrFail();
        $kumburgaz = Region::where('city', 'İstanbul')->where('name', 'Büyükçekmece - Kumburgaz')->firstOrFail();

        LocationSearchService::clearRegionCache();

        Setting::set('google_places_api_key', 'AIzaSubregionTestKey');
        Http::fake([
            'maps.googleapis.com/*' => Http::response([
                'predictions' => [
                    [
                        'description' => 'Kartaltepe Mah., Sefaköy, Küçükçekmece/İstanbul, Türkiye',
                        'structured_formatting' => ['main_text' => 'Kartaltepe Mah.', 'secondary_text' => 'Sefaköy, Küçükçekmece/İstanbul'],
                    ],
                    [
                        'description' => 'Mimaroba Mah., Mustafa Kemal Blv., Büyükçekmece/İstanbul, Türkiye',
                        'structured_formatting' => ['main_text' => 'Mimaroba Mah.', 'secondary_text' => 'Büyükçekmece/İstanbul'],
                    ],
                    [
                        'description' => 'Celaliye Mah., Kumburgaz, Büyükçekmece/İstanbul, Türkiye',
                        'structured_formatting' => ['main_text' => 'Celaliye Mah.', 'secondary_text' => 'Kumburgaz, Büyükçekmece/İstanbul'],
                    ],
                ],
            ], 200),
        ]);

        $results = $this->getJson(route('api.locationSearch', ['q' => 'Mimaroba', 'mode' => 'address']))
            ->assertStatus(200)
            ->json('results');

        $rSef = collect($results)->first(fn ($r) => str_contains($r['full_address'] ?? '', 'Sefaköy'));
        $rMim = collect($results)->first(fn ($r) => str_contains($r['full_address'] ?? '', 'Mimaroba Mah.'));
        $rKum = collect($results)->first(fn ($r) => str_contains($r['full_address'] ?? '', 'Kumburgaz'));

        $this->assertSame($sefakoy->id, (int) ($rSef['region_id'] ?? 0));
        $this->assertSame(175.0, (float) ($rSef['delivery_fee'] ?? -1));
        $this->assertSame($mimaroba->id, (int) ($rMim['region_id'] ?? 0));
        $this->assertSame($kumburgaz->id, (int) ($rKum['region_id'] ?? 0));

        // Admin paneli varsayılan olarak sadece İstanbul gösterir (İstanbul dışı 80 il gizli) ve fiyatları güncelleyebilir
        $admin = User::where('is_admin', true)->firstOrFail();
        $adminHtml = $this->actingAs($admin)->get(route('admin.regions.index'))
            ->assertStatus(200)
            ->getContent();
        $this->assertStringContainsString('Küçükçekmece - Sefaköy', $adminHtml);
        $this->assertStringContainsString('İstanbul Dışı İlleri Göster', $adminHtml);

        $this->actingAs($admin)->patchJson(route('admin.regions.updatePricing', $sefakoy), [
            'free_shipping_threshold' => 1600,
            'delivery_fee' => 190,
            'courier_cost' => 260,
        ])->assertStatus(200)->assertJson(['success' => true]);

        $sefakoy->refresh();
        $this->assertSame(1600.0, (float) $sefakoy->free_shipping_threshold);
        $this->assertSame(190.0, (float) $sefakoy->delivery_fee);
        $this->assertSame(260.0, (float) $sefakoy->courier_cost);
    }
}
