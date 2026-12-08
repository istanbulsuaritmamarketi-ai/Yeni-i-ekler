<?php

namespace Database\Seeders;

use App\Models\Banner;
use App\Models\Category;
use App\Models\FeatureFlag;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class TazeBuketlerStudioSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Yönetici Hesabı
        User::updateOrCreate(
            ['email' => 'admin@tazecicekler.com'],
            [
                'name' => 'Taze Buketler Yönetici',
                'password' => Hash::make('cicek123456'),
                'is_admin' => true,
                'role' => 'superadmin',
            ]
        );

        // 2. Temel Mağaza Ayarları
        $settings = [
            'site_name' => 'Taze Buketler',
            'site_title' => 'TazeBuketler.com — Aynı Gün Taze Çiçek & Hediye Siparişi',
            'site_slogan' => 'Aynı Gün Hızlı Teslimat & Fotoğraflı Buket Güvencesi',
            'company_name' => 'Yunus Uzar — TazeBuketler.com',
            'address' => 'Sultaniye Mah. Doğan Araslı Blv. No: 152 A, Esenyurt / İstanbul',
            'phone' => '+90 850 302 06 51',
            'whatsapp' => '908503020651',
            'whatsapp_number' => '+90 850 302 06 51',
            'email' => 'tazebuketler@gmail.com',
            'contact_email' => 'tazebuketler@gmail.com',
            'theme_preset' => 'rose',
        ];
        foreach ($settings as $key => $val) {
            Setting::updateOrCreate(['key' => $key], ['value' => $val]);
        }

        // 3. Online Satış Kilidi (Varsayılan: Kapalı - Hazırlık Aşaması)
        FeatureFlag::updateOrCreate(
            ['key' => 'online_sales'],
            [
                'name' => 'Online Satış & Sipariş Alımı',
                'description' => 'Kapatıldığında sitede sepete ekleme ve ödeme adımları durdurulur, ön hazırlık duyurusu gösterilir.',
                'is_enabled' => false,
                'sort_order' => 0,
            ]
        );
        FeatureFlag::clearCache();

        // 4. Eski Demo Ürün, Kategori ve Bannerları Temizle
        Schema::disableForeignKeyConstraints();
        ProductImage::truncate();
        Product::truncate();
        Category::truncate();
        Banner::truncate();
        Schema::enableForeignKeyConstraints();

        $img = fn (string $key) => "studio-products/{$key}.webp";

        // 5. 4 Dolu Kategori
        $categoriesData = [
            'gul-buketleri' => ['name' => 'Gül Buketleri', 'image' => $img('s058'), 'order' => 1, 'desc' => 'Taze ithal kırmızı, pembe ve beyaz güllerden hazırlanan özel tasarım buketler.'],
            'orkideler' => ['name' => 'Orkideler', 'image' => $img('s018'), 'order' => 2, 'desc' => 'Çift dallı beyaz, fuşya, mor ve pastel pembe Phalaenopsis orkideler.'],
            'papatya-ve-mevsim-buketleri' => ['name' => 'Papatya & Mevsim Buketleri', 'image' => $img('s049'), 'order' => 3, 'desc' => 'Taze beyaz papatya, krizantem, gerbera ve mevsim çiçekleri buketleri.'],
            'vazoda-ve-kutuda-cicekler' => ['name' => 'Vazoda & Kutuda Çiçekler', 'image' => $img('s042'), 'order' => 4, 'desc' => 'Kalp cam vazoda ve özel cam vazolarda hazırlanan şık aranjmanlar.'],
        ];

        $catIds = [];
        foreach ($categoriesData as $slug => $c) {
            $cat = Category::create([
                'name' => $c['name'],
                'slug' => $slug,
                'description' => $c['desc'],
                'image_path' => $c['image'],
                'is_active' => true,
                'sort_order' => $c['order'],
            ]);
            $catIds[$slug] = $cat->id;
        }

        // 6. 16 Stüdyo Kalitesinde Ürün (Gül = 200 TL bazlı fiyatlandırma)
        $productsData = [
            [
                'cat' => 'gul-buketleri',
                'name' => 'Siyah Gold Lüks 35 Kırmızı Gül Buketi',
                'price' => 7250, 'campaign' => 6850, 'badge' => 'VIP Buket',
                'photos' => ['s058'],
                'short' => '35 adet birinci sınıf ithal kırmızı gül (7.000 TL) ve siyah-gold kabartmalı lüks ambalaj.',
                'desc' => '<p>35 adet taze ithal kırmızı gül (35 × 200 TL = 7.000 TL), cipsofilya ve kabartmalı siyah lüks ambalaj ile hazırlanan gösterişli aşk buketi.</p>',
            ],
            [
                'cat' => 'vazoda-ve-kutuda-cicekler',
                'name' => 'Kalp Cam Vazoda 11 Pembe Gül Aranjmanı',
                'price' => 2500, 'campaign' => 2290, 'badge' => 'Çok Satan',
                'photos' => ['s042'],
                'short' => 'Kalp formunda cam vazoda 11 adet pembe gül (2.200 TL) ve cipsofilya.',
                'desc' => '<p>11 adet taze ithal pembe gül (11 × 200 TL = 2.200 TL) ile hazırlanan, beyaz saten kurdeleli kalp cam vazo aranjmanı.</p>',
            ],
            [
                'cat' => 'vazoda-ve-kutuda-cicekler',
                'name' => 'Kalp Cam Vazoda 11 Beyaz Gül Aranjmanı',
                'price' => 2500, 'campaign' => 2290, 'badge' => 'Aynı Gün Teslim',
                'photos' => ['s043'],
                'short' => 'Kalp formunda cam vazoda 11 adet beyaz gül (2.200 TL) ve cipsofilya.',
                'desc' => '<p>11 adet saf beyaz gül (11 × 200 TL = 2.200 TL) ile hazırlanan, beyaz kurdeleli zarif kalp cam vazo aranjmanı.</p>',
            ],
            [
                'cat' => 'vazoda-ve-kutuda-cicekler',
                'name' => 'Cam Vazoda 3 Kırmızı Güllü Beyaz Papatya Aranjmanı',
                'price' => 1600, 'campaign' => null, 'badge' => null,
                'photos' => ['s019'],
                'short' => 'Şeffaf cam vazoda 3 adet kırmızı gül (600 TL) ve taze beyaz papatyalar.',
                'desc' => '<p>3 adet taze kırmızı gül (600 TL), beyaz papatyalar, cipsofilya ve jüt kurdele detaylı şeffaf cam vazo aranjmanı.</p>',
            ],
            [
                'cat' => 'orkideler',
                'name' => 'Çift Dallı Kraliyet Beyaz Orkide (Sargılı Sunum)',
                'price' => 1950, 'campaign' => 1790, 'badge' => 'Çok Satan',
                'photos' => ['s018'],
                'short' => 'Beyaz lüks ambalaj ve saten kurdelelerle süslenmiş çift dallı beyaz Phalaenopsis orkide.',
                'desc' => '<p>Açılış, tebrik, söz-nişan ve özel günlerin vazgeçilmezi çift dallı beyaz Phalaenopsis orkide; kuru portakal dilimi ve beyaz hediye ambalajıyla.</p>',
            ],
            [
                'cat' => 'orkideler',
                'name' => 'Peluş Ayıcıklı Çift Dallı Beyaz Orkide',
                'price' => 2250, 'campaign' => null, 'badge' => 'Hediye Seti',
                'photos' => ['s017'],
                'short' => 'Çift dallı beyaz orkide ve sevimli kırmızı peluş ayıcık hediye seti.',
                'desc' => '<p>Zarafetin simgesi çift dallı beyaz Phalaenopsis orkide ile birlikte gönderilen sevimli kırmızı peluş ayıcık seti.</p>',
            ],
            [
                'cat' => 'orkideler',
                'name' => 'Çift Dallı Asil Mor Orkide (Özel Ambalajlı)',
                'price' => 1950, 'campaign' => null, 'badge' => 'Aynı Gün Teslim',
                'photos' => ['s014'],
                'short' => 'Bol tomurcuklu çift dallı mor Phalaenopsis orkide, beyaz hediye ambalajında.',
                'desc' => '<p>Uzun ömürlü, bol tomurcuklu ve sağlıklı çift dallı mor Phalaenopsis orkide; lavanta dokunuşları ve beyaz ambalajıyla teslim edilir.</p>',
            ],
            [
                'cat' => 'orkideler',
                'name' => 'Çift Dallı Pastel Pembe Phalaenopsis Orkide',
                'price' => 1950, 'campaign' => null, 'badge' => null,
                'photos' => ['s020'],
                'short' => 'Yumuşak pastel pembe tonlarında antrasit saksılı çift dallı Phalaenopsis orkide.',
                'desc' => '<p>Pastel pembe çiçekleriyle bulunduğu ortama zarafet katan, sağlıklı kök yapısına sahip antrasit saksılı çift dallı orkide.</p>',
            ],
            [
                'cat' => 'orkideler',
                'name' => 'Çift Dallı Fuşya Orkide (Saksıda Özel Kurdeleli)',
                'price' => 1990, 'campaign' => null, 'badge' => 'Özel Seri',
                'photos' => ['s024'],
                'short' => 'Canlı fuşya rengi, çift beyaz kurdele ve beyaz saksı sunumlu Phalaenopsis orkide.',
                'desc' => '<p>Canlı fuşya tonlarıyla dikkat çeken çift dallı Phalaenopsis orkide; kuru portakal dilimleri ve beyaz saksısıyla gönderilir.</p>',
            ],
            [
                'cat' => 'papatya-ve-mevsim-buketleri',
                'name' => 'Renkli Kır & Krizantem Buketi (Papatya, Mor & Yeşil Biçme)',
                'price' => 1150, 'campaign' => null, 'badge' => 'Taze Buket',
                'photos' => ['s049'],
                'short' => 'Beyaz papatya, mor krizantem, yeşil biçme ve cipsofilya ile hazırlanan canlı kır buketi.',
                'desc' => '<p>Canlı renklerin enerjisini sevdiklerinize taşıyan bu özel aranjman; taze beyaz papatyalar, mor krizantemler, yeşil top biçmeler ve zarif cipsofilyalar ile özenle hazırlanır.</p>',
            ],
            [
                'cat' => 'papatya-ve-mevsim-buketleri',
                'name' => 'Tek Kırmızı Güllü Beyaz Papatya Buketi',
                'price' => 1100, 'campaign' => 990, 'badge' => 'Aynı Gün Teslim',
                'photos' => ['s005'],
                'short' => '1 adet ithal kırmızı gül (200 TL) ve dolgun beyaz papatya demetiyle zarif sürpriz.',
                'desc' => '<p>Taze beyaz papatyaların tam kalbine yerleştirilen 1 adet birinci sınıf kırmızı gül ile sade ve anlamlı bir hediye.</p>',
            ],
            [
                'cat' => 'papatya-ve-mevsim-buketleri',
                'name' => 'Sevimli Ayıcıklı Kırmızı Gül & Papatya Buketi',
                'price' => 1550, 'campaign' => 1390, 'badge' => 'Çok Satan',
                'photos' => ['s010'],
                'short' => 'Kırmızı peluş ayıcık eşliğinde 3 kırmızı gül (600 TL) ve beyaz papatya buketi.',
                'desc' => '<p>Kırmızı peluş ayıcık, taze beyaz papatyalar ve 3 adet ithal kırmızı gülün bir araya geldiği en sevilen hediye setlerinden biridir.</p>',
            ],
            [
                'cat' => 'papatya-ve-mevsim-buketleri',
                'name' => '3 Beyaz Güllü & Papatya Buketi (Mor Kurdeleli)',
                'price' => 1350, 'campaign' => null, 'badge' => null,
                'photos' => ['s044', 's048'],
                'short' => '3 adet taze beyaz gül (600 TL), beyaz papatya, lavanta ve gazete desenli şık ambalaj.',
                'desc' => '<p>3 adet taze beyaz gülün (600 TL), beyaz papatyalar ve kuru lavanta dokunuşlarıyla harmanlandığı, mor saten kurdele ile tamamlanan zarif buket.</p>',
            ],
            [
                'cat' => 'papatya-ve-mevsim-buketleri',
                'name' => 'Kuru Portakal & Lavantalı Beyaz Papatya Buketi',
                'price' => 1150, 'campaign' => null, 'badge' => 'Butik Tasarım',
                'photos' => ['s045', 's047', 's050', 's051'],
                'short' => 'Kuru portakal dilimleri ve lavanta dallarıyla süslenmiş dolgun beyaz papatya buketi.',
                'desc' => '<p>Taze beyaz papatyaların kuru portakal dilimleri ve mis kokulu lavanta dallarıyla süslendiği butik tasarım buket. Mor, siyah ve krem ambalaj alternatifleriyle.</p>',
            ],
            [
                'cat' => 'papatya-ve-mevsim-buketleri',
                'name' => '3 Lila Güllü Beyaz Papatya Buketi',
                'price' => 1350, 'campaign' => null, 'badge' => null,
                'photos' => ['s046'],
                'short' => '3 adet nadir lila gül (600 TL) ve taze beyaz papatyalarla romantik buket.',
                'desc' => '<p>Özel tonlu 3 adet lila gül (600 TL) ile çevrelenen taze beyaz papatyalar, mor kurdele detayıyla zarif bir hediye sunar.</p>',
            ],
            [
                'cat' => 'papatya-ve-mevsim-buketleri',
                'name' => 'Siyah Gold Ambalajlı Kırmızı Gerbera & Gül Buketi',
                'price' => 1450, 'campaign' => null, 'badge' => 'Özel Tasarım',
                'photos' => ['s084'],
                'short' => 'Siyah gold kenarlı lüks ambalajda kırmızı gerbera, kırmızı gül ve alstroemeria buketi.',
                'desc' => '<p>Kontrast siyah-gold ambalaj içinde canlı kırmızı gerberalar, kırmızı güller, beyaz papatyalar ve pembe alstroemeria çiçeklerinden oluşan modern buket.</p>',
            ],
        ];

        foreach ($productsData as $p) {
            $coverKey = $p['photos'][0];
            $product = Product::create([
                'category_id' => $catIds[$p['cat']],
                'name' => $p['name'],
                'slug' => Str::slug($p['name']),
                'short_description' => $p['short'],
                'description' => $p['desc'],
                'price' => $p['price'],
                'campaign_price' => $p['campaign'],
                'cost_price' => round($p['price'] * 0.55, 2),
                'image_path' => $img($coverKey),
                'is_active' => true,
                'in_stock' => true,
                'has_cash_on_delivery' => true,
                'custom_badge' => $p['badge'],
                'seo_title' => $p['name'] . ' — TazeBuketler.com',
                'seo_description' => $p['short'],
            ]);

            foreach (array_slice($p['photos'], 1) as $gIdx => $photoKey) {
                ProductImage::create([
                    'product_id' => $product->id,
                    'image_path' => $img($photoKey),
                    'sort_order' => $gIdx + 1,
                ]);
            }
        }

        // 7. Ana Sayfa Hero Bento & Koleksiyon Yaşam Bannerları
        $bannersData = [
            ['position' => 'grid_1', 'badge' => 'AYNI GÜN TESLİM', 'title' => 'VIP Gül Buketleri', 'subtitle' => '35\'li Siyah Gold & İthal Güller', 'button_text' => 'Hemen İncele', 'image_path' => 'banners/hero-side-1.webp', 'link_url' => '/kategori/gul-buketleri'],
            ['position' => 'grid_2', 'badge' => 'KALP VAZO', 'title' => 'Kalp Vazoda Güller', 'subtitle' => '11\'li Pembe & Beyaz Gül Serisi', 'button_text' => 'Keşfet', 'image_path' => 'banners/hero-side-2.webp', 'link_url' => '/kategori/vazoda-ve-kutuda-cicekler'],
            ['position' => 'grid_3', 'badge' => 'ÇOK SATAN', 'title' => 'Asil Orkideler', 'subtitle' => 'Çift Dallı Kraliyet Phalaenopsis', 'button_text' => 'Hemen İncele', 'image_path' => 'banners/col-orkideler.webp', 'link_url' => '/kategori/orkideler'],
            ['position' => 'grid_4', 'badge' => 'TAPTAZE', 'title' => 'Kır & Krizantem', 'subtitle' => 'Papatya, Mor & Yeşil Biçme', 'button_text' => 'İncele', 'image_path' => 'banners/col-buketler.webp', 'link_url' => '/kategori/papatya-ve-mevsim-buketleri'],
            ['position' => 'grid_5', 'badge' => 'HEDİYE SETİ', 'title' => 'Vazoda & Kutuda', 'subtitle' => 'Kalp Cam Vazo & Özel Hediye Setleri', 'button_text' => 'Göz At', 'image_path' => 'banners/col-vazoda.webp', 'link_url' => '/kategori/vazoda-ve-kutuda-cicekler'],
            ['position' => 'grid_6', 'badge' => 'ÖZEL TASARIM', 'title' => 'Doğum Günü & Kutlama Buketleri', 'subtitle' => 'Canlı Pastel Papatya, Gül & Gerbera Tasarımları', 'button_text' => 'Seçimi Gör', 'image_path' => 'banners/promo-dogumgunu.webp', 'link_url' => '/urunler?search=Do%C4%9Fum%20G%C3%BCn%C3%BC'],
            ['position' => 'grid_7', 'badge' => 'FIRSAT KAMPANYASI', 'title' => 'HAFTANIN ÖZEL ÇİÇEK FIRSATLARI', 'subtitle' => 'Seçili Stüdyo Buketlerde İndirim & Aynı Gün Hızlı Kurye', 'button_text' => 'Tüm Fırsatları Gör', 'image_path' => 'banners/hero-main.webp', 'link_url' => '/urunler'],
        ];

        foreach ($bannersData as $idx => $b) {
            Banner::create([
                'position' => $b['position'],
                'badge' => $b['badge'],
                'title' => $b['title'],
                'subtitle' => $b['subtitle'],
                'button_text' => $b['button_text'],
                'image_path' => $b['image_path'],
                'link_url' => $b['link_url'],
                'is_active' => true,
                'order' => $idx + 1,
            ]);
        }

        $this->call(UncleCatalogExpansionSeeder::class);
    }
}
