<?php

namespace App\Http\Controllers;

use App\Models\SiteAnalyticsEvent;
use App\Services\TrackingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AnalyticsController extends Controller
{
    public const ALLOWED_EVENTS = [
        'pageview',
        'view_item',
        'add_to_cart',
        'begin_checkout',
        'purchase',
        'whatsapp_click',
        'phone_click',
    ];

    /**
     * Collect lean, privacy-safe first-party analytics and ad attribution events.
     */
    public function collect(Request $request): JsonResponse
    {
        $payload = $request->json()->all();
        if (empty($payload)) {
            $payload = $request->all();
        }

        $eventType = trim((string) ($payload['event_type'] ?? 'pageview'));
        if (! in_array($eventType, self::ALLOWED_EVENTS, true)) {
            return response()->json(['ok' => false, 'reason' => 'unsupported_event'], 422);
        }

        $path = '/'.ltrim(mb_substr(trim((string) ($payload['path'] ?? '/')), 0, 250), '/');
        if (str_starts_with($path, '/admin') || str_starts_with($path, '/dashboard') || str_starts_with($path, '/login') || str_starts_with($path, '/register')) {
            return response()->json(['ok' => true, 'skipped' => 'internal']);
        }

        $ua = (string) $request->userAgent();
        $isBot = TrackingService::isLikelyBot($ua);
        if ($isBot) {
            return response()->json(['ok' => true, 'skipped' => 'bot']);
        }

        $visitorId = preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($payload['visitor_id'] ?? ''));
        $sessionKey = preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($payload['session_key'] ?? ''));
        if ($visitorId === '') {
            $visitorId = substr(md5(($request->ip() ?? '0').'|'.$ua), 0, 24);
        }
        if ($sessionKey === '') {
            $sessionKey = $visitorId.'_'.now()->format('YmdH');
        }

        $orderNumber = isset($payload['order_number']) && is_string($payload['order_number'])
            ? mb_substr(trim($payload['order_number']), 0, 64)
            : null;

        if ($eventType === 'purchase' && $orderNumber) {
            $alreadyRecorded = SiteAnalyticsEvent::where('event_type', 'purchase')
                ->where('order_number', $orderNumber)
                ->exists();
            if ($alreadyRecorded) {
                return response()->json(['ok' => true, 'deduplicated' => true]);
            }
        }

        $referrerRaw = trim((string) ($payload['referrer'] ?? $request->headers->get('referer', '')));
        $referrerHost = $referrerRaw !== '' ? (parse_url($referrerRaw, PHP_URL_HOST) ?: null) : null;

        $utm = is_array($payload['attribution'] ?? null) ? $payload['attribution'] : [];
        $sessionUtm = $request->hasSession() ? (array) $request->session()->get('utm_data', []) : [];
        $mergedParams = array_merge($sessionUtm, $utm, [
            'utm_source' => $payload['utm_source'] ?? ($utm['utm_source'] ?? ($sessionUtm['utm_source'] ?? null)),
            'utm_medium' => $payload['utm_medium'] ?? ($utm['utm_medium'] ?? ($sessionUtm['utm_medium'] ?? null)),
            'utm_campaign' => $payload['utm_campaign'] ?? ($utm['utm_campaign'] ?? ($sessionUtm['utm_campaign'] ?? null)),
            'utm_content' => $payload['utm_content'] ?? ($utm['utm_content'] ?? ($sessionUtm['utm_content'] ?? null)),
            'utm_term' => $payload['utm_term'] ?? ($utm['utm_term'] ?? ($sessionUtm['utm_term'] ?? null)),
            'gclid' => $payload['gclid'] ?? ($utm['gclid'] ?? ($sessionUtm['gclid'] ?? null)),
            'wbraid' => $payload['wbraid'] ?? ($utm['wbraid'] ?? ($sessionUtm['wbraid'] ?? null)),
            'gbraid' => $payload['gbraid'] ?? ($utm['gbraid'] ?? ($sessionUtm['gbraid'] ?? null)),
            'fbclid' => $payload['fbclid'] ?? ($utm['fbclid'] ?? ($sessionUtm['fbclid'] ?? null)),
        ]);

        $channel = trim((string) ($mergedParams['landing_channel'] ?? ''));
        if ($channel === '') {
            $channel = TrackingService::classifyChannel($mergedParams, $referrerHost, $request->getHost());
        }

        $value = isset($payload['value']) && is_numeric($payload['value'])
            ? round((float) $payload['value'], 2)
            : null;
        $productId = isset($payload['product_id']) && is_numeric($payload['product_id'])
            ? (int) $payload['product_id']
            : null;

        SiteAnalyticsEvent::create([
            'visitor_id' => mb_substr($visitorId, 0, 64),
            'session_key' => mb_substr($sessionKey, 0, 64),
            'event_type' => $eventType,
            'channel' => mb_substr($channel, 0, 32),
            'path' => $path,
            'page_title' => isset($payload['page_title']) ? mb_substr(trim((string) $payload['page_title']), 0, 250) : null,
            'referrer_host' => $referrerHost ? mb_substr((string) $referrerHost, 0, 190) : null,
            'utm_source' => ! empty($mergedParams['utm_source']) ? mb_substr((string) $mergedParams['utm_source'], 0, 120) : null,
            'utm_medium' => ! empty($mergedParams['utm_medium']) ? mb_substr((string) $mergedParams['utm_medium'], 0, 120) : null,
            'utm_campaign' => ! empty($mergedParams['utm_campaign']) ? mb_substr((string) $mergedParams['utm_campaign'], 0, 160) : null,
            'utm_content' => ! empty($mergedParams['utm_content']) ? mb_substr((string) $mergedParams['utm_content'], 0, 160) : null,
            'utm_term' => ! empty($mergedParams['utm_term']) ? mb_substr((string) $mergedParams['utm_term'], 0, 160) : null,
            'gclid' => ! empty($mergedParams['gclid'] ?? $mergedParams['wbraid'] ?? $mergedParams['gbraid'])
                ? mb_substr((string) ($mergedParams['gclid'] ?? $mergedParams['wbraid'] ?? $mergedParams['gbraid']), 0, 190)
                : null,
            'product_id' => $productId,
            'order_number' => $orderNumber,
            'value' => $value,
            'device_type' => TrackingService::detectDevice($ua),
            'ip_hash' => TrackingService::hashIp($request->ip()),
            'user_agent' => $ua !== '' ? mb_substr($ua, 0, 250) : null,
            'is_bot' => false,
            'created_at' => now(),
        ]);

        return response()->json(['ok' => true, 'channel' => $channel]);
    }
}
