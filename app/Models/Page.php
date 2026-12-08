<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Page extends Model
{
    use HasFactory;

    protected $fillable = ['title', 'slug', 'content', 'is_active'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * Yaygın yasal/kurumsal sayfa takma adlarını kanonik slug'lara eşler.
     *
     * @return array<string, string>
     */
    public static function slugAliases(): array
    {
        return [
            'mesafeli-satis-ve-hizmet-sozlesmesi' => 'mesafeli-satis-sozlesmesi',
            'satis-sozlesmesi' => 'mesafeli-satis-sozlesmesi',
            'teslimat-ve-iade-kosullari' => 'teslimat-ve-iade-sartlari',
            'iptal-cayma-ve-iade-kosullari' => 'teslimat-ve-iade-sartlari',
            'iptal-ve-iade-kosullari' => 'teslimat-ve-iade-sartlari',
            'teslimat-kosullari' => 'teslimat-ve-iade-sartlari',
            'kvkk-aydinlatma-metni-veri-guvenligi' => 'kvkk-aydinlatma-metni',
            'kvkk' => 'kvkk-aydinlatma-metni',
            'gizlilik-politikasi' => 'gizlilik-ve-cerez-politikasi',
            'cerez-politikasi' => 'gizlilik-ve-cerez-politikasi',
            'hakkimizda-ve-kurumsal-vizyonumuz' => 'hakkimizda',
        ];
    }

    /**
     * Eksik yasal sayfalar için resmi mağaza bilgileriyle hazır içerikler.
     *
     * @return array<string, array{title: string, content: string}>
     */
    public static function officialDefaults(): array
    {
        $seller = "<h2>Satıcı ve Veri Sorumlusu Bilgileri</h2>\n"
            . '<p><strong>Unvan / Veri Sorumlusu:</strong> Yunus Uzar (TazeBuketler.com)<br>'
            . '<strong>Adres:</strong> Sultaniye Mah. Doğan Araslı Blv. No: 152 A, Esenyurt / İstanbul<br>'
            . '<strong>Telefon &amp; WhatsApp:</strong> +90 850 302 06 51<br>'
            . '<strong>E-Posta:</strong> tazebuketler@gmail.com</p>';

        return [
            'mesafeli-satis-sozlesmesi' => [
                'title' => 'Mesafeli Satış ve Hizmet Sözleşmesi',
                'content' => '<h2>Madde 1 - Taraflar</h2><p>İşbu sözleşme, TazeBuketler.com internet sitesi üzerinden sipariş oluşturan ALICI ile SATICI (Yunus Uzar - TazeBuketler.com) arasında 6502 sayılı Tüketicinin Korunması Hakkında Kanun ve Mesafeli Sözleşmeler Yönetmeliği uyarınca elektronik ortamda akdedilmiştir.</p>'
                    . '<h2>Madde 2 - Sözleşmenin Konusu</h2><p>ALICI\'nın elektronik ortamda siparişini verdiği taze çiçek, aranjman veya hediye ürünlerinin satışı, hazırlanması, alıcıya teslimi ve tarafların hak ve yükümlülüklerini kapsar.</p>'
                    . '<h2>Madde 3 - Ödeme ve Teslimat</h2><p>Ödeme PayTR güvenli ödeme altyapısı üzerinden 3D Secure korumalı kredi veya banka kartı seçenekleriyle gerçekleştirilir. Sipariş onayının ardından seçilen tarih ve saat aralığında teslimat süreci başlatılır.</p>'
                    . "\n" . $seller,
            ],
            'teslimat-ve-iade-sartlari' => [
                'title' => 'Teslimat, İptal ve İade Koşulları',
                'content' => '<h2>Teslimat Koşulları</h2><p>Siparişleriniz atölyemizde günlük taze çiçeklerle hazırlanır, yola çıkmadan önce fotoğraf onayınıza sunulur ve seçtiğiniz teslimat tarih ve saat diliminde kuryemiz tarafından alıcıya teslim edilir.</p>'
                    . '<h2>İptal ve Cayma Hakkı</h2><p>6502 sayılı Kanun ve Mesafeli Sözleşmeler Yönetmeliği\'nin 15/1-c maddesi uyarınca, çabuk bozulabilen veya son kullanma tarihi geçebilecek nitelikteki canlı çiçek ürünlerinde hazırlık ve kurye sevkiyatı başladıktan sonra cayma hakkı uygulanamaz. Ancak hazırlık aşamasına geçilmemiş siparişlerde +90 850 302 06 51 veya tazebuketler@gmail.com üzerinden iptal ve değişiklik talebinde bulunabilirsiniz.</p>'
                    . '<h2>Hasarlı Ürün &amp; İade Süreci</h2><p>Teslimat sırasında hasar görmüş veya ayıplı teslim edilen ürünlerde fotoğraflı bildirim yapmanız halinde ücretsiz telafi gönderimi veya ödediğiniz tutarın ödeme yöntemine göre en geç 7 iş günü içinde iadesi sağlanır.</p>'
                    . "\n" . $seller,
            ],
            'kvkk-aydinlatma-metni' => [
                'title' => 'KVKK Aydınlatma Metni & Veri Güvenliği',
                'content' => '<h2>1. Veri Sorumlusunun Kimliği</h2><p>6698 sayılı Kişisel Verilerin Korunması Kanunu ("KVKK") uyarınca veri sorumlusu olarak Yunus Uzar (TazeBuketler.com), kişisel verilerinizi aşağıda açıklanan kapsamda işlemektedir.</p>'
                    . '<h2>2. Kişisel Verilerin İşlenme Amaçları</h2><p>Ad-soyad, telefon, adres, alıcı bilgisi ve sipariş notu verileriniz; siparişinizin hazırlanması, teslimatın gerçekleştirilmesi, ödeme süreçlerinin yürütülmesi ve yasal yükümlülüklerin yerine getirilmesi amacıyla işlenmektedir.</p>'
                    . '<h2>3. İlgili Kişinin Hakları</h2><p>KVKK\'nın 11. maddesi uyarınca veri sahipleri; kişisel verilerinin işlenip işlenmediğini öğrenme, düzeltilmesini veya silinmesini talep etme hakkına sahiptir. Başvurularınızı tazebuketler@gmail.com adresine iletebilirsiniz.</p>'
                    . "\n" . $seller,
            ],
            'gizlilik-ve-cerez-politikasi' => [
                'title' => 'Gizlilik & Çerez (Cookie) Politikası',
                'content' => '<h2>Çerez Kullanımı ve Güvenlik</h2><p>Web sitemizde sepet ve teslimat semti seçiminizin hatırlanması, site güvenliğinin sağlanması ve kullanıcı deneyiminin iyileştirilmesi amacıyla zorunlu ve analitik çerezler kullanılmaktadır. Kredi kartı bilgileriniz kesinlikle sitemizde saklanmaz, 256-bit SSL korumalı PayTR güvenli ödeme sayfasında işlenir.</p>'
                    . '<h2>Çerez Tercihlerinizin Yönetimi</h2><p>Ziyaretçilerimiz Çerez Açık Rıza bildiriminden veya tarayıcı ayarlarından çerez tercihlerini diledikleri zaman yönetebilir ve silebilirler.</p>'
                    . "\n" . $seller,
            ],
            'hakkimizda' => [
                'title' => 'Hakkımızda & Kurumsal Vizyonumuz',
                'content' => '<h2>Biz Kimiz?</h2><p>TazeBuketler.com (Yunus Uzar), her sabah taze çiçeklerle hazırlanan buket ve aranjmanları teslimat öncesi gerçek fotoğraf onayı güvencesiyle sevdiklerinize ulaştıran modern çiçekçilik markasıdır.</p>'
                    . "\n" . $seller,
            ],
        ];
    }

    /**
     * Slug veya bilinen yasal sayfa takma adından sayfayı bulur; yasal sayfalarda 404 döndürmez.
     */
    public static function resolvePublicPage(string $slug): ?self
    {
        $normalized = Str::slug($slug);
        $canonical = static::slugAliases()[$normalized] ?? $normalized;

        $page = static::where('slug', $normalized)->where('is_active', true)->first()
            ?? static::where('slug', $canonical)->where('is_active', true)->first();

        if (! $page) {
            foreach (static::slugAliases() as $alias => $target) {
                if ($target === $canonical) {
                    $page = static::where('slug', $alias)->where('is_active', true)->first();
                    if ($page) {
                        break;
                    }
                }
            }
        }

        if (! $page && array_key_exists($canonical, static::officialDefaults())) {
            $def = static::officialDefaults()[$canonical];

            return new static([
                'title' => $def['title'],
                'slug' => $canonical,
                'content' => $def['content'],
                'is_active' => true,
            ]);
        }

        return $page;
    }
}
