<?php

namespace App\Http\Controllers;

use App\Models\Banner;
use App\Models\Category;
use App\Models\Faq;
use App\Models\Product;
use App\Models\Project;
use App\Models\Setting;
use App\Services\PopularShowcaseService;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index(Request $request)
    {
        $siteMode = env('SITE_MODE', 'core');

        $siteMatrix = config('site_matrix.sites', [
            [
                'name' => 'İstanbul Su Arıtma Marketi',
                'domain' => 'istanbulsuaritmamarketi.com',
                'type' => 'E-Ticaret & Yerel Servis',
                'server' => 'Cenuta cPanel 1',
                'status' => 'Canlıda (Aktif)',
                'badge' => 'bg-emerald-100 text-emerald-800',
            ],
            [
                'name' => 'Onur İnşaat Mimarlık',
                'domain' => 'onurinsaat.com.tr',
                'type' => 'Kurumsal & Danışmanlık',
                'server' => 'Cenuta cPanel 2',
                'status' => 'Geliştirme Aşamasında',
                'badge' => 'bg-blue-100 text-blue-800',
            ],
            [
                'name' => 'İTÜ Petek',
                'domain' => 'itupetek.com',
                'type' => 'Mobil App & API',
                'server' => 'Cenuta cPanel 2',
                'status' => 'Aktif Geliştirme',
                'badge' => 'bg-purple-100 text-purple-800',
            ],
            [
                'name' => 'Esenyurt Çiçekçisi',
                'domain' => 'esenyurtcicekcisi.com',
                'type' => 'E-Ticaret Vitrini',
                'server' => 'Cenuta cPanel 1',
                'status' => 'Hazırlık Aşamasında',
                'badge' => 'bg-amber-100 text-amber-800',
            ],
            [
                'name' => 'Reform İnşaat',
                'domain' => 'reforminsaat.com',
                'type' => 'Kurumsal Portföy',
                'server' => 'Cenuta cPanel 2',
                'status' => 'Hazırlık Aşamasında',
                'badge' => 'bg-blue-100 text-blue-800',
            ],
            [
                'name' => 'Yiğit Dijital Ajans',
                'domain' => 'yigitdijital.com',
                'type' => 'Danışmanlık & Web Servisleri',
                'server' => 'Cenuta cPanel 2',
                'status' => 'Planlama',
                'badge' => 'bg-slate-100 text-slate-800',
            ],
        ]);

        $categories = Category::where('is_active', true)->orderBy('sort_order')->get();

        $baseProductQuery = fn () => Product::where('is_active', true)
            ->with(['category', 'images'])
            ->withCount('approvedReviews as approved_reviews_count')
            ->withAvg('approvedReviews as approved_reviews_avg', 'rating');

        $settings = Setting::all()->pluck('value', 'key')->toArray();

        $popularShowcaseActive = ($settings[PopularShowcaseService::SETTING_ACTIVE] ?? '1') === '1';
        $popularShowcaseEyebrow = trim((string) ($settings[PopularShowcaseService::SETTING_EYEBROW] ?? 'Öne Çıkanlar')) ?: 'Öne Çıkanlar';
        $popularShowcaseTitle = trim((string) ($settings[PopularShowcaseService::SETTING_TITLE] ?? 'Popüler Çiçek Tasarımları')) ?: 'Popüler Çiçek Tasarımları';

        if ($request->filled('search')) {
            $searchTerm = $request->search;
            $featuredProducts = $baseProductQuery()
                ->where(function ($q) use ($searchTerm) {
                    $q->where('name', 'like', '%'.$searchTerm.'%')
                        ->orWhere('short_description', 'like', '%'.$searchTerm.'%');
                })
                ->latest()
                ->take(PopularShowcaseService::sanitizeCount($settings[PopularShowcaseService::SETTING_COUNT] ?? 10))
                ->get();
        } elseif ($popularShowcaseActive) {
            $featuredProducts = PopularShowcaseService::resolveProducts($baseProductQuery, $settings);
        } else {
            $featuredProducts = collect();
        }

        $banners = Banner::where('is_active', true)->orderBy('order')->get();
        $faqs = Faq::where('is_active', true)->orderBy('sort_order')->get();
        if ($faqs->isEmpty()) {
            $faqs = collect($this->defaultFloralFaqs())->map(fn ($item) => (object) $item);
        }

        $homeCat1Id = $settings['home_cat_1'] ?? null;
        $homeCat2Id = $settings['home_cat_2'] ?? null;

        $homeCat1 = $homeCat1Id ? Category::find($homeCat1Id) : $categories->first();
        $homeCat2 = $homeCat2Id ? Category::find($homeCat2Id) : $categories->skip(1)->first();

        $categoryShowcases = $categories->take(6)->map(function (Category $cat) use ($baseProductQuery) {
            $cat->setRelation(
                'products',
                $cat->scopeMatchingProductsQuery($baseProductQuery())->latest()->take(8)->get()
            );

            return $cat;
        })->filter(fn (Category $cat) => $cat->products->isNotEmpty())->values();

        $featuredProjects = Project::where('is_active', true)->orderBy('sort_order')->take(6)->get();

        $upsellGifts = \App\Models\Gift::where('is_active', true)->orderBy('sort_order')->take(4)->get();
        $districts = \App\Models\Region::where('is_active', true)->orderBy('name')->get();
        $sameDayFlowers = $baseProductQuery()
            ->where(function ($q) {
                $q->where('custom_badge', 'like', '%AYNI GÜN%')
                    ->orWhere('custom_badge', 'like', '%Aynı Gün%')
                    ->orWhere('same_day_delivery', true);
            })
            ->take(10)
            ->get();
        if ($sameDayFlowers->isEmpty()) {
            $sameDayFlowers = $featuredProducts->take(8);
        }

        $googleReviews = \App\Models\Review::where('is_approved', true)
            ->orderByRaw("CASE WHEN source = 'google' THEN 0 ELSE 1 END")
            ->latest()
            ->take(6)
            ->get();
        $googleRating = $settings['google_reviews_rating'] ?? '4.9';
        $googleReviewsTotal = $settings['google_reviews_total_count'] ?? '486';
        $googleMapsUrl = $settings['google_maps_url'] ?? 'https://maps.google.com';

        return view('welcome', compact('categories', 'homeCat1', 'homeCat2', 'categoryShowcases', 'featuredProducts', 'popularShowcaseActive', 'popularShowcaseEyebrow', 'popularShowcaseTitle', 'banners', 'faqs', 'featuredProjects', 'siteMatrix', 'siteMode', 'upsellGifts', 'districts', 'sameDayFlowers', 'googleReviews', 'googleRating', 'googleReviewsTotal', 'googleMapsUrl'));
    }

    private function defaultFloralFaqs(): array
    {
        return [
            ['question' => 'Aynı gün teslimat için saat kaça kadar sipariş vermeliyim?', 'answer' => 'İstanbul içi özel kurye teslimatlarında aynı gün öğleden sonra ve akşam dilimleri için saat 17:30’a kadar verilen siparişler gün içinde özenle teslim edilir.'],
            ['question' => 'Teslimat için ekstra kurye ücreti alınıyor mu?', 'answer' => 'Standart seçili saat aralıklarında teslimat tamamen ücretsizdir. Sadece VIP Hızlı Kurye (60-90 dk) tercih edilirse ek kurye ücreti uygulanır.'],
            ['question' => 'Çiçek yola çıkmadan önce fotoğraf onayı alabilir miyim?', 'answer' => 'Evet. Atölyemizde buketiniz hazırlandıktan sonra fotoğrafı size iletilir ve onayınızla kuryeye teslim edilir; dilediğiniz an /siparis-takip üzerinden de görüntüleyebilirsiniz.'],
            ['question' => 'Pazar günleri ve resmi tatillerde teslimat yapılıyor mu?', 'answer' => 'Evet, Anneler Günü, Sevgililer Günü ve hafta sonları dahil haftanın 7 günü 09:00 - 22:00 saatleri arasında kesintisiz teslimat gerçekleştiriyoruz.'],
            ['question' => 'Kart notum gizli kalabilir mi (isimsiz gönderim)?', 'answer' => 'Sipariş bilgileri ekranında yer alan Kart Notu penceresinde "İsimsiz Gönder" seçeneğini işaretlediğinizde gönderici bilginiz kesinlikle alıcıya aktarılmaz.'],
            ['question' => 'Hangi ödeme yöntemlerini kullanabilirim?', 'answer' => '256-Bit SSL korumalı PayTR güvenli ödeme altyapısı ile tüm kredi ve banka kartlarını kullanabilir, dilerseniz Havale / EFT seçeneği ile siparişinizi tamamlayabilirsiniz.'],
            ['question' => 'Siparişimi nasıl takip edebilirim?', 'answer' => 'Sipariş sonrası oluşturulan sipariş numaranız veya telefon/e-posta bilginizle "Sipariş Takip" sayfasından 5 adımlı canlı durumu ve atölye fotoğrafını izleyebilirsiniz.'],
            ['question' => 'Kurumsal fatura talep edebilir miyim?', 'answer' => 'Sipariş Bilgileri adımındaki Fatura Bilgileri alanında "Firma adına kurumsal fatura istiyorum" kutucuğunu işaretleyerek şirket unvanı ve vergi bilgilerinizi girebilirsiniz.'],
            ['question' => 'Çiçeklerin tazeliği nasıl korunuyor?', 'answer' => 'Her sabah mezattan taze tedarik edilen çiçekler soğuk zincir dolaplarımızda muhafaza edilir ve sipariş saatinize yakın nem süngeri/besinli ambalajla hazırlanır.'],
            ['question' => 'Teslimat saati veya adresinde değişiklik yapabilir miyim?', 'answer' => 'Buket kuryeye teslim edilmeden önce canlı destek / WhatsApp hattımız üzerinden sipariş numaranızla iletişime geçerek saat veya adres güncellemesi yapabilirsiniz.'],
        ];
    }
}
