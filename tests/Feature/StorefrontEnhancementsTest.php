<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\Region;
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
        $this->get('/')
            ->assertStatus(200)
            ->assertSee('HAFTANIN ÖZEL ÇİÇEK FIRSATLARI')
            ->assertSee('Vazoda Zarif Tasarımlar')
            ->assertSee('Sevgiliye Kırmızı Güller');
    }
}
