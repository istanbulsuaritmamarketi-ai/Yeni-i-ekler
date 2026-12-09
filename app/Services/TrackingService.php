<?php

namespace App\Services;

class TrackingService
{
    public const CHANNEL_LABELS = [
        'organic' => 'Organik Arama (Google vb.)',
        'google_ads' => 'Google Ads (Ücretli Tıklama)',
        'meta_ads' => 'Meta / Instagram Reklam',
        'social' => 'Sosyal Medya (Ücretsiz)',
        'referral' => 'Yönlendirme (Diğer Siteler)',
        'direct' => 'Doğrudan Giriş',
    ];

    /**
     * Resolve traffic attribution channel cleanly from UTM/click-ID parameters and referrer host.
     */
    public static function classifyChannel(array $params = [], ?string $referrerHost = null, ?string $siteHost = null): string
    {
        $gclid = trim((string) ($params['gclid'] ?? $params['wbraid'] ?? $params['gbraid'] ?? ''));
        $fbclid = trim((string) ($params['fbclid'] ?? ''));
        $source = strtolower(trim((string) ($params['utm_source'] ?? '')));
        $medium = strtolower(trim((string) ($params['utm_medium'] ?? '')));

        if ($gclid !== '' || ($source === 'google' && in_array($medium, ['cpc', 'ppc', 'paid', 'paid_search', 'pmax', 'shopping', 'display', 'ads'], true)) || $source === 'google_ads' || $source === 'adwords') {
            return 'google_ads';
        }

        if ($fbclid !== '' || (in_array($source, ['facebook', 'fb', 'instagram', 'ig', 'meta', 'tiktok'], true) && in_array($medium, ['cpc', 'ppc', 'paid', 'paid_social', 'ads'], true))) {
            return 'meta_ads';
        }

        if (in_array($medium, ['cpc', 'ppc', 'paid', 'paid_search', 'paid_social', 'ads'], true)) {
            return str_contains($source, 'meta') || str_contains($source, 'fb') || str_contains($source, 'insta')
                ? 'meta_ads'
                : 'google_ads';
        }

        $ref = strtolower(trim((string) $referrerHost));
        $host = strtolower(trim((string) $siteHost));
        if ($ref !== '' && $host !== '' && ($ref === $host || str_ends_with($ref, '.'.$host))) {
            $ref = '';
        }

        if ($ref !== '') {
            foreach (['google.', 'bing.com', 'yandex.', 'duckduckgo.', 'yahoo.', 'ecosia.'] as $engine) {
                if (str_contains($ref, $engine)) {
                    return 'organic';
                }
            }

            foreach (['instagram.', 'facebook.', 'fb.', 'l.instagram.', 't.co', 'twitter.', 'x.com', 'tiktok.', 'youtube.', 'youtu.be', 'pinterest.'] as $social) {
                if (str_contains($ref, $social)) {
                    return 'social';
                }
            }

            return 'referral';
        }

        if (in_array($source, ['instagram', 'facebook', 'tiktok', 'youtube'], true)) {
            return 'social';
        }

        if ($source !== '') {
            return 'referral';
        }

        return 'direct';
    }

    /**
     * Format a Google Ads conversion `send_to` target from stored Ads ID and either bare label or `AW-.../label`.
     */
    public static function formatConversionTarget(?string $adsId, ?string $rawLabel): ?string
    {
        $label = trim((string) $rawLabel);
        if ($label === '') {
            return null;
        }

        if (preg_match('/^AW-\d+\/[A-Za-z0-9_-]+$/', $label)) {
            return $label;
        }

        $adsId = trim((string) $adsId);
        if ($adsId === '') {
            return null;
        }

        $cleanLabel = ltrim(preg_replace('/^AW-\d+\//', '', $label) ?? $label, '/');

        return $cleanLabel !== '' ? $adsId.'/'.$cleanLabel : null;
    }

    /**
     * Detect whether a user-agent belongs to an automated crawler or synthetic speed audit bot.
     */
    public static function isLikelyBot(?string $userAgent): bool
    {
        $ua = strtolower((string) $userAgent);
        if ($ua === '') {
            return false;
        }

        foreach ([
            'bot', 'crawl', 'spider', 'slurp', 'lighthouse', 'pagespeed',
            'gtmetrix', 'pingdom', 'headlesschrome', 'curl/', 'wget/', 'python-requests',
        ] as $needle) {
            if (str_contains($ua, $needle)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Classify client device type from User-Agent header.
     */
    public static function detectDevice(?string $userAgent): string
    {
        $ua = strtolower((string) $userAgent);
        if ($ua === '') {
            return 'desktop';
        }

        if (str_contains($ua, 'ipad') || str_contains($ua, 'tablet')) {
            return 'tablet';
        }

        if (str_contains($ua, 'mobile') || str_contains($ua, 'android') || str_contains($ua, 'iphone')) {
            return 'mobile';
        }

        return 'desktop';
    }

    /**
     * Hash IP cleanly using application key so repeat click checks stay privacy-safe.
     */
    public static function hashIp(?string $ip): ?string
    {
        $clean = trim((string) $ip);
        if ($clean === '') {
            return null;
        }

        return substr(hash_hmac('sha256', $clean, (string) config('app.key', 'yenicicek')), 0, 32);
    }

    /**
     * Extract clean verification token from either a plain code or pasted <meta content="..."> HTML tag.
     */
    public static function sanitizeMetaToken(?string $raw): ?string
    {
        $val = trim((string) $raw);
        if ($val === '') {
            return null;
        }

        if (preg_match('/content=["\']([^"\']+)["\']/i', $val, $matches)) {
            $val = trim($matches[1]);
        }

        return $val !== '' ? $val : null;
    }
}
