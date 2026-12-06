<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class UncleCatalogExpansionSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            'gul-buketleri' => [
                'name' => 'Gül Buketleri',
                'description' => 'Taze ithal kırmızı, pembe ve beyaz güllerden hazırlanan özel tasarım buketler.',
                'image_path' => 'studio-products/s058.webp',
                'sort_order' => 1,
            ],
            'orkideler' => [
                'name' => 'Orkideler',
                'description' => 'Çift dallı beyaz, fuşya, mor, pastel pembe ve VIP tasarım saksılı Phalaenopsis orkideler.',
                'image_path' => 'studio-products/s018.webp',
                'sort_order' => 2,
            ],
            'papatya-ve-mevsim-buketleri' => [
                'name' => 'Papatya & Mevsim Buketleri',
                'description' => 'Taze beyaz papatya, lilyum, krizantem, gerbera ve mevsim çiçekleri buketleri.',
                'image_path' => 'studio-products/s049.webp',
                'sort_order' => 3,
            ],
            'vazoda-ve-kutuda-cicekler' => [
                'name' => 'Vazoda & Kutuda Çiçekler',
                'description' => 'Kalp cam vazoda ve VIP kadife kutularda hazırlanan şık çikolata & çiçek aranjmanları.',
                'image_path' => 'studio-products/s042.webp',
                'sort_order' => 4,
            ],
            'yeni-yil' => [
                'name' => 'Yeni Yıl',
                'description' => 'Yılbaşına özel taze kokina buketleri, çam kozalağı, kuru portakal dilimleri ve tarçınlı kış aranjmanları.',
                'image_path' => 'studio-products/s106.webp',
                'sort_order' => 5,
            ],
            'acilis-ve-merasim-celenkleri' => [
                'name' => 'Açılış & Merasim Çelenkleri',
                'description' => 'Açılış, düğün, nikah ve törenler için çift katlı prestijli gerbera çelenk tasarımları.',
                'image_path' => 'studio-products/s109.webp',
                'sort_order' => 6,
            ],
        ];

        $catIds = [];
        foreach ($categories as $slug => $data) {
            $category = Category::firstOrCreate(
                ['slug' => $slug],
                [
                    'name' => $data['name'],
                    'description' => $data['description'],
                    'image_path' => $data['image_path'],
                    'is_active' => true,
                    'sort_order' => $data['sort_order'],
                ]
            );
            if (! $category->is_active) {
                $category->update(['is_active' => true]);
            }
            $catIds[$slug] = $category->id;
        }

        $products = [
            [
                'cat' => 'gul-buketleri',
                'slug' => 'altin-kenarli-luks-pakette-beyaz-lilyum-kirmizi-gul-papatya-buketi',
                'name' => 'Altın Kenarlı Lüks Pakette Beyaz Lilyum, Kırmızı Gül & Papatya Buketi',
                'price' => 2490, 'campaign' => null, 'badge' => 'VIP Buket', 'img' => 's101',
                'short' => 'Altın kenarlı beyaz lüks ambalajda beyaz lilyumlar, kırmızı güller, beyaz papatyalar, cipso ve feniks yaprakları. Aşk Sevgi, Doğum Günü ve özel kutlama buketi (KDV dahil).',
                'desc' => '<p>Aşk, sevgi ve doğum günü kutlamaları için özel olarak hazırlanan bu gösterişli buket; taze beyaz lilyumlar, kadife kırmızı güller, beyaz papatyalar, cipso ve zarif feniks yapraklarıyla altın kenarlı beyaz kağıda sarılır. Tüm fiyatlarımıza %20 KDV dahildir.</p>',
            ],
            [
                'cat' => 'yeni-yil',
                'slug' => '24lu-kokina-pelus-ayicikli-ve-tarcinli-dev-yilbasi-buketi',
                'name' => '24\'lü Kokina, Peluş Ayıcıklı & Tarçınlı Dev Yılbaşı Buketi',
                'price' => 2750, 'campaign' => null, 'badge' => 'Yeni Yıl Özel', 'img' => 's102',
                'short' => '24 adet taze kokina serisi, peluş ayıcık, altın/gümüş kozalaklar, tarçın çubukları, krizantemler ve yeşil Noel kurdelesi (KDV dahil).',
                'desc' => '<p>Yeni yıl ruhunu taşıyan dopdolu 24\'lü kokina yılbaşı buketi; taze kokina dalları, şirin peluş ayıcık, yaldızlı çam kozalakları, mis kokulu tarçın çubukları ve yılbaşı temalı yeşil saten kurdelesiyle hazırlanır. KDV dahil net fiyattır.</p>',
            ],
            [
                'cat' => 'papatya-ve-mevsim-buketleri',
                'slug' => '7-dal-lilyum-7-beyaz-gerbera-ve-papatya-buketi-feniks-detayli',
                'name' => '7 Dal Lilyum, 7 Beyaz Gerbera & Papatya Buketi (Feniks Detaylı)',
                'price' => 2250, 'campaign' => null, 'badge' => 'Aynı Gün Teslim', 'img' => 's103',
                'short' => '7 dal beyaz lilyum, 7 adet beyaz gerbera, 7 dal beyaz papatya, cipso ve 3 dal feniks yaprağı ile Geçmiş Olsun & Doğum Günü buketi (KDV dahil).',
                'desc' => '<p><strong>Buket İçeriği:</strong> 7 dal asil beyaz lilyum, 7 adet dolgun beyaz gerbera, 7 dal taze papatya, zarif cipso dokunuşları ve 3 dal dekoratif feniks yeşilliği.</p><p>Geçmiş olsun dilekleri, doğum günü ve ferah bir tebessüm hediye etmek için bembeyaz lüks ambalajında aynı gün teslim edilir. Fiyatımız KDV dahildir.</p>',
            ],
            [
                'cat' => 'gul-buketleri',
                'slug' => 'siyah-sedef-pakette-35-kirmizi-gul-ve-cipso-buketi',
                'name' => 'Siyah Sedef Pakette 35 Kırmızı Gül & Cipso Buketi',
                'price' => 2690, 'campaign' => null, 'badge' => 'Çok Satan', 'img' => 's104',
                'short' => '35 adet birinci sınıf taze kırmızı gül, cipso ve yeşillikler eşliğinde kırmızı detaylı siyah sedef paket. Aşk & Sevgi için eşsiz buket (KDV dahil).',
                'desc' => '<p><strong>Buket İçeriği:</strong> 35 adet taze kırmızı gül, bol cipsofilya, seçkin yeşillikler ve altın/kırmızı detaylı siyah sedef lüks ambalaj.</p><p>Aşk, sevgi ve romantik sürprizler için özenle hazırlanan bu tasarım KDV dahil net fiyatıyla aynı gün kurye ile ulaştırılır.</p>',
            ],
            [
                'cat' => 'gul-buketleri',
                'slug' => 'mat-siyah-luks-pakette-21-kirmizi-gul-ve-cipso-buketi',
                'name' => 'Mat Siyah Lüks Pakette 21 Kırmızı Gül & Cipso Buketi',
                'price' => 3180, 'campaign' => null, 'badge' => 'Aşk & Sevgi', 'img' => 's105',
                'short' => '21 adet taze kırmızı gül, yoğun beyaz cipso ve parlak yeşilliklerle mat siyah lüks ambalajlı Aşk Sevgi ve Doğum Günü buketi (%20 KDV dahil).',
                'desc' => '<p>21 adet kadife kırmızı gül, cipsofilya ve yeşil yaprakların mat siyah lüks ambalaj ve siyah-kırmızı çift saten kurdeleyle buluştuğu romantik buket. %20 KDV dahil satış fiyatıdır.</p>',
            ],
            [
                'cat' => 'yeni-yil',
                'slug' => 'siyah-gold-cerceveli-kirmizi-gullu-tarcinli-yilbasi-kokina-buketi',
                'name' => 'Siyah Gold Çerçeveli Kırmızı Güllü & Tarçınlı Yılbaşı Kokina Buketi',
                'price' => 2100, 'campaign' => null, 'badge' => 'Yeni Yıl Özel', 'img' => 's106',
                'short' => 'Siyah gold desenli lüks ambalajda kırmızı güller, taze kokina dalları, gümüş kozalaklar, tarçın çubukları ve yeşil yılbaşı fiyongu (KDV dahil).',
                'desc' => '<p>Yeni yıl hediyesi olarak hem romantik hem de şık bir alternatif arayanlar için: bordo-kırmızı güller, taze kırmızı kokina meyveleri, gümüş boyalı kozalaklar, tarçın çubukları ve Noël temalı kurdeleyle hazırlanır. Fiyatımıza %20 KDV dahildir.</p>',
            ],
            [
                'cat' => 'papatya-ve-mevsim-buketleri',
                'slug' => 'beyaz-kagitta-renkli-kasimpati-ve-gullu-kutlama-buketi',
                'name' => 'Beyaz Kâğıtta Renkli Kasımpatı & Güllü Kutlama Buketi',
                'price' => 2100, 'campaign' => null, 'badge' => 'Doğum Günü', 'img' => 's107',
                'short' => 'Sarı, lila, beyaz ve bronz kasımpatıların pembe ve beyaz güllerle harmanlandığı Doğum Günü & Geçmiş Olsun buketi (KDV dahil).',
                'desc' => '<p>Canlı sarı, mor-lila, beyaz ve kiremit tonlarındaki iri kasımpatı çiçekleriyle beyaz-pembe güllerin uyumu; bembeyaz saten kurdeleli zarif bukette. Doğum günü ve geçmiş olsun ziyaretleri için idealdir (KDV dahil).</p>',
            ],
            [
                'cat' => 'papatya-ve-mevsim-buketleri',
                'slug' => 'kraft-ve-haki-pakette-gerbera-kasimpati-mevsim-buketi',
                'name' => 'Kraft & Haki Pakette Gerbera & Kasımpatı Mevsim Buketi',
                'price' => 1750, 'campaign' => null, 'badge' => 'Aynı Gün Teslim', 'img' => 's108',
                'short' => 'Kırmızı ve beyaz iri gerberalar, renkli kasımpatılar ve güllerle hazırlanan Doğum Günü & Geçmiş Olsun mevsim buketi (KDV dahil).',
                'desc' => '<p>Canlı kırmızı ve kar beyaz gerbera çiçekleri, sarı-lila kasımpatılar ve pembe/beyaz güllerin haki-kraft modern ambalajdaki taze buluşması. Doğum günü, geçmiş olsun ve günlük sürprizler için uygundur (KDV dahil).</p>',
            ],
            [
                'cat' => 'acilis-ve-merasim-celenkleri',
                'slug' => 'cift-katli-kar-beyaz-gerbera-acilis-ve-merasim-celengi',
                'name' => 'Çift Katlı Kar Beyaz Gerbera Açılış & Merasim Çelengi',
                'price' => 4200, 'campaign' => null, 'badge' => 'Kurumsal Çelenk', 'img' => 's109',
                'short' => 'Açılış, nikah, düğün ve cenaze merasimleri için taze kar beyazı gerberalar, palmiye yaprakları ve isme özel şeritli ayaklı çelenk (%20 KDV dahil).',
                'desc' => '<p>Mağaza açılışı, düğün, nikah, davet ve merasim törenleri için taze beyaz gerberalardan oluşan iki katlı prestijli ayaklı çelenk. Sipariş notunuza göre firma veya şahıs adı çelenk şeridine özenle yazılır. %20 KDV dahil net fiyattır.</p>',
            ],
            [
                'cat' => 'acilis-ve-merasim-celenkleri',
                'slug' => 'kirmizi-ve-beyaz-gerbera-iki-katli-acilis-kutlama-celengi',
                'name' => 'Kırmızı & Beyaz Gerbera İki Katlı Açılış & Kutlama Çelengi',
                'price' => 4200, 'campaign' => null, 'badge' => 'Açılış Çelengi', 'img' => 's110',
                'short' => 'İş yeri açılışı, terfi ve kurumsal kutlamalar için kırmızı-beyaz taze gerbera çiçeklerinden oluşan iki katlı şeritli çelenk (%20 KDV dahil).',
                'desc' => '<p>Yeni iş ve mağaza açılışlarında dikkat çeken kırmızı ve beyaz gerbera dizilimli, geniş yeşil yapraklı kurumsal ayaklı çelenk. İstediğiniz kurumsal yazı şeridiyle İstanbul içi hızlı teslim edilir (%20 KDV dahil).</p>',
            ],
            [
                'cat' => 'gul-buketleri',
                'slug' => '101li-vip-dev-kirmizi-gul-buketi-siyah-gold-ozel-tasarim',
                'name' => '101\'li VIP Dev Kırmızı Gül Buketi (Siyah Gold Özel Tasarım)',
                'price' => 13200, 'campaign' => null, 'badge' => 'VIP Premium', 'img' => 's111',
                'short' => 'Siyah gold lüks katmanlı pakette 101 adet gösterişli kırmızı gül ve altın dokunuşlu cipso. VIP Premium Aşk, Evlilik Teklifi & Yıldönümü tasarımı (%20 KDV dahil).',
                'desc' => '<p>Büyük ve unutulmaz bir etki yaratmak isteyenler için VIP Premium koleksiyonunun amiral gemisi: 101 adet dolgun kırmızı gül ve altın ışıltılı cipsolar, mat siyah gold çerçeveli özel tasarım katmanlarıyla sunulur. %20 KDV dahil net fiyattır.</p>',
            ],
            [
                'cat' => 'vazoda-ve-kutuda-cicekler',
                'slug' => 'vip-siyah-kadife-kutuda-ferrero-rocher-kinder-ayicik-guller',
                'name' => 'VIP Siyah Kadife Kutuda Ferrero Rocher, Kinder, Ayıcık & Güller',
                'price' => 4490, 'campaign' => null, 'badge' => 'VIP Premium', 'img' => 's112',
                'short' => 'Büyük siyah kadife kutuda taze kırmızı ve beyaz güller, Ferrero Rocher çikolatalar, Kinder sürprizler ve peluş ayıcık ailesi. Aşk Sevgi & Doğum Günü VIP seti.',
                'desc' => '<p>VIP Premium Hediye Kutusu: Taze kırmızı ve beyaz güllerin yanı sıra onlarca Ferrero Rocher pralin, Kinder çikolatalar ve sevimli mini peluş ayıcıklarla hazırlanmış özel siyah kadife kutu. Aşk, doğum günü ve özel kutlamalar için (KDV dahil).</p>',
            ],
            [
                'cat' => 'orkideler',
                'slug' => 'tas-dokulu-saksida-cok-dalli-kraliyet-beyaz-orkide-bahcesi',
                'name' => 'Taş Dokulu Saksıda Çok Dallı Kraliyet Beyaz Orkide Bahçesi',
                'price' => 4950, 'campaign' => null, 'badge' => 'VIP Premium', 'img' => 's113',
                'short' => 'VIP yüksek taş dokulu saksıda çok dallı beyaz Phalaenopsis orkideler, lilyum ve beyaz güllerle Açılış, Yeni İş & Terfi aranjmanı (KDV dahil).',
                'desc' => '<p>Prestijli açılış, yeni iş, tebrik ve VIP hediye gönderimleri için tasarlanan çok dallı beyaz Phalaenopsis orkide bahçesi; alt bölümünde taze beyaz güller, lilyumlar ve yeşil biçmelerle tamamlanır. KDV dahil net fiyattır.</p>',
            ],
            [
                'cat' => 'orkideler',
                'slug' => 'vip-tasarim-kupa-vazoda-mor-orkide-pembe-gul-papatya-aranjmani',
                'name' => 'VIP Tasarım Kupa Vazoda Mor Orkide, Pembe Gül & Papatya Aranjmanı',
                'price' => 3490, 'campaign' => null, 'badge' => 'VIP Premium', 'img' => 's114',
                'short' => 'Koyu taş kupa vazoda çift dallı mor Phalaenopsis orkide, pembe güller, gerberalar, beyaz papatyalar ve kuru portakal süslemeli VIP Premium tasarım (KDV dahil).',
                'desc' => '<p>Mor orkidelerin asil duruşunu pembe güller, şeftali gerberalar, beyaz papatyalar ve okaliptüs dallarıyla birleştiren yüksek kupa vazo tasarımı. Doğum günü, yeni iş ve aşk kutlamaları için VIP Premium seçimi (KDV dahil).</p>',
            ],
            [
                'cat' => 'orkideler',
                'slug' => 'jut-hasir-cam-kurede-lavantali-pastel-pembe-cift-dalli-orkide',
                'name' => 'Jüt Hasır Cam Kürede Lavantalı Pastel Pembe Çift Dallı Orkide',
                'price' => 2190, 'campaign' => null, 'badge' => 'Butik Tasarım', 'img' => 's115',
                'short' => 'Doğal jüt hasırlı cam küre saksıda çift dallı pastel pembe Phalaenopsis orkide, kuru lavanta ve cipso süslemesi. Doğum Günü, Aşk & Yeni İş için (KDV dahil).',
                'desc' => '<p>Şık cam küre içinde doğal hasır dokusuyla öne çıkan çift dallı pastel pembe Phalaenopsis orkide; taze lavanta dalları, beyaz cipsolar ve saten kurdeleyle zarif bir sunum sağlar (KDV dahil).</p>',
            ],
            [
                'cat' => 'orkideler',
                'slug' => 'jut-hasir-cam-kurede-kuru-portakalli-cift-dalli-mor-orkide',
                'name' => 'Jüt Hasır Cam Kürede Kuru Portakallı Çift Dallı Mor Orkide',
                'price' => 2190, 'campaign' => null, 'badge' => 'Çok Satan', 'img' => 's116',
                'short' => 'Doğal jüt hasırlı cam fanusta çift dallı canlı mor Phalaenopsis orkide, beyaz kurdeleler ve kuru portakal dilimleri. Aşk, Doğum Günü & Tebrik (KDV dahil).',
                'desc' => '<p>Canlı mor çiçekleriyle göz alan çift dallı Phalaenopsis orkide; cam küre fanus içerisindeki hasır dolgu ve beyaz fiyonklarla tamamlanmış kuru portakal detaylarıyla aynı gün teslim edilir (KDV dahil).</p>',
            ],
            [
                'cat' => 'orkideler',
                'slug' => 'antrasit-saksida-kuru-portakalli-cift-dalli-fusya-mor-orkide',
                'name' => 'Antrasit Saksıda Kuru Portakallı Çift Dallı Fuşya Mor Orkide',
                'price' => 1990, 'campaign' => null, 'badge' => 'Aynı Gün Teslim', 'img' => 's117',
                'short' => 'Modern antrasit seramik saksıda çift dallı fuşya-mor orkide, yosun zemin, beyaz saten fiyonklar ve kuru portakal detayı. Doğum Günü & Yeni İş (KDV dahil).',
                'desc' => '<p>Modern ofis ve ev dekorasyonuna uyum sağlayan mat antrasit saksıda sağlıklı çift dallı fuşya Phalaenopsis orkide; beyaz kurdeleler ve aromatik kuru portakal dilimleriyle sunulur (KDV dahil).</p>',
            ],
            [
                'cat' => 'papatya-ve-mevsim-buketleri',
                'slug' => 'mor-luks-pakette-kuru-portakal-ve-lavantali-beyaz-papatya-buketi',
                'name' => 'Mor Lüks Pakette Kuru Portakal & Lavantalı Beyaz Papatya Buketi',
                'price' => 1290, 'campaign' => null, 'badge' => 'Doğum Günü', 'img' => 's118',
                'short' => 'Canlı mor ambalajda dolgun beyaz papatyalar, kuru portakal dilimleri ve lavanta dallarıyla Doğum Günü, Geçmiş Olsun & Buketler serisi (KDV dahil).',
                'desc' => '<p>Bembeyaz taze papatyaların mor butik ambalaj, beyaz fiyonk, kuru lavanta ve portakal dilimleriyle renklendirildiği neşeli buket. Doğum günü ve geçmiş olsun gönderimleri için KDV dahil fiyatıyla.</p>',
            ],
            [
                'cat' => 'papatya-ve-mevsim-buketleri',
                'slug' => 'gazete-sargili-lila-guller-ve-beyaz-papatya-buketi',
                'name' => 'Gazete Sargılı Lila Güller & Beyaz Papatya Buketi',
                'price' => 1390, 'campaign' => null, 'badge' => 'Taze Buket', 'img' => 's119',
                'short' => 'Gazete desenli butik kağıtta lila güller, beyaz papatyalar ve mor kurdele ile Aşk Sevgi & Doğum Günü buketi (KDV dahil).',
                'desc' => '<p>Romantik lila güller ve taze beyaz papatyaların nostaljik gazete desenli ambalaj ve mor saten kurdeleyle buluşması. Doğum günü, sevgi ve teşekkür buketi (KDV dahil).</p>',
            ],
            [
                'cat' => 'papatya-ve-mevsim-buketleri',
                'slug' => 'haki-ve-kraft-pakette-kar-beyaz-papatya-lavanta-buketi',
                'name' => 'Haki & Kraft Pakette Kar Beyaz Papatya & Lavanta Buketi',
                'price' => 1250, 'campaign' => null, 'badge' => 'Aynı Gün Teslim', 'img' => 's120',
                'short' => 'Doğal haki ve kraft çift katlı pakette kar beyazı papatyalar ve lavanta dalı. Geçmiş Olsun & Doğum Günü buketi (KDV dahil).',
                'desc' => '<p>Doğal tonları sevenler için haki yeşil ve kraft ambalaj kombinasyonunda saf beyaz papatya ve lavanta buketi; beyaz saten kurdeleyle tamamlanır. Geçmiş olsun dilekleri ve doğum günü için idealdir (KDV dahil).</p>',
            ],
            [
                'cat' => 'papatya-ve-mevsim-buketleri',
                'slug' => 'siyah-gul-desenli-kagitta-portakalli-beyaz-papatya-buketi',
                'name' => 'Siyah Gül Desenli Kâğıtta Portakallı Beyaz Papatya Buketi',
                'price' => 1350, 'campaign' => null, 'badge' => 'Butik Tasarım', 'img' => 's121',
                'short' => 'Gül kabartmalı siyah şık ambalajda beyaz papatyalar, kuru portakal, lavanta ve mor fiyonklu Doğum Günü & Geçmiş Olsun buketi (KDV dahil).',
                'desc' => '<p>Siyah kabartmalı özel ambalajın kontrastıyla parlayan beyaz papatyalar, aromatik kuru portakal dilimleri ve lavanta dalları; mor saten fiyonk ile sunulur (KDV dahil).</p>',
            ],
            [
                'cat' => 'papatya-ve-mevsim-buketleri',
                'slug' => 'sari-guller-ve-beyaz-papatyali-gazete-kagitli-nese-buketi',
                'name' => 'Sarı Güller & Beyaz Papatyalı Gazete Kâğıtlı Neşe Buketi',
                'price' => 1450, 'campaign' => null, 'badge' => 'Doğum Günü', 'img' => 's122',
                'short' => 'Gazete desenli modern bukette sarı güller, beyaz papatyalar, mor lavanta ve mor kurdele. Doğum Günü & Geçmiş Olsun buketi (KDV dahil).',
                'desc' => '<p>Sıcak sarı güller ve ferah beyaz papatyaların bir araya geldiği, mor saten kurdeleli zarif neşe buketi. Geçmiş olsun, doğum günü ve tebrik mesajlarınız için KDV dahil fiyatıyla.</p>',
            ],
            [
                'cat' => 'yeni-yil',
                'slug' => '12li-kokina-kozalak-ve-kuru-portakalli-siyah-sedef-yilbasi-buketi',
                'name' => '12\'li Kokina, Kozalak & Kuru Portakallı Siyah Sedef Yılbaşı Buketi',
                'price' => 1890, 'campaign' => null, 'badge' => 'Yeni Yıl Özel', 'img' => 's123',
                'short' => '12 adet taze kokina, 2 adet kozalak, 2 adet kuru portakal dilimi, cipso ve mat siyah sedef pakette kırmızı kurdeleli Yeni Yıl buketi (KDV dahil).',
                'desc' => '<p><strong>Buket İçeriği:</strong> 12 adet taze kırmızı kokina dalı, altın/gümüş/bordo çam kozalakları, 2 adet kurutulmuş portakal dilimi, beyaz cipsolar ve kırmızı saten kurdeleli siyah sedef paket.</p><p>Modern siyah ambalajda yeni yıl şansını ve enerjisini hediye etmek için (KDV dahil).</p>',
            ],
            [
                'cat' => 'yeni-yil',
                'slug' => 'cam-vazoda-5-kirmizi-gullu-ve-kokinali-yilbasi-aranjmani',
                'name' => 'Cam Vazoda 5 Kırmızı Güllü & Kokinalı Yılbaşı Aranjmanı',
                'price' => 2390, 'campaign' => null, 'badge' => 'Aşk & Yeni Yıl', 'img' => 's124',
                'short' => 'Kırmızı saten fiyonklu cam vazoda 5 adet kırmızı gül, bol kokina dalları, kozalak ve kuru portakallı Yeni Yıl & Aşk Sevgi aranjmanı (KDV dahil).',
                'desc' => '<p>Vazo hazır sunumuyla dikkat çeken bu yılbaşı aranjmanında 5 adet kırmızı gül, taze kokinalar, cipso, çam kozalakları ve kuru portakal dilimleri kırmızı kurdeleli cam vazoda buluşur (KDV dahil).</p>',
            ],
            [
                'cat' => 'yeni-yil',
                'slug' => 'kirmizi-yilbasi-desenli-pakette-gold-kurdeleli-kokina-buketi',
                'name' => 'Kırmızı Yılbaşı Desenli Pakette Gold Kurdeleli Kokina Buketi',
                'price' => 1950, 'campaign' => null, 'badge' => 'Yeni Yıl Özel', 'img' => 's125',
                'short' => 'Yılbaşı hediye ve çam ağacı desenli kırmızı ambalajda taze kokina, kozalak, kuru portakal, mantar süs ve gold kar taneli kurdele (KDV dahil).',
                'desc' => '<p>Klasik kırmızı yılbaşı desenli paketi, altın kar tanesi baskılı saten kurdelesi ve dopdolu kokina dallarıyla yılbaşı akşamlarına neşe katan tasarım (KDV dahil).</p>',
            ],
            [
                'cat' => 'yeni-yil',
                'slug' => 'zumrut-yesil-yilbasi-ambalajli-kokina-ve-kozalak-buketi',
                'name' => 'Zümrüt Yeşil Yılbaşı Ambalajlı Kokina & Kozalak Buketi',
                'price' => 1950, 'campaign' => null, 'badge' => 'Yeni Yıl Özel', 'img' => 's126',
                'short' => 'Çam yeşili yılbaşı desenli pakette kırmızı kokina dalları, yaldızlı kozalaklar, kuru portakal dilimleri ve gold kurdeleli Yeni Yıl buketi (KDV dahil).',
                'desc' => '<p>Orman yeşili yılbaşı ambalajının doğallığıyla kırmızı kokina meyvelerini, beyaz cipsoları, kozalak ve portakal dilimlerini birleştiren şenlikli yılbaşı buketi (KDV dahil).</p>',
            ],
            [
                'cat' => 'yeni-yil',
                'slug' => 'gold-yilbasi-ambalajli-kokina-portakal-ve-kozalak-buketi',
                'name' => 'Gold Yılbaşı Ambalajlı Kokina, Portakal & Kozalak Buketi',
                'price' => 1950, 'campaign' => null, 'badge' => 'Yeni Yıl Özel', 'img' => 's127',
                'short' => 'Altın sarısı yılbaşı desenli ambalajda kokinalar, kozalaklar, kuru portakal dilimleri, cipso ve altın kar taneli kurdele (KDV dahil).',
                'desc' => '<p>Sıcak altın sarısı yılbaşı kağıdıyla sunulan bu kokina buketi, kuru portakal ve altın/gümüş kozalaklarla masalarda göz alıcı bir yılbaşı havası yaratır (KDV dahil).</p>',
            ],
            [
                'cat' => 'yeni-yil',
                'slug' => 'geyik-desenli-kirmizi-yilbasi-kokina-ve-cipso-buketi',
                'name' => 'Geyik Desenli Kırmızı Yılbaşı Kokina & Cipso Buketi',
                'price' => 1950, 'campaign' => null, 'badge' => 'Aynı Gün Teslim', 'img' => 's128',
                'short' => 'Geyik ve kar tanesi desenli kırmızı yeni yıl kağıdında taze kokinalar, kozalaklar, kuru portakal ve gold saten kurdeleli Yeni Yıl buketi (KDV dahil).',
                'desc' => '<p>Beyaz geyik ve kar tanesi baskılı canlı kırmızı yılbaşı ambalajıyla hazırlanan taze kokina, kozalak, cipso ve kuru portakallı kutlama buketi (KDV dahil).</p>',
            ],
            [
                'cat' => 'yeni-yil',
                'slug' => 'gold-cam-desenli-kirmizi-yilbasi-kokina-buketi',
                'name' => 'Gold Çam Desenli Kırmızı Yılbaşı Kokina Buketi',
                'price' => 1950, 'campaign' => null, 'badge' => 'Yeni Yıl Özel', 'img' => 's129',
                'short' => 'Altın çam ağacı figürlü kırmızı yeni yıl ambalajında taze kokina dalları, kozalak, kuru portakal ve gold kurdeleli buket (KDV dahil).',
                'desc' => '<p>Kırmızı zemin üzerinde zarif altın çam ağaçları bulunan yılbaşı paketiyle sunulan taze kokinalar, cipso ve kozalak süslemeli klasik yeni yıl buketi (KDV dahil).</p>',
            ],
            [
                'cat' => 'orkideler',
                'slug' => 'jut-hasir-cam-kurede-kuru-portakalli-cift-dalli-beyaz-orkide',
                'name' => 'Jüt Hasır Cam Kürede Kuru Portakallı Çift Dallı Beyaz Orkide',
                'price' => 2190, 'campaign' => null, 'badge' => 'Aynı Gün Teslim', 'img' => 's130',
                'short' => 'Doğal jüt hasırlı cam kürede saf beyaz çift dallı Phalaenopsis orkide, beyaz fiyonklar ve kuru portakal. Aşk Sevgi, Doğum Günü & Yeni İş (KDV dahil).',
                'desc' => '<p>Cam küre saksı içinde jüt hasır kaplama, iki dal saf beyaz orkide çiçeği ve kuru portakal süslemesiyle doğum günü, açılış ve aşk gönderimlerinde zarif bir tercih (KDV dahil).</p>',
            ],
            [
                'cat' => 'orkideler',
                'slug' => 'mor-kurdeleli-ozel-sargili-cift-dalli-fusya-orkide',
                'name' => 'Mor Kurdeleli Özel Sargılı Çift Dallı Fuşya Orkide',
                'price' => 2090, 'campaign' => null, 'badge' => 'Özel Sunum', 'img' => 's131',
                'short' => 'Mor ve beyaz çift renkli özel kağıt sargı içinde krem saten fiyonklu çift dallı fuşya orkide. Aşk Sevgi & Doğum Günü hediyesi (KDV dahil).',
                'desc' => '<p>Gösterişli mor-beyaz kağıt sunumu, krem kurdeleleri ve kuru portakal süslemeleriyle özel günler ve doğum günü kutlamalarına hazır çift dallı canlı fuşya orkide (KDV dahil).</p>',
            ],
            [
                'cat' => 'orkideler',
                'slug' => 'beyaz-seramik-saksida-kuru-portakalli-cift-dalli-beyaz-orkide',
                'name' => 'Beyaz Seramik Saksıda Kuru Portakallı Çift Dallı Beyaz Orkide',
                'price' => 1990, 'campaign' => null, 'badge' => 'Yeni İş & Terfi', 'img' => 's132',
                'short' => 'Şık beyaz seramik saksıda bol çiçekli çift dallı beyaz Phalaenopsis orkide, beyaz kurdeleler ve kuru portakal. Yeni İş, Doğum Günü & Geçmiş Olsun (KDV dahil).',
                'desc' => '<p>Saflığın ve zarafetin simgesi çift dallı beyaz orkide; beyaz seramik saksısı, saten fiyonkları ve kuru portakal detayıyla ofis tebrikleri, yeni iş ve doğum günleri için özenle hazırlanır (KDV dahil).</p>',
            ],
            [
                'cat' => 'orkideler',
                'slug' => 'jut-hasir-ve-gazete-sargili-cift-dalli-pastel-pembe-orkide',
                'name' => 'Jüt Hasır & Gazete Sargılı Çift Dallı Pastel Pembe Orkide',
                'price' => 2250, 'campaign' => null, 'badge' => 'Butik Tasarım', 'img' => 's133',
                'short' => 'Cam küre jüt hasır ve gazete desenli özel kağıt sargılı çift dallı pastel pembe orkide, lavanta ve cipso ile Aşk & Doğum Günü sunumu (KDV dahil).',
                'desc' => '<p>Hem cam küre hasır tabanı hem de vintage gazete desenli hediye sargısıyla fark yaratan çift dallı pastel pembe Phalaenopsis orkide; kuru lavanta ve cipsolar eşliğinde gönderilir (KDV dahil).</p>',
            ],
            [
                'cat' => 'orkideler',
                'slug' => 'antrasit-saksida-lavantali-pastel-pembe-cift-dalli-orkide',
                'name' => 'Antrasit Saksıda Lavantalı Pastel Pembe Çift Dallı Orkide',
                'price' => 1950, 'campaign' => null, 'badge' => 'Aynı Gün Teslim', 'img' => 's134',
                'short' => 'Gri-antrasit modern saksıda taze lavanta ve cipso süslemeli çift dallı pastel pembe orkide. Doğum Günü, Yeni İş & Tebrik (KDV dahil).',
                'desc' => '<p>Zarif pastel pembe çiçekleri, antrasit seramik saksısı ve mis kokulu lavanta-cipso detaylarıyla uzun ömürlü bir salon ve ofis bitkisi (KDV dahil).</p>',
            ],
        ];

        foreach ($products as $item) {
            Product::updateOrCreate(
                ['slug' => $item['slug'] ?? Str::slug($item['name'])],
                [
                    'category_id' => $catIds[$item['cat']],
                    'name' => $item['name'],
                    'short_description' => $item['short'],
                    'description' => $item['desc'],
                    'price' => $item['price'],
                    'campaign_price' => $item['campaign'],
                    'cost_price' => round($item['price'] * 0.55, 2),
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

        $this->call([
            RemainingDesktopCatalogSeeder::class,
        ]);
    }
}
