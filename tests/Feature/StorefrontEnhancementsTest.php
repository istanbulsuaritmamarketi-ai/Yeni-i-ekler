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
use App\Models\Product;
use App\Models\Region;
use App\Models\Review;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
        $products = Product::where('is_active', true)->where('in_stock', true)->take(2)->get();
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
        $budgetResp = $this->get(route('products.index', ['min_price' => 1500, 'max_price' => 2500]));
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
            'delivery_date' => now()->format('Y-m-d'),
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
            'delivery_date' => now()->format('Y-m-d'),
            'delivery_time_slot' => '12:00 - 15:00',
            'payment_method' => 'havale',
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
        // Admin henüz dal eklemediğinde zarif boş durum korunmalı
        $this->get(route('custom-bouquet.index'))
            ->assertStatus(200)
            ->assertSee('Yeni Sezon Çiçekleri Hazırlanıyor');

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
            ->assertSee('Hazır Tariflerle Hızlı Başla')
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
}
