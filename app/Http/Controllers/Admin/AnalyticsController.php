<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdSpendLog;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\SiteAnalyticsEvent;
use App\Services\TrackingService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class AnalyticsController extends Controller
{
    private const CANCELLED_STATUSES = ['İptal Edildi', 'İptal edildi', 'cancelled', 'Ödeme Başarısız'];

    /**
     * Storefront Analytics & Business Explanation Dashboard.
     */
    public function analytics(Request $request)
    {
        $days = in_array((int) $request->input('days', 7), [1, 7, 14, 30], true)
            ? (int) $request->input('days', 7)
            : 7;

        $end = Carbon::now()->endOfDay();
        $start = Carbon::now()->subDays($days - 1)->startOfDay();
        $prevEnd = $start->copy()->subSecond();
        $prevStart = $start->copy()->subDays($days)->startOfDay();

        $chartStart = Carbon::now()->subDays(27)->startOfDay();
        $eventsWindowStart = $prevStart->lt($chartStart) ? $prevStart : $chartStart;

        $events = SiteAnalyticsEvent::where('is_bot', false)
            ->whereBetween('created_at', [$eventsWindowStart, $end])
            ->get([
                'visitor_id', 'session_key', 'event_type', 'channel',
                'path', 'referrer_host', 'product_id', 'order_number',
                'value', 'device_type', 'created_at',
            ]);

        $orders = Order::whereBetween('created_at', [$eventsWindowStart, $end])
            ->whereNotIn('status', self::CANCELLED_STATUSES)
            ->get(['id', 'total_amount', 'landing_channel', 'utm_source', 'utm_medium', 'gclid', 'created_at']);

        $currentEvents = $events->filter(fn ($e) => $e->created_at->betweenIncluded($start, $end));
        $prevEvents = $events->filter(fn ($e) => $e->created_at->betweenIncluded($prevStart, $prevEnd));

        $currentOrders = $orders->filter(fn ($o) => $o->created_at->betweenIncluded($start, $end));
        $prevOrders = $orders->filter(fn ($o) => $o->created_at->betweenIncluded($prevStart, $prevEnd));

        $curMetrics = $this->summarizePeriod($currentEvents, $currentOrders);
        $prevMetrics = $this->summarizePeriod($prevEvents, $prevOrders);

        $comparisons = [
            'organic_sessions' => $this->calcDelta($curMetrics['organic_sessions'], $prevMetrics['organic_sessions']),
            'total_sessions' => $this->calcDelta($curMetrics['total_sessions'], $prevMetrics['total_sessions']),
            'ad_sessions' => $this->calcDelta($curMetrics['ad_sessions'], $prevMetrics['ad_sessions']),
            'unique_visitors' => $this->calcDelta($curMetrics['unique_visitors'], $prevMetrics['unique_visitors']),
            'add_to_cart' => $this->calcDelta($curMetrics['add_to_cart'], $prevMetrics['add_to_cart']),
            'contact_intents' => $this->calcDelta($curMetrics['contact_intents'], $prevMetrics['contact_intents']),
            'orders_count' => $this->calcDelta($curMetrics['orders_count'], $prevMetrics['orders_count']),
            'revenue' => $this->calcDelta($curMetrics['revenue'], $prevMetrics['revenue']),
            'bounce_rate' => $this->calcDelta($curMetrics['bounce_rate'], $prevMetrics['bounce_rate'], true),
        ];

        $dailyChart = $this->buildDailySeries($events, $orders, max(7, $days));
        $weeklyChart = $this->buildWeeklySeries($events, $orders, 4);
        $channelRows = $this->buildChannelBreakdown($currentEvents, $currentOrders);

        $topOrganicPages = $currentEvents
            ->where('channel', 'organic')
            ->where('event_type', 'pageview')
            ->groupBy('path')
            ->map(function (Collection $rows, string $path): array {
                return [
                    'path' => $path,
                    'sessions' => $rows->pluck('session_key')->unique()->count(),
                    'views' => $rows->count(),
                ];
            })
            ->sortByDesc('sessions')
            ->take(10)
            ->values();

        $topPages = $currentEvents
            ->where('event_type', 'pageview')
            ->groupBy('path')
            ->map(function (Collection $rows, string $path): array {
                return [
                    'path' => $path,
                    'sessions' => $rows->pluck('session_key')->unique()->count(),
                    'views' => $rows->count(),
                    'organic' => $rows->where('channel', 'organic')->pluck('session_key')->unique()->count(),
                    'ads' => $rows->whereIn('channel', ['google_ads', 'meta_ads'])->pluck('session_key')->unique()->count(),
                ];
            })
            ->sortByDesc('views')
            ->take(10)
            ->values();

        $productInterest = $this->buildProductInterestRows($currentEvents);
        $deviceBreakdown = $this->buildDeviceBreakdown($currentEvents);

        $firstEventDate = SiteAnalyticsEvent::where('is_bot', false)->min('created_at');
        $trackingSettings = Setting::whereIn('key', [
            'google_ads_id', 'google_analytics_id', 'gtm_id', 'google_ads_purchase_label',
        ])->pluck('value', 'key')->toArray();

        return view('admin.marketing.analytics', compact(
            'days',
            'start',
            'end',
            'curMetrics',
            'prevMetrics',
            'comparisons',
            'dailyChart',
            'weeklyChart',
            'channelRows',
            'topOrganicPages',
            'topPages',
            'productInterest',
            'deviceBreakdown',
            'firstEventDate',
            'trackingSettings'
        ));
    }

    /**
     * Google Ads & Paid Traffic Attribution + Anti-Waste Control Panel.
     */
    public function ads(Request $request)
    {
        $days = in_array((int) $request->input('days', 30), [7, 14, 30, 90], true)
            ? (int) $request->input('days', 30)
            : 30;

        $end = Carbon::now()->endOfDay();
        $start = Carbon::now()->subDays($days - 1)->startOfDay();

        $adEvents = SiteAnalyticsEvent::where('is_bot', false)
            ->whereBetween('created_at', [$start, $end])
            ->where(function ($q): void {
                $q->whereIn('channel', ['google_ads', 'meta_ads'])
                    ->orWhereNotNull('gclid')
                    ->orWhereIn('utm_medium', ['cpc', 'ppc', 'paid', 'paid_search', 'paid_social', 'pmax', 'shopping', 'ads']);
            })
            ->orderByDesc('created_at')
            ->get();

        // Include downstream commerce/contact events triggered later in the same session_key
        $adSessionKeys = $adEvents->pluck('session_key')->unique()->values();
        $sessionEvents = $adSessionKeys->isNotEmpty()
            ? SiteAnalyticsEvent::where('is_bot', false)
                ->whereIn('session_key', $adSessionKeys)
                ->whereBetween('created_at', [$start, $end])
                ->get()
                ->groupBy('session_key')
            : collect();

        // Flag repeated clicks from same hashed IP within 60 minutes across distinct session keys
        $ipSessions = [];
        foreach ($adSessionKeys as $sKey) {
            $firstEvt = $sessionEvents->get($sKey)?->sortBy('created_at')->first();
            if ($firstEvt && $firstEvt->ip_hash) {
                $ipSessions[$firstEvt->ip_hash][] = [
                    'session_key' => $sKey,
                    'ts' => $firstEvt->created_at->timestamp,
                ];
            }
        }

        $repeatSessionKeys = [];
        foreach ($ipSessions as $items) {
            if (count($items) < 2) {
                continue;
            }
            usort($items, fn ($a, $b) => $a['ts'] <=> $b['ts']);
            for ($i = 1; $i < count($items); $i++) {
                if (($items[$i]['ts'] - $items[$i - 1]['ts']) <= 3600) {
                    $repeatSessionKeys[$items[$i]['session_key']] = true;
                    $repeatSessionKeys[$items[$i - 1]['session_key']] = true;
                }
            }
        }

        $paidOrders = Order::whereBetween('created_at', [$start, $end])
            ->whereNotIn('status', self::CANCELLED_STATUSES)
            ->where(function ($q): void {
                $q->whereIn('landing_channel', ['google_ads', 'meta_ads'])
                    ->orWhereNotNull('gclid')
                    ->orWhereIn('utm_medium', ['cpc', 'ppc', 'paid', 'paid_search', 'paid_social', 'pmax', 'shopping', 'ads']);
            })
            ->latest()
            ->get();

        $paidOrdersByNo = $paidOrders->keyBy('order_number');

        $clickSessions = $adSessionKeys->map(function (string $sKey) use ($sessionEvents, $repeatSessionKeys, $paidOrdersByNo): array {
            $rows = $sessionEvents->get($sKey, collect())->sortBy('created_at');
            $firstAd = $rows->first(fn ($r) => in_array($r->channel, ['google_ads', 'meta_ads'], true) || ! empty($r->gclid)) ?? $rows->first();
            $purchaseEvt = $rows->firstWhere('event_type', 'purchase');
            $orderRec = ($purchaseEvt && $purchaseEvt->order_number) ? $paidOrdersByNo->get($purchaseEvt->order_number) : null;

            $hasProduct = $rows->contains('event_type', 'view_item');
            $hasCart = $rows->contains('event_type', 'add_to_cart');
            $hasCheckout = $rows->contains('event_type', 'begin_checkout');
            $hasContact = $rows->contains(fn ($r) => in_array($r->event_type, ['whatsapp_click', 'phone_click'], true));
            $hasPurchase = $purchaseEvt !== null;
            $isBounce = $rows->count() <= 1 && ! $hasProduct && ! $hasCart && ! $hasContact && ! $hasPurchase;

            return [
                'session_key' => $sKey,
                'created_at' => $firstAd->created_at,
                'channel' => $firstAd->channel,
                'utm_source' => $firstAd->utm_source ?: ($firstAd->gclid ? 'google' : '—'),
                'utm_medium' => $firstAd->utm_medium ?: ($firstAd->gclid ? 'cpc' : '—'),
                'utm_campaign' => $firstAd->utm_campaign ?: '(Belirtilmemiş)',
                'utm_term' => $firstAd->utm_term,
                'gclid' => $firstAd->gclid,
                'path' => $firstAd->path,
                'device_type' => $firstAd->device_type,
                'events_count' => $rows->count(),
                'has_product' => $hasProduct,
                'has_cart' => $hasCart,
                'has_checkout' => $hasCheckout,
                'has_contact' => $hasContact,
                'has_purchase' => $hasPurchase,
                'purchase_value' => $orderRec ? (float) $orderRec->total_amount : (float) ($purchaseEvt->value ?? 0),
                'order_number' => $purchaseEvt?->order_number,
                'is_bounce' => $isBounce,
                'is_repeat' => isset($repeatSessionKeys[$sKey]),
            ];
        })->sortByDesc('created_at')->values();

        $campaigns = $clickSessions->groupBy('utm_campaign')->map(function (Collection $group, string $name): array {
            return [
                'campaign' => $name,
                'clicks' => $group->count(),
                'engaged' => $group->where('is_bounce', false)->count(),
                'bounces' => $group->where('is_bounce', true)->count(),
                'repeats' => $group->where('is_repeat', true)->count(),
                'carts' => $group->where('has_cart', true)->count(),
                'contacts' => $group->where('has_contact', true)->count(),
                'purchases' => $group->where('has_purchase', true)->count(),
                'revenue' => round((float) $group->sum('purchase_value'), 2),
            ];
        })->sortByDesc('clicks')->values();

        $spendLogs = AdSpendLog::whereBetween('spend_date', [$start->toDateString(), $end->toDateString()])
            ->orderByDesc('spend_date')
            ->orderByDesc('id')
            ->get();

        $totalSpend = round((float) $spendLogs->sum('amount'), 2);
        $reportedClicks = (int) $spendLogs->sum('clicks_reported');
        $adRevenue = round((float) $paidOrders->sum('total_amount'), 2);
        $adProductCost = round((float) $paidOrders->sum('total_cost'), 2);
        $adGrossProfit = round($adRevenue - $adProductCost - $totalSpend, 2);
        $paidOrdersCount = $paidOrders->count();

        $adSummary = [
            'clicks' => $clickSessions->count(),
            'engaged_clicks' => $clickSessions->where('is_bounce', false)->count(),
            'bounce_clicks' => $clickSessions->where('is_bounce', true)->count(),
            'repeat_clicks' => $clickSessions->where('is_repeat', true)->count(),
            'cart_intents' => $clickSessions->where('has_cart', true)->count(),
            'contact_intents' => $clickSessions->where('has_contact', true)->count(),
            'orders_count' => $paidOrdersCount,
            'revenue' => $adRevenue,
            'product_cost' => $adProductCost,
            'total_spend' => $totalSpend,
            'reported_clicks' => $reportedClicks,
            'gross_profit' => $adGrossProfit,
            'roas' => $totalSpend > 0 ? round($adRevenue / $totalSpend, 2) : null,
            'cpa' => ($totalSpend > 0 && $paidOrdersCount > 0) ? round($totalSpend / $paidOrdersCount, 2) : null,
        ];

        $trackingSettings = Setting::whereIn('key', [
            'google_ads_id', 'google_ads_purchase_label', 'google_ads_whatsapp_label', 'google_ads_phone_label',
        ])->pluck('value', 'key')->toArray();

        $recentClicks = $clickSessions->take(30);
        $demandGenImages = $this->loadDemandGenImages();
        $creativeVideos = $this->loadCreativeVideos();
        $searchAdsKit = $this->buildSearchAdsStarterKit();
        $geminiApiConnected = trim((string) (Setting::get('gemini_api_key') ?: config('services.gemini.key', ''))) !== '';

        return view('admin.marketing.ads', compact(
            'days',
            'start',
            'end',
            'adSummary',
            'campaigns',
            'recentClicks',
            'paidOrders',
            'spendLogs',
            'trackingSettings',
            'demandGenImages',
            'creativeVideos',
            'searchAdsKit',
            'geminiApiConnected'
        ));
    }

    /**
     * Build copy-ready, character-limit-verified Google Search Ads campaign structure for TazeBuketler.com.
     */
    private function buildSearchAdsStarterKit(): array
    {
        $utmSuffix = fn (string $content): string => '?utm_source=google&utm_medium=cpc&utm_campaign=arama-4ilce&utm_content=' . $content . '&utm_term={keyword}';

        return [
            'negative_keywords' => [
                'ibb', 'belediye', 'mezat', 'hali', 'sokak', 'tazecicek', '[taze çiçek]',
                '[taze çiçek iletişim]', '[taze çiçek müşteri hizmetleri]', '"taze çiçek takip"', '"taze çiçek şubeleri"',
                'çiçeksepeti', 'ciceksepeti', '"çiçek sepeti"', 'osevio', 'muhiku',
                'müşteri hizmetleri', 'sipariş takip', 'sipariş sorgulama', 'şikayet', 'ekşi', 'yorumlar',
                'anlamı', 'nedir', 'bakımı', 'nasıl bakılır', 'nasıl sulanır', 'tohumu', 'fidanı',
                'ücretsiz', 'bedava', 'resmi', 'resimleri', 'fotoları', 'görselleri', 'duvar kağıdı', 'wallpaper', 'indir',
                'iş ilanı', 'eleman', 'staj', 'maaşı', 'nasıl yapılır', 'toptan', 'yapay', 'plastik',
                'solmayan', 'kuru çiçek toptan', 'yurtdışı', 'yurt dışı', 'şehirlerarası', 'şehirler arası',
                'ankara', 'izmir', 'bursa', 'antalya', 'adana', 'kocaeli', 'maraş', 'viyana',
                'kadıköy', 'ataşehir', 'ümraniye', 'maltepe', 'pendik', 'kartal', 'tuzla', 'üsküdar',
                'beykoz', 'şile', 'adalar', 'sancaktepe', 'çekmeköy', 'sultanbeyli', 'bostancı', 'çengelköy',
                'şişli', 'beşiktaş', 'sarıyer', 'beyoğlu', 'kağıthane', 'mecidiyeköy', 'levent', 'maslak',
                'nişantaşı', 'taksim', 'karaköy', 'bakırköy', 'fatih', 'bayrampaşa', 'esenler', 'güngören', 'bağcılar',
            ],
            'sitelinks' => [
                [
                    'title' => 'Yılbaşı Kokina Çiçekleri',
                    'desc1' => '719 TL başlayan fiyatlarla',
                    'desc2' => 'Aynı gün ücretsiz teslimat',
                    'url' => route('category.show', 'yeni-yil') . $utmSuffix('sl-kokina'),
                ],
                [
                    'title' => 'Kırmızı Gül Buketleri',
                    'desc1' => '7 ve 11 gül buketleri 909 TL',
                    'desc2' => 'Yola çıkmadan canlı fotoğraf',
                    'url' => route('category.show', 'gul-buketleri') . $utmSuffix('sl-gul'),
                ],
                [
                    'title' => 'Kendi Buketini Tasarla',
                    'desc1' => 'Çiçeğini ve kurdeleni seç',
                    'desc2' => 'Sana özel sıfırdan hazırlansın',
                    'url' => route('custom-bouquet.index') . $utmSuffix('sl-tasarla'),
                ],
                [
                    'title' => 'Aynı Gün Ücretsiz Kurye',
                    'desc1' => 'Esenyurt Beylikdüzü Avcılar',
                    'desc2' => 'Başakşehir aynı gün teslim',
                    'url' => route('products.index', ['same_day' => 1]) . '&' . ltrim($utmSuffix('sl-aynigun'), '?'),
                ],
            ],
            'callouts' => [
                'Aynı Gün Ücretsiz Kurye',
                'Yola Çıkmadan Foto Onay',
                'Kayıtsız Hızlı Alışveriş',
                'Zarflı Kart Notu Hediye',
                'PayTR Güvenli Ödeme',
            ],
            'ad_groups' => [
                [
                    'key' => 'bolge-genel',
                    'name' => 'Grup 1: Esenyurt, Beylikdüzü, Avcılar & Başakşehir',
                    'intent' => 'Odak 4 ilçe — doğrudan yakın bölge çiçekçi & çiçek siparişi aramaları',
                    'final_url' => url('/') . $utmSuffix('bolge-genel'),
                    'keywords' => [
                        '[esenyurt çiçekçi]',
                        '[esenyurt çiçek siparişi]',
                        '[beylikdüzü çiçekçi]',
                        '[beylikdüzü çiçek siparişi]',
                        '[avcılar çiçekçi]',
                        '[avcılar çiçek siparişi]',
                        '[başakşehir çiçekçi]',
                        '[başakşehir çiçek siparişi]',
                        '"bahçeşehir çiçek siparişi"',
                        '"beykent çiçekçi"',
                        '[aynı gün çiçek gönder]',
                    ],
                    'headlines' => [
                        'Esenyurt Beylikdüzü Çiçekçi',
                        'Avcılar Başakşehir Çiçek',
                        'Ücretsiz Aynı Gün Teslimat',
                        '60-90 Dk Ekspres Kurye',
                        'Yola Çıkmadan Fotoğraflı Onay',
                        '579 TL Başlayan Taze Buket',
                        'TazeBuketler.com Resmi Site',
                        'Taze Çiçekler En Uygun Fiyat',
                        'En Uygun Buketler — Aynı Gün',
                        'Kendi Buketini Kendin Tasarla',
                        'Güvenli PayTR İle Ödeme',
                        'Kayıt Olmadan Hızlı Sipariş',
                    ],
                    'descriptions' => [
                        'Esenyurt, Beylikdüzü, Avcılar ve Başakşehir için aynı gün ücretsiz hızlı çiçek teslimatı!',
                        'Taze buket, en uygun çiçekler ve buketler! Aynı gün ücretsiz teslimat & fotoğraflı onay.',
                        'Atölyeden direkt taze gül, kokina, orkide ve papatya. Yola çıkmadan fotoğraf onayı alın.',
                        'Üye olmadan dakikalar içinde sipariş verin. Zarflı kart notu ve güvenli PayTR ödeme.',
                    ],
                ],
                [
                    'key' => 'marka-taze-buket',
                    'name' => 'Grup 5: Marka & En Uygun Fiyat ("Taze Buket" / "TazeBuketler")',
                    'intent' => 'Marka aramaları + "taze buket", "taze çiçekler" ve "en uygun buketler" aramaları (Google Ads marka kampanyası)',
                    'final_url' => url('/') . $utmSuffix('marka-taze-buket'),
                    'keywords' => [
                        '[taze buket]',
                        '"taze buket"',
                        '[tazebuketler]',
                        '"taze buketler"',
                        '"tazebuketler.com"',
                        '"en uygun buketler"',
                        '"en uygun çiçekler"',
                        '"taze çiçekler"',
                    ],
                    'headlines' => [
                        'Taze Buket — TazeBuketler.com',
                        'Taze Çiçekler En Uygun Fiyat',
                        'En Uygun Buketler Burada',
                        'Taze Buket Aynı Gün Teslim',
                        'En Uygun Taze Çiçek Siparişi',
                        'TazeBuketler.com Resmi Site',
                        'Yola Çıkmadan Fotoğraflı Onay',
                        'Ücretsiz Aynı Gün Kurye',
                        '579 TL Başlayan Taze Buket',
                        'Kendi Buketini Kendin Tasarla',
                    ],
                    'descriptions' => [
                        'Taze buket, en uygun çiçekler ve buketler aynı gün ücretsiz kurye ile kapıda!',
                        'TazeBuketler.com ile taze çiçekler ve en uygun buketler! Yola çıkmadan fotoğraf onayı.',
                        'Üye olmadan dakikalar içinde taze buket siparişi verin. Kart notu ve foto onay hediye!',
                    ],
                ],
                [
                    'key' => 'kokina-yilbasi',
                    'name' => 'Grup 2: Aralık Özel — Kokina & Yılbaşı Çiçeği',
                    'intent' => 'Odak 4 ilçede Aralık yüksek talep — şans kokinası & ponsetya',
                    'final_url' => route('category.show', 'yeni-yil') . $utmSuffix('kokina'),
                    'keywords' => [
                        '[kokina çiçeği siparişi]',
                        '[kokina siparişi]',
                        '"kokina buketi esenyurt"',
                        '"kokina beylikdüzü"',
                        '"yılbaşı çiçeği gönder"',
                        '"atatürk çiçeği siparişi"',
                    ],
                    'headlines' => [
                        'Yılbaşı Kokina Çiçeği 719 TL',
                        'Aynı Gün Ücretsiz Teslimat',
                        'Şans Getiren Taze Kokinalar',
                        'Esenyurt Beylikdüzü Kokina',
                        'Avcılar Başakşehir Kokina',
                        'Yola Çıkmadan Fotoğraflı Onay',
                        'Yılbaşı Çiçeği Ponsetya',
                        'Hemen Seç Bugün Teslim Edilsin',
                    ],
                    'descriptions' => [
                        'Şans ve bereket getiren taptaze yılbaşı kokina buketleri 719 TL. Aynı gün ücretsiz kurye!',
                        'Atatürk çiçeği ponsetya ve yılbaşı kokina aranjmanları. Kuryeye çıkmadan canlı foto gör.',
                        'Esenyurt, Beylikdüzü, Avcılar, Başakşehir aynı gün kokina teslimatı. Kart notu hediye!',
                    ],
                ],
                [
                    'key' => 'kirmizi-gul',
                    'name' => 'Grup 3: Kırmızı Gül & Özür / Romantik',
                    'intent' => 'Odak 4 ilçede yüksek kâr marjlı 7-11-15 adet gül aranjmanları',
                    'final_url' => route('category.show', 'gul-buketleri') . $utmSuffix('gul'),
                    'keywords' => [
                        '[kırmızı gül buketi siparişi]',
                        '[11 kırmızı gül siparişi]',
                        '[özür çiçeği gönder]',
                        '"sevgiliye gül gönder"',
                        '"gül buketi fiyatları"',
                        '"kırmızı gül buketi"',
                    ],
                    'headlines' => [
                        '7 Kırmızı Gül Buketi 909 TL',
                        '11 Kırmızı Gül Sadece 909 TL',
                        'Taptaze Ekvador & Yerli Güller',
                        'Yola Çıkmadan Canlı Fotoğraf',
                        'Aynı Gün Ücretsiz Teslimat',
                        'Sevgiliye Özel Gül Buketleri',
                        'Zarflı Kart Notu Hediye',
                        'Kalp Vazoda Gül Aranjmanları',
                    ],
                    'descriptions' => [
                        '7 ve 11 kırmızı gül buketleri 909 TL. Ücretsiz aynı gün teslimat ve canlı fotoğraf onayı!',
                        'Özür, aşk ve yıldönümü için özel tasarım gül buketleri. Taptaze çiçek ve güvenli PayTR.',
                        'Sürpriz yaşamayın: Ustamız buketi hazırlayınca fotoğrafını çekip onayınıza sunsun!',
                    ],
                ],
                [
                    'key' => 'dogum-gunu-orkide',
                    'name' => 'Grup 4: Doğum Günü, Papatya & Orkide (₺579+)',
                    'intent' => 'Odak 4 ilçede ekonomik papatya (₺579+) ve yüksek sepet orkide aramaları',
                    'final_url' => route('products.index', ['same_day' => 1]) . '&' . ltrim($utmSuffix('dogum-gunu'), '?'),
                    'keywords' => [
                        '[doğum günü çiçeği gönder]',
                        '[papatya buketi siparişi]',
                        '[orkide siparişi]',
                        '"beyaz orkide siparişi"',
                        '"aynı gün çiçek siparişi"',
                        '"vazoda çiçek gönder"',
                    ],
                    'headlines' => [
                        'Papatya & Doğum Günü 579 TL',
                        'Çift Dallı Asil Orkideler',
                        'Aynı Gün Ücretsiz Teslimat',
                        'Yola Çıkmadan Fotoğraflı Onay',
                        'Kendi Buketini Kendin Tasarla',
                        'Vazoda & Kutuda Aranjmanlar',
                        '60-90 Dk Ekspres Kurye Seçimi',
                        'PayTR İle Güvenli Ödeme',
                    ],
                    'descriptions' => [
                        'Doğum günü ve tebrik için taptaze papatya, gerbera ve çift dallı orkideler 579 TL+',
                        'Sevdiklerinize bugün teslim ücretsiz kurye ile çiçek gönderin. Kart notunuz bizden hediye!',
                        'Kendi buketini kendin tasarla veya hazır tasarımlardan seç, aynı gün teslim edelim.',
                    ],
                ],
            ],
        ];
    }

    /**
     * Load generated Google Demand Gen image assets from public/ads-creatives/demand-gen/images.
     */
    private function loadDemandGenImages(): array
    {
        $imageMeta = [
            'yatay-191-ayni-gun-guller.jpg' => [
                'title' => 'Aynı Gün Güller — Tasarımlı Banner',
                'ratio' => '1.91:1 Yatay (1200x628)',
                'badge' => 'Tasarımlı CTA',
            ],
            'kare-11-fotografli-onay-koleksiyon.jpg' => [
                'title' => '4\'lü Buket & Fotoğraflı Onay',
                'ratio' => '1:1 Kare (1200x1200)',
                'badge' => 'Tasarımlı CTA',
            ],
            'dikey-45-seni-mutlu-et.jpg' => [
                'title' => 'Kalp Vazoda 11 Pembe Gül',
                'ratio' => '4:5 Dikey (960x1200)',
                'badge' => 'Tasarımlı CTA',
            ],
            'dikey-916-hikaye-shorts-kart.jpg' => [
                'title' => 'Kraliyet Beyaz Orkide — Hikaye',
                'ratio' => '9:16 Dikey (1080x1920)',
                'badge' => 'Tasarımlı CTA',
            ],
            'temiz-191-yatay-kirmizi-gul.jpg' => [
                'title' => 'Kırmızı Gül Stüdyo — Yazısız',
                'ratio' => '1.91:1 Yatay (1200x628)',
                'badge' => 'Temiz Discover',
            ],
            'temiz-11-kare-kalp-vazo.jpg' => [
                'title' => 'Kalp Vazoda Gül Stüdyo — Yazısız',
                'ratio' => '1:1 Kare (1200x1200)',
                'badge' => 'Temiz Discover',
            ],
            'temiz-11-kare-kokina-yilbasi.jpg' => [
                'title' => 'Kokina & Ayıcık Stüdyo — Yazısız',
                'ratio' => '1:1 Kare (1200x1200)',
                'badge' => 'Temiz Discover',
            ],
            'temiz-45-dikey-beyaz-orkide.jpg' => [
                'title' => 'Beyaz Orkide Stüdyo — Yazısız',
                'ratio' => '4:5 Dikey (960x1200)',
                'badge' => 'Temiz Discover',
            ],
            'ads-mascot-11-foto-onay.jpg' => [
                'title' => 'Lale Maskot — Çiçeğini Görmeden Yola Çıkmaz',
                'ratio' => '1:1 Kare (1200x1200)',
                'badge' => 'Marka Maskotu',
            ],
            'ads-pixel-191-istanbul-kurye.jpg' => [
                'title' => '16-Bit Pixel Art — En Uygun Buketler Oyunda',
                'ratio' => '1.91:1 Yatay (1200x628)',
                'badge' => 'Pixel Art Ads',
            ],
            'ads-aralik-kokina-11-kare.jpg' => [
                'title' => '24\'lü Yılbaşı Kokina & Ayıcıklı Buket (Logolu)',
                'ratio' => '1:1 Kare (1200x1200)',
                'badge' => 'Sezon Kampanyası',
            ],
            'ads-orkide-45-en-uygun.jpg' => [
                'title' => 'Çift Dallı Kraliyet Orkide & En Uygun Buketler',
                'ratio' => '4:5 Dikey (960x1200)',
                'badge' => 'Meta / Discover',
            ],
            'ads-scooter-916-hikaye.jpg' => [
                'title' => 'Maskot Scooter — 60-90 Dk Ekspres Hikaye',
                'ratio' => '9:16 Dikey (1080x1920)',
                'badge' => 'Reels / Shorts',
            ],
            'ads-papatya-191-en-uygun.jpg' => [
                'title' => 'Taze Çiçekler & En Uygun Buketler (Papatya)',
                'ratio' => '1.91:1 Yatay (1200x628)',
                'badge' => 'Display & Discover',
            ],
        ];

        $dirPath = public_path('ads-creatives/demand-gen/images');
        if (!is_dir($dirPath)) {
            return [];
        }

        $files = scandir($dirPath) ?: [];
        sort($files);
        $items = [];

        foreach ($files as $file) {
            if ($file === '.' || $file === '..') {
                continue;
            }
            $full = $dirPath . DIRECTORY_SEPARATOR . $file;
            $ext = strtolower((string) pathinfo($file, PATHINFO_EXTENSION));
            if (!is_file($full) || !in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                continue;
            }

            $bytes = (int) (filesize($full) ?: 0);
            $meta = $imageMeta[$file] ?? [];
            $items[] = [
                'filename' => $file,
                'url' => asset('ads-creatives/demand-gen/images/' . $file),
                'size_kb' => (int) max(1, round($bytes / 1024)),
                'title' => $meta['title'] ?? $file,
                'subtitle' => $meta['ratio'] ?? strtoupper($ext) . ' Görsel',
                'placement' => $meta['badge'] ?? 'Demand Gen',
                'is_clean' => str_starts_with($file, 'temiz-'),
            ];
        }

        return $items;
    }

    /**
     * Load generated Turkish-voiced promotional MP4 ad videos with full scripts & captions.
     */
    private function loadCreativeVideos(): array
    {
        $videoMeta = [
            'video-1-unuttun-mu-shorts-916.mp4' => [
                'title' => '1. "Özel Günü Unuttun mu?" — Lale Maskotu Komedi',
                'format' => '9:16 Dikey (1080x1920) • Reels / Shorts / TikTok',
                'badge' => 'Duolingo Enerjisi',
                'is_vertical' => true,
                'hook' => 'Saat 14:30... Takvim alarmı çaldı! Özel günü SON ANDA mı hatırladın?',
                'voiceover' => 'Eyvah! Doğum gününü ya da yıldönümünü mü unuttun? Panik yapma! Taze Buketlerde buketin hazırlanır, yola çıkmadan fotoğrafı cebine gelir! Aynı gün ücretsiz kuryeyle hemen kapıda. Günü kurtarmak için hemen Taze Buketler nokta com!',
                'caption' => "Özel günü son anda hatırlayanlar kulübüne hoş geldin 😅 Neyse ki TazeBuketler.com var! Çiçeğin yola çıkmadan fotoğrafı cebine gelsin, aynı gün ücretsiz kuryeyle günü kurtar 🌷✨\n👉 tazebuketler.com\n#tazebuket #tazebuketler #aynıgünçiçek #istanbulçiçekçi #çiçeksiparişi #fotografonaylıçiçek",
            ],
            'video-2-pixel-gorev-shorts-916.mp4' => [
                'title' => '2. "16-Bit Pixel Art: Çiçek Görevi" — Oyun Konsepti',
                'format' => '9:16 Dikey (1080x1920) • Shorts / Reels / TikTok',
                'badge' => '8-Bit Pixel Art',
                'is_vertical' => true,
                'hook' => 'LEVEL 1 BAŞLADI: Sevdiklerini Bugün Mutlu Etme Görevi!',
                'voiceover' => 'Yeni görev başladı! İstanbul\'da en taze, en uygun buketleri aynı gün kapıya ulaştır! Yılbaşı kokinaları, kırmızı güller ve çift dallı orkideler yola çıkmadan fotoğraf onayıyla hazır. Görev tamamlandı! Taze Buketler nokta com.',
                'caption' => "Yeni görev açıldı 🎮💐 İstanbul'da en uygun taze buketi bugün kapıya yetiştir! Yola çıkmadan fotoğraf onayı +%100 Güven bonusu verir ✨\n👉 tazebuketler.com\n#tazebuket #enuygunbuketler #kokina #orkide #pixelart #istanbulçiçek",
            ],
            'video-3-youtube-hikaye-169.mp4' => [
                'title' => '3. YouTube In-Stream Ana Reklam (Fotoğraflı Onay + Kurye)',
                'format' => '16:9 Yatay (1920x1080) • YouTube Ads / Demand Gen Video',
                'badge' => 'YouTube In-Stream',
                'is_vertical' => false,
                'hook' => 'Dur, reklamı geçme! İnternetten çiçek sipariş edip sürpriz yaşama devri bitti.',
                'voiceover' => 'Dur, reklamı geçme! İnternetten çiçek sipariş edip sürpriz yaşama devri bitti. Taze Buketler\'de buketin ustamız tarafından hazırlanır, kuryeye çıkmadan canlı fotoğrafı sana gelir. En uygun buketler aynı gün ücretsiz kuryeyle sevdiklerinin kapısında! Taze Buketler nokta com\'u şimdi keşfet.',
                'caption' => 'Taze Çiçekler & En Uygun Buketler TazeBuketler.com\'da! Yola çıkmadan canlı fotoğraf onayı ve aynı gün ücretsiz kuryeyle sürprizsiz teslimat.',
            ],
            'video-4-kokina-pixel-youtube-169.mp4' => [
                'title' => '4. "Bir Buketin Hikayesi: Mezat & Aralık Kokina Vitrini"',
                'format' => '16:9 Yatay (1920x1080) • YouTube Bumper / Display Video',
                'badge' => 'Aralık Vitrin',
                'is_vertical' => false,
                'hook' => 'Bir buketin hikayesi: Her sabah taze mezat çiçeklerinden direkt kapına!',
                'voiceover' => 'Her sabah taptaze mezat çiçekleriyle hazırlanan kokinalar, güller ve orkideler! En uygun buketler aynı gün ücretsiz kuryeyle Taze Buketler nokta com\'da.',
                'caption' => 'Sabah mezatından seçilen taptaze kokina, kırmızı gül ve orkideler aynı gün ücretsiz kurye ile kapınızda! 👉 tazebuketler.com',
            ],
        ];

        $dirPath = public_path('ads-creatives/videos');
        if (! is_dir($dirPath)) {
            return [];
        }

        $files = scandir($dirPath) ?: [];
        sort($files);
        $items = [];

        foreach ($files as $file) {
            if ($file === '.' || $file === '..') {
                continue;
            }
            $full = $dirPath . DIRECTORY_SEPARATOR . $file;
            $ext = strtolower((string) pathinfo($file, PATHINFO_EXTENSION));
            if (! is_file($full) || $ext !== 'mp4') {
                continue;
            }

            $bytes = (int) (filesize($full) ?: 0);
            $meta = $videoMeta[$file] ?? [];
            $items[] = [
                'filename' => $file,
                'url' => asset('ads-creatives/videos/' . $file),
                'size_mb' => number_format($bytes / (1024 * 1024), 1),
                'title' => $meta['title'] ?? $file,
                'format' => $meta['format'] ?? 'MP4 Video',
                'badge' => $meta['badge'] ?? 'Video Reklam',
                'is_vertical' => (bool) ($meta['is_vertical'] ?? false),
                'hook' => $meta['hook'] ?? '',
                'voiceover' => $meta['voiceover'] ?? '',
                'caption' => $meta['caption'] ?? '',
            ];
        }

        return $items;
    }

    /**
     * Store manual ad spend entry to calculate honest CPA / ROAS against real orders.
     */
    public function storeAdSpend(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'spend_date' => 'required|date',
            'platform' => 'required|string|in:google_ads,meta_ads,other',
            'campaign_name' => 'nullable|string|max:160',
            'amount' => 'required|numeric|min:0|max:9999999',
            'clicks_reported' => 'nullable|integer|min:0|max:9999999',
            'notes' => 'nullable|string|max:255',
        ]);

        AdSpendLog::create($validated);

        return back()->with('success', 'Reklam harcaması kaydedildi; ROAS ve kâr hesaplaması güncellendi.');
    }

    /**
     * Delete a logged ad spend record.
     */
    public function destroyAdSpend(AdSpendLog $spend): RedirectResponse
    {
        $spend->delete();

        return back()->with('success', 'Reklam harcama kaydı silindi.');
    }

    /**
     * Google Merchant Center (Shopping) Management & Product Preview Panel.
     */
    public function merchant(Request $request)
    {
        $search = trim((string) $request->input('q', ''));
        $filter = (string) $request->input('filter', 'all');

        $allActive = Product::where('is_active', true)
            ->with(['category', 'images'])
            ->get(['id', 'category_id', 'name', 'slug', 'price', 'campaign_price', 'image_path', 'short_description', 'description', 'in_stock', 'same_day_delivery', 'show_in_merchant', 'merchant_title', 'merchant_category', 'merchant_custom_label']);

        $stats = [
            'total_active' => $allActive->count(),
            'included' => $allActive->filter(fn ($p) => $p->show_in_merchant ?? true)->count(),
            'excluded' => $allActive->filter(fn ($p) => $p->show_in_merchant === false)->count(),
            'in_stock' => $allActive->where('in_stock', true)->count(),
            'with_lifestyle' => $allActive->filter(fn ($p) => (bool) $p->lifestyle_image_url)->count(),
            'missing_image' => $allActive->filter(fn ($p) => empty($p->image_path))->count(),
            'low_desc' => $allActive->filter(fn ($p) => mb_strlen(trim(strip_tags((string) ($p->short_description ?: $p->description)))) < 15)->count(),
        ];

        $query = Product::with(['category', 'images'])->orderByDesc('id');

        if ($search !== '') {
            $query->where('name', 'like', '%'.$search.'%');
        }

        if ($filter === 'included') {
            $query->where('is_active', true)->where(function ($q): void {
                $q->where('show_in_merchant', true)->orWhereNull('show_in_merchant');
            });
        } elseif ($filter === 'excluded') {
            $query->where(function ($q): void {
                $q->where('show_in_merchant', false)->orWhere('is_active', false);
            });
        } elseif ($filter === 'issues') {
            $query->where('is_active', true)->where(function ($q): void {
                $q->whereNull('image_path')->orWhere('image_path', '')->orWhere('price', '<=', 0);
            });
        }

        $products = $query->paginate(25)->withQueryString();

        return view('admin.marketing.merchant', compact('stats', 'products', 'search', 'filter'));
    }

    /**
     * Toggle `show_in_merchant` for a single product so it appears or hides in Google Shopping XML feed.
     */
    public function toggleMerchantProduct(Product $product): RedirectResponse
    {
        $product->update([
            'show_in_merchant' => ! ($product->show_in_merchant ?? true),
        ]);

        $state = $product->show_in_merchant ? 'Google Alışveriş XML akışına eklendi' : 'Google Alışveriş XML akışından gizlendi';

        return back()->with('success', "{$product->name} — {$state}.");
    }

    private function summarizePeriod(Collection $events, Collection $orders): array
    {
        $sessions = $events->pluck('session_key')->unique();
        $totalSessions = $sessions->count();
        $bySession = $events->groupBy('session_key');

        $bouncedSessions = $bySession->filter(function (Collection $rows): bool {
            return $rows->count() <= 1
                && ! $rows->contains(fn ($r) => in_array($r->event_type, ['view_item', 'add_to_cart', 'begin_checkout', 'whatsapp_click', 'phone_click', 'purchase'], true));
        })->count();

        $organicSessions = $events->where('channel', 'organic')->pluck('session_key')->unique()->count();
        $adSessions = $events->whereIn('channel', ['google_ads', 'meta_ads'])->pluck('session_key')->unique()->count();
        $directSessions = $events->where('channel', 'direct')->pluck('session_key')->unique()->count();
        $socialSessions = $events->where('channel', 'social')->pluck('session_key')->unique()->count();

        $ordersCount = $orders->count();
        $revenue = round((float) $orders->sum('total_amount'), 2);

        return [
            'total_sessions' => $totalSessions,
            'unique_visitors' => $events->pluck('visitor_id')->unique()->count(),
            'pageviews' => $events->where('event_type', 'pageview')->count(),
            'organic_sessions' => $organicSessions,
            'ad_sessions' => $adSessions,
            'direct_sessions' => $directSessions,
            'social_sessions' => $socialSessions,
            'bounce_rate' => $totalSessions > 0 ? round(($bouncedSessions / $totalSessions) * 100, 1) : 0.0,
            'view_item' => $events->where('event_type', 'view_item')->count(),
            'add_to_cart' => $events->where('event_type', 'add_to_cart')->count(),
            'begin_checkout' => $events->where('event_type', 'begin_checkout')->count(),
            'whatsapp_clicks' => $events->where('event_type', 'whatsapp_click')->count(),
            'phone_clicks' => $events->where('event_type', 'phone_click')->count(),
            'contact_intents' => $events->whereIn('event_type', ['whatsapp_click', 'phone_click'])->count(),
            'orders_count' => $ordersCount,
            'revenue' => $revenue,
            'conversion_rate' => $totalSessions > 0 ? round(($ordersCount / $totalSessions) * 100, 2) : 0.0,
        ];
    }

    private function calcDelta(float|int $current, float|int $previous, bool $lowerIsBetter = false): array
    {
        $diff = round((float) $current - (float) $previous, 2);
        if ((float) $previous === 0.0) {
            $pct = (float) $current > 0 ? 100.0 : 0.0;
        } else {
            $pct = round((($current - $previous) / $previous) * 100, 1);
        }

        $direction = $diff > 0 ? 'up' : ($diff < 0 ? 'down' : 'flat');
        $isPositive = $lowerIsBetter ? $diff < 0 : $diff > 0;

        return [
            'current' => $current,
            'previous' => $previous,
            'diff' => $diff,
            'pct' => $pct,
            'direction' => $direction,
            'is_positive' => $isPositive,
        ];
    }

    private function buildDailySeries(Collection $events, Collection $orders, int $days): array
    {
        $eventsByDate = $events->groupBy(fn ($e) => $e->created_at->format('Y-m-d'));
        $ordersByDate = $orders->groupBy(fn ($o) => $o->created_at->format('Y-m-d'));

        $series = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $date = Carbon::now()->subDays($i);
            $key = $date->format('Y-m-d');
            $dayEvents = $eventsByDate->get($key, collect());
            $dayOrders = $ordersByDate->get($key, collect());

            $series[] = [
                'date' => $key,
                'label' => $date->locale('tr')->isoFormat('D MMM'),
                'organic' => $dayEvents->where('channel', 'organic')->pluck('session_key')->unique()->count(),
                'ads' => $dayEvents->whereIn('channel', ['google_ads', 'meta_ads'])->pluck('session_key')->unique()->count(),
                'total' => $dayEvents->pluck('session_key')->unique()->count(),
                'carts' => $dayEvents->where('event_type', 'add_to_cart')->count(),
                'orders' => $dayOrders->count(),
                'revenue' => round((float) $dayOrders->sum('total_amount'), 2),
            ];
        }

        return $series;
    }

    private function buildWeeklySeries(Collection $events, Collection $orders, int $weeks): array
    {
        $series = [];
        for ($w = $weeks - 1; $w >= 0; $w--) {
            $wEnd = Carbon::now()->subWeeks($w)->endOfDay();
            $wStart = $wEnd->copy()->subDays(6)->startOfDay();
            $wEvents = $events->filter(fn ($e) => $e->created_at->betweenIncluded($wStart, $wEnd));
            $wOrders = $orders->filter(fn ($o) => $o->created_at->betweenIncluded($wStart, $wEnd));

            $series[] = [
                'label' => $w === 0 ? 'Bu Hafta' : ($w === 1 ? 'Geçen Hafta' : "{$w} Hafta Önce"),
                'range' => $wStart->format('d.m').' - '.$wEnd->format('d.m'),
                'organic' => $wEvents->where('channel', 'organic')->pluck('session_key')->unique()->count(),
                'ads' => $wEvents->whereIn('channel', ['google_ads', 'meta_ads'])->pluck('session_key')->unique()->count(),
                'total' => $wEvents->pluck('session_key')->unique()->count(),
                'orders' => $wOrders->count(),
                'revenue' => round((float) $wOrders->sum('total_amount'), 2),
            ];
        }

        return $series;
    }

    private function buildChannelBreakdown(Collection $events, Collection $orders): array
    {
        $rows = [];
        foreach (TrackingService::CHANNEL_LABELS as $code => $label) {
            $chEvents = $events->where('channel', $code);
            $sessions = $chEvents->pluck('session_key')->unique()->count();
            $chOrders = $orders->filter(function ($o) use ($code): bool {
                $ordChannel = $o->landing_channel ?: ($o->gclid ? 'google_ads' : 'direct');

                return $ordChannel === $code;
            });

            if ($sessions === 0 && $chOrders->isEmpty()) {
                continue;
            }

            $rows[] = [
                'code' => $code,
                'label' => $label,
                'sessions' => $sessions,
                'visitors' => $chEvents->pluck('visitor_id')->unique()->count(),
                'carts' => $chEvents->where('event_type', 'add_to_cart')->count(),
                'contacts' => $chEvents->whereIn('event_type', ['whatsapp_click', 'phone_click'])->count(),
                'orders' => $chOrders->count(),
                'revenue' => round((float) $chOrders->sum('total_amount'), 2),
                'conversion_rate' => $sessions > 0 ? round(($chOrders->count() / $sessions) * 100, 1) : 0.0,
            ];
        }

        usort($rows, fn ($a, $b) => $b['sessions'] <=> $a['sessions']);

        return $rows;
    }

    private function buildProductInterestRows(Collection $events): Collection
    {
        $grouped = $events->whereNotNull('product_id')->groupBy('product_id');
        if ($grouped->isEmpty()) {
            return collect();
        }

        $topIds = $grouped->map(fn ($rows) => $rows->where('event_type', 'view_item')->count() + $rows->where('event_type', 'add_to_cart')->count())
            ->sortDesc()
            ->take(10)
            ->keys();

        $products = Product::whereIn('id', $topIds)->get(['id', 'name', 'slug', 'price', 'campaign_price'])->keyBy('id');

        return $topIds->map(function ($pid) use ($grouped, $products): ?array {
            $product = $products->get($pid);
            if (! $product) {
                return null;
            }
            $rows = $grouped->get($pid, collect());
            $views = $rows->where('event_type', 'view_item')->count();
            $carts = $rows->where('event_type', 'add_to_cart')->count();

            return [
                'product' => $product,
                'views' => $views,
                'carts' => $carts,
                'cart_rate' => $views > 0 ? round(($carts / $views) * 100, 1) : 0.0,
            ];
        })->filter()->values();
    }

    private function buildDeviceBreakdown(Collection $events): array
    {
        $totalSessions = max(1, $events->pluck('session_key')->unique()->count());
        $devices = [];
        foreach (['mobile' => 'Mobil Telefon', 'desktop' => 'Masaüstü / Laptop', 'tablet' => 'Tablet'] as $key => $label) {
            $count = $events->where('device_type', $key)->pluck('session_key')->unique()->count();
            $devices[] = [
                'key' => $key,
                'label' => $label,
                'sessions' => $count,
                'pct' => round(($count / $totalSessions) * 100, 1),
            ];
        }

        return $devices;
    }
}
