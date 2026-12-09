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

        return view('admin.marketing.ads', compact(
            'days',
            'start',
            'end',
            'adSummary',
            'campaigns',
            'recentClicks',
            'paidOrders',
            'spendLogs',
            'trackingSettings'
        ));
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
