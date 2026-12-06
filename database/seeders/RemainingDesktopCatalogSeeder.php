<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class RemainingDesktopCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $catIds = Category::pluck('id', 'slug')->all();

        $ensureCategory = static function (string $slug, string $name) use (&$catIds): int {
            if (!isset($catIds[$slug])) {
                $cat = Category::firstOrCreate(
                    ['slug' => $slug],
                    [
                        'name' => $name,
                        'description' => $name . ' kategorisindeki özel tasarım çiçek aranjmanları.',
                        'is_active' => true,
                    ]
                );
                $catIds[$slug] = $cat->id;
            }

            return $catIds[$slug];
        };

        $products = [
            [
                'cat' => 'gul-buketleri',
                'cat_name' => 'Gül Buketleri',
                'name' => 'Altın Çerçeveli Beyaz Pakette 21 Kırmızı Gül & Cipso Buketi',
                'price' => 2990,
                'campaign' => null,
                'badge' => 'Çok Satan',
                'img' => 's135',
                'short' => 'Beyaz gold kenarlı lüks ambalaj, kırmızı güller, cipso ve tül kurdele ile romantik tasarım. Doğum Günü, Yıldönümü & Romantik (KDV dahil).',
                'desc' => '<p>Altın şeritli beyaz lüks ambalaj içerisinde 21 adet taze kırmızı gül, beyaz cipsofilya ve feniks yaprağı eşliğinde hazırlanan özel buket (KDV dahil).</p>',
            ],
            [
                'cat' => 'papatya-ve-mevsim-buketleri',
                'cat_name' => 'Papatya & Mevsim Buketleri',
                'name' => 'Gümüş Gri Pakette Kırmızı Gül, Papatya & Renkli Çiçek Buketi',
                'price' => 1950,
                'campaign' => null,
                'badge' => 'Aynı Gün Teslim',
                'img' => 's136',
                'short' => 'Kırmızı güller, beyaz papatyalar, mor ve turuncu kır çiçekleriyle neşeli renkli buket aranjmanı. Doğum Günü & Tebrik (KDV dahil).',
                'desc' => '<p>Mat gümüş gri ambalaj ve kırmızı organze kurdele ile sunulan kırmızı güller, beyaz papatyalar, lila ve turuncu kasımpatılardan oluşan renkli buket (KDV dahil).</p>',
            ],
            [
                'cat' => 'gul-buketleri',
                'cat_name' => 'Gül Buketleri',
                'name' => 'Pudra Ambalajlı Feniks Yapraklı 35 Krem Beyaz Gül Buketi',
                'price' => 4490,
                'campaign' => 3990,
                'badge' => 'Özel Tasarım',
                'img' => 's137',
                'short' => 'Pudra pembe çerçeveli ambalajda 35 adet krem beyaz gül, cipso, okaliptüs ve feniks yapraklı zarif tasarım. Söz, Nişan & Doğum Günü (KDV dahil).',
                'desc' => '<p>Soft pudra-krem katmanlı ambalajı ve zarif 35 adet krem beyaz gülüyle özel davet ve kutlamalar için hazırlanan seçkin tasarım (KDV dahil).</p>',
            ],
            [
                'cat' => 'gul-buketleri',
                'cat_name' => 'Gül Buketleri',
                'name' => 'Pembe Lüks Pakette Beyaz Gül, Şakayık & Renkli Lisianthus Buketi',
                'price' => 3690,
                'campaign' => null,
                'badge' => 'VIP Buket',
                'img' => 's138',
                'short' => 'Krem beyaz güller, pembe şakayıklar, mor lisianthus ve okaliptüsle hazırlanan göz alıcı renkli buket. Yıldönümü & Doğum Günü (KDV dahil).',
                'desc' => '<p>Kremsi beyaz güller, iri pembe şakayıklar, lila lisianthuslar ve tropikal yeşil yapraklarla pastel pembe katmanlı sunuma sahip renkli butik buket (KDV dahil).</p>',
            ],
            [
                'cat' => 'papatya-ve-mevsim-buketleri',
                'cat_name' => 'Papatya & Mevsim Buketleri',
                'name' => 'Üç Ayıcıklı Kırmızı Gül, Papatya & Renkli Mevsim Buketi',
                'price' => 2590,
                'campaign' => 2350,
                'badge' => 'Çok Satan',
                'img' => 's139',
                'short' => 'Üç adet sevimli beyaz peluş ayıcık süslemeli kırmızı güller, papatya ve renkli mevsim çiçekleri buketi. Doğum Günü & Kutlama (KDV dahil).',
                'desc' => '<p>İçerisinde üç adet mini peluş ayıcık figürü bulunan kırmızı-pembe güller, papatyalar ve renkli mevsim çiçeklerinden oluşan tatlı sürpriz buket (KDV dahil).</p>',
            ],
            [
                'cat' => 'gul-buketleri',
                'cat_name' => 'Gül Buketleri',
                'name' => 'Gümüş Desenli Kabartma Pakette 51 Kırmızı Gül VIP Buket',
                'price' => 6890,
                'campaign' => null,
                'badge' => 'VIP Buket',
                'img' => 's140',
                'short' => 'Gül desen kabartmalı gümüş-antrasit özel ambalajda 51 adet ithal kırmızı gül ve cipso tasarımı. Evlilik Teklifi & Yıldönümü (KDV dahil).',
                'desc' => '<p>51 adet seçme kırmızı gül ve cipsofilyanın gül motif kabartmalı özel gümüş gri lüks kağıtla bütünleştiği gösterişli VIP buket (KDV dahil).</p>',
            ],
            [
                'cat' => 'gul-buketleri',
                'cat_name' => 'Gül Buketleri',
                'name' => 'Şeffaf Beyaz Pakette Feniks Yapraklı 35 Bordo Kırmızı Gül Buketi',
                'price' => 4890,
                'campaign' => null,
                'badge' => 'Çok Satan',
                'img' => 's141',
                'short' => 'Şeffaf beyaz kenarlı özel ambalajda yeşil feniks yapraklarıyla çevrili 35 adet kadife kırmızı gül buketi. Yıldönümü & Romantik (KDV dahil).',
                'desc' => '<p>Radiyal açılı yeşil feniks yapraklarıyla taçlandırılmış 35 adet koyu kadife kırmızı gül ve beyaz çerçeveli modern ambalaj sunumu (KDV dahil).</p>',
            ],
            [
                'cat' => 'gul-buketleri',
                'cat_name' => 'Gül Buketleri',
                'name' => 'Siyah Geometrik Pakette Kırmızı & Krem Çardak Gül Buketi',
                'price' => 3490,
                'campaign' => null,
                'badge' => 'Özel Tasarım',
                'img' => 's142',
                'short' => 'Siyah gold çizgili geometrik ambalajda kadife kırmızı güller, krem beyaz çardak gülleri ve feniks yaprakları. Tebrik & Romantik (KDV dahil).',
                'desc' => '<p>Modern siyah geometrik şeffaf ambalaj ve siyah saten kurdele ile sunulan kırmızı güllerle krem çardak güllerinin kontrast uyumu (KDV dahil).</p>',
            ],
            [
                'cat' => 'gul-buketleri',
                'cat_name' => 'Gül Buketleri',
                'name' => 'Pastel Pembe Pakette Pembe & Sarı Çift Renkli Gül Buketi',
                'price' => 2890,
                'campaign' => 2650,
                'badge' => 'Aynı Gün Teslim',
                'img' => 's143',
                'short' => 'Pastel pembe lüks ambalajda şeker pembesi ve krem sarı renkli güllerin romantik uyumu. Doğum Günü, Anneler Günü & Tebrik (KDV dahil).',
                'desc' => '<p>Soft pastel pembe ve krem-sarı tonlarında güllerin katmanlı pastel pembe kağıt ile buluştuğu taze ve zarif renkli gül buketi (KDV dahil).</p>',
            ],
            [
                'cat' => 'papatya-ve-mevsim-buketleri',
                'cat_name' => 'Papatya & Mevsim Buketleri',
                'name' => 'Pastel Pembe Kurdeleli Mor & Beyaz Renkli Kır Papatyası Buketi',
                'price' => 1890,
                'campaign' => null,
                'badge' => 'Aynı Gün Teslim',
                'img' => 's144',
                'short' => 'Okaliptüs yapraklı mor, lila ve beyaz papatya-kasımpatı uyumuyla hazırlanan zarif renkli buket. Doğum Günü & Geçmiş Olsun (KDV dahil).',
                'desc' => '<p>Mor, lila ve beyaz papatyalar ile okaliptüs dallarının pudra pembe ambalaj ve geniş saten kurdeleyle sarıldığı renkli mevsim buketi (KDV dahil).</p>',
            ],
            [
                'cat' => 'gul-buketleri',
                'cat_name' => 'Gül Buketleri',
                'name' => 'Bordo Tül Kurdeleli Bakır Çizgili Pakette 15 Kırmızı Gül Buketi',
                'price' => 2690,
                'campaign' => null,
                'badge' => 'Özel Tasarım',
                'img' => 's145',
                'short' => 'Bakır gold şeritli krem-beyaz ambalaj ve bordo tül fiyonk içinde 15 adet kırmızı gül, okaliptüs ve cipso buketi. Romantik & Yıldönümü (KDV dahil).',
                'desc' => '<p>Özel bakır çerçeveli mat beyaz kağıt, bordo tül fiyonk, taze okaliptüs ve cipso ile bezeli 15 adet kadife kırmızı gül buketi (KDV dahil).</p>',
            ],
        ];

        foreach ($products as $item) {
            $categoryId = $ensureCategory($item['cat'], $item['cat_name']);
            $slug = Str::slug($item['name']);

            Product::updateOrCreate(
                ['slug' => $slug],
                [
                    'category_id' => $categoryId,
                    'name' => $item['name'],
                    'short_description' => $item['short'],
                    'description' => $item['desc'],
                    'price' => $item['price'],
                    'campaign_price' => $item['campaign'],
                    'cost_price' => round(($item['campaign'] ?? $item['price']) * 0.55, 2),
                    'image_path' => 'studio-products/' . $item['img'] . '.webp',
                    'is_active' => true,
                    'in_stock' => true,
                    'same_day_delivery' => true,
                    'has_cash_on_delivery' => true,
                    'custom_badge' => $item['badge'],
                    'seo_title' => $item['name'] . ' — TazeBuketler.com',
                    'seo_description' => Str::limit($item['short'], 160),
                ]
            );
        }
    }
}
