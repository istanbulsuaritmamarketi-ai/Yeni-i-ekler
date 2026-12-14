<?php

namespace Tests\Feature;

use App\Models\Banner;
use App\Models\BouquetPackage;
use App\Models\BouquetRibbon;
use App\Models\BouquetSize;
use App\Models\BouquetStem;
use App\Models\Category;
use App\Models\Customer;
use App\Models\FeatureFlag;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Page;
use App\Models\PriceSnapshot;
use App\Models\Product;
use App\Models\Region;
use App\Models\Review;
use App\Models\Setting;
use App\Models\User;
use App\Support\MediaUrl;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StorefrontEnhancementsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
    }

    public function test_homepage_renders_showcases_delivery_table_faq_and_flash_deal_widget(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200)
            ->assertSee('Popüler Çiçek Tasarımları')
            ->assertSee('Aynı Gün Hızlı Teslimat')
            ->assertSee('Teslimat Seçenekleri ve Son Sipariş Saatleri')
            ->assertSee('Çiçek Siparişi Hakkında Sıkça Sorulan Sorular')
            ->assertSee('Taze İndirim!');
    }

    public function test_smart_search_preview_and_products_by_ids_endpoints(): void
    {
        $product = Product::where('is_active', true)->firstOrFail();

        $preview = $this->getJson(route('api.searchPreview', ['q' => mb_substr($product->name, 0, 5)]));
        $preview->assertStatus(200)
            ->assertJsonStructure([
                'popular_terms',
                'products' => [['id', 'name', 'slug', 'url', 'image_url', 'effective_price']],
            ]);

        $byIds = $this->getJson(route('api.productsByIds', ['ids' => (string) $product->id]));
        $byIds->assertStatus(200)
            ->assertJsonFragment(['id' => $product->id, 'slug' => $product->slug]);

        $this->get(route('favorites.index'))
            ->assertStatus(200)
            ->assertSee('Favori Çiçeklerim');
    }

    public function test_catalog_multi_filters_and_category_page_work(): void
    {
        $category = Category::where('is_active', true)->firstOrFail();

        $this->get(route('products.index', [
            'colors' => ['kirmizi'],
            'design_types' => ['buket'],
            'min_price' => 100,
            'max_price' => 10000,
            'sort' => 'price_asc',
        ]))->assertStatus(200)
            ->assertSee('Teslimat Yeri');

        $this->get(route('category.show', $category->slug))
            ->assertStatus(200)
            ->assertSee($category->name);
    }

    public function test_delivery_region_endpoint_persists_session(): void
    {
        $region = Region::where('is_active', true)->firstOrFail();

        $response = $this->postJson(route('api.setDeliveryRegion'), [
            'region_id' => $region->id,
        ]);

        $response->assertStatus(200)
            ->assertJson(['status' => 'success', 'region_id' => $region->id]);

        $this->assertEquals($region->id, session('flower_delivery.region_id'));
    }

    public function test_order_tracking_supports_order_number_and_customer_email(): void
    {
        $customer = Customer::create([
            'name' => 'Deneme Müşteri',
            'phone' => '05329998877',
            'email' => 'takip@example.com',
            'address' => 'Kadıköy Merkez',
        ]);

        $regionId = Region::where('is_active', true)->value('id');

        $order = Order::create([
            'order_number' => 'ORD-TRACKTEST1',
            'customer_id' => $customer->id,
            'customer_name' => 'Deneme Müşteri',
            'customer_phone' => '05329998877',
            'recipient_name' => 'Zeynep Kaya',
            'region_id' => $regionId,
            'address' => 'Caferağa Mah.',
            'total_amount' => 1500,
            'status' => 'Hazırlanıyor',
        ]);

        $this->get(route('order.track', [
            'order_number' => 'ORD-TRACKTEST1',
            'contact' => 'takip@example.com',
        ]))->assertStatus(200)
            ->assertSee('ORD-TRACKTEST1')
            ->assertSee('Zeynep Kaya');
    }

    public function test_hybrid_location_search_finds_neighborhoods_hospitals_and_malls(): void
    {
        $moda = $this->getJson(route('api.locationSearch', ['q' => 'Moda']));
        $moda->assertStatus(200)
            ->assertJsonFragment(['district' => 'Kadıköy']);

        $hospital = $this->getJson(route('api.locationSearch', ['q' => 'Acıbadem']));
        $hospital->assertStatus(200)
            ->assertJsonStructure(['results' => [['region_id', 'label', 'subtitle', 'type', 'display_label']]]);

        $mall = $this->getJson(route('api.locationSearch', ['q' => 'Zorlu']));
        $mall->assertStatus(200)
            ->assertJsonFragment(['district' => 'Beşiktaş']);
    }

    public function test_homepage_renders_bento_and_wide_lifestyle_banners(): void
    {
        $legacyBanner = Banner::where('position', 'grid_7')->first();
        if ($legacyBanner) {
            $legacyBanner->update(['image_path' => 'studio-products/s042.webp']);
        }

        $this->get('/')
            ->assertStatus(200)
            ->assertSee('HAFTANIN ÖZEL ÇİÇEK FIRSATLARI')
            ->assertSee('Vazoda Zarif Tasarımlar')
            ->assertSee('Sevgiliye Kırmızı Güller')
            ->assertSee('images/banners/hero-main.webp');
    }

    public function test_catalog_same_day_filter_budget_presets_and_header_popular_terms(): void
    {
        $products = Product::where('is_active', true)->where('in_stock', true)->orderByDesc('id')->take(2)->get();
        $this->assertCount(2, $products);

        $excluded = $products[0];
        $included = $products[1];
        $excluded->update(['same_day_delivery' => false]);
        $included->update(['same_day_delivery' => true]);

        $response = $this->get(route('products.index', ['same_day' => 1]));

        $response->assertStatus(200)
            ->assertSee('1.500 - 2.500 ₺')
            ->assertSee('En çok arananlar:');

        $sameDayIds = $response->viewData('products')->pluck('id');
        $this->assertTrue($sameDayIds->contains($included->id));
        $this->assertFalse($sameDayIds->contains($excluded->id));

        // Bütçe aralığı sorgusu SQLite & MySQL üzerinde doğru sayısal filtrelemeli
        $budgetResp = $this->get(route('products.index', ['min_price' => 1500, 'max_price' => 2500, 'sort' => 'price_asc']));
        $budgetResp->assertStatus(200);
        $budgetIds = $budgetResp->viewData('products')->pluck('id');
        $papatya = Product::where('slug', 'cam-vazoda-3-kirmizi-gullu-beyaz-papatya-aranjmani')->first();
        $expensive = Product::where('slug', 'siyah-gold-luks-35-kirmizi-gul-buketi')->first();
        if ($papatya) {
            $this->assertTrue($budgetIds->contains($papatya->id));
        }
        if ($expensive) {
            $this->assertFalse($budgetIds->contains($expensive->id));
        }
    }

    public function test_product_page_shows_variants_installments_real_histogram_and_stock_alternatives(): void
    {
        $this->seed(\Database\Seeders\ProductSampleVariantsSeeder::class);

        $product = Product::where('slug', 'siyah-gold-luks-35-kirmizi-gul-buketi')->firstOrFail();
        $product->reviews()->delete();

        Review::create([
            'product_id' => $product->id,
            'name' => 'Ayşe Y.',
            'rating' => 5,
            'comment' => 'Güller çok tazeydi, zamanında ulaştı.',
            'is_approved' => true,
        ]);
        Review::create([
            'product_id' => $product->id,
            'name' => 'Murat K.',
            'rating' => 4,
            'comment' => 'Paketlemesi çok özenliydi.',
            'is_approved' => true,
        ]);
        Review::create([
            'product_id' => $product->id,
            'name' => 'Gizli Onaysız',
            'rating' => 1,
            'comment' => 'Onaysız yorum gizlenmeli.',
            'is_approved' => false,
        ]);

        $this->get(route('product.show', $product->slug))
            ->assertStatus(200)
            ->assertSee('VIP Buket (51 Gül)')
            ->assertSee('Ödeme &amp; Taksit Seçenekleri', false)
            ->assertSee('2 onaylı değerlendirme')
            ->assertSee('4.5')
            ->assertDontSee('Onaysız yorum gizlenmeli.');

        $outOfStock = Product::where('is_active', true)
            ->where('id', '!=', $product->id)
            ->firstOrFail();
        $outOfStock->update(['in_stock' => false]);

        $this->get(route('product.show', $outOfStock->slug))
            ->assertStatus(200)
            ->assertSee('Bu Tasarım Geçici Olarak Tükendi')
            ->assertSee('Aynı Gün Teslim Edilebilecek Alternatif Tasarımlar');
    }

    public function test_variant_cart_pricing_and_checkout_helpers_work_safely(): void
    {
        $this->seed(\Database\Seeders\ProductSampleVariantsSeeder::class);

        $product = Product::where('slug', 'siyah-gold-luks-35-kirmizi-gul-buketi')->firstOrFail();
        $region = Region::where('is_active', true)->firstOrFail();

        // Kilit kapalıyken sepete ekleme hala engelli kalmalı
        $this->postJson(route('cart.add', $product->id), [
            'variant_key' => 'vip-51-gul',
        ])->assertStatus(403);

        // İzole test veritabanında satış bayrağını açıp sunucu fiyat doğrulamasını kontrol et
        FeatureFlag::updateOrCreate(['key' => 'online_sales'], ['name' => 'Online Satış', 'is_enabled' => true]);

        $addResp = $this->postJson(route('cart.add', $product->id), [
            'variant_key' => 'vip-51-gul',
            'price' => 1, // Sahte istemci fiyatı yok sayılmalı
            'region_id' => $region->id,
            'delivery_date' => now()->addDay()->format('Y-m-d'),
            'delivery_time_slot' => '12:00-15:00',
        ]);

        $addResp->assertStatus(200)->assertJson(['status' => 'success']);

        $cart = session('cart', []);
        $rowKey = $product->id.'-vip-51-gul';
        $this->assertArrayHasKey($rowKey, $cart);
        $this->assertEquals(8950.0, (float) $cart[$rowKey]['price']);

        $this->post(route('checkout.guest'))->assertRedirect(route('checkout'));

        $this->get(route('checkout'))
            ->assertStatus(200)
            ->assertSee('Kurum / Hastane / AVM / Okul Adı')
            ->assertSee('Mevcut İndirim Kodları')
            ->assertSee('Şu anda tanımlı genel kampanya kodu bulunmuyor');

        $orderResp = $this->post(route('checkout.process'), [
            'customer_name' => 'Can Yılmaz',
            'customer_phone' => '0532 111 22 33',
            'recipient_name' => 'Selin Demir',
            'recipient_phone' => '0533 444 55 66',
            'recipient_institution' => 'Acıbadem Hastanesi Kardiyoloji',
            'address' => 'Bağdat Cad. No: 12 Kat: 3',
            'region_id' => $region->id,
            'delivery_date' => now()->addDay()->format('Y-m-d'),
            'delivery_time_slot' => '12:00 - 15:00',
            'payment_method' => 'paytr',
        ]);

        $orderResp->assertRedirect();
        $order = Order::with('items')->latest('id')->firstOrFail();
        $this->assertStringContainsString('Acıbadem Hastanesi Kardiyoloji', $order->address);
        $this->assertStringContainsString('Kurum/Bölüm: Acıbadem Hastanesi Kardiyoloji', (string) $order->notes);
        $this->assertEquals(8950.0, (float) $order->items->first()->unit_price);
        $this->assertEquals('vip-51-gul', $order->items->first()->options['variant_key'] ?? null);
    }

    public function test_custom_bouquet_atelier_respects_empty_state_online_sales_ribbon_price_and_card_note(): void
    {
        // Varsayılan tohumlamada hiçbir örnek çiçek/boyut/ambalaj/kurdele olmamalı, boş atölye durumu korunmalı
        $this->assertSame(0, BouquetStem::count());
        $this->assertSame(0, BouquetSize::count());
        $this->assertSame(0, BouquetPackage::count());
        $this->assertSame(0, BouquetRibbon::count());

        $this->get(route('custom-bouquet.index'))
            ->assertStatus(200)
            ->assertSee('Yeni Sezon Çiçekleri Hazırlanıyor')
            ->assertDontSee('Hazır Tariflerle Hızlı Başla')
            ->assertDontSee('Ekvador Kırmızı Gül');

        // Admin panelinden dal, boyut, ambalaj ve ücretli kurdele eklenir
        $stem1 = BouquetStem::create([
            'name' => 'Ekvador Kırmızı Gül',
            'meaning' => 'Tutkulu Aşk',
            'price' => 100,
            'color_hex' => '#e11d48',
            'is_active' => true,
        ]);
        $stem2 = BouquetStem::create([
            'name' => 'Okaliptüs Dalı',
            'meaning' => 'Ferahlık',
            'price' => 50,
            'color_hex' => '#1d553c',
            'is_active' => true,
        ]);
        $size = BouquetSize::create([
            'name' => 'Dolgun Boy',
            'price' => 150,
            'is_active' => true,
        ]);
        $pkg = BouquetPackage::create([
            'name' => 'Mat Siyah Gold',
            'color_hex' => '#1e293b',
            'price' => 75,
            'is_active' => true,
        ]);
        $rib = BouquetRibbon::create([
            'name' => 'Özel Şampanya Saten',
            'color_hex' => '#eab308',
            'price' => 45,
            'is_active' => true,
        ]);

        $this->get(route('custom-bouquet.index'))
            ->assertStatus(200)
            ->assertSee('Canlı Buket Önizlemesi')
            ->assertDontSee('Hazır Tariflerle Hızlı Başla')
            ->assertDontSee('Zarif 7\'li Demet')
            ->assertDontSee('Atölye Karışık')
            ->assertSee('Ekvador Kırmızı Gül');

        // Online satış kilidi kapalıyken özel buket sepete eklenemez
        $this->post(route('custom-bouquet.add'), [
            'stems' => [$stem1->id => 7],
            'size' => $size->id,
            'package_color' => $pkg->id,
            'ribbon_color' => $rib->id,
        ])->assertRedirect()
            ->assertSessionHas('error');

        // Satış bayrağı aktifken sunucu fiyatı kurdele + boyut + ambalaj dahil hesaplar
        FeatureFlag::updateOrCreate(['key' => 'online_sales'], ['name' => 'Online Satış', 'is_enabled' => true]);

        $addResp = $this->post(route('custom-bouquet.add'), [
            'stems' => [$stem1->id => 5, $stem2->id => 3], // 500 + 150 = 650 TL
            'size' => $size->id,        // +150 TL
            'package_color' => $pkg->id, // +75 TL
            'ribbon_color' => $rib->id,  // +45 TL -> Toplam: 920 TL
            'card_note' => 'Doğum günün kutlu olsun!',
            'card_occasion' => 'Doğum Günü',
            'redirect_to' => 'checkout',
        ]);

        $addResp->assertRedirect(route('checkout.gate'));
        $cartItem = collect(session('cart', []))->first();
        $this->assertNotNull($cartItem);
        $this->assertEquals(920.0, (float) $cartItem['price']);
        $this->assertEquals('Doğum günün kutlu olsun!', session('flower_delivery.card_note'));
        $this->assertEquals('Doğum günün kutlu olsun!', $cartItem['options']['card_note'] ?? null);
    }

    public function test_admin_can_configure_flash_deal_widget_slots_prices_and_visibility(): void
    {
        $admin = User::firstOrCreate(
            ['email' => 'admin@yenicicek.com'],
            [
                'name' => 'Florist Admin',
                'password' => bcrypt('cicek123456'),
                'is_admin' => true,
                'role' => 'admin',
            ]
        );

        $this->actingAs($admin)
            ->get(route('admin.marketing.flashDeal'))
            ->assertStatus(200)
            ->assertSee('Taze İndirim!')
            ->assertSee('flash_deal_slots');

        $slotProducts = Product::where('is_active', true)->orderByDesc('id')->take(4)->get();
        $this->assertCount(4, $slotProducts);

        $slotProducts[0]->update(['price' => 2000, 'campaign_price' => null]);
        $slotProducts[1]->update(['price' => 1800, 'campaign_price' => 1500]);

        $this->actingAs($admin)
            ->post(route('admin.marketing.store'), [
                'flash_deal_slots_submitted' => '1',
                'flash_deal_active' => '1',
                'flash_deal_badge' => 'Özel Buket Fırsatı!',
                'flash_deal_countdown_mode' => 'custom',
                'flash_deal_end_time' => now()->addDays(2)->format('Y-m-d\TH:i'),
                'flash_deal_slots' => [
                    0 => $slotProducts[0]->id,
                    1 => $slotProducts[1]->id,
                    2 => $slotProducts[2]->id,
                    3 => $slotProducts[3]->id,
                ],
                'flash_deal_slot_prices' => [
                    0 => '1490',
                    1 => '0',
                    2 => '',
                    3 => '',
                ],
            ])
            ->assertRedirect();

        $this->assertSame(1490.0, (float) $slotProducts[0]->fresh()->campaign_price);
        $this->assertNull($slotProducts[1]->fresh()->campaign_price);
        $this->assertSame(
            $slotProducts->pluck('id')->map(fn ($id) => (int) $id)->values()->all(),
            json_decode((string) Setting::get('flash_deal_product_ids'), true)
        );

        $homeResp = $this->get('/');
        $homeResp->assertStatus(200)
            ->assertSee('Özel Buket Fırsatı!');

        $html = $homeResp->getContent();
        $widgetTail = substr($html, max(0, strlen($html) - 25000));
        $this->assertStringContainsString('Özel Buket Fırsatı!', $widgetTail);
        $this->assertStringContainsString('1490', $widgetTail);

        foreach ($slotProducts as $product) {
            $this->assertStringContainsString($product->slug, $widgetTail);
        }

        $this->actingAs($admin)
            ->post(route('admin.marketing.store'), [
                'flash_deal_slots_submitted' => '1',
                'flash_deal_active' => '0',
                'flash_deal_badge' => 'Özel Buket Fırsatı!',
                'flash_deal_countdown_mode' => 'daily',
                'flash_deal_slots' => [],
            ])
            ->assertRedirect();

        $this->assertSame('0', Setting::get('flash_deal_active'));
        $this->get('/')
            ->assertStatus(200)
            ->assertDontSee('Özel Buket Fırsatı!');

        // Özel slayt adedi (ör. 6 ürün & 2 ürün kırpma ve otomatik mod)
        $sixProducts = Product::where('is_active', true)->orderByDesc('id')->take(6)->get();
        $this->assertCount(6, $sixProducts);

        $this->actingAs($admin)
            ->post(route('admin.marketing.store'), [
                'flash_deal_slots_submitted' => '1',
                'flash_deal_active' => '1',
                'flash_deal_badge' => '6lı Fırsat!',
                'flash_deal_countdown_mode' => 'daily',
                'flash_deal_slide_count' => 6,
                'flash_deal_slots' => $sixProducts->pluck('id')->values()->all(),
            ])
            ->assertRedirect();

        $this->assertSame('6', Setting::get('flash_deal_slide_count'));
        $this->assertCount(6, json_decode((string) Setting::get('flash_deal_product_ids'), true));

        $sixHtml = $this->get('/')->assertStatus(200)->getContent();
        $sixTail = substr($sixHtml, max(0, strlen($sixHtml) - 35000));
        foreach ($sixProducts as $p) {
            $this->assertStringContainsString($p->slug, $sixTail);
        }

        // Adet 2'ye düşürüldüğünde fazladan slotlar temizlenmeli
        $this->actingAs($admin)
            ->post(route('admin.marketing.store'), [
                'flash_deal_slots_submitted' => '1',
                'flash_deal_active' => '1',
                'flash_deal_badge' => '2li Fırsat!',
                'flash_deal_countdown_mode' => 'daily',
                'flash_deal_slide_count' => 2,
                'flash_deal_slots' => $sixProducts->pluck('id')->values()->all(),
            ])
            ->assertRedirect();

        $this->assertSame('2', Setting::get('flash_deal_slide_count'));
        $savedTwoIds = json_decode((string) Setting::get('flash_deal_product_ids'), true);
        $this->assertCount(2, $savedTwoIds);
        $this->assertSame([$sixProducts[0]->id, $sixProducts[1]->id], $savedTwoIds);

        // 5 slayt seçilip yalnızca 1 ürün sabitlendiğinde vitrin kalan 4 slaytı otomatik tamamlayıp toplam 5 göstermeli
        $this->actingAs($admin)
            ->post(route('admin.marketing.store'), [
                'flash_deal_slots_submitted' => '1',
                'flash_deal_active' => '1',
                'flash_deal_badge' => '5li Karma!',
                'flash_deal_countdown_mode' => 'daily',
                'flash_deal_slide_count' => 5,
                'flash_deal_slots' => [
                    0 => $sixProducts[0]->id,
                ],
            ])
            ->assertRedirect();

        $sparseHtml = $this->get('/')->assertStatus(200)->getContent();
        if (preg_match('/<script id="tb-flash-widget-config"[^>]*>(.*?)<\/script>/s', $sparseHtml, $m)) {
            $cfg = json_decode(html_entity_decode($m[1], ENT_QUOTES, 'UTF-8'), true);
            $this->assertIsArray($cfg['deals'] ?? null);
            $this->assertCount(5, $cfg['deals']);
        } else {
            $this->fail('tb-flash-widget-config script block not found');
        }
    }

    public function test_admin_mobile_sidebar_has_higher_z_index_than_overlay_and_header(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $html = $this->actingAs($admin)
            ->get(route('admin.bouquet-items.index'))
            ->assertStatus(200)
            ->getContent();

        $this->assertStringContainsString('fixed inset-0 bg-black/60 backdrop-blur-xs z-40 lg:hidden', $html);
        $this->assertStringContainsString('fixed inset-y-0 left-0', $html);
        $this->assertStringContainsString('z-50 flex flex-col', $html);
        $this->assertStringContainsString('sticky top-0 z-20', $html);

        $this->actingAs($admin)
            ->get(route('admin.settings.index'))
            ->assertStatus(200)
            ->assertDontSee('Ana Sayfa 4 Fırsat Ürünü Vitrini')
            ->assertDontSee('top_deal_1')
            ->assertDontSee('Hızlı Yönlendirme Tuşları')
            ->assertDontSee('quick_btn_calc_title');
    }

    public function test_uncle_expanded_catalog_new_year_and_kdv_included_products(): void
    {
        $newYearCategory = Category::where('slug', 'yeni-yil')->first();
        $this->assertNotNull($newYearCategory);

        $this->get(route('category.show', 'yeni-yil'))
            ->assertStatus(200)
            ->assertSee('Yeni Yıl')
            ->assertSee('24&#039;lü Kokina', false)
            ->assertSee('2.750')
            ->assertSee('12&#039;li Kokina', false)
            ->assertSee('1.890');

        $this->get(route('category.show', 'acilis-ve-merasim-celenkleri'))
            ->assertStatus(200)
            ->assertSee('Çift Katlı Kar Beyaz Gerbera Açılış')
            ->assertSee('4.200');

        $this->get(route('products.index', ['search' => 'Aşk']))
            ->assertStatus(200)
            ->assertSee('Siyah Sedef Pakette 35 Kırmızı Gül')
            ->assertSee('2.690')
            ->assertSee('Mat Siyah Lüks Pakette 21 Kırmızı Gül')
            ->assertSee('3.180');

        $this->get(route('products.index', ['search' => 'Geçmiş Olsun']))
            ->assertStatus(200)
            ->assertSee('7 Dal Lilyum, 7 Beyaz Gerbera')
            ->assertSee('2.250');

        $this->get(route('products.index', ['search' => 'VIP']))
            ->assertStatus(200)
            ->assertSee('101&#039;li VIP Dev Kırmızı Gül Buketi', false)
            ->assertSee('13.200')
            ->assertSee('VIP Siyah Kadife Kutuda Ferrero Rocher');
    }

    public function test_admin_catalog_renders_studio_and_storage_product_images_without_broken_paths(): void
    {
        $admin = User::firstOrCreate(
            ['email' => 'admin@yenicicek.com'],
            [
                'name' => 'Florist Admin',
                'password' => bcrypt('cicek123456'),
                'is_admin' => true,
                'role' => 'admin',
            ]
        );

        $studioProduct = Product::where('image_path', 'studio-products/s123.webp')->first()
            ?? Product::where('image_path', 'like', 'studio-products/%')->first();
        $this->assertNotNull($studioProduct);

        $resolvedUrl = $studioProduct->image_url;
        $this->assertStringContainsString('/images/' . $studioProduct->image_path . '?v=', $resolvedUrl);
        $this->assertStringNotContainsString('/storage/' . $studioProduct->image_path, $resolvedUrl);

        $this->actingAs($admin)
            ->get(route('admin.products.index'))
            ->assertStatus(200)
            ->assertSee('images/' . $studioProduct->image_path . '?v=', false)
            ->assertDontSee('storage/' . $studioProduct->image_path);

        $this->actingAs($admin)
            ->get(route('admin.products.edit', $studioProduct))
            ->assertStatus(200)
            ->assertSee('images/' . $studioProduct->image_path . '?v=', false)
            ->assertDontSee('storage/' . $studioProduct->image_path);
    }

    public function test_footer_category_links_legacy_redirects_social_and_filter_finder_work(): void
    {
        $this->get('/')
            ->assertStatus(200)
            ->assertSee(route('category.show', 'orkideler'), false)
            ->assertSee(route('category.show', 'vazoda-ve-kutuda-cicekler'), false)
            ->assertSee(route('category.show', 'papatya-ve-mevsim-buketleri'), false)
            ->assertSee(route('category.show', 'acilis-ve-merasim-celenkleri'), false)
            ->assertDontSee('orkide-ve-saksi-cicekleri')
            ->assertDontSee('vazoda-ve-kutuda-tasarimlar');

        foreach ([
            'orkide-ve-saksi-cicekleri' => 'orkideler',
            'vazoda-ve-kutuda-tasarimlar' => 'vazoda-ve-kutuda-cicekler',
            'mevsim-cicekleri-ve-lilyum' => 'papatya-ve-mevsim-buketleri',
            'acilis-dugun-ve-celenk' => 'acilis-ve-merasim-celenkleri',
        ] as $legacySlug => $targetSlug) {
            $this->get(route('category.show', $legacySlug))
                ->assertStatus(301)
                ->assertRedirect(route('category.show', $targetSlug));
        }

        $this->get(route('social'))
            ->assertStatus(200)
            ->assertDontSee('href="#"', false);

        $this->get(route('filter.finder'))
            ->assertStatus(200)
            ->assertDontSee('/storage/studio-products/');
    }

    public function test_craftsman_kds_syncs_with_checkout_paytr_and_workshop_stages(): void
    {
        $admin = User::firstOrCreate(
            ['email' => 'admin@yenicicek.com'],
            [
                'name' => 'Florist Admin',
                'password' => bcrypt('cicek123456'),
                'is_admin' => true,
                'role' => 'admin',
            ]
        );

        $regionId = Region::where('is_active', true)->value('id');
        $product = Product::where('is_active', true)->firstOrFail();

        $codOrder = Order::create([
            'order_number' => 'ORD-KDSTEST1',
            'customer_name' => 'Ayşe Demir',
            'customer_phone' => '05321112233',
            'recipient_name' => 'Fatma Yılmaz',
            'region_id' => $regionId,
            'recipient_district' => 'Kadıköy',
            'address' => 'Moda Cad. No:10',
            'delivery_date' => now()->toDateString(),
            'delivery_time_slot' => '12:00 - 15:00',
            'delivery_fee' => 150,
            'payment_method' => 'cod',
            'total_amount' => 1950,
            'status' => 'Sipariş alındı',
            'card_note' => 'Nice mutlu yaşlara!',
        ]);
        OrderItem::create([
            'order_id' => $codOrder->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_price' => 1800,
        ]);

        $unpaidOrder = Order::create([
            'order_number' => 'ORD-UNPAID1',
            'customer_name' => 'Mehmet Can',
            'customer_phone' => '05334445566',
            'recipient_name' => 'Ali Can',
            'region_id' => $regionId,
            'address' => 'Bağdat Cad. No:5',
            'payment_method' => 'paytr',
            'total_amount' => 2200,
            'status' => 'Ödeme Bekliyor (PayTR)',
        ]);

        // Aktif & Yeni Siparişler sekmesinde COD sipariş görünür, ödenmemiş PayTR görünmez
        $this->actingAs($admin)
            ->get(route('admin.workshop.craftsman', ['tab' => 'active']))
            ->assertStatus(200)
            ->assertSee('ATÖLYE KDS')
            ->assertSee('ORD-KDSTEST1')
            ->assertSee('KAPIDA TAHSİL: 1.950 ₺')
            ->assertSee('Nice mutlu yaşlara!')
            ->assertDontSee('ORD-UNPAID1');

        // Ödeme Bekleyenler sekmesinde ödenmemiş PayTR görünür
        $this->actingAs($admin)
            ->get(route('admin.workshop.craftsman', ['tab' => 'payment_pending']))
            ->assertStatus(200)
            ->assertSee('ORD-UNPAID1');

        // Polling API yeni confirmed siparişi bildirir, unpaid siparişi bildirmez
        $this->actingAs($admin)
            ->getJson(route('admin.workshop.craftsman.check', ['last_id' => $codOrder->id - 1]))
            ->assertStatus(200)
            ->assertJson(['has_new' => true])
            ->assertSee('ORD-KDSTEST1')
            ->assertDontSee('ORD-UNPAID1');

        // Fotoğraf Onayında statüsü hem KDS sekmesinde hem de müşteri sipariş takip sayfasında adım 3 görünür
        $this->actingAs($admin)
            ->postJson(route('admin.workshop.updateStatus', $codOrder), [
                'status' => 'Fotoğraf Onayında',
            ])
            ->assertStatus(200)
            ->assertJson(['success' => true]);

        $this->actingAs($admin)
            ->get(route('admin.workshop.craftsman', ['tab' => 'photo_review']))
            ->assertStatus(200)
            ->assertSee('ORD-KDSTEST1')
            ->assertSee('Kuryeye Ver');

        $this->get(route('order.track', ['order_number' => 'ORD-KDSTEST1']))
            ->assertStatus(200)
            ->assertSee('Fotoğraf Onayında');
    }

    public function test_admin_settings_and_deste_style_custom_bouquet_management_workflow(): void
    {
        $this->seed(\Database\Seeders\CustomBouquetDefaultItemsSeeder::class);

        $admin = User::firstOrCreate(
            ['email' => 'admin-bouquet@yenicicek.com'],
            [
                'name' => 'Atelier Admin',
                'password' => bcrypt('secret123'),
                'is_admin' => true,
                'role' => 'admin',
            ]
        );

        // Ayarlar sayfasında artık statik kalıp fiyatlar yerine Deste tarzı özet ve atölye linki olmalı
        $this->actingAs($admin)
            ->get(route('admin.settings.index'))
            ->assertStatus(200)
            ->assertSee('Kendi Buketini Tasarla &amp; Atölye Kuralları', false)
            ->assertSee(route('admin.bouquet-items.index'))
            ->assertSee('Ekvador Kırmızı Gül')
            ->assertDontSee('custom_bouquet_stem_red_rose');

        // Varsayılan tohumlayıcı 11 dal, 3 boyut, 4 ambalaj ve 4 kurdele eklemeli
        $this->assertEquals(11, BouquetStem::count());
        $this->assertEquals(3, BouquetSize::count());
        $this->assertEquals(4, BouquetPackage::count());
        $this->assertEquals(4, BouquetRibbon::count());

        $redRose = BouquetStem::where('name', 'Ekvador Kırmızı Gül')->firstOrFail();
        $origMeaning = $redRose->meaning;
        $origColor = $redRose->color_hex;

        // Buket Malzemeleri sayfası ve hızlı fiyat güncellemesi
        $this->actingAs($admin)
            ->get(route('admin.bouquet-items.index'))
            ->assertStatus(200)
            ->assertSee('Buket Tasarımı Minimum Dal Şartı')
            ->assertSee('Ekvador Kırmızı Gül')
            ->assertSee('₺/dal');

        $this->actingAs($admin)
            ->patch(route('admin.bouquet-items.quick-price', ['type' => 'stems', 'id' => $redRose->id]), [
                'price' => 65,
            ])
            ->assertRedirect(route('admin.bouquet-items.index', ['tab' => 'stems']));

        $redRose->refresh();
        $this->assertEquals(65.0, (float) $redRose->price);
        $this->assertEquals($origMeaning, $redRose->meaning);
        $this->assertEquals($origColor, $redRose->color_hex);

        // Minimum dal kuralı kaydedildiğinde aktif sekmede kalmalı
        $this->actingAs($admin)
            ->post(route('admin.bouquet-items.settings.save'), [
                'custom_bouquet_min_stems' => 9,
                'custom_bouquet_enabled' => '1',
                'redirect_tab' => 'packages',
            ])
            ->assertRedirect(route('admin.bouquet-items.index', ['tab' => 'packages']));

        $this->assertEquals('9', Setting::get('custom_bouquet_min_stems'));

        // Müşteri buket sihirbazı canlı veriyi göstermeli
        $this->get(route('custom-bouquet.index'))
            ->assertStatus(200)
            ->assertSee('Ekvador Kırmızı Gül')
            ->assertSee('₺65 / Dal');

        // Kırık link kontrolü: orders/canli-kontrol ve eski kategori aliasları 404 dönmemeli
        $this->actingAs($admin)
            ->getJson(route('admin.orders.checkNewOrders'))
            ->assertStatus(200)
            ->assertJsonStructure(['has_new', 'count', 'orders']);

        $this->get('/kategori/filtre')->assertRedirect(route('categories.index'));
        $this->get('/kategori/aritma-cihazi')->assertRedirect(route('categories.index'));

        // Ürün yönetiminde su arıtma kalıntısı "Uyumlu Markalar" kalkmış olmalı
        $sampleProduct = Product::where('is_active', true)->firstOrFail();
        $this->actingAs($admin)
            ->get(route('admin.products.index'))
            ->assertStatus(200)
            ->assertDontSee('Tüm Markalar');

        $this->actingAs($admin)
            ->get(route('admin.products.create'))
            ->assertStatus(200)
            ->assertDontSee('Uyumlu Markalar')
            ->assertDontSee('Aura Cebilon');

        $this->actingAs($admin)
            ->get(route('admin.products.edit', $sampleProduct))
            ->assertStatus(200)
            ->assertDontSee('Uyumlu Markalar')
            ->assertDontSee('Aura Cebilon');

        // Ürün detay sayfasında fotoğraf kırpıcı/büyütücü (aspect-[4/5] object-cover / cursor-zoom-in) olmamalı
        $this->get(route('product.show', $sampleProduct->slug))
            ->assertStatus(200)
            ->assertSee('aspect-square')
            ->assertSee('object-contain')
            ->assertDontSee('cursor-zoom-in');
    }

    public function test_header_renkli_buketler_dropdown_and_new_desktop_studio_products(): void
    {
        $this->get('/')
            ->assertStatus(200)
            ->assertSee('Renkli Buketler')
            ->assertSee('search=Renkli')
            ->assertDontSee('search=Kas%C4%B1mpat%C4%B1')
            ->assertDontSee('search=Kasımpatı');

        $this->get(route('products.index', ['search' => 'Renkli']))
            ->assertStatus(200)
            ->assertSee('Gümüş Gri Pakette Kırmızı Gül, Papatya &amp; Renkli Çiçek Buketi', false)
            ->assertSee('Üç Ayıcıklı Kırmızı Gül, Papatya &amp; Renkli Mevsim Buketi', false);

        foreach (range(135, 145) as $num) {
            $path = 'studio-products/s' . $num . '.webp';
            $this->assertFileExists(public_path('images/' . $path));
            $this->assertTrue(Product::where('image_path', $path)->exists(), "Missing product for {$path}");
        }
    }

    public function test_phone_product_image_upload_and_media_fallback_work(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $category = Category::firstOrFail();

        $pngBytes = file_get_contents(public_path('favicon-32x32.png'));
        $upload = UploadedFile::fake()->createWithContent('telefon-deneme.png', $pngBytes);

        $this->actingAs($admin)
            ->get(route('admin.products.create'))
            ->assertStatus(200)
            ->assertSee('preparePhoneImagesForUpload');

        $response = $this->actingAs($admin)->post(route('admin.products.store'), [
            'category_id' => $category->id,
            'name' => 'Deneme Telefon Upload Test',
            'price' => 590,
            'image' => $upload,
            'is_active' => '1',
            'in_stock' => '1',
        ]);

        $response->assertRedirect(route('admin.products.index'));

        $product = Product::where('name', 'Deneme Telefon Upload Test')->firstOrFail();
        try {
            $this->assertNotEmpty($product->image_path);
            $this->assertTrue(Storage::disk('public')->exists($product->image_path));

            $resolved = MediaUrl::resolve($product->image_path, 'images/placeholder-flower.svg?v=2');
            $this->assertStringNotContainsString('placeholder-flower.svg', (string) $resolved);

            $this->get(route('product.show', $product->slug))
                ->assertStatus(200)
                ->assertSee($resolved, false)
                ->assertDontSee('images/placeholder-flower.svg?v=2');

            // /medya yedek servisi geçerli dosyayı sunmalı, traversal denemelerini 404 ile engellemeli
            $this->get('/medya/' . $product->image_path)->assertStatus(200);
            $this->get('/medya/../.env')->assertStatus(404);
        } finally {
            if ($product->image_path && Storage::disk('public')->exists($product->image_path)) {
                Storage::disk('public')->delete($product->image_path);
            }
        }
    }

    public function test_seo_robots_llms_sitemap_headings_and_schema_are_valid(): void
    {
        // Statik public/robots.txt ve public/llms.txt dosyaları doğru alan adını içermeli
        $staticRobots = file_get_contents(public_path('robots.txt'));
        $this->assertStringContainsString('https://tazebuketler.com/sitemap.xml', $staticRobots);
        $this->assertStringNotContainsString('istanbulsuaritmamarketi.com', $staticRobots);

        $staticLlms = file_get_contents(public_path('llms.txt'));
        $this->assertStringContainsString('TazeBuketler.com', $staticLlms);

        // Laravel robots, llms ve sitemap rotaları temiz olmalı
        $this->get('/robots.txt')
            ->assertStatus(200)
            ->assertDontSee('istanbulsuaritmamarketi.com');

        $this->get('/llms.txt')
            ->assertStatus(200)
            ->assertSee('TazeBuketler.com');

        $sitemapResponse = $this->get('/sitemap.xml')->assertStatus(200);
        $sitemapResponse->assertSee('/kategoriler')
            ->assertSee('/kendi-buketini-olustur')
            ->assertSee('/bolge/kadikoy')
            ->assertDontSee('/istanbul-su-aritma/')
            ->assertDontSee('/servis-talebi');

        // Blog, Google Shopping feed ve alt sayfalar temiz çiçek markalaması taşımalı
        $this->get('/blog')
            ->assertStatus(200)
            ->assertSee('Çiçek Bakım Kılavuzu')
            ->assertDontSee('Su Arıtma');

        $this->get('/google-shopping.xml')
            ->assertStatus(200)
            ->assertDontSee('Montaj');

        $this->get('/kategoriler')->assertStatus(200)->assertSee('TazeBuketler.com')->assertDontSee('Tazecicekler.com');
        $this->get('/iletisim')->assertStatus(200)->assertSee('TazeBuketler.com')->assertDontSee('Tazecicekler.com');

        $districtHtml = $this->get('/bolge/kadikoy')->assertStatus(200)->assertDontSee('Tazecicekler.com')->getContent();
        $this->assertStringContainsString('/bolge/', $districtHtml);
        $this->assertStringNotContainsString('/istanbul-su-aritma/', $districtHtml);
        preg_match('/<meta\s+name="description"\s+content="([^"]*)"/i', $districtHtml, $distDesc);
        $distLen = mb_strlen(html_entity_decode($distDesc[1] ?? '', ENT_QUOTES, 'UTF-8'));
        $this->assertGreaterThanOrEqual(120, $distLen);
        $this->assertLessThanOrEqual(160, $distLen);

        // Ana sayfa meta açıklama uzunluğu (120-160 karakter), Florist schema, adres ve başlık hiyerarşisi
        $home = $this->get('/')->assertStatus(200);
        $html = $home->getContent();

        $this->assertStringContainsString('"@type":["Florist","LocalBusiness","Organization"]', $html);
        $this->assertStringContainsString('Merkez Atölye &amp; Adres', $html);
        $this->assertStringContainsString('<meta name="facebook-domain-verification" content="gyds0mmaz6hne9rtapr6jvqhv0xd9v" />', $html);
        $this->assertStringNotContainsString('style="border-radius: 9999px;"', $html);

        preg_match('/<meta\s+name="description"\s+content="([^"]*)"/i', $html, $descMatch);
        $this->assertNotEmpty($descMatch[1] ?? '');
        $descLength = mb_strlen(html_entity_decode($descMatch[1], ENT_QUOTES, 'UTF-8'));
        $this->assertGreaterThanOrEqual(120, $descLength);
        $this->assertLessThanOrEqual(160, $descLength);

        // DOM'da tam 1 adet H1 olmalı ve ilk H2'den önce gelmeli
        preg_match_all('/<h1\b/i', $html, $h1Matches, PREG_OFFSET_CAPTURE);
        $this->assertCount(1, $h1Matches[0]);
        $firstH2Pos = stripos($html, '<h2');
        $this->assertNotFalse($firstH2Pos);
        $this->assertLessThan($firstH2Pos, $h1Matches[0][0][1]);
    }

    public function test_netgsm_whatsapp_settings_test_endpoint_and_order_notifications(): void
    {
        Http::fake([
            'whatsappapi.netgsm.com.tr/*' => Http::response(['status' => 'ok', 'id' => 'wamid.test1'], 200),
        ]);

        $admin = User::factory()->create(['is_admin' => true]);

        // Ayarlar sayfası Netgsm WhatsApp kartını içermeli
        $this->actingAs($admin)
            ->get(route('admin.settings.index'))
            ->assertStatus(200)
            ->assertSee('Netgsm WhatsApp API & Otomatik Bildirimler')
            ->assertSee('netgsm_wp_token')
            ->assertSee('netgsm_wp_admin_phone');

        // 1. Önce Netgsm ayarlarını kaydet (Basic Auth + Admin Bildirim + Tetikleyiciler)
        $this->actingAs($admin)
            ->post(route('admin.settings.store'), [
                'netgsm_wp_enabled' => '1',
                'netgsm_wp_auth_type' => 'basic',
                'netgsm_wp_username' => '8503001234',
                'netgsm_wp_password' => 'gizlisifre',
                'netgsm_wp_token' => 'bearer-ornek-token',
                'netgsm_wp_from' => '908503001234',
                'netgsm_wp_admin_phone' => '0501 379 82 36',
                'netgsm_wp_base_url' => 'https://whatsappapi.netgsm.com.tr/v1/netgsm/whatsapp',
                'netgsm_wp_notify_admin_order' => '1',
                'netgsm_wp_notify_customer_order' => '1',
                'netgsm_wp_notify_customer_photo' => '1',
                'netgsm_wp_notify_customer_status' => '1',
            ])
            ->assertRedirect();

        $this->assertSame('1', Setting::get('netgsm_wp_enabled'));
        $this->assertSame('8503001234', Setting::get('netgsm_wp_username'));
        $this->assertSame('bearer-ornek-token', Setting::get('netgsm_wp_token'));

        // 2. Canlı test mesajı uç noktası telefon numarasını 905... biçimine çevirip Basic Auth ile atmalı
        $this->actingAs($admin)
            ->postJson(route('admin.settings.netgsmTest'), [
                'phone' => '0532 111 22 33',
            ])
            ->assertStatus(200)
            ->assertJson(['ok' => true]);

        Http::assertSent(function ($req) {
            return str_contains($req->url(), '/messages/text')
                && $req['to'] === '905321112233'
                && $req['from'] === '908503001234'
                && $req->hasHeader('Authorization', 'Basic ' . base64_encode('8503001234:gizlisifre'));
        });

        // 3. Sipariş oluşturma -> Yönetici + Müşteri WhatsApp bildirimi gitmeli
        Http::fake([
            'whatsappapi.netgsm.com.tr/*' => Http::response(['status' => 'ok'], 200),
        ]);

        FeatureFlag::updateOrCreate(['key' => 'online_sales'], ['name' => 'Online Satış', 'is_enabled' => true]);
        $product = Product::where('is_active', true)->where('in_stock', true)->firstOrFail();
        $region = Region::where('is_active', true)->firstOrFail();

        $this->postJson(route('cart.add', $product->id), ['region_id' => $region->id])->assertStatus(200);
        $this->post(route('checkout.guest'))->assertRedirect(route('checkout'));
        $this->post(route('checkout.process'), [
            'customer_name' => 'Deneme Müşteri',
            'customer_phone' => '0544 222 33 44',
            'address' => 'Test Cad. No:5',
            'region_id' => $region->id,
            'payment_method' => 'paytr',
        ])->assertRedirect();

        $order = Order::latest('id')->firstOrFail();

        Http::assertSent(fn ($req) => str_contains($req->url(), '/messages/text') && ($req['to'] ?? null) === '905013798236');
        Http::assertSent(fn ($req) => str_contains($req->url(), '/messages/text') && ($req['to'] ?? null) === '905442223344');

        // 4. Atölyeden hazırlık fotoğrafı + Kurye durumu güncellemesi müşteriye bildirim göndermeli
        Storage::fake('public');
        $pngBytes = file_get_contents(public_path('favicon-32x32.png'));
        $photo = UploadedFile::fake()->createWithContent('buket-hazir.png', $pngBytes);

        $this->actingAs($admin)
            ->postJson(route('admin.workshop.uploadPhoto', $order), [
                'preparation_photo' => $photo,
                'status' => 'Fotoğraf Onayında',
            ])
            ->assertStatus(200)
            ->assertJson(['success' => true]);

        Http::assertSent(fn ($req) => str_contains($req->url(), '/messages/image'));

        $this->actingAs($admin)
            ->postJson(route('admin.workshop.updateStatus', $order), [
                'status' => 'Kuryede / Dağıtımda',
            ])
            ->assertStatus(200)
            ->assertJson(['success' => true]);

        Http::assertSent(fn ($req) => str_contains($req->url(), '/messages/text') && str_contains((string) ($req['text'] ?? ''), 'kuryemize'));

        // 5. Bearer Token + Şablon modu da desteklenmeli
        Setting::set('netgsm_wp_auth_type', 'bearer');
        $this->actingAs($admin)
            ->postJson(route('admin.settings.netgsmTest'), [
                'phone' => '0532 999 88 77',
                'template' => 'siparis_alindi_tr',
            ])
            ->assertStatus(200)
            ->assertJson(['ok' => true]);

        Http::assertSent(function ($req) {
            return str_contains($req->url(), '/messages/template')
                && ($req['template'] ?? null) === 'siparis_alindi_tr'
                && ($req['to'] ?? null) === '905329998877'
                && $req->hasHeader('Authorization', 'Bearer bearer-ornek-token');
        });
    }

    public function test_netgsm_whatsapp_catches_logical_false_inside_200_response(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        Setting::set('netgsm_wp_enabled', '1');
        Setting::set('netgsm_wp_auth_type', 'basic');
        Setting::set('netgsm_wp_username', '8503001234');
        Setting::set('netgsm_wp_password', 'gizlisifre');

        Http::fake([
            'whatsappapi.netgsm.com.tr/*' => Http::response(['status' => false, 'messages' => '24 saat oturumu kapali'], 200),
        ]);

        $this->actingAs($admin)
            ->postJson(route('admin.settings.netgsmTest'), [
                'phone' => '0532 999 88 77',
            ])
            ->assertStatus(422)
            ->assertJson([
                'ok' => false,
            ])
            ->assertSee('24 saat oturumu kapali');
    }

    public function test_product_badges_are_hidden_on_listing_cards_and_shown_inside_product_page(): void
    {
        $product = Product::where('is_active', true)->firstOrFail();
        $product->update([
            'custom_badge' => 'ÖZEL ATÖLYE ROZETİ',
            'price' => 2000,
            'campaign_price' => 1600,
        ]);

        // Vitrin / kategori kartında rozet ve -% indirim etiketi görsel üstünde gözükmemeli
        $renderedCard = view('components.product-card', ['product' => $product])->render();
        $this->assertStringNotContainsString('ÖZEL ATÖLYE ROZETİ', $renderedCard);
        $this->assertStringNotContainsString('-%20 İndirim', $renderedCard);

        // Ürün detay sayfasına girildiğinde rozetler bilgi sütununda görünür olmalı (görsel kutusunun üstünde değil)
        $detailHtml = $this->get(route('product.show', $product->slug))
            ->assertStatus(200)
            ->assertSee('ÖZEL ATÖLYE ROZETİ')
            ->assertSee('Fotoğraflı Onay')
            ->getContent();

        $this->assertStringNotContainsString('absolute top-4 left-4 z-10', $detailHtml);
    }

    public function test_admin_categories_sync_with_header_quick_circles_and_auto_keywords(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $otherCategory = Category::where('is_active', true)->firstOrFail();
        $targetProduct = Product::where('is_active', true)
            ->where('category_id', $otherCategory->id)
            ->firstOrFail();

        $originalName = $targetProduct->name;
        $uniqueKeyword = 'Özel Buket Koleksiyon Kodu 987';
        $targetProduct->update(['name' => $originalName . ' ' . $uniqueKeyword]);

        $this->actingAs($admin)
            ->post(route('admin.categories.store'), [
                'name' => 'Özel Gül Seçkisi',
                'slug' => 'ozel-gul-seckisi',
                'description' => 'Otomatik anahtar kelime ile dinamik kategori eşleştirme testi.',
                'auto_keywords' => $uniqueKeyword,
                'sort_order' => 1,
                'is_active' => 1,
                'show_in_header' => 1,
                'show_in_quick_bar' => 1,
            ])
            ->assertRedirect(route('admin.categories.index'));

        $category = Category::where('slug', 'ozel-gul-seckisi')->firstOrFail();
        $this->assertTrue($category->show_in_header);
        $this->assertTrue($category->show_in_quick_bar);

        // Admin Kategoriler listesi eşleşen ürün sayısını ve admin.products filtre linkini göstermeli
        $this->actingAs($admin)
            ->get(route('admin.categories.index'))
            ->assertStatus(200)
            ->assertSee('Özel Gül Seçkisi')
            ->assertSee($uniqueKeyword)
            ->assertSee(route('admin.products.index', ['category_id' => $category->id]), false);

        // Ana sayfada hem üst kategori menüsünde hem resimli dairelerde görünmeli, ayrıca akıllı occasion linki doğru olmalı
        $homeHtml = $this->actingAs($admin)
            ->get(route('home'))
            ->assertStatus(200)
            ->assertSee(route('category.show', 'ozel-gul-seckisi'), false)
            ->assertSee('Özel Gül Seçkisi')
            ->assertSee('Resimli Kategoriler')
            ->assertSee(e(route('products.index', ['occasions' => ['ask']])), false)
            ->getContent();

        $this->assertMatchesRegularExpression(
            '/<a[^>]*href="' . preg_quote(route('category.show', 'ozel-gul-seckisi'), '/') . '"[^>]*>.*?<img[^>]*alt="Özel Gül Seçkisi"/s',
            $homeHtml
        );

        // Kategori sayfası auto_keywords üzerinden başka kategorideki eşleşen ürünü de getirmeli
        $this->get(route('category.show', 'ozel-gul-seckisi'))
            ->assertStatus(200)
            ->assertSee($originalName);

        // Admin tek tıkla show_in_header kapatınca üst gezinti şeridinden kalkmalı
        $this->actingAs($admin)
            ->patch(route('admin.categories.toggleField', [$category, 'show_in_header']))
            ->assertRedirect();

        $this->assertFalse($category->fresh()->show_in_header);

        $updatedHomeHtml = $this->get(route('home'))
            ->assertStatus(200)
            ->getContent();

        preg_match('/<nav\b[^>]*>.*?<\/nav>/s', $updatedHomeHtml, $navMatch);
        $this->assertNotEmpty($navMatch[0] ?? '');
        $this->assertStringNotContainsString(route('category.show', 'ozel-gul-seckisi'), $navMatch[0]);
    }

    public function test_paytr_admin_settings_alphanumeric_checkout_and_verified_callback_flow(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        FeatureFlag::updateOrCreate(['key' => 'online_sales'], ['name' => 'Online Satış', 'is_enabled' => true]);

        // 1. Admin PayTR Ödeme Ayarları sayfasından bilgileri kaydeder
        $this->actingAs($admin)
            ->get(route('admin.marketing.payment'))
            ->assertStatus(200)
            ->assertSee(url('/paytr/callback'));

        $this->actingAs($admin)
            ->post(route('admin.marketing.store'), [
                'paytr_active' => '1',
                'paytr_test_mode' => '0',
                'paytr_merchant_id' => ' 123456 ',
                'paytr_merchant_key' => 'test_key_abc',
                'paytr_merchant_salt' => 'test_salt_xyz',
                'paytr_max_installment' => '0',
            ])
            ->assertRedirect();

        $this->assertSame('123456', Setting::get('paytr_merchant_id'));

        // 2. Sepet -> PayTR Checkout -> Alfanümerik merchant_oid + PayTR ödeme sayfasına yönlendirme
        Http::fake([
            'www.paytr.com/odeme/api/get-token' => Http::response([
                'status' => 'success',
                'token' => 'paytrtok123',
            ], 200),
        ]);

        $product = Product::where('is_active', true)->where('in_stock', true)->firstOrFail();
        $region = Region::where('is_active', true)->firstOrFail();

        $this->postJson(route('cart.add', $product->id), ['region_id' => $region->id])->assertStatus(200);
        $this->post(route('checkout.guest'))->assertRedirect(route('checkout'));

        $this->post(route('checkout.process'), [
            'customer_name' => 'Kartlı Müşteri',
            'customer_phone' => '0544 333 22 11',
            'address' => 'Bağdat Cad. No:12',
            'region_id' => $region->id,
            'payment_method' => 'paytr',
        ])->assertRedirect('https://www.paytr.com/odeme/guvenli/paytrtok123');

        $order = Order::latest('id')->firstOrFail();
        $this->assertTrue(ctype_alnum($order->order_number), "Expected alphanumeric order_number, got {$order->order_number}");

        Http::assertSent(function ($req) use ($order) {
            return str_contains($req->url(), 'www.paytr.com/odeme/api/get-token')
                && ($req['merchant_id'] ?? null) === '123456'
                && ($req['merchant_oid'] ?? null) === $order->order_number
                && (int) ($req['no_installment'] ?? 0) === 1
                && ($req['test_mode'] ?? null) === '0';
        });

        // 3. Geçersiz hash reddedilmeli
        $amountKurus = (string) (int) round($order->total_amount * 100);
        $this->post(route('paytr.callback'), [
            'merchant_oid' => $order->order_number,
            'status' => 'success',
            'total_amount' => $amountKurus,
            'hash' => 'sahte-imza',
        ])->assertStatus(400);

        // 4. Geçerli HMAC-SHA256 webhook callback siparişi onaylayıp OK dönmeli
        $validHash = base64_encode(hash_hmac('sha256', $order->order_number . 'test_salt_xyz' . 'success' . $amountKurus, 'test_key_abc', true));

        $this->post(route('paytr.callback'), [
            'merchant_oid' => $order->order_number,
            'status' => 'success',
            'total_amount' => $amountKurus,
            'hash' => $validHash,
        ])->assertStatus(200)->assertSee('OK');

        $this->assertSame('Ödeme Alındı (Onaylandı)', $order->fresh()->status);
    }

    public function test_real_contact_details_and_legal_pages_render_without_dummy_fallbacks(): void
    {
        Setting::set('company_name', 'Yunus Uzar — TazeBuketler.com');
        Setting::set('address', 'Sultaniye Mah. Doğan Araslı Blv. No: 152 A, Esenyurt / İstanbul');
        Setting::set('phone', '+90 850 302 06 51');
        Setting::set('whatsapp', '908503020651');
        Setting::set('email', 'tazebuketler@gmail.com');

        $homeHtml = $this->get(route('home'))
            ->assertStatus(200)
            ->assertSee('Yunus Uzar')
            ->assertSee('Sultaniye Mah. Doğan Araslı Blv. No: 152 A, Esenyurt / İstanbul')
            ->assertSee('+90 850 302 06 51')
            ->assertSee('tazebuketler@gmail.com')
            ->assertSee('wa.me/908503020651', false)
            ->assertDontSee('0501 379 82 36')
            ->assertDontSee('905555555555')
            ->assertDontSee('info@yigitdijital.com')
            ->assertDontSee('Bağdat Caddesi')
            ->getContent();

        $this->assertStringContainsString('tel:+908503020651', $homeHtml);
        $this->assertStringContainsString('https://wa.me/908503020651?text=Merhaba', $homeHtml);

        $this->get(route('contact'))
            ->assertStatus(200)
            ->assertSee('Yunus Uzar')
            ->assertSee('Sultaniye Mah. Doğan Araslı Blv. No: 152 A, Esenyurt / İstanbul')
            ->assertSee('+90 850 302 06 51')
            ->assertSee('tazebuketler@gmail.com')
            ->assertSee('https://wa.me/908503020651?text=Merhaba', false)
            ->assertDontSee('destek@tazebuketler.com')
            ->assertDontSee('0850 300 34 34');

        // Yasal sayfalar HTML etiketlerini çiğ basmamalı ve satıcı iletişim bilgilerini içermeli
        Page::updateOrCreate(
            ['slug' => 'mesafeli-satis-sozlesmesi'],
            [
                'title' => 'Mesafeli Satış ve Hizmet Sözleşmesi',
                'content' => '<h2>Madde 1 - Taraflar</h2><p>İşbu sözleşme Yunus Uzar (TazeBuketler.com) ile Alıcı arasında düzenlenmiştir.</p>',
                'is_active' => true,
            ]
        );

        $legalHtml = $this->get(route('page.show', 'mesafeli-satis-sozlesmesi'))
            ->assertStatus(200)
            ->assertSee('Yunus Uzar')
            ->assertSee('Sultaniye Mah. Doğan Araslı Blv. No: 152 A, Esenyurt / İstanbul')
            ->assertSee('+90 850 302 06 51')
            ->assertSee('tazebuketler@gmail.com')
            ->getContent();

        $this->assertStringNotContainsString('&lt;h2&gt;', $legalHtml);
    }

    public function test_all_customer_guide_and_legal_links_resolve_and_admin_preserves_slug(): void
    {
        // Veritabanı boşken bile Müşteri Rehberi & yasal sayfa slugları 404 vermemeli
        Page::query()->delete();

        $this->get(route('order.track'))->assertStatus(200);
        $this->get(route('contact'))->assertStatus(200);

        foreach ([
            'mesafeli-satis-sozlesmesi',
            'teslimat-ve-iade-sartlari',
            'kvkk-aydinlatma-metni',
            'gizlilik-ve-cerez-politikasi',
            'gizlilik-politikasi',
            'teslimat-ve-iade-kosullari',
        ] as $slug) {
            $this->get(route('page.show', $slug))
                ->assertStatus(200)
                ->assertSee('Yunus Uzar')
                ->assertSee('tazebuketler@gmail.com');
        }

        $this->get(route('page.show', 'var-olmayan-sayfa-xyz'))->assertStatus(404);

        // Admin panelden sayfa başlığı güncellendiğinde slug kırılmamalı
        $admin = User::factory()->create(['is_admin' => true]);
        $page = Page::create([
            'title' => 'Mesafeli Satış Sözleşmesi',
            'slug' => 'mesafeli-satis-sozlesmesi',
            'content' => '<p>Test sözleşme içeriği</p>',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.pages.update', $page), [
                'title' => 'Mesafeli Satış ve Hizmet Sözleşmesi Güncel',
                'slug' => 'mesafeli-satis-sozlesmesi',
                'content' => '<p>Güncel sözleşme içeriği</p>',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.pages.index'));

        $this->assertSame('mesafeli-satis-sozlesmesi', $page->fresh()->slug);
    }

    public function test_part3_ciceksepeti_catalog_products_are_seeded_with_valid_studio_images_and_prices(): void
    {
        $seeder = app(\Database\Seeders\Part3CiceksepetiCatalogSeeder::class);
        $seeder->run();

        // Tekrar çalıştırıldığında çift kayıt üretmemeli (idempotent)
        $beforeCount = Product::count();
        $seeder->run();
        $this->assertSame($beforeCount, Product::count());

        $samples = [
            'mor-ambalajli-pembe-husnuyusuf-ve-beyaz-papatyalar' => ['price' => 599.0, 'img' => 'studio-products/s146.webp'],
            'cenaze-ve-merasime-celenk' => ['price' => 3189.0, 'img' => 'studio-products/s159.webp'],
            'seramik-vazoda-4-dalli-beyaz-ve-mor-orkide' => ['price' => 2159.0, 'img' => 'studio-products/s192.webp'],
            'vazoda-25-kirmizi-gul' => ['price' => 1899.0, 'img' => 'studio-products/s223.webp'],
            'renkli-husnuyusuf-sepeti' => ['price' => 709.0, 'img' => 'studio-products/s226.webp'],
        ];

        foreach ($samples as $slug => $expected) {
            $product = Product::where('slug', $slug)->first();
            $this->assertNotNull($product, "Part3 product missing: {$slug}");
            $this->assertTrue($product->is_active);
            $this->assertEquals($expected['price'], (float) $product->price);
            $this->assertSame($expected['img'], $product->image_path);
            $this->assertFileExists(public_path('images/' . $expected['img']));

            $this->get(route('product.show', $product->slug))
                ->assertStatus(200)
                ->assertSee($product->name);
        }

        // Tüm 81 Part3 ürün görseli (s146.webp..s226.webp) aktif ve diskte mevcut olmalı
        for ($n = 146; $n <= 226; $n++) {
            $imgPath = 'studio-products/s' . $n . '.webp';
            $p = Product::where('image_path', $imgPath)->first();
            $this->assertNotNull($p, "Missing Part3 product for {$imgPath}");
            $this->assertTrue($p->is_active);
            $this->assertGreaterThan(0, (float) $p->price);
            $this->assertFileExists(public_path('images/' . $imgPath));
        }
    }

    public function test_checkout_and_storefront_only_allow_paytr_and_hide_havale_eft(): void
    {
        FeatureFlag::updateOrCreate(['key' => 'online_sales'], ['name' => 'Online Satış', 'is_enabled' => true]);
        $product = Product::where('is_active', true)->where('in_stock', true)->firstOrFail();
        $region = Region::where('is_active', true)->firstOrFail();

        $this->postJson(route('cart.add', $product->id), ['region_id' => $region->id])->assertStatus(200);

        // Kapı ekranı ve ürün detayı Havale/EFT metinlerini göstermemeli
        $this->get(route('checkout.gate'))
            ->assertStatus(200)
            ->assertSee('PayTR')
            ->assertDontSee('Havale/EFT')
            ->assertDontSee('Havale / EFT');

        $this->get(route('product.show', $product->slug))
            ->assertStatus(200)
            ->assertSee('PayTR 3D Secure')
            ->assertDontSee('Havale / EFT')
            ->assertDontSee('Kapıda Ödeme');

        $this->get(route('page.show', 'mesafeli-satis-sozlesmesi'))
            ->assertStatus(200)
            ->assertSee('PayTR')
            ->assertDontSee('Havale/EFT');

        $this->post(route('checkout.guest'))->assertRedirect(route('checkout'));

        // Checkout sayfasında sadece PayTR görünmeli, Havale / EFT bulunmamalı
        $this->get(route('checkout'))
            ->assertStatus(200)
            ->assertSee('Kredi / Banka Kartı (PayTR)')
            ->assertSee('PayTR 256-Bit SSL Güvenli Ödeme Ekranı')
            ->assertDontSee('Havale / EFT')
            ->assertDontSee('Banka Havalesi');

        // Havale / EFT veya kapıda ödeme POST isteği reddedilmeli ve sipariş oluşturmamalı
        $beforeCount = Order::count();
        foreach (['havale', 'cash', 'cod'] as $disabledMethod) {
            $this->post(route('checkout.process'), [
                'customer_name' => 'Deneme Kullanıcı',
                'customer_phone' => '05321234567',
                'address' => 'Test Sokak No:1',
                'region_id' => $region->id,
                'payment_method' => $disabledMethod,
            ])->assertSessionHasErrors('payment_method');
        }
        $this->assertSame($beforeCount, Order::count());
    }

    public function test_admin_can_customize_popular_showcase_products_order_title_and_visibility(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.marketing.popularShowcase'))
            ->assertStatus(200)
            ->assertSee('Popüler Çiçek Tasarımları Vitrini')
            ->assertSee('Katalogdan Ara & Vitrine Ekle');

        // Varsayılan dengeli seçki ilk 10 kartta açılış/cenaze çelenklerini öne yığmamalı
        $defaultResolved = \App\Services\PopularShowcaseService::resolveProducts(
            fn () => Product::where('is_active', true)->with('category'),
            []
        );
        $this->assertCount(10, $defaultResolved);
        $this->assertTrue(
            $defaultResolved->every(fn ($p) => ($p->category->slug ?? '') !== 'acilis-ve-merasim-celenkleri')
        );

        // Yönetici 3 özel ürünü istediği sırayla vitrine ekler ve başlığı değiştirir
        $chosen = Product::where('is_active', true)->take(3)->get();
        $orderedIds = [$chosen[2]->id, $chosen[0]->id, $chosen[1]->id];

        $this->actingAs($admin)
            ->post(route('admin.marketing.popularShowcase.store'), [
                'popular_showcase_active' => '1',
                'popular_showcase_eyebrow' => 'Atölye Seçkisi',
                'popular_showcase_title' => 'Yunus Bey Özel Koleksiyonu',
                'popular_showcase_count' => 3,
                'popular_showcase_slots' => $orderedIds,
            ])
            ->assertRedirect(route('admin.marketing.popularShowcase'));

        $homeHtml = $this->get(route('home'))
            ->assertStatus(200)
            ->assertSee('Atölye Seçkisi')
            ->assertSee('Yunus Bey Özel Koleksiyonu')
            ->getContent();

        $posFirst = strpos($homeHtml, $chosen[2]->name);
        $posSecond = strpos($homeHtml, $chosen[0]->name);
        $posThird = strpos($homeHtml, $chosen[1]->name);
        $this->assertNotFalse($posFirst);
        $this->assertNotFalse($posSecond);
        $this->assertNotFalse($posThird);
        $this->assertTrue($posFirst < $posSecond && $posSecond < $posThird);

        // Vitrin kapatıldığında ana sayfada gizlenmeli
        $this->actingAs($admin)
            ->post(route('admin.marketing.popularShowcase.store'), [
                'popular_showcase_active' => '0',
                'popular_showcase_eyebrow' => 'Atölye Seçkisi',
                'popular_showcase_title' => 'Yunus Bey Özel Koleksiyonu',
                'popular_showcase_count' => 3,
                'popular_showcase_slots' => $orderedIds,
            ])
            ->assertRedirect(route('admin.marketing.popularShowcase'));

        $this->get(route('home'))
            ->assertStatus(200)
            ->assertDontSee('Yunus Bey Özel Koleksiyonu');
    }

    public function test_curated_popular_showcase_migration_displays_exact_selected_products_on_homepage(): void
    {
        // setUp() içinde TazeBuketlerStudioSeeder truncate çalıştırdığı için gerçek canlı/yerel tam katalog ortamını kur
        app(\Database\Seeders\UncleCatalogExpansionSeeder::class)->run();
        app(\Database\Seeders\Part3CiceksepetiCatalogSeeder::class)->run();

        $migration = require database_path('migrations/2026_12_08_030000_set_curated_popular_showcase_products.php');
        $migration->up();

        $configuredIds = \App\Services\PopularShowcaseService::extractConfiguredIds(
            \App\Models\Setting::all()->pluck('value', 'key')->toArray()
        );
        $this->assertCount(19, $configuredIds);
        $this->assertSame('19', \App\Models\Setting::where('key', 'popular_showcase_count')->value('value'));

        $homeHtml = $this->get(route('home'))
            ->assertStatus(200)
            ->assertSee('7 Kırmızı Gül Buketi')
            ->assertSee('13 lü Kırmızı Gül Buketi ve Kuru Çiçekler')
            ->assertSee('Romantik Lila Gül Buketi')
            ->assertSee('11 li Kırmızı Gül Buketi ve Peluş Ayıcık')
            ->assertSee('Mor Kurdeleli Özel Sargılı Çift Dallı Fuşya Orkide')
            ->assertSee('Happy Pink Lilyum Bitkisi')
            ->assertSee('Atatürk Çiçeği')
            ->assertSee('Peluş Ayıcıklı Çift Dallı Beyaz Orkide')
            ->getContent();

        $this->assertStringNotContainsString('Cenaze ve Merasime Çelenk', $homeHtml);
    }

    public function test_studio_lifestyle_images_render_in_gallery_hover_and_google_merchant_feed(): void
    {
        app(\Database\Seeders\Part3CiceksepetiCatalogSeeder::class)->run();

        $migration = require database_path('migrations/2026_12_09_010000_attach_initial_studio_lifestyle_images.php');
        $migration->up();

        $product = Product::where('slug', 'mor-ambalajli-pembe-husnuyusuf-ve-beyaz-papatyalar')->with('images')->firstOrFail();
        $this->assertTrue(
            $product->images->contains(fn ($img) => $img->image_path === 'studio-lifestyle/l146.webp')
        );

        // Storefront ana akış & ürün galerisinde stüdyo yaşam tarzı 1. foto, beyaz kesim 2. foto olmalı
        $galleryUrls = $product->gallery_image_urls;
        $this->assertGreaterThanOrEqual(2, count($galleryUrls));
        $this->assertStringContainsString('studio-lifestyle/l146.webp', $galleryUrls[0]);
        $this->assertStringContainsString('studio-products/s146.webp', $galleryUrls[1]);
        $this->assertStringContainsString('studio-lifestyle/l146.webp', $product->featured_image_url);
        $this->assertStringContainsString('studio-products/s146.webp', (string) $product->secondary_image_url);

        $detailHtml = str_replace(
            ['\\\\/', '\\/', '\u002F', '\u002f'],
            '/',
            $this->get(route('product.show', $product->slug))
                ->assertStatus(200)
                ->getContent()
        );
        $posLifestyle = strpos($detailHtml, 'studio-lifestyle/l146.webp');
        $posWhite = strpos($detailHtml, 'studio-products/s146.webp');
        $this->assertNotFalse($posLifestyle);
        $this->assertNotFalse($posWhite);
        $this->assertLessThan($posWhite, $posLifestyle, 'Detay galerisinde stüdyo yaşam tarzı görseli beyaz kesimden önce gelmelidir.');

        $homeHtml = str_replace(
            ['\\\\/', '\\/', '\u002F', '\u002f'],
            '/',
            $this->get(route('home'))
                ->assertStatus(200)
                ->getContent()
        );
        $homeLifestylePos = strpos($homeHtml, 'studio-lifestyle/l146');
        $homeWhitePos = strpos($homeHtml, 'studio-products/s146');
        $this->assertNotFalse($homeLifestylePos);
        $this->assertNotFalse($homeWhitePos);
        $this->assertLessThan($homeWhitePos, $homeLifestylePos, 'Anasayfa vitrin kartında stüdyo görseli ana foto, beyaz kesim hover 2. foto olmalıdır.');
        $this->assertStringNotContainsString('Aynı Gün Ücretsiz Teslimat', $homeHtml);
        $this->assertStringNotContainsString('Randevulu Ücretsiz Teslimat', $homeHtml);

        // Google Merchant beslemesinde birincil g:image_link beyaz, g:lifestyle_image_link ise stüdyo kalmalıdır
        $feedXml = $this->get(route('feed.googleShopping'))
            ->assertStatus(200)
            ->getContent();
        $this->assertStringContainsString('<g:image_link>', $feedXml);
        $this->assertStringContainsString('<g:lifestyle_image_link>', $feedXml);
        $this->assertStringContainsString('studio-lifestyle/l146.webp', $feedXml);
    }

    public function test_chronological_delivery_schedule_blocks_past_and_active_slots_and_rolls_to_tomorrow_when_full(): void
    {
        FeatureFlag::updateOrCreate(['key' => 'online_sales'], ['name' => 'Online Satış', 'is_enabled' => true]);
        $product = Product::where('is_active', true)->where('in_stock', true)->firstOrFail();
        $region = Region::where('is_active', true)->firstOrFail();

        // 1. Saat 10:30'da (09:00-12:00 ve 10:00-14:00 başlamışken): bu saatler reddedilmeli, 12:00-15:00 açık olmalı
        $this->travelTo(\Illuminate\Support\Carbon::create(2026, 12, 9, 10, 30, 0, 'Europe/Istanbul'));
        $today = '2026-12-09';
        $tomorrow = '2026-12-10';

        $this->assertSame(
            ['09:00-12:00', '10:00-14:00', '12:00-15:00', '14:00-17:00', '15:00-18:00', '18:00-22:00'],
            \App\Services\DeliveryScheduleService::slotKeys()
        );

        $defaultAt1030 = \App\Services\DeliveryScheduleService::resolveDefaultSchedule(null, null, true);
        $this->assertSame($today, $defaultAt1030['date']);
        $this->assertSame('12:00-15:00', $defaultAt1030['slot']);

        // 09:00-12:00 ve 10:00-14:00 bugüne eklenememeli
        $this->postJson(route('cart.add', $product->id), [
            'region_id' => $region->id,
            'delivery_date' => $today,
            'delivery_time_slot' => '09:00-12:00',
        ])->assertStatus(422);

        $this->postJson(route('cart.add', $product->id), [
            'region_id' => $region->id,
            'delivery_date' => $today,
            'delivery_time_slot' => '10:00-14:00',
        ])->assertStatus(422);

        // Geçerli daha ileri saat (12:00-15:00) kabul edilmeli
        $this->postJson(route('cart.add', $product->id), [
            'region_id' => $region->id,
            'delivery_date' => $today,
            'delivery_time_slot' => '12:00-15:00',
        ])->assertStatus(200);

        // Checkout'ta da aynı gün için 09:00 - 12:00 zorlaması sunucu tarafından reddedilmeli
        $this->post(route('checkout.guest'))->assertRedirect(route('checkout'));
        $this->post(route('checkout.process'), [
            'customer_name' => 'Zaman Test',
            'customer_phone' => '0532 111 22 33',
            'address' => 'Moda Cad. No:5',
            'region_id' => $region->id,
            'delivery_date' => $today,
            'delivery_time_slot' => '09:00 - 12:00',
            'payment_method' => 'paytr',
        ])->assertSessionHasErrors('delivery_time_slot');

        // 2. Saat 13:46'da: 09:00, 10:00 ve 12:00 dilimleri kapalı, en erken 14:00-17:00 açık olmalı
        $this->travelTo(\Illuminate\Support\Carbon::create(2026, 12, 9, 13, 46, 0, 'Europe/Istanbul'));
        $defaultAt1346 = \App\Services\DeliveryScheduleService::resolveDefaultSchedule($today, '09:00-12:00', true);
        $this->assertSame($today, $defaultAt1346['date']);
        $this->assertSame('14:00-17:00', $defaultAt1346['slot']);

        $this->postJson(route('cart.add', $product->id), [
            'region_id' => $region->id,
            'delivery_date' => $today,
            'delivery_time_slot' => '12:00-15:00',
        ])->assertStatus(422);

        // 3. Saat 18:30'da bugün tüm saatler kapanmış olmalı; otomatik yarına (09:00-12:00) devretmeli ve geçmiş tarih reddedilmeli
        $this->travelTo(\Illuminate\Support\Carbon::create(2026, 12, 9, 18, 30, 0, 'Europe/Istanbul'));
        $defaultAt1830 = \App\Services\DeliveryScheduleService::resolveDefaultSchedule(null, null, true);
        $this->assertSame($tomorrow, $defaultAt1830['date']);
        $this->assertSame('09:00-12:00', $defaultAt1830['slot']);
        $this->assertFalse($defaultAt1830['today_has_slots']);

        $this->postJson(route('cart.add', $product->id), [
            'region_id' => $region->id,
            'delivery_date' => $today,
            'delivery_time_slot' => '18:00-22:00',
        ])->assertStatus(422);

        $this->postJson(route('cart.add', $product->id), [
            'region_id' => $region->id,
            'delivery_date' => '2026-12-08',
            'delivery_time_slot' => '09:00-12:00',
        ])->assertStatus(422);

        $this->postJson(route('cart.add', $product->id), [
            'region_id' => $region->id,
            'delivery_date' => $tomorrow,
            'delivery_time_slot' => '09:00-12:00',
        ])->assertStatus(200);

        $this->travelBack();
    }

    public function test_pagespeed_and_accessibility_optimizations_render_on_storefront(): void
    {
        $home = $this->get('/');
        $home->assertStatus(200)
            ->assertSee('<link rel="preload" as="image"', false)
            ->assertSee('images/thumbs/banners/hero-main-600.webp', false)
            ->assertSee('images/thumbs/studio-', false)
            ->assertSee('images/logo-badge.webp', false)
            ->assertSee('[x-cloak] { display: none !important; }', false)
            ->assertSee('bg-emerald-700', false)
            ->assertSee('<!--email_off-->', false)
            ->assertSee('En çok arananlar:', false)
            ->assertSee('fetchpriority="high"', false)
            ->assertDontSee('fonts.googleapis.com', false)
            ->assertDontSee('fonts.gstatic.com', false)
            ->assertDontSee('bg-emerald-600 text-white', false)
            ->assertDontSee('bg-emerald-600 hover:bg-emerald-700 text-white', false);

        $this->get(route('contact'))
            ->assertStatus(200)
            ->assertSee('<!--email_off-->', false);
    }

    public function test_preparation_photo_resolves_via_media_route_and_targets_sender_only_without_approval_button(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'role' => 'admin']);
        $region = Region::where('is_active', true)->firstOrFail();

        $relPath = 'orders/preparation/test-proof-sender-only.png';
        $storageDir = storage_path('app/public/orders/preparation');
        if (! is_dir($storageDir)) {
            mkdir($storageDir, 0775, true);
        }
        $storageFile = storage_path('app/public/'.$relPath);
        file_put_contents($storageFile, file_get_contents(public_path('favicon-32x32.png')));

        try {
            $order = Order::create([
                'order_number' => 'ORD-PHOTOTEST1',
                'region_id' => $region->id,
                'customer_name' => 'Gönderici Ahmet',
                'customer_email' => 'ahmet@example.com',
                'customer_phone' => '0532 111 22 33',
                'recipient_name' => 'Alıcı Ayşe',
                'recipient_phone' => '0544 999 88 77',
                'recipient_district' => 'Kadıköy',
                'address' => 'Moda Cad. No:10',
                'total_amount' => 989,
                'payment_method' => 'paytr',
                'payment_status' => 'paid',
                'status' => 'Fotoğraf Onayında',
                'preparation_photo' => $relPath,
            ]);

            $resolved = MediaUrl::resolve($relPath);
            $this->assertNotNull($resolved);
            $this->assertStringContainsString('/medya/'.$relPath, $resolved);

            // Doğrudan /medya/ uç noktası 200 dönmeli (sembolik link olmadan da çalışmalı)
            $this->get(route('media.public', ['path' => $relPath]))->assertStatus(200);

            // Admin sipariş detayı: kırık asset('storage/...') yerine /medya/... kullanmalı, gönderici telefonunu hedeflemeli
            $adminHtml = $this->actingAs($admin)
                ->get(route('admin.orders.show', $order))
                ->assertStatus(200)
                ->assertSee('/medya/'.$relPath, false)
                ->assertSee('https://wa.me/905321112233', false)
                ->assertSee('Göndericinin Gördüğü Ekran')
                ->assertDontSee('https://wa.me/905449998877', false)
                ->getContent();

            $this->assertStringNotContainsString(asset('storage/'.$relPath), $adminHtml);

            // Takip ekranı: fotoğraf görünür olmalı ve müşteri onayına tık bekleyen buton olmamalı
            $this->get(route('order.track', ['order_number' => 'ORD-PHOTOTEST1']))
                ->assertStatus(200)
                ->assertSee('/medya/'.$relPath, false)
                ->assertSee('Atölyede Hazırlanan Çiçeğinizin Fotoğrafı')
                ->assertSee('onay işlemi gerekmeden', false);

            // Netgsm bildiriminde fotoğraf yalnızca göndericiye (customer_phone) gitmeli, alıcıya (recipient_phone) gitmemeli
            Setting::set('netgsm_wp_enabled', '1');
            Setting::set('netgsm_wp_auth_type', 'bearer');
            Setting::set('netgsm_wp_token', 'test-token');
            Http::fake(['whatsappapi.netgsm.com.tr/*' => Http::response(['status' => true, 'id' => 'm1'], 200)]);

            app(\App\Services\NetgsmWhatsappService::class)->notifyPreparationPhoto($order);

            Http::assertSent(function ($req) {
                if (($req['to'] ?? null) === '905321112233') {
                    return true;
                }

                return collect($req->data())->contains(
                    fn ($part) => is_array($part) && ($part['name'] ?? null) === 'to' && ($part['contents'] ?? null) === '905321112233'
                );
            });
            Http::assertNotSent(function ($req) {
                if (($req['to'] ?? null) === '905449998877') {
                    return true;
                }

                return collect($req->data())->contains(
                    fn ($part) => is_array($part) && ($part['name'] ?? null) === 'to' && ($part['contents'] ?? null) === '905449998877'
                );
            });
        } finally {
            @unlink($storageFile);
        }
    }

    public function test_turkish_pagination_renders_without_raw_translation_keys(): void
    {
        $resp = $this->get(route('products.index', ['page' => 2]));
        $resp->assertStatus(200)
            ->assertSee('Önceki')
            ->assertSee('Sonraki')
            ->assertSee('Gösterilen:')
            ->assertDontSee('pagination.previous')
            ->assertDontSee('pagination.next');
    }

    public function test_admin_bell_and_craftsman_use_villain_order_audio(): void
    {
        $this->assertFileExists(public_path('audio/siparis-geldi-villain.mp3'));
        $this->assertGreaterThan(10000, filesize(public_path('audio/siparis-geldi-villain.mp3')));
        $this->assertFileExists(public_path('js/villain-order-sound.js'));

        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertStatus(200)
            ->assertSee('Zil Açık')
            ->assertSee('villain-order-sound.js', false)
            ->assertSee('siparis-geldi-villain.mp3', false);

        $this->actingAs($admin)
            ->get(route('admin.workshop.craftsman'))
            ->assertStatus(200)
            ->assertSee('villain-order-sound.js', false)
            ->assertSee('siparis-geldi-villain.mp3', false);
    }

    public function test_soft_pastel_banners_inline_css_local_icons_ard_and_guest_page_cache(): void
    {
        \App\Http\Middleware\GuestPageCache::flushAll();

        $home = $this->get('/')
            ->assertStatus(200)
            ->assertDontSee('from-slate-950/85', false)
            ->assertDontSee('from-slate-950/90', false)
            ->assertDontSee('cdnjs.cloudflare.com', false)
            ->assertSee('fa-solid-900.woff2?v=651sub', false)
            ->assertSee('-320.webp', false)
            ->assertSee('bg-[#FDF0F4]', false);

        $html = $home->getContent();
        $this->assertStringNotContainsString('<link rel="stylesheet" href="/build/assets/', $html);
        $this->assertStringNotContainsString('__TB_CSRF_TOKEN__', $html);
        $this->assertStringNotContainsString('fa-regular-400', $html);
        $this->assertStringNotContainsString('fa-brands-400', $html);
        $this->assertStringNotContainsString('figtree-latin-600', $html);
        $this->assertStringContainsString('cv-auto', $html);
        $this->assertStringContainsString('-96.webp', $html);
        $this->assertStringContainsString('Figtree Fallback', $html);

        $this->get('/.well-known/ard.json')
            ->assertStatus(200)
            ->assertJsonStructure(['specVersion', 'entries']);

        \App\Http\Middleware\GuestPageCache::$enabledInTests = true;
        try {
            $miss = $this->get('/iletisim');
            $miss->assertStatus(200);
            $this->assertSame('MISS', $miss->headers->get('X-Page-Cache'));
            $this->assertStringNotContainsString('__TB_CSRF_TOKEN__', $miss->getContent());

            $hit = $this->get('/iletisim');
            $hit->assertStatus(200);
            $this->assertSame('HIT', $hit->headers->get('X-Page-Cache'));
            $this->assertStringNotContainsString('__TB_CSRF_TOKEN__', $hit->getContent());

            \App\Http\Middleware\GuestPageCache::flushAll();
            $afterFlush = $this->get('/iletisim');
            $afterFlush->assertStatus(200);
            $this->assertSame('MISS', $afterFlush->headers->get('X-Page-Cache'));
        } finally {
            \App\Http\Middleware\GuestPageCache::$enabledInTests = false;
            \App\Http\Middleware\GuestPageCache::flushAll();
        }
    }

    public function test_google_tag_conversion_labels_analytics_collector_ads_profit_and_merchant_center(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        // Legacy Google Tag ID must NOT render unless explicitly configured by owner
        $cleanHtml = $this->get('/')->assertStatus(200)->getContent();
        $this->assertStringNotContainsString('AW-307666873', $cleanHtml);
        $this->assertStringNotContainsString('googletagmanager.com/gtag/js', $cleanHtml);

        // 1. Save Google Tag, Conversion Labels, Verification, and GA4 in Admin SEO page
        $this->actingAs($admin)
            ->post(route('admin.marketing.store'), [
                'google_ads_id' => 'AW-999111222',
                'google_analytics_id' => 'G-TAZE123456',
                'google_ads_purchase_label' => 'PurChAsE999',
                'google_ads_whatsapp_label' => 'AW-999111222/WaClIcK888',
                'google_ads_phone_label' => 'PhOnE777',
                'google_verification' => '<meta name="google-site-verification" content="verify-tok-123" />',
            ])
            ->assertRedirect();

        $homeHtml = $this->get('/')->assertStatus(200)->getContent();
        $this->assertStringContainsString('googletagmanager.com/gtag/js?id=G-TAZE123456', $homeHtml);
        $this->assertStringContainsString('AW-999111222', $homeHtml);
        $this->assertSame('AW-999111222/PurChAsE999', \App\Services\TrackingService::formatConversionTarget('AW-999111222', 'PurChAsE999'));
        $this->assertSame('AW-18618340715/pKqiCM6g_sgdEOuq9a1F', \App\Services\TrackingService::formatConversionTarget('18618340715', 'pKqiCM6g_sgdEOuq9a1F'));
        $this->assertSame('AW-999111222/WaClIcK888', \App\Services\TrackingService::formatConversionTarget('AW-999111222', 'AW-999111222/WaClIcK888'));
        $this->assertStringContainsString('PurChAsE999', $homeHtml);
        $this->assertStringContainsString('WaClIcK888', $homeHtml);
        $this->assertStringContainsString('PhOnE777', $homeHtml);
        $this->assertStringContainsString('<meta name="google-site-verification" content="verify-tok-123">', $homeHtml);

        // Product page emits view_item and add_to_cart tracking
        $product = Product::where('is_active', true)->orderByDesc('id')->firstOrFail();
        $productHtml = $this->get(route('product.show', $product->slug))->assertStatus(200)->getContent();
        $this->assertStringContainsString("gtag('event', 'view_item'", $productHtml);
        $this->assertStringContainsString("gtag('event', 'add_to_cart'", $productHtml);

        // Order success page emits single-fire purchase + conversion
        $region = Region::firstOrFail();
        $order = Order::create([
            'order_number' => 'ORDTAGTEST1',
            'region_id' => $region->id,
            'customer_name' => 'Test Alıcı',
            'customer_phone' => '05551234567',
            'address' => 'Test Adres Esenyurt',
            'total_amount' => 1290.00,
            'total_cost' => 600.00,
            'status' => 'Ödeme Alındı (Onaylandı)',
            'payment_method' => 'paytr',
            'landing_channel' => 'google_ads',
            'gclid' => 'EAIaIQobChMI_test_1',
            'utm_source' => 'google',
            'utm_medium' => 'cpc',
            'utm_campaign' => 'istanbul-gul',
        ]);
        $successHtml = $this->get(route('cart.success', $order->order_number))->assertStatus(200)->getContent();
        $this->assertStringContainsString("gtag('event', 'purchase'", $successHtml);
        $this->assertStringContainsString('ORDTAGTEST1', $successHtml);
        $this->assertStringContainsString('tb_tracked_purchase_', $successHtml);

        // 2. First-party Analytics Collector: Organic + Google Ads + Deduplicated Purchase + Bot skip
        $this->postJson(route('api.analytics.collect'), [
            'event_type' => 'pageview',
            'path' => '/kategori/gul-buketleri',
            'referrer' => 'https://www.google.com/search?q=gul+buketi',
            'visitor_id' => 'vis_org_1',
            'session_key' => 'ses_org_1',
        ])->assertStatus(200)->assertJson(['ok' => true, 'channel' => 'organic']);

        $this->postJson(route('api.analytics.collect'), [
            'event_type' => 'pageview',
            'path' => '/',
            'visitor_id' => 'vis_ads_1',
            'session_key' => 'ses_ads_1',
            'attribution' => [
                'gclid' => 'EAIaIQobChMI_test_1',
                'utm_source' => 'google',
                'utm_medium' => 'cpc',
                'utm_campaign' => 'istanbul-gul',
            ],
        ])->assertStatus(200)->assertJson(['ok' => true, 'channel' => 'google_ads']);

        $this->postJson(route('api.analytics.collect'), [
            'event_type' => 'purchase',
            'order_number' => 'ORDTAGTEST1',
            'value' => 1290,
            'visitor_id' => 'vis_ads_1',
            'session_key' => 'ses_ads_1',
            'attribution' => ['gclid' => 'EAIaIQobChMI_test_1', 'utm_campaign' => 'istanbul-gul'],
        ])->assertStatus(200)->assertJson(['ok' => true]);

        $this->postJson(route('api.analytics.collect'), [
            'event_type' => 'purchase',
            'order_number' => 'ORDTAGTEST1',
            'value' => 1290,
            'visitor_id' => 'vis_ads_1',
            'session_key' => 'ses_ads_1',
        ])->assertStatus(200)->assertJson(['ok' => true, 'deduplicated' => true]);

        $this->assertSame(
            1,
            \App\Models\SiteAnalyticsEvent::where('event_type', 'purchase')->where('order_number', 'ORDTAGTEST1')->count()
        );

        // 3. Admin Analytics & Ads Profit & Merchant Center Panels
        $this->actingAs($admin)
            ->get(route('admin.marketing.analytics'))
            ->assertStatus(200)
            ->assertSee('Organik Giriş Nedir')
            ->assertSee('/kategori/gul-buketleri')
            ->assertSee('Haftalık');

        $this->actingAs($admin)
            ->post(route('admin.marketing.ads.spend.store'), [
                'spend_date' => now()->toDateString(),
                'platform' => 'google_ads',
                'campaign_name' => 'istanbul-gul',
                'amount' => 300,
                'clicks_reported' => 25,
            ])
            ->assertRedirect();

        $this->actingAs($admin)
            ->get(route('admin.marketing.ads'))
            ->assertStatus(200)
            ->assertSee('istanbul-gul')
            ->assertSee('Negatif Anahtar Kelime Listesi')
            ->assertSee('1.290');

        // 4. Google Merchant Center Toggle & XML Feed
        $hiddenProduct = Product::where('is_active', true)->orderByDesc('id')->skip(1)->firstOrFail();
        $product->update(['merchant_title' => 'Özel Shopping Gül Buketi Başlık']);
        $this->actingAs($admin)
            ->post(route('admin.marketing.merchant.toggle', $hiddenProduct))
            ->assertRedirect();

        $this->assertFalse((bool) $hiddenProduct->fresh()->show_in_merchant);

        $feedXml = $this->get(route('feed.googleMerchant'))
            ->assertStatus(200)
            ->getContent();
        $this->assertStringContainsString('Özel Shopping Gül Buketi Başlık', $feedXml);
        $this->assertStringNotContainsString(route('product.show', $hiddenProduct->slug), $feedXml);

        $this->actingAs($admin)
            ->get(route('admin.marketing.merchant'))
            ->assertStatus(200)
            ->assertSee($hiddenProduct->name)
            ->assertSee('Özel Shopping Gül Buketi Başlık');

        $this->actingAs($admin)
            ->get(route('admin.products.edit', $product))
            ->assertStatus(200)
            ->assertSee('Google Merchant Center')
            ->assertSee('show_in_merchant');

        $this->actingAs($admin)
            ->get(route('admin.marketing.seo'))
            ->assertStatus(200)
            ->assertSee('taze buket')
            ->assertSee('Yeni Script Ekle')
            ->assertDontSee('su arıtma')
            ->assertDontSee('lg membran')
            ->assertDontSee('Popüler Cihazlar');

        // 5. Multiple custom scripts: save Script 1, then append Script 2 + disabled Script 3 without losing Script 1
        $this->actingAs($admin)
            ->post(route('admin.marketing.store'), [
                'custom_scripts_submitted' => '1',
                'custom_scripts' => [
                    [
                        'uid' => 's1',
                        'name' => 'Script 1 — Head Etiketi',
                        'placement' => 'head',
                        'enabled' => '1',
                        'code' => '<meta name="tb-script-one" content="ok">',
                    ],
                ],
            ])
            ->assertRedirect();

        $this->actingAs($admin)
            ->post(route('admin.marketing.store'), [
                'custom_scripts_submitted' => '1',
                'custom_scripts' => [
                    [
                        'uid' => 's1',
                        'name' => 'Script 1 — Head Etiketi',
                        'placement' => 'head',
                        'enabled' => '1',
                        'code' => '<meta name="tb-script-one" content="ok">',
                    ],
                    [
                        'uid' => 's2',
                        'name' => 'Script 2 — Body Sonu',
                        'placement' => 'body_end',
                        'enabled' => '1',
                        'code' => '<!-- TB_SCRIPT_TWO_ACTIVE -->',
                    ],
                    [
                        'uid' => 's3',
                        'name' => 'Script 3 — Pasif',
                        'placement' => 'body_start',
                        'enabled' => '0',
                        'code' => '<!-- TB_SCRIPT_THREE_PAUSED -->',
                    ],
                ],
            ])
            ->assertRedirect();

        $seoAfterHtml = $this->actingAs($admin)
            ->get(route('admin.marketing.seo'))
            ->assertStatus(200)
            ->getContent();
        $this->assertStringContainsString('Script 1 — Head Etiketi', $seoAfterHtml);
        $this->assertStringContainsString('Script 2 — Body Sonu', $seoAfterHtml);
        $this->assertStringContainsString('Script 3 — Pasif', $seoAfterHtml);

        $multiScriptHome = $this->get('/')->assertStatus(200)->getContent();
        $this->assertStringContainsString('<meta name="tb-script-one" content="ok">', $multiScriptHome);
        $this->assertStringContainsString('<!-- TB_SCRIPT_TWO_ACTIVE -->', $multiScriptHome);
        $this->assertStringNotContainsString('<!-- TB_SCRIPT_THREE_PAUSED -->', $multiScriptHome);

        // 6. Google Demand Gen (Talep Yaratma) görselleri, reklam metinleri ve yeni MP4 reklam videoları
        $adsPageHtml = $this->actingAs($admin)
            ->get(route('admin.marketing.ads'))
            ->assertStatus(200)
            ->getContent();
        $this->assertStringContainsString('Talep Yaratma (Demand Gen)', $adsPageHtml);
        $this->assertStringContainsString('utm_medium=demandgen', $adsPageHtml);
        $this->assertStringContainsString('yatay-191-ayni-gun-guller.jpg', $adsPageHtml);
        $this->assertStringContainsString('dikey-916-hikaye-shorts-kart.jpg', $adsPageHtml);
        $this->assertStringContainsString('temiz-191-yatay-kirmizi-gul.jpg', $adsPageHtml);
        $this->assertStringContainsString('Aynı Gün Ücretsiz Çiçek Teslimatı', $adsPageHtml);
        $this->assertStringContainsString('video-1-unuttun-mu-shorts-916.mp4', $adsPageHtml);
        $this->assertStringContainsString('video-3-youtube-hikaye-169.mp4', $adsPageHtml);
    }

    public function test_free_delivery_badges_add_to_cart_buttons_and_fast_maps_address_finder(): void
    {
        FeatureFlag::updateOrCreate(['key' => 'online_sales'], ['name' => 'Online Satış', 'is_enabled' => true]);
        $admin = User::factory()->create(['is_admin' => true, 'role' => 'admin']);
        $product = Product::where('is_active', true)->where('in_stock', true)->firstOrFail();

        // 1. Anasayfa ürün kartlarında "Ücretsiz Teslimat" ve doğrudan "Sepete Ekle" butonu bulunmalı
        $homeHtml = $this->get('/')->assertStatus(200)->getContent();
        $this->assertStringContainsString('Ücretsiz Teslimat', $homeHtml);
        $this->assertStringContainsString('tbQuickAddToCart', $homeHtml);
        $this->assertStringContainsString('Sepete Ekle', $homeHtml);
        $this->assertStringContainsString('data-cart-badge', $homeHtml);

        // 2. Ürün detay sayfasında hem "Sepete Ekle" hem "Hemen Sipariş Ver" hem de "Konumumu Bul" olmalı ve x-data özelliği kırılmamalı
        $productHtml = $this->get(route('product.show', $product->slug))->assertStatus(200)->getContent();
        $this->assertStringContainsString('addToCartOnly()', $productHtml);
        $this->assertStringContainsString('Sepete Ekle', $productHtml);
        $this->assertStringContainsString('Hemen Sipariş Ver', $productHtml);
        $this->assertStringContainsString('Konumumu Bul', $productHtml);
        $this->assertStringNotContainsString('meta[name="csrf-token"]', $productHtml);
        $dom = new \DOMDocument();
        @$dom->loadHTML('<?xml encoding="utf-8" ?>' . $productHtml);
        $xpath = new \DOMXPath($dom);
        $xDataNodes = $xpath->query('//*[contains(@x-data, "addToCartOnly")]');
        $this->assertGreaterThanOrEqual(1, $xDataNodes->length, 'Product page x-data attribute must remain valid HTML.');

        // 3. Hızlı sepete ekleme (AJAX JSON) teslimat tarihi seçilmeden de çalışmalı ve toplam adedi dönmeli
        $this->postJson(route('cart.add', $product->id), ['quantity' => 1])
            ->assertStatus(200)
            ->assertJson(['status' => 'success', 'cartCount' => 1]);
        $this->postJson(route('cart.add', $product->id), ['quantity' => 1])
            ->assertStatus(200)
            ->assertJson(['status' => 'success', 'cartCount' => 2]);

        // 4. Hızlı adres arama (mode=address) ve GPS ters coğrafi kodlama (/api/location-reverse)
        $this->getJson(route('api.locationSearch', ['q' => 'Moda', 'mode' => 'address']))
            ->assertStatus(200)
            ->assertJsonStructure(['provider', 'results' => [['region_id', 'full_address', 'display_label']]]);

        $this->getJson(route('api.locationReverse', ['lat' => 41.0082, 'lng' => 28.9784]))
            ->assertStatus(200)
            ->assertJson(['ok' => true])
            ->assertJsonStructure(['result' => ['region_id', 'city', 'district', 'full_address']]);

        // 5. Ödeme sayfasında hızlı adres bulucu, GPS ve Google Haritalar doğrulama bağlantısı olmalı
        $checkoutHtml = $this->withSession(['checkout_guest' => true])
            ->get(route('checkout'))
            ->assertStatus(200)
            ->getContent();
        $this->assertStringContainsString('Hızlı Adres Bul', $checkoutHtml);
        $this->assertStringContainsString('Konumumu Bul (GPS)', $checkoutHtml);
        $this->assertStringContainsString("Google Haritalar'da Doğrula", $checkoutHtml);

        // 6. Admin Genel Ayarlar'da Google Maps Places API anahtarı kaydedilip aktif sağlayıcıya geçebilmeli
        $this->actingAs($admin)
            ->get(route('admin.settings.index'))
            ->assertStatus(200)
            ->assertSee('google_places_api_key', false);

        $this->actingAs($admin)
            ->post(route('admin.settings.store'), ['google_places_api_key' => 'AIzaTestMapsKey123'])
            ->assertRedirect();

        $this->assertSame('google_places', app(\App\Services\LocationSearchService::class)->activeProvider());
    }

    public function test_dual_gtm_google_ads_tracking_and_search_ads_starter_kit(): void
    {
        $admin = User::factory()->create(['is_admin' => true, 'role' => 'admin']);

        // When GTM AND Google Ads Conversion ID (+ Microsoft Clarity) are configured, all load cleanly
        $this->actingAs($admin)
            ->post(route('admin.marketing.store'), [
                'gtm_id' => 'GTM-W25C4DWL',
                'google_ads_id' => '18618340715',
                'google_ads_begin_checkout_label' => 'pKqiCM6g_sgdEOuq9a1F',
                'google_ads_purchase_label' => 'PurConvLabel1',
                'clarity_id' => '<script>clarity("script","p9ClarityTest1")</script>',
            ])
            ->assertRedirect();

        $homeHtml = $this->get('/')->assertStatus(200)->getContent();
        $this->assertStringContainsString('googletagmanager.com/gtm.js?id=GTM-W25C4DWL', $homeHtml);
        $this->assertStringContainsString('googletagmanager.com/gtag/js?id=AW-18618340715', $homeHtml);
        $this->assertStringContainsString('clarity.ms/tag/p9ClarityTest1', $homeHtml);
        $this->assertStringContainsString("gtag('config', 'AW-18618340715'", $homeHtml);
        $this->assertStringContainsString('pKqiCM6g_sgdEOuq9a1F', $homeHtml);
        $this->assertStringContainsString('PurConvLabel1', $homeHtml);
        $this->assertSame('abcClarity99', \App\Services\TrackingService::sanitizeClarityId('https://www.clarity.ms/tag/abcClarity99'));
        $this->assertSame('realClarity88', \App\Services\TrackingService::sanitizeClarityId('(window, document, "clarity", "script", "realClarity88");'));

        $adsHtml = $this->actingAs($admin)
            ->get(route('admin.marketing.ads'))
            ->assertStatus(200)
            ->getContent();

        $this->assertStringContainsString('Google Arama Ağı (Search Ads)', $adsHtml);
        $this->assertStringContainsString('Grup 1: Esenyurt, Beylikdüzü, Avcılar &amp; Başakşehir', $adsHtml);
        $this->assertStringContainsString('Grup 2: Aralık Özel — Kokina &amp; Yılbaşı Çiçeği', $adsHtml);
        $this->assertStringContainsString('Grup 3: Kırmızı Gül &amp; Özür / Romantik', $adsHtml);
        $this->assertStringContainsString('Grup 4: Doğum Günü, Papatya &amp; Orkide', $adsHtml);
        $this->assertStringContainsString('[esenyurt çiçekçi]', $adsHtml);
        $this->assertStringContainsString('[kokina çiçeği siparişi]', $adsHtml);
        $this->assertStringContainsString('utm_campaign=arama-4ilce', $adsHtml);
        $this->assertStringContainsString('çiçeksepeti', $adsHtml);

        // Enforce strict Google Search Ads character budgets on starter kit strings
        $controller = new \App\Http\Controllers\Admin\AnalyticsController();
        $ref = new \ReflectionMethod($controller, 'buildSearchAdsStarterKit');
        $ref->setAccessible(true);
        $kit = $ref->invoke($controller);

        foreach ($kit['ad_groups'] as $grp) {
            foreach ($grp['headlines'] as $headline) {
                $this->assertLessThanOrEqual(30, mb_strlen($headline), "Headline over 30 chars: {$headline}");
            }
            foreach ($grp['descriptions'] as $description) {
                $this->assertLessThanOrEqual(90, mb_strlen($description), "Description over 90 chars: {$description}");
            }
        }
        foreach ($kit['sitelinks'] as $sl) {
            $this->assertLessThanOrEqual(25, mb_strlen($sl['title']));
            $this->assertLessThanOrEqual(35, mb_strlen($sl['desc1']));
            $this->assertLessThanOrEqual(35, mb_strlen($sl['desc2']));
        }
        foreach ($kit['callouts'] as $co) {
            $this->assertLessThanOrEqual(25, mb_strlen($co));
        }
    }

    public function test_balanced_own_and_part3_showcase_migration_and_category_showcases(): void
    {
        app(\Database\Seeders\UncleCatalogExpansionSeeder::class)->run();
        app(\Database\Seeders\Part3CiceksepetiCatalogSeeder::class)->run();

        $migration = require database_path('migrations/2026_12_11_123000_mix_own_products_in_popular_showcase.php');
        $migration->up();

        $configuredIds = \App\Services\PopularShowcaseService::extractConfiguredIds(
            \App\Models\Setting::all()->pluck('value', 'key')->toArray()
        );
        $this->assertCount(20, $configuredIds);
        $this->assertSame('20', \App\Models\Setting::where('key', 'popular_showcase_count')->value('value'));

        $productsById = Product::whereIn('id', $configuredIds)->get()->keyBy('id');
        $ownCount = 0;
        $part3Count = 0;
        foreach ($configuredIds as $id) {
            $prod = $productsById->get($id);
            $this->assertNotNull($prod);
            if (\App\Services\PopularShowcaseService::isPart3Product($prod)) {
                $part3Count++;
            } else {
                $ownCount++;
            }
        }
        $this->assertSame(12, $ownCount);
        $this->assertSame(8, $part3Count);

        // First two items on homepage showcase must be own studio/admin products
        $first = $productsById->get($configuredIds[0]);
        $second = $productsById->get($configuredIds[1]);
        $this->assertFalse(\App\Services\PopularShowcaseService::isPart3Product($first));
        $this->assertFalse(\App\Services\PopularShowcaseService::isPart3Product($second));

        $homeHtml = $this->get(route('home'))
            ->assertStatus(200)
            ->assertSee($first->name)
            ->assertSee($second->name)
            ->assertSee('7 Kırmızı Gül Buketi')
            ->getContent();

        $this->assertStringNotContainsString('Cenaze ve Merasime Çelenk', $homeHtml);
    }

    public function test_istanbul_only_delivery_mode_shows_out_of_area_addresses_as_undeliverable_and_blocks_orders(): void
    {
        FeatureFlag::updateOrCreate(['key' => 'online_sales'], ['name' => 'Online Satış', 'is_enabled' => true]);
        $admin = User::factory()->create(['is_admin' => true, 'role' => 'superadmin']);
        $product = Product::where('is_active', true)->where('in_stock', true)->firstOrFail();

        // Seed minimal provinces if Ankara is missing in minimal test fixture
        Region::firstOrCreate(['city' => 'İstanbul', 'name' => 'Esenyurt'], ['is_active' => false]);
        Region::firstOrCreate(['city' => 'İstanbul', 'name' => 'Kadıköy'], ['is_active' => false]);
        $cankaya = Region::firstOrCreate(['city' => 'Ankara', 'name' => 'Çankaya'], ['is_active' => true]);

        // 1. Admin preset: Sadece İstanbul açık, diğer tüm TR kapalı
        $this->actingAs($admin)
            ->get(route('admin.regions.index'))
            ->assertStatus(200)
            ->assertSee("Sadece İstanbul'u Aç", false);

        $this->actingAs($admin)
            ->post(route('admin.regions.toggleAll'), ['action' => 'only_istanbul'])
            ->assertRedirect();

        $this->assertGreaterThan(0, Region::where('city', 'İstanbul')->where('is_active', true)->count());
        $this->assertSame(0, Region::where('city', 'İstanbul')->where('is_active', false)->count());
        $this->assertSame(0, Region::where('city', '!=', 'İstanbul')->where('is_active', true)->count());

        // 2. Popüler öneriler boş arama yaptığında dolu gelmeli (hiçbir zaman boş kalmamalı)
        $popularJson = $this->getJson(route('api.locationSearch', ['q' => '']))
            ->assertStatus(200)
            ->json('results');
        $this->assertNotEmpty($popularJson);
        $this->assertTrue((bool) ($popularJson[0]['deliverable'] ?? false));

        // 3. Google Haritalar açık adresleri (kapalı şehir dahil) göstermeli, ancak kapalıyı deliverable=false işaretlemeli
        \App\Models\Setting::set('google_places_api_key', 'AIzaTestMapsKeyIstanbulOnly');
        \Illuminate\Support\Facades\Http::fake([
            'maps.googleapis.com/*' => \Illuminate\Support\Facades\Http::response([
                'predictions' => [
                    [
                        'description' => 'Atatürk Blv., Kızılay, Çankaya/Ankara, Türkiye',
                        'structured_formatting' => [
                            'main_text' => 'Atatürk Blv., Kızılay',
                            'secondary_text' => 'Çankaya/Ankara, Türkiye',
                        ],
                    ],
                    [
                        'description' => 'Doğan Araslı Blv., Esenyurt/İstanbul, Türkiye',
                        'structured_formatting' => [
                            'main_text' => 'Doğan Araslı Blv.',
                            'secondary_text' => 'Esenyurt/İstanbul, Türkiye',
                        ],
                    ],
                ],
            ], 200),
        ]);

        $addrRes = $this->getJson(route('api.locationSearch', ['q' => 'Atatürk Bulvarı', 'mode' => 'address']))
            ->assertStatus(200)
            ->json('results');

        $closedMatch = collect($addrRes)->first(fn ($r) => str_contains($r['full_address'] ?? '', 'Kızılay'));
        $openMatch = collect($addrRes)->first(fn ($r) => str_contains($r['full_address'] ?? '', 'Esenyurt'));

        $this->assertNotNull($closedMatch);
        $this->assertFalse((bool) ($closedMatch['deliverable'] ?? true));
        $this->assertNotEmpty($closedMatch['unavailable_reason']);

        $this->assertNotNull($openMatch);
        $this->assertTrue((bool) ($openMatch['deliverable'] ?? false));

        // 4. Kapalı bölge seçilemez, sepete bağlanamaz ve ödemeye/siparişe geçemez
        $this->postJson(route('api.setDeliveryRegion'), [
            'region_id' => $cankaya->id,
        ])->assertStatus(422);

        $this->postJson(route('cart.add', $product->id), [
            'quantity' => 1,
            'region_id' => $cankaya->id,
        ])->assertStatus(422);

        $esenyurt = Region::where('city', 'İstanbul')->where('name', 'Esenyurt')->firstOrFail();
        $this->postJson(route('cart.add', $product->id), [
            'quantity' => 1,
            'region_id' => $esenyurt->id,
        ])->assertStatus(200);

        $this->withSession(['checkout_guest' => true])
            ->post(route('checkout.process'), [
                'customer_name' => 'Test Alıcı',
                'customer_phone' => '05321112233',
                'address' => 'Kızılay Cad. No:5',
                'region_id' => $cankaya->id,
            ])
            ->assertSessionHasErrors('region_id');
    }

    public function test_admin_bulk_pricing_supports_percentage_and_fixed_discounts_with_visibility_toggle_and_rollback(): void
    {
        $admin = User::firstOrCreate(
            ['email' => 'admin@yenicicek.com'],
            [
                'name' => 'Florist Admin',
                'password' => bcrypt('cicek123456'),
                'is_admin' => true,
                'role' => 'admin',
            ]
        );

        $category = Category::create([
            'name' => 'Toplu İndirim Test Kategorisi',
            'slug' => 'toplu-indirim-test-kategorisi',
            'is_active' => true,
        ]);

        $p1 = Product::create([
            'category_id' => $category->id,
            'name' => 'Test Kırmızı Güller',
            'slug' => 'test-kirmizi-guller-batch',
            'price' => 1000,
            'campaign_price' => null,
            'stock' => 20,
            'is_active' => true,
            'variants' => [
                ['key' => 'klasik', 'label' => 'Klasik', 'price' => 1000, 'campaign_price' => null, 'is_default' => true],
                ['key' => 'luks', 'label' => 'Lüks', 'price' => 1500, 'campaign_price' => null, 'is_default' => false],
            ],
        ]);

        $p2 = Product::create([
            'category_id' => $category->id,
            'name' => 'Test Orkide Kampanyalı',
            'slug' => 'test-orkide-kampanyali-batch',
            'price' => 1200,
            'campaign_price' => 1000,
            'stock' => 20,
            'is_active' => true,
        ]);

        $p3 = Product::create([
            'category_id' => $category->id,
            'name' => 'Test Mini Sukulent',
            'slug' => 'test-mini-sukulent-batch',
            'price' => 100,
            'campaign_price' => null,
            'stock' => 20,
            'is_active' => true,
        ]);

        // 1. Admin UI yüklenir ve yön / görünüm seçenekleri görünür
        $this->actingAs($admin)
            ->get(route('admin.prices.index'))
            ->assertStatus(200)
            ->assertSee('Fiyat Artır (Zam)')
            ->assertSee('Fiyat Azalt (İndirim)')
            ->assertSee('İndirimi Göster (Kampanya Modu)')
            ->assertSee('İndirimi Gizle (Sadece Yeni Net Fiyat)');

        // 2. %100 ve üzeri indirim reddedilir
        $this->actingAs($admin)
            ->post(route('admin.prices.store'), [
                'title' => 'Geçersiz İndirim',
                'direction' => 'decrease',
                'action_type' => 'percentage',
                'action_value' => 100,
                'show_discount' => '1',
                'category_id' => $category->id,
            ])
            ->assertSessionHasErrors('action_value');

        $this->assertSame(0, PriceSnapshot::count());

        // 3. Yüzdelik (%20) İndirim + Vitrinde Göster (show_discount=1)
        $this->actingAs($admin)
            ->post(route('admin.prices.store'), [
                'title' => 'Hafta Sonu %20 İndirim',
                'special_occasion' => 'hafta_sonu',
                'direction' => 'decrease',
                'action_type' => 'percentage',
                'action_value' => 20,
                'show_discount' => '1',
                'category_id' => $category->id,
            ])
            ->assertRedirect(route('admin.prices.index'));

        $snapPercentVisible = PriceSnapshot::latest('id')->firstOrFail();
        $this->assertSame('decrease', $snapPercentVisible->direction);
        $this->assertTrue($snapPercentVisible->show_discount);
        $this->assertSame('-%20', $snapPercentVisible->formattedChangeLabel());

        $p1->refresh();
        $p2->refresh();
        $p3->refresh();

        $this->assertEquals(1000.0, (float) $p1->price);
        $this->assertEquals(800.0, (float) $p1->campaign_price);
        $this->assertSame(20, $p1->discount_percent);
        $this->assertEquals(800.0, (float) $p1->variants[0]['campaign_price']);
        $this->assertEquals(1200.0, (float) $p1->variants[1]['campaign_price']);

        $this->assertEquals(1200.0, (float) $p2->price);
        $this->assertEquals(800.0, (float) $p2->campaign_price);
        $this->assertEquals(100.0, (float) $p3->price);
        $this->assertEquals(80.0, (float) $p3->campaign_price);

        // Vitrinde çizili eski fiyat ve %20 rozeti görünür
        $this->get(route('product.show', $p1->slug))
            ->assertStatus(200)
            ->assertSee('discount_percent: 20', false);

        // Rollback tüm fiyatları ve varyantları geri alır
        $this->actingAs($admin)
            ->post(route('admin.prices.rollback', $snapPercentVisible))
            ->assertRedirect(route('admin.prices.index'));

        $p1->refresh();
        $p2->refresh();
        $p3->refresh();

        $this->assertEquals(1000.0, (float) $p1->price);
        $this->assertNull($p1->campaign_price);
        $this->assertNull($p1->variants[0]['campaign_price']);
        $this->assertNull($p1->variants[1]['campaign_price']);
        $this->assertEquals(1200.0, (float) $p2->price);
        $this->assertEquals(1000.0, (float) $p2->campaign_price);
        $this->assertEquals(100.0, (float) $p3->price);
        $this->assertNull($p3->campaign_price);

        // 4. Sabit (-150 TL) İndirim + İndirim Gizli / Net Fiyat (show_discount=0) + Alt Sınır (1 TL) Koruması
        $this->actingAs($admin)
            ->post(route('admin.prices.store'), [
                'title' => 'Sessiz -150 TL Fiyat Güncellemesi',
                'direction' => 'decrease',
                'action_type' => 'fixed',
                'action_value' => 150,
                'show_discount' => '0',
                'category_id' => $category->id,
            ])
            ->assertRedirect(route('admin.prices.index'));

        $snapFixedHidden = PriceSnapshot::latest('id')->firstOrFail();
        $this->assertSame('decrease', $snapFixedHidden->direction);
        $this->assertFalse($snapFixedHidden->show_discount);

        $p1->refresh();
        $p2->refresh();
        $p3->refresh();

        $this->assertEquals(850.0, (float) $p1->price);
        $this->assertNull($p1->campaign_price);
        $this->assertNull($p1->discount_percent);
        $this->assertEquals(1350.0, (float) $p1->variants[1]['price']);
        $this->assertNull($p1->variants[1]['campaign_price']);

        $this->assertEquals(850.0, (float) $p2->price);
        $this->assertNull($p2->campaign_price);

        // 100 - 150 <= 0 olmamalı, 1 TL taban fiyat korunmalı
        $this->assertEquals(1.0, (float) $p3->price);
        $this->assertNull($p3->campaign_price);

        // Vitrin ürün sayfasında indirim gizli olmalı
        $this->get(route('product.show', $p1->slug))
            ->assertStatus(200)
            ->assertSee('discount_percent: null', false);

        // Rollback orijinal fiyatları ve p2'nin önceki kampanya fiyatını geri getirir
        $this->actingAs($admin)
            ->post(route('admin.prices.rollback', $snapFixedHidden))
            ->assertRedirect(route('admin.prices.index'));

        $p1->refresh();
        $p2->refresh();
        $p3->refresh();

        $this->assertEquals(1000.0, (float) $p1->price);
        $this->assertNull($p1->campaign_price);
        $this->assertEquals(1500.0, (float) $p1->variants[1]['price']);
        $this->assertEquals(1200.0, (float) $p2->price);
        $this->assertEquals(1000.0, (float) $p2->campaign_price);
        $this->assertEquals(100.0, (float) $p3->price);

        // 5. Geriye dönük uyumluluk: direction gönderilmeden +10% zam normal çalışır
        $this->actingAs($admin)
            ->post(route('admin.prices.store'), [
                'title' => 'Özel Gün %10 Zam',
                'action_type' => 'percentage',
                'action_value' => 10,
                'category_id' => $category->id,
            ])
            ->assertRedirect(route('admin.prices.index'));

        $p1->refresh();
        $p2->refresh();
        $this->assertEquals(1100.0, (float) $p1->price);
        $this->assertEquals(1320.0, (float) $p2->price);
        $this->assertEquals(1100.0, (float) $p2->campaign_price);
    }

    public function test_homepage_seo_and_search_ads_kit_highlight_taze_cicekler_en_uygun_buketler_and_taze_buket(): void
    {
        $admin = User::firstOrCreate(
            ['email' => 'admin@yenicicek.com'],
            [
                'name' => 'Florist Admin',
                'password' => bcrypt('cicek123456'),
                'is_admin' => true,
                'role' => 'admin',
            ]
        );

        // Migration mantığını test et: eski varsayılan değerler yeni başlık/açıklamaya güncellenir
        Setting::updateOrCreate(
            ['key' => 'site_title'],
            ['value' => 'TazeBuketler.com — Aynı Gün Taze Çiçek & Hediye Siparişi']
        );
        Setting::whereIn('key', ['seo_title', 'seo_description'])->delete();

        $migration = require database_path('migrations/2026_12_13_015500_update_homepage_seo_title_and_description.php');
        $migration->up();

        $this->assertSame(
            'TazeBuketler.com — Taze Çiçekler & En Uygun Buketler',
            Setting::get('seo_title')
        );
        $this->assertSame(
            'TazeBuketler.com — Taze Çiçekler & En Uygun Buketler',
            Setting::get('site_title')
        );
        $this->assertGreaterThanOrEqual(120, mb_strlen((string) Setting::get('seo_description')));

        // 1. Ana sayfa <title>, meta description ve Schema alternateName çıktısı
        $homeRes = $this->get('/')
            ->assertStatus(200)
            ->assertSee('TazeBuketler.com — Taze Çiçekler &amp; En Uygun Buketler', false)
            ->assertSee('Taze buket, en uygun çiçekler ve en uygun buketler', false)
            ->assertSee('"alternateName":["Taze Buket","Taze Buketler","TazeBuketler"]', false);

        $this->assertNotNull($homeRes);

        // 2. SEO panelinde varsayılan alanlar güncellenmiş görünür
        $this->actingAs($admin)
            ->get(route('admin.marketing.seo'))
            ->assertStatus(200)
            ->assertSee('Taze Çiçekler')
            ->assertSee('En Uygun Buketler');

        // 3. Google Ads paketinde Marka / Taze Buket grubu yer alır ve tüm başlık/açıklama limitleri uygundur
        $adsRes = $this->actingAs($admin)
            ->get(route('admin.marketing.ads'))
            ->assertStatus(200)
            ->assertSee('marka-taze-buket')
            ->assertSee('Taze Buket — TazeBuketler.com')
            ->assertSee('En Uygun Buketler Burada');

        $kit = $adsRes->viewData('searchAdsKit');
        $this->assertNotEmpty($kit['ad_groups']);

        $brandGroup = collect($kit['ad_groups'])->firstWhere('key', 'marka-taze-buket');
        $this->assertNotNull($brandGroup);
        $this->assertContains('[taze buket]', $brandGroup['keywords']);

        foreach ($kit['ad_groups'] as $group) {
            foreach ($group['headlines'] as $headline) {
                $this->assertLessThanOrEqual(
                    30,
                    mb_strlen($headline),
                    "Google Ads başlığı 30 karakteri aşıyor: {$headline}"
                );
            }
            foreach ($group['descriptions'] as $desc) {
                $this->assertLessThanOrEqual(
                    90,
                    mb_strlen($desc),
                    "Google Ads açıklaması 90 karakteri aşıyor: {$desc}"
                );
            }
        }
    }

    public function test_admin_bulk_pricing_can_search_products_across_categories_and_exclude_clicked_items(): void
    {
        $admin = User::firstOrCreate(
            ['email' => 'admin@yenicicek.com'],
            [
                'name' => 'Florist Admin',
                'password' => bcrypt('cicek123456'),
                'is_admin' => true,
                'role' => 'admin',
            ]
        );

        $orchidCat = Category::create([
            'name' => 'Test Orkideler',
            'slug' => 'test-orkideler-batch',
            'is_active' => true,
        ]);

        $bouquetCat = Category::create([
            'name' => 'Test Buketler',
            'slug' => 'test-buketler-batch',
            'is_active' => true,
        ]);

        $orchidWhite = Product::create([
            'category_id' => $orchidCat->id,
            'name' => 'Beyaz Çift Dallı Orkide',
            'slug' => 'beyaz-cift-dalli-orkide-test',
            'price' => 1000,
            'campaign_price' => null,
            'stock' => 10,
            'is_active' => true,
        ]);

        $orchidPurple = Product::create([
            'category_id' => $orchidCat->id,
            'name' => 'Mor Kraliyet Orkide',
            'slug' => 'mor-kraliyet-orkide-test',
            'price' => 1500,
            'campaign_price' => null,
            'stock' => 10,
            'is_active' => true,
        ]);

        $mixedOrchidBox = Product::create([
            'category_id' => $bouquetCat->id,
            'name' => 'Lüks Orkide ve Gül Kutusu',
            'slug' => 'luks-orkide-ve-gul-kutusu-test',
            'price' => 2000,
            'campaign_price' => null,
            'stock' => 10,
            'is_active' => true,
        ]);

        $roseBouquet = Product::create([
            'category_id' => $bouquetCat->id,
            'name' => 'Kırmızı Gül Buketi',
            'slug' => 'kirmizi-gul-buketi-test',
            'price' => 800,
            'campaign_price' => null,
            'stock' => 10,
            'is_active' => true,
        ]);

        // 1. Sayfada arama ve tıklayarak hariç tutma arayüzü yüklenir (ve Alpine JS HTML dışına sızmaz)
        $pricesRes = $this->actingAs($admin)
            ->get(route('admin.prices.index'))
            ->assertStatus(200)
            ->assertSee('x-data="batchPriceForm()"', false)
            ->assertSee('Ürün Ara &amp; Tıklayarak Hariç Tut', false)
            ->assertSee('Beyaz Çift Dallı Orkide')
            ->assertSee('Lüks Orkide ve Gül Kutusu');

        $htmlWithoutScripts = preg_replace('/<script\b[^>]*>.*?<\/script>/is', '', (string) $pricesRes->getContent());
        $this->assertStringNotContainsString('const cfg =', (string) $htmlWithoutScripts);
        $this->assertStringNotContainsString('new Set([', (string) $htmlWithoutScripts);

        // 2. Boş seçim gönderildiğinde doğrulama hatası döner
        $this->actingAs($admin)
            ->post(route('admin.prices.store'), [
                'title' => 'Boş Seçim Testi',
                'direction' => 'decrease',
                'action_type' => 'percentage',
                'action_value' => 20,
                'has_product_selection' => '1',
                'selected_product_ids_csv' => '',
            ])
            ->assertSessionHasErrors('selected_product_ids');

        // 3. "Orkide" aramasıyla kategori bağımsız seçilen 2 ürüne %25 indirim uygula, Mor Orkide ve Gül Buketi hariç kalsın
        $this->actingAs($admin)
            ->post(route('admin.prices.store'), [
                'title' => 'Orkide %25 Kampanyası',
                'direction' => 'decrease',
                'action_type' => 'percentage',
                'action_value' => 25,
                'show_discount' => '1',
                'has_product_selection' => '1',
                'selected_product_ids_csv' => $orchidWhite->id . ',' . $mixedOrchidBox->id,
                'excluded_product_ids' => [$orchidPurple->id],
                'scope_label' => 'Arama: "Orkide" • 2 Ürün (1 Hariç)',
            ])
            ->assertRedirect(route('admin.prices.index'));

        $snap = PriceSnapshot::latest('id')->firstOrFail();
        $this->assertSame('Arama: "Orkide" • 2 Ürün (1 Hariç)', $snap->displayScope());
        $this->assertCount(2, $snap->snapshot_data);

        $orchidWhite->refresh();
        $mixedOrchidBox->refresh();
        $orchidPurple->refresh();
        $roseBouquet->refresh();

        $this->assertEquals(750.0, (float) $orchidWhite->campaign_price);
        $this->assertEquals(1500.0, (float) $mixedOrchidBox->campaign_price);
        $this->assertEquals(1500.0, (float) $orchidPurple->price);
        $this->assertNull($orchidPurple->campaign_price);
        $this->assertEquals(800.0, (float) $roseBouquet->price);
        $this->assertNull($roseBouquet->campaign_price);

        // Rollback sonrası geri yüklenir
        $this->actingAs($admin)
            ->post(route('admin.prices.rollback', $snap))
            ->assertRedirect(route('admin.prices.index'));

        $orchidWhite->refresh();
        $mixedOrchidBox->refresh();
        $this->assertNull($orchidWhite->campaign_price);
        $this->assertNull($mixedOrchidBox->campaign_price);

        // 4. Kategori seçilip sadece tıklanan ürün hariç bırakılarak (excluded_product_ids) toplu net indirim uygulanır
        $this->actingAs($admin)
            ->post(route('admin.prices.store'), [
                'title' => 'Orkide Kategorisi (-200 TL, Mor Hariç)',
                'direction' => 'decrease',
                'action_type' => 'fixed',
                'action_value' => 200,
                'show_discount' => '0',
                'category_id' => $orchidCat->id,
                'excluded_product_ids' => [$orchidPurple->id],
            ])
            ->assertRedirect(route('admin.prices.index'));

        $orchidWhite->refresh();
        $orchidPurple->refresh();
        $this->assertEquals(800.0, (float) $orchidWhite->price);
        $this->assertNull($orchidWhite->campaign_price);
        $this->assertEquals(1500.0, (float) $orchidPurple->price);
    }

    public function test_admin_ads_center_displays_demand_gen_images_and_promotional_videos(): void
    {
        $admin = User::firstOrCreate(
            ['email' => 'admin@yenicicek.com'],
            [
                'name' => 'Florist Admin',
                'password' => bcrypt('cicek123456'),
                'is_admin' => true,
                'role' => 'admin',
            ]
        );

        $res = $this->actingAs($admin)
            ->get(route('admin.marketing.ads'))
            ->assertStatus(200)
            ->assertSee('YouTube, Instagram Reels')
            ->assertSee('Lale Maskot')
            ->assertSee('16-Bit Pixel Art')
            ->assertSee('ads-mascot-11-foto-onay.jpg')
            ->assertSee('ads-pixel-191-istanbul-kurye.jpg');

        $images = collect($res->viewData('demandGenImages'));
        $this->assertGreaterThanOrEqual(14, $images->count());

        $videos = collect($res->viewData('creativeVideos'));
        $this->assertGreaterThanOrEqual(4, $videos->count());

        foreach ($videos as $vid) {
            $this->assertNotEmpty($vid['title']);
            $this->assertNotEmpty($vid['voiceover']);
            $this->assertFileExists(public_path('ads-creatives/videos/' . $vid['filename']));
        }
    }

    public function test_admin_settings_validates_and_tests_gemini_media_video_api_connection(): void
    {
        $admin = User::firstOrCreate(
            ['email' => 'admin@yenicicek.com'],
            [
                'name' => 'Florist Admin',
                'password' => bcrypt('cicek123456'),
                'is_admin' => true,
                'role' => 'admin',
            ]
        );

        // 0. /admin/settings sayfası Gemini Video & 2D Pixel API test bölümünü sorunsuz yükler
        $this->actingAs($admin)
            ->get(route('admin.settings.index'))
            ->assertStatus(200)
            ->assertSee('x-data="geminiMediaTester()"', false)
            ->assertSee('Gemini Video & Pixel API Test Et', false);

        // 1. Anahtar yoksa anlamlı Türkçe uyarı ve 422 döner
        Setting::where('key', 'gemini_api_key')->delete();
        $this->actingAs($admin)
            ->postJson(route('admin.settings.geminiTest'), ['gemini_api_key' => ''])
            ->assertStatus(422)
            ->assertJson(['ok' => false]);

        // 2 & 3. Sıralı sahte API yanıtları: önce geçersiz anahtar (400), sonra Paid-Tier geçerli anahtar (200)
        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::sequence()
                ->push([
                    'error' => ['message' => 'API key not valid. Please pass a valid API key.'],
                ], 400)
                ->push([
                    'models' => [
                        ['name' => 'models/gemini-4-hydrogen'],
                        ['name' => 'models/gemini-nano-banana-3'],
                        ['name' => 'models/gemini-omni-1.2-flash'],
                        ['name' => 'models/lyria-3.5'],
                        ['name' => 'models/gemini-3.8-flash-tts'],
                    ],
                ], 200),
        ]);

        $this->actingAs($admin)
            ->postJson(route('admin.settings.geminiTest'), ['gemini_api_key' => 'AIzaInvalidKey123'])
            ->assertStatus(422)
            ->assertJson(['ok' => false]);

        $this->actingAs($admin)
            ->postJson(route('admin.settings.geminiTest'), ['gemini_api_key' => 'AIzaValidTestKey98765'])
            ->assertStatus(200)
            ->assertJson([
                'ok' => true,
                'models_count' => 5,
                'capabilities' => [
                    'video_omni' => true,
                    'image_nano_banana' => true,
                    'music_lyria' => true,
                    'tts' => true,
                    'text_gemini4' => true,
                ],
            ]);
    }

    public function test_order_sender_and_payment_status_match_across_list_detail_and_3up_print(): void
    {
        $admin = User::firstOrCreate(
            ['email' => 'admin@yenicicek.com'],
            [
                'name' => 'Florist Admin',
                'password' => bcrypt('cicek123456'),
                'is_admin' => true,
                'role' => 'admin',
            ]
        );

        $region = Region::firstOrCreate(
            ['name' => 'Kadıköy', 'slug' => 'kadikoy'],
            ['city' => 'İstanbul', 'delivery_fee' => 0, 'min_order_amount' => 100, 'is_active' => true]
        );

        $product = Product::where('is_active', true)->firstOrFail();

        // 1. Sepette/PayTR'de bırakılmış (ödenmemiş) sipariş + kart notu olmayan anonim olmayan sipariş
        $pendingPaytr = Order::create([
            'order_number' => 'ORDPAYWAIT1',
            'customer_name' => 'Zeynep Gönderici',
            'customer_phone' => '05321110099',
            'recipient_name' => 'Murat Alıcı',
            'recipient_phone' => '05442220088',
            'recipient_district' => 'Kadıköy',
            'address' => 'Bahariye Cad. No: 40',
            'region_id' => $region->id,
            'payment_method' => 'paytr',
            'payment_status' => 'pending',
            'status' => 'Ödeme Bekliyor (PayTR)',
            'total_amount' => 632.00,
            'card_note' => null,
            'sender_name' => 'Zeynep Gönderici',
            'is_anonymous' => true,
        ]);
        OrderItem::create([
            'order_id' => $pendingPaytr->id,
            'product_id' => $product->id,
            'quantity' => 2,
            'unit_price' => 316.00,
        ]);

        // Liste ve Detay her ikisi de "Ödeme Bekliyor" göstermeli (yanlış "Ödendi (Kredi Kartı)" asla görünmemeli)
        $this->actingAs($admin)
            ->get(route('admin.orders.index'))
            ->assertStatus(200)
            ->assertSee('ORDPAYWAIT1')
            ->assertSee('Zeynep Gönderici')
            ->assertSee('05321110099')
            ->assertSee('Ödeme Bekliyor (PayTR / Kart)');

        $this->actingAs($admin)
            ->get(route('admin.orders.show', $pendingPaytr))
            ->assertStatus(200)
            ->assertSee('Gönderici (Sipariş Sahibi)')
            ->assertSee('Zeynep Gönderici')
            ->assertSee('05321110099')
            ->assertSee('Ödeme Bekliyor (PayTR / Kart)')
            ->assertDontSee('Ödendi (Kredi Kartı)');

        // 2. 3'lü / 6 bölmeli büyük puntolu A4 fişi kontrolü
        $this->actingAs($admin)
            ->get(route('admin.orders.printA4', $pendingPaytr))
            ->assertStatus(200)
            ->assertSee("3'lü / 6 Bölmeli", false)
            ->assertSee('99mm')
            ->assertSee('3. Göz (Alt)')
            ->assertDontSee('4. Göz (Alt)')
            ->assertSee('Zeynep Gönderici')
            ->assertSee('ÖDEME BEKLİYOR (PAYTR)');

        // 3. Ödeme admin veya PayTR tarafından onaylanınca her iki ekranda da senkron "Ödendi" olur
        $pendingPaytr->update([
            'status' => 'Ödeme Alındı (Onaylandı)',
            'payment_status' => 'paid',
            'paid_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.orders.index'))
            ->assertStatus(200)
            ->assertSee('Ödendi (PayTR / Kart)');

        $this->actingAs($admin)
            ->get(route('admin.orders.show', $pendingPaytr))
            ->assertStatus(200)
            ->assertSee('Ödendi (PayTR / Kart)')
            ->assertSee('ÖDEME ALINDI (Kredi Kartı (PayTR))');

        $this->actingAs($admin)
            ->get(route('admin.orders.printA4', $pendingPaytr))
            ->assertStatus(200)
            ->assertSee('ÖDENDİ (PAYTR)');
    }

    public function test_ordering_and_checkout_flows_never_unexpectedly_redirect_to_home(): void
    {
        FeatureFlag::updateOrCreate(['key' => 'online_sales'], ['name' => 'Online Satış', 'is_enabled' => true]);

        $admin = User::firstOrCreate(
            ['email' => 'admin@yenicicek.com'],
            [
                'name' => 'Florist Admin',
                'password' => bcrypt('cicek123456'),
                'is_admin' => true,
                'role' => 'admin',
            ]
        );

        $product = Product::where('is_active', true)->where('in_stock', true)->firstOrFail();

        // 1. Boş sepetle /sepet-giris, /odeme veya POST /odeme açıldığında ana sayfaya değil /sepet'e dönmeli
        $this->get(route('checkout.gate'))->assertRedirect(route('cart.index'));
        $this->get(route('checkout'))->assertRedirect(route('cart.index'));
        $this->post(route('checkout.process'), [
            'customer_name' => 'Test',
            'customer_phone' => '05551112233',
            'address' => 'Test Mah.',
            'region_id' => Region::where('is_active', true)->value('id'),
        ])->assertRedirect(route('cart.index'));

        // 2. Ürün sayfasında geçersiz bölge POST edildiğinde Referer yoksa dahi ana sayfaya değil ürün sayfasına dönmeli
        $this->post(route('cart.add', $product->id), [
            'region_id' => 999999,
            'redirect_to' => 'checkout',
        ])->assertRedirect(route('product.show', $product->slug));

        // 3. CSRF token yenileme API'si cachelenmemeli
        $this->get(route('api.csrfToken'))
            ->assertStatus(200)
            ->assertJsonStructure(['token']);

        // 4. Oturum açıkken ürün eklemede /odeme akışı kesilmeden devam etmeli
        $this->actingAs($admin)
            ->withSession(['checkout_guest' => true])
            ->post(route('cart.add', $product->id), ['quantity' => 1, 'redirect_to' => 'checkout'])
            ->assertSessionMissing('error')
            ->assertRedirect(route('checkout'));

        // 5. Gerçek 419 TokenMismatch fırlatıldığında admin dahi olsa /dashboard veya / yerine ürün sayfasına dönmeli (ve AJAX ise JSON 419 dönmeli)
        $this->app->bind(
            \Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class,
            fn () => new class($this->app, $this->app['encrypter']) extends \Illuminate\Foundation\Http\Middleware\PreventRequestForgery {
                protected function runningUnitTests()
                {
                    return false;
                }
            }
        );

        $this->actingAs($admin)
            ->post(route('cart.add', $product->id), ['quantity' => 1, 'redirect_to' => 'checkout'])
            ->assertRedirect(route('product.show', $product->slug));

        $this->actingAs($admin)
            ->postJson(route('cart.add', $product->id), ['quantity' => 1])
            ->assertStatus(419)
            ->assertJsonStructure(['status', 'message', 'csrf_token']);

        // 6. PayTR ödemesine gidilip geri dönülür veya hata alınırsa sepet korunmalı ve /odeme?retry=... ana sayfaya atmamalı
        $region = Region::where('is_active', true)->firstOrFail();
        $retryOrder = Order::create([
            'order_number' => 'ORDRETRY99',
            'customer_name' => 'Tekrar Dene Müşteri',
            'customer_phone' => '05553334455',
            'address' => 'Test Cad. No: 12',
            'region_id' => $region->id,
            'payment_method' => 'paytr',
            'payment_status' => 'failed',
            'status' => 'Ödeme Başarısız',
            'total_amount' => 450,
        ]);
        OrderItem::create([
            'order_id' => $retryOrder->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_price' => 450,
        ]);

        session()->forget('cart');
        $this->get(route('checkout', ['retry' => 'ORDRETRY99']))
            ->assertStatus(200)
            ->assertSee('Sipariş Özeti');
    }

    public function test_admin_customer_detail_removes_service_history_and_displays_product_and_bouquet_photos(): void
    {
        $admin = User::firstOrCreate(
            ['email' => 'admin@yenicicek.com'],
            [
                'name' => 'Florist Admin',
                'password' => bcrypt('cicek123456'),
                'is_admin' => true,
                'role' => 'admin',
            ]
        );

        $region = Region::where('is_active', true)->firstOrFail();
        $product = Product::where('is_active', true)->firstOrFail();

        $customer = Customer::create([
            'name' => 'Elif Buket Müşterisi',
            'phone' => '05329998877',
            'email' => 'elif@example.com',
            'region_id' => $region->id,
            'address' => 'Nişantaşı Valikonağı Cad. No: 18',
        ]);

        $order = Order::create([
            'order_number' => 'ORDCUSTPHOTO1',
            'customer_id' => $customer->id,
            'customer_name' => $customer->name,
            'customer_phone' => $customer->phone,
            'recipient_name' => 'Selin Arslan',
            'recipient_phone' => '05338887766',
            'recipient_district' => $region->name,
            'address' => 'Nişantaşı Valikonağı Cad. No: 18',
            'region_id' => $region->id,
            'payment_method' => 'paytr',
            'payment_status' => 'paid',
            'status' => 'Fotoğraf Onayında',
            'preparation_photo' => 'https://tazebuketler.com/medya/sample-bouquet.jpg',
            'total_amount' => $product->effective_price,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_price' => $product->effective_price,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.customers.index'))
            ->assertStatus(200)
            ->assertDontSee('Servisler')
            ->assertSee('Elif Buket Müşterisi');

        $this->actingAs($admin)
            ->get(route('admin.customers.show', $customer))
            ->assertStatus(200)
            ->assertDontSee('Servis ve Randevu Geçmişi')
            ->assertDontSee('Bu müşteriye ait servis talebi bulunmuyor')
            ->assertSee('Hazırlanan Buketin Resmi')
            ->assertSee($product->name)
            ->assertSee($product->image_url, false)
            ->assertSee('sample-bouquet.jpg');
    }

    public function test_basaksehir_is_split_into_toggleable_sub_regions_with_accurate_search_and_migration_safety(): void
    {
        $admin = User::firstOrCreate(
            ['email' => 'admin@yenicicek.com'],
            [
                'name' => 'Florist Admin',
                'password' => bcrypt('cicek123456'),
                'is_admin' => true,
                'role' => 'admin',
            ]
        );

        $expectedZones = [
            'Başakşehir (Merkez / Etaplar)',
            'Başakşehir - Altınşehir / Güvercintepe / Şahintepe',
            'Başakşehir - Bahçeşehir (1. & 2. Kısım / Gölet)',
            'Başakşehir - Boğazköy',
            'Başakşehir - İkitelli OSB / Mall of İstanbul',
            'Başakşehir - Kayaşehir / Kayabaşı & Şamlar',
        ];

        foreach ($expectedZones as $zoneName) {
            $this->assertDatabaseHas('regions', [
                'city' => 'İstanbul',
                'name' => $zoneName,
            ]);
        }

        // Admin panelinde hızlı filtre ve alt bölge mahalle açıklamaları görünmeli
        $this->actingAs($admin)
            ->get(route('admin.regions.index', ['city' => 'İstanbul', 'q' => 'Başakşehir']))
            ->assertStatus(200)
            ->assertSee('Başakşehir - Bahçeşehir (1. & 2. Kısım / Gölet)')
            ->assertSee('Bahçeşehir 1. & 2. Kısım Mah., Gölet');

        // Sadece Bahçeşehir'i açıp Başakşehir'in diğer 5 bölgesini kapatalım
        Region::where('city', 'İstanbul')->where('name', 'like', 'Başakşehir%')->update(['is_active' => false]);
        $bahcesehir = Region::where('city', 'İstanbul')
            ->where('name', 'Başakşehir - Bahçeşehir (1. & 2. Kısım / Gölet)')
            ->firstOrFail();
        $bahcesehir->update(['is_active' => true]);

        $kayasehir = Region::where('city', 'İstanbul')
            ->where('name', 'Başakşehir - Kayaşehir / Kayabaşı & Şamlar')
            ->firstOrFail();
        $ikitelli = Region::where('city', 'İstanbul')
            ->where('name', 'Başakşehir - İkitelli OSB / Mall of İstanbul')
            ->firstOrFail();
        $bogazkoy = Region::where('city', 'İstanbul')
            ->where('name', 'Başakşehir - Boğazköy')
            ->firstOrFail();
        $besiktas = Region::where('city', 'İstanbul')->where('name', 'Beşiktaş')->firstOrFail();

        \App\Services\LocationSearchService::clearRegionCache();

        // 1. Yerel POI & Bölge Araması: Bahçeşehir açık, Kayaşehir ve Mall of İstanbul kapalı
        $bahRes = $this->getJson(route('api.locationSearch', ['q' => 'Bahçeşehir']))
            ->assertStatus(200)
            ->json('results');
        $bahMatch = collect($bahRes)->first(fn ($r) => (int) ($r['region_id'] ?? 0) === $bahcesehir->id);
        $this->assertNotNull($bahMatch);
        $this->assertTrue((bool) ($bahMatch['deliverable'] ?? false));

        $kayaRes = $this->getJson(route('api.locationSearch', ['q' => 'Kayaşehir']))
            ->assertStatus(200)
            ->json('results');
        $kayaMatch = collect($kayaRes)->first(fn ($r) => (int) ($r['region_id'] ?? 0) === $kayasehir->id);
        $this->assertNotNull($kayaMatch);
        $this->assertFalse((bool) ($kayaMatch['deliverable'] ?? true));

        $moiRes = $this->getJson(route('api.locationSearch', ['q' => 'Mall of İstanbul']))
            ->assertStatus(200)
            ->json('results');
        $moiMatch = collect($moiRes)->first(fn ($r) => (int) ($r['region_id'] ?? 0) === $ikitelli->id);
        $this->assertNotNull($moiMatch);
        $this->assertFalse((bool) ($moiMatch['deliverable'] ?? true));

        // 2. Harici Google Places / Adres çözümlemesinde alt bölge ayrımı & Merkez/Beşiktaş çakışma koruması
        Setting::set('google_places_api_key', 'AIzaTestBasaksehirSplitKey');
        Http::fake([
            'maps.googleapis.com/*' => Http::response([
                'predictions' => [
                    [
                        'description' => 'Akasya Sk., Bahçeşehir 2. Kısım Mah., Başakşehir/İstanbul, Türkiye',
                        'structured_formatting' => [
                            'main_text' => 'Akasya Sk.',
                            'secondary_text' => 'Bahçeşehir 2. Kısım Mah., Başakşehir/İstanbul',
                        ],
                    ],
                    [
                        'description' => 'Boğazköy İstiklal Mah., Bahçeşehir, Başakşehir/İstanbul, Türkiye',
                        'structured_formatting' => [
                            'main_text' => 'Boğazköy İstiklal Mah.',
                            'secondary_text' => 'Bahçeşehir, Başakşehir/İstanbul',
                        ],
                    ],
                    [
                        'description' => '15. Bölge, Kayabaşı Mah., Kayaşehir Merkez, Başakşehir/İstanbul, Türkiye',
                        'structured_formatting' => [
                            'main_text' => 'Kayaşehir Merkez 15. Bölge',
                            'secondary_text' => 'Kayabaşı Mah., Başakşehir/İstanbul',
                        ],
                    ],
                    [
                        'description' => 'Yıldız, Çırağan Cad., Bahçeşehir Üniversitesi Beşiktaş Kampüsü, Beşiktaş/İstanbul',
                        'structured_formatting' => [
                            'main_text' => 'Bahçeşehir Üniversitesi Beşiktaş Kampüsü',
                            'secondary_text' => 'Yıldız, Beşiktaş/İstanbul',
                        ],
                    ],
                ],
            ], 200),
        ]);

        $placesRes = $this->getJson(route('api.locationSearch', ['q' => 'Bahçeşehir 2. Kısım', 'mode' => 'address']))
            ->assertStatus(200)
            ->json('results');

        $pBah = collect($placesRes)->first(fn ($r) => str_contains($r['full_address'] ?? '', 'Akasya Sk.'));
        $pBog = collect($placesRes)->first(fn ($r) => str_contains($r['full_address'] ?? '', 'Boğazköy İstiklal'));
        $pKaya = collect($placesRes)->first(fn ($r) => str_contains($r['full_address'] ?? '', 'Kayaşehir Merkez'));
        $pUni = collect($placesRes)->first(fn ($r) => str_contains($r['full_address'] ?? '', 'Üniversitesi'));

        $this->assertSame($bahcesehir->id, (int) ($pBah['region_id'] ?? 0));
        $this->assertTrue((bool) ($pBah['deliverable'] ?? false));

        $this->assertSame($bogazkoy->id, (int) ($pBog['region_id'] ?? 0));
        $this->assertFalse((bool) ($pBog['deliverable'] ?? true));

        $this->assertSame($kayasehir->id, (int) ($pKaya['region_id'] ?? 0));
        $this->assertFalse((bool) ($pKaya['deliverable'] ?? true));

        $this->assertSame($besiktas->id, (int) ($pUni['region_id'] ?? 0));

        // 3. Migrasyon veri güvenliği: eski tekil 'Başakşehir' kaydındaki sipariş silinmeden taşınmalı
        Region::where('city', 'İstanbul')->where('name', 'like', 'Başakşehir%')->delete();
        $legacyParent = Region::create(['city' => 'İstanbul', 'name' => 'Başakşehir', 'is_active' => false]);
        $legacyOrder = Order::create([
            'order_number' => 'ORDBSKLEGACY1',
            'customer_name' => 'Test Müşteri',
            'customer_phone' => '05321112244',
            'address' => 'Başakşehir 4. Etap',
            'region_id' => $legacyParent->id,
            'total_amount' => 500,
        ]);

        $migration = require database_path('migrations/2026_12_13_190000_split_basaksehir_into_sub_regions.php');
        $migration->up();

        $this->assertDatabaseHas('orders', [
            'id' => $legacyOrder->id,
            'region_id' => $legacyParent->id,
        ]);
        $this->assertSame('Başakşehir (Merkez / Etaplar)', $legacyParent->fresh()->name);
        $this->assertFalse((bool) $legacyParent->fresh()->is_active);
        $this->assertSame(6, Region::where('city', 'İstanbul')->where('name', 'like', 'Başakşehir%')->count());
        $this->assertSame(0, Region::where('city', 'İstanbul')->where('name', 'like', 'Başakşehir%')->where('is_active', true)->count());
    }

    public function test_workshop_craftsman_and_index_open_product_photo_when_starting_preparation(): void
    {
        $admin = User::firstOrCreate(
            ['email' => 'admin@yenicicek.com'],
            [
                'name' => 'Florist Admin',
                'password' => bcrypt('cicek123456'),
                'is_admin' => true,
                'role' => 'admin',
            ]
        );

        $region = Region::where('is_active', true)->firstOrFail();
        $product = Product::where('is_active', true)->firstOrFail();

        $order = Order::create([
            'order_number' => 'ORDKDSPHOTO1',
            'customer_name' => 'Yunus Uzar',
            'customer_phone' => '05321112255',
            'recipient_name' => 'Yiğit Uzar',
            'recipient_phone' => '05334445566',
            'recipient_district' => $region->name,
            'address' => 'Örnek Mah. Gül Sk. No:3',
            'region_id' => $region->id,
            'payment_method' => 'paytr',
            'payment_status' => 'paid',
            'status' => 'Ödeme Alındı (Onaylandı)',
            'delivery_date' => now()->toDateString(),
            'delivery_time_slot' => '18:00 - 22:00',
            'card_note' => 'Mutlu yıllar!',
            'total_amount' => $product->effective_price,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_price' => $product->effective_price,
        ]);

        $craftsmanRes = $this->actingAs($admin)
            ->get(route('admin.workshop.craftsman', ['tab' => 'active']));

        $craftsmanRes->assertStatus(200)
            ->assertSee('ORDKDSPHOTO1')
            ->assertSee('startPreparing(' . $order->id . ',', false)
            ->assertSee('openProductPreview(' . $order->id . ',', false)
            ->assertSee('Hazırlanmaya Başlandı')
            ->assertSee('window.__kdsOrderPayloads', false)
            ->assertSee($product->image_url, false);

        $workshopRes = $this->actingAs($admin)
            ->get(route('admin.workshop.index', ['tab' => 'all']));

        $workshopRes->assertStatus(200)
            ->assertSee('ORDKDSPHOTO1')
            ->assertSee("quickUpdateStatus({$order->id}, 'Atölyede Hazırlanıyor',", false);

        $this->actingAs($admin)
            ->postJson(route('admin.workshop.updateStatus', $order), [
                'status' => 'Atölyede Hazırlanıyor',
            ])
            ->assertStatus(200)
            ->assertJson([
                'success' => true,
                'status' => 'Atölyede Hazırlanıyor',
            ]);

        $this->assertSame('Atölyede Hazırlanıyor', $order->fresh()->status);

        // Fotoğraf çekilmeden Hazır / Onay kilidini ve sunucu korumasını doğrulayalım
        $this->actingAs($admin)
            ->get(route('admin.workshop.craftsman', ['tab' => 'preparing']))
            ->assertStatus(200)
            ->assertSee('ORDKDSPHOTO1')
            ->assertSee('Hazır / Onay verebilmek için önce fotoğraf çekin.');

        $this->actingAs($admin)
            ->get(route('admin.workshop.index', ['tab' => 'all']))
            ->assertStatus(200)
            ->assertSee('Foto Onayında (Önce Foto)');

        $this->actingAs($admin)
            ->postJson(route('admin.workshop.updateStatus', $order), [
                'status' => 'Fotoğraf Onayında',
                'require_photo' => true,
            ])
            ->assertStatus(422)
            ->assertJson(['success' => false]);

        $this->assertSame('Atölyede Hazırlanıyor', $order->fresh()->status);

        // Fotoğraf yüklendikten sonra Hazır / Onay kilidi açılmalı ve ardından Fotoğraf Onayında'ya geçebilmeli
        Storage::fake('public');
        $pngBytes = file_get_contents(public_path('favicon-32x32.png'));
        $photo = UploadedFile::fake()->createWithContent('buket-kds.png', $pngBytes);

        $this->actingAs($admin)
            ->postJson(route('admin.workshop.uploadPhoto', $order), [
                'preparation_photo' => $photo,
                'status' => 'Atölyede Hazırlanıyor',
            ])
            ->assertStatus(200)
            ->assertJson([
                'success' => true,
                'status' => 'Atölyede Hazırlanıyor',
            ]);

        $this->actingAs($admin)
            ->get(route('admin.workshop.craftsman', ['tab' => 'preparing']))
            ->assertStatus(200)
            ->assertSee('Yeniden Çek')
            ->assertSee('Hazır / Onay Açıldı')
            ->assertSee("quickUpdateStatus({$order->id}, '{$order->order_number}', 'Fotoğraf Onayında', false, true)", false);

        $this->actingAs($admin)
            ->postJson(route('admin.workshop.updateStatus', $order), [
                'status' => 'Fotoğraf Onayında',
                'require_photo' => true,
            ])
            ->assertStatus(200)
            ->assertJson([
                'success' => true,
                'status' => 'Fotoğraf Onayında',
            ]);

        $this->assertSame('Fotoğraf Onayında', $order->fresh()->status);
    }

    public function test_kds_and_order_detail_share_stages_with_mobile_redirect_and_zero_duplicate_netgsm_messages(): void
    {
        $admin = User::firstOrCreate(
            ['email' => 'admin@yenicicek.com'],
            [
                'name' => 'Florist Admin',
                'password' => bcrypt('cicek123456'),
                'is_admin' => true,
                'role' => 'admin',
            ]
        );

        Setting::set('netgsm_wp_enabled', '1');
        Setting::set('netgsm_wp_auth_type', 'basic');
        Setting::set('netgsm_wp_username', 'test_user');
        Setting::set('netgsm_wp_password', 'test_pass');
        Setting::set('netgsm_wp_from', '908503020651');
        Setting::set('netgsm_wp_admin_phone', '905013798236');
        Setting::set('netgsm_wp_notify_admin_order', '1');
        Setting::set('netgsm_wp_notify_customer_order', '1');
        Setting::set('netgsm_wp_notify_customer_photo', '1');
        Setting::set('netgsm_wp_notify_customer_status', '1');

        Http::fake([
            'whatsappapi.netgsm.com.tr/*' => Http::response(['status' => true, 'data' => ['id' => 'msg_dedup_1']], 200),
        ]);

        $region = Region::where('is_active', true)->firstOrFail();
        $product = Product::where('is_active', true)->firstOrFail();

        $order = Order::create([
            'order_number' => 'ORDSYNCNETGSM1',
            'customer_name' => 'Ahmet Yilmaz',
            'customer_phone' => '05327776655',
            'recipient_name' => 'Zeynep Yilmaz',
            'recipient_phone' => '05338889900',
            'recipient_district' => $region->name,
            'address' => 'Cumhuriyet Mah. 101 Sk. No:2',
            'region_id' => $region->id,
            'payment_method' => 'paytr',
            'payment_status' => 'pending',
            'status' => 'Ödeme Bekliyor (PayTR)',
            'delivery_date' => now()->toDateString(),
            'delivery_time_slot' => '15:00 - 18:00',
            'total_amount' => $product->effective_price,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_price' => $product->effective_price,
        ]);

        // 1. Ödeme onayı (payment_pending -> pending): Sipariş alındı mesajı 1 kez gider
        $this->actingAs($admin)
            ->postJson(route('admin.workshop.updateStatus', $order), [
                'status' => 'Ödeme Alındı (Onaylandı)',
            ])
            ->assertStatus(200)
            ->assertJson(['success' => true, 'stage' => 'pending', 'kds_tab' => 'pending', 'wizard_step' => 1]);

        // Aynı olayı geri alıp tekrar onaylasak bile Netgsm sipariş onayı 2. kez gitmemeli (döngü koruması)
        $this->actingAs($admin)
            ->put(route('admin.orders.update', $order), ['status' => 'Ödeme Bekliyor (PayTR)'])
            ->assertRedirect();
        $this->actingAs($admin)
            ->put(route('admin.orders.update', $order), ['status' => 'Ödeme Alındı (Onaylandı)'])
            ->assertRedirect();

        // 2. Hazırlamaya Başla -> preparing (ve fotoğraf yüklenirken preparing'de kalır, erken fotoğraf mesajı gitmez)
        $this->actingAs($admin)
            ->postJson(route('admin.workshop.updateStatus', $order), [
                'status' => 'Atölyede Hazırlanıyor',
            ])
            ->assertStatus(200)
            ->assertJson(['success' => true, 'stage' => 'preparing', 'kds_tab' => 'preparing', 'wizard_step' => 2]);

        Storage::fake('public');
        $pngBytes = file_get_contents(public_path('favicon-32x32.png'));
        $photo = UploadedFile::fake()->createWithContent('buket-sync.png', $pngBytes);

        $this->actingAs($admin)
            ->postJson(route('admin.workshop.uploadPhoto', $order), [
                'preparation_photo' => $photo,
                'status' => 'Atölyede Hazırlanıyor',
            ])
            ->assertStatus(200)
            ->assertJson(['success' => true, 'kds_tab' => 'preparing']);

        Http::assertNotSent(fn ($req) => str_contains($req->url(), '/messages/image'));

        // 3. Hazır / Onay -> photo_review: Fotoğraf mesajı 1 kez gider; tekrar tetiklenirse 2. kez gitmez
        $this->actingAs($admin)
            ->postJson(route('admin.workshop.updateStatus', $order), [
                'status' => 'Fotoğraf Onayında',
                'require_photo' => true,
            ])
            ->assertStatus(200)
            ->assertJson(['success' => true, 'stage' => 'photo_review', 'kds_tab' => 'photo_review', 'wizard_step' => 3]);

        // Web Sipariş Detay ekranı 'Fotoğraf Onayında' aşamasını doğru seçili göstermeli ve Step 4 not kaydında statüyü bozmamalı
        $this->actingAs($admin)
            ->get(route('admin.orders.show', $order))
            ->assertStatus(200)
            ->assertSee('Usta KDS')
            ->assertSee('<option value="Fotoğraf Onayında" selected', false)
            ->assertSee('Kuryeye Ver (Yola Çıktı');

        // Web üzerinden tekrar Fotoğraf Onayında veya not güncellemesi yapılırsa aynı fotoğraf tekrar gönderilmez
        $this->actingAs($admin)
            ->put(route('admin.orders.update', $order), [
                'status' => 'Fotoğraf Onayında',
                'notes' => 'Kapı ziline basmadan arayın',
            ])
            ->assertRedirect();

        // 4. Kuryeye Ver -> on_delivery (ve alias 'Kuryede' gönderilse bile 2. kez kurye mesajı gitmez)
        $this->actingAs($admin)
            ->put(route('admin.orders.update', $order), ['status' => 'Kuryede / Dağıtımda'])
            ->assertRedirect();
        $this->actingAs($admin)
            ->postJson(route('admin.workshop.updateStatus', $order), ['status' => 'Kuryede'])
            ->assertStatus(200);

        // KDS ekranı mobil adım çubuğu ve focus yönlendirme JS'ini render etmeli
        $this->actingAs($admin)
            ->get(route('admin.workshop.craftsman', ['tab' => 'on_delivery', 'focus_order' => $order->id]))
            ->assertStatus(200)
            ->assertSee('navigateAfterAction')
            ->assertSee('focusedOrderId: ' . $order->id, false)
            ->assertSee('4. Kurye');

        // Kesin Netgsm adet kontrolü: her aşamadan müşteri & görsel bildirimi tam 1 kez gönderilmiş olmalı
        $imageCalls = Http::recorded(fn ($req) => str_contains($req->url(), '/messages/image'));
        $customerOrderTexts = Http::recorded(fn ($req) => str_contains($req->url(), '/messages/text')
            && ($req['to'] ?? '') === '905327776655'
            && str_contains((string) ($req['text'] ?? ''), 'alınmıştır'));
        $customerCourierTexts = Http::recorded(fn ($req) => str_contains($req->url(), '/messages/text')
            && ($req['to'] ?? '') === '905327776655'
            && str_contains((string) ($req['text'] ?? ''), 'kuryemize teslim edildi'));

        $this->assertCount(1, $imageCalls);
        $this->assertCount(1, $customerOrderTexts);
        $this->assertCount(1, $customerCourierTexts);
    }
}
