<?php

namespace App\Http\Middleware;

use App\Services\TrackingService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class UtmTracking
{
    /**
     * Capture UTM parameters, ad click IDs (gclid/fbclid/wbraid/gbraid), and initial landing channel.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $trackedParams = [
            'utm_source', 'utm_medium', 'utm_campaign', 'utm_content',
            'utm_term', 'gclid', 'wbraid', 'gbraid', 'fbclid',
        ];

        $incoming = [];
        foreach ($trackedParams as $param) {
            $val = trim((string) $request->query($param, ''));
            if ($val !== '') {
                $incoming[$param] = mb_substr($val, 0, 190);
            }
        }

        if (! empty($incoming)) {
            $refHost = parse_url((string) $request->headers->get('referer'), PHP_URL_HOST) ?: null;
            $incoming['landing_channel'] = TrackingService::classifyChannel($incoming, $refHost, $request->getHost());
            session(['utm_data' => $incoming]);
        } elseif ($request->hasSession() && ! session()->has('utm_data')) {
            $refHost = parse_url((string) $request->headers->get('referer'), PHP_URL_HOST) ?: null;
            $siteHost = $request->getHost();
            if ($refHost && strcasecmp($refHost, $siteHost) !== 0 && ! str_ends_with(strtolower($refHost), '.'.strtolower($siteHost))) {
                $channel = TrackingService::classifyChannel([], $refHost, $siteHost);
                session(['utm_data' => [
                    'utm_source' => $refHost,
                    'utm_medium' => $channel,
                    'landing_channel' => $channel,
                ]]);
            }
        }

        return $next($request);
    }
}
