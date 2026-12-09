<?php

namespace App\Http\Middleware;

use App\Support\MediaUrl;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class GuestPageCache
{
    public const TTL_SECONDS = 300;

    public const CSRF_PLACEHOLDER = '__TB_CSRF_TOKEN__';

    public static bool $enabledInTests = false;

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->isEligibleRequest($request)) {
            return $next($request);
        }

        $cacheFile = $this->cacheFilePath($request);
        if (is_file($cacheFile) && (time() - (@filemtime($cacheFile) ?: 0)) < self::TTL_SECONDS) {
            $cached = @file_get_contents($cacheFile);
            if (is_string($cached) && $cached !== '') {
                $token = $request->hasSession() ? $request->session()->token() : '';
                $html = str_replace(self::CSRF_PLACEHOLDER, $token, $cached);

                return response($html, 200, [
                    'Content-Type' => 'text/html; charset=UTF-8',
                    'X-Page-Cache' => 'HIT',
                ]);
            }
        }

        /** @var Response $response */
        $response = $next($request);

        if ($this->isCacheableResponse($request, $response)) {
            $dir = dirname($cacheFile);
            if (! is_dir($dir)) {
                @mkdir($dir, 0775, true);
            }

            $html = (string) $response->getContent();
            $token = $request->hasSession() ? $request->session()->token() : '';
            if ($token !== '') {
                $html = str_replace($token, self::CSRF_PLACEHOLDER, $html);
            }

            $tmp = $cacheFile.'.'.uniqid('', true).'.tmp';
            if (@file_put_contents($tmp, $html, LOCK_EX) !== false) {
                @rename($tmp, $cacheFile);
            }

            $response->headers->set('X-Page-Cache', 'MISS');
        }

        return $response;
    }

    public static function flushPages(): void
    {
        $dir = storage_path('framework/page-cache');
        if (! is_dir($dir)) {
            return;
        }

        foreach (glob($dir.'/*.html') ?: [] as $file) {
            @unlink($file);
        }
    }

    public static function flushAll(): void
    {
        self::flushPages();
        Cache::forget('tb_boot_settings_v1');
        Cache::forget('tb_boot_settings_v2');
        Cache::forget('tb_nav_categories_v1');
        Cache::forget('tb_home_payload_v1');
        Cache::forget('flash_deal_widget_products');
        MediaUrl::clearMemo();
    }

    protected function isEligibleRequest(Request $request): bool
    {
        if (app()->runningUnitTests() && ! self::$enabledInTests) {
            return false;
        }

        if (! $request->isMethod('GET') || $request->ajax() || $request->expectsJson()) {
            return false;
        }

        if (Auth::check()) {
            return false;
        }

        $path = trim($request->path(), '/');
        $allowedExact = ['', 'urunler', 'iletisim', 'ilceler', 'hizmet-bolgeleri', 'kategoriler'];
        $allowedPrefix = str_starts_with($path, 'kategori/')
            || str_starts_with($path, 'urun/')
            || str_starts_with($path, 'sayfa/')
            || str_starts_with($path, 'bolge/');

        if (! in_array($path, $allowedExact, true) && ! $allowedPrefix) {
            return false;
        }

        $query = $request->query();
        if (! empty($query)) {
            $onlyPageParam = count($query) === 1
                && array_key_exists('page', $query)
                && is_numeric($query['page']);
            if (! $onlyPageParam) {
                return false;
            }
        }

        if ($request->hasSession()) {
            $session = $request->session();
            if (! empty($session->get('cart', []))
                || $session->has('flower_delivery')
                || $session->has('success')
                || $session->has('error')
                || $session->has('status')
                || $session->has('utm_data')) {
                return false;
            }
        }

        return true;
    }

    protected function isCacheableResponse(Request $request, Response $response): bool
    {
        if ($response->getStatusCode() !== 200) {
            return false;
        }

        $contentType = (string) $response->headers->get('Content-Type', '');
        if ($contentType !== '' && ! str_contains(strtolower($contentType), 'text/html')) {
            return false;
        }

        $content = (string) $response->getContent();
        if (strlen($content) < 500) {
            return false;
        }

        // Re-check session mutations that may have occurred inside controller
        if ($request->hasSession()) {
            $session = $request->session();
            if (Auth::check() || ! empty($session->get('cart', [])) || $session->has('flower_delivery')) {
                return false;
            }
        }

        return true;
    }

    protected function cacheFilePath(Request $request): string
    {
        $key = md5($request->getSchemeAndHttpHost().'|'.$request->getRequestUri());

        return storage_path('framework/page-cache/'.$key.'.html');
    }
}
