<?php

namespace App\Support;

class MediaUrl
{
    /** @var array<string, ?string> */
    protected static array $resolveMemo = [];

    /** @var array<string, ?string> */
    protected static array $variantMemo = [];

    public static function clearMemo(): void
    {
        self::$resolveMemo = [];
        self::$variantMemo = [];
    }

    /**
     * Resolve a stored media path across storage, public images, and web roots with filemtime cache-busting.
     */
    public static function resolve(?string $path, ?string $fallback = null): ?string
    {
        $path = trim((string) $path);
        if ($path === '') {
            return $fallback ? asset($fallback) : null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        $memoKey = $path.'|'.($fallback ?? '');
        if (array_key_exists($memoKey, self::$resolveMemo)) {
            return self::$resolveMemo[$memoKey];
        }

        $cleanPath = ltrim($path, '/');
        if (str_starts_with($cleanPath, 'storage/')) {
            $cleanPath = substr($cleanPath, strlen('storage/'));
        } elseif (str_starts_with($cleanPath, 'public/')) {
            $cleanPath = substr($cleanPath, strlen('public/'));
        }

        foreach (['images/', ''] as $prefix) {
            $relative = $prefix.$cleanPath;
            $fullPath = public_path($relative);
            if (is_file($fullPath)) {
                $version = @filemtime($fullPath);

                return self::$resolveMemo[$memoKey] = asset($relative).($version ? '?v='.$version : '');
            }
        }

        // Upload edilen dosyaları public/storage sembolik bağlantısı kopuk veya devre dışıyken de güvenle /medya/ üzerinden sun
        $storagePath = storage_path('app/public/'.$cleanPath);
        if (is_file($storagePath)) {
            $version = @filemtime($storagePath);
            $url = \Illuminate\Support\Facades\Route::has('media.public')
                ? route('media.public', ['path' => $cleanPath])
                : url('/medya/'.$cleanPath);

            return self::$resolveMemo[$memoKey] = $url.($version ? '?v='.$version : '');
        }

        $legacyStorage = public_path('storage/'.$cleanPath);
        if (is_file($legacyStorage)) {
            $version = @filemtime($legacyStorage);

            return self::$resolveMemo[$memoKey] = asset('storage/'.$cleanPath).($version ? '?v='.$version : '');
        }

        return $fallback ? asset($fallback) : null;
    }

    /**
     * Resolve a generated responsive WebP thumbnail under public/images/thumbs/ when available.
     */
    public static function variant(?string $pathOrUrl, int $width, ?string $fallback = null): ?string
    {
        $raw = trim((string) $pathOrUrl);
        if ($raw === '') {
            return $fallback ? asset($fallback) : null;
        }

        $memoKey = $raw.'|'.$width.'|'.($fallback ?? '');
        if (array_key_exists($memoKey, self::$variantMemo)) {
            return self::$variantMemo[$memoKey];
        }

        $pathOnly = $raw;
        if (str_starts_with($raw, 'http://') || str_starts_with($raw, 'https://')) {
            $pathOnly = (string) parse_url($raw, PHP_URL_PATH);
        } elseif (($qPos = strpos($raw, '?')) !== false) {
            $pathOnly = substr($raw, 0, $qPos);
        }

        $clean = ltrim($pathOnly, '/');
        if (str_starts_with($clean, 'images/')) {
            $clean = substr($clean, strlen('images/'));
        }

        $ext = pathinfo($clean, PATHINFO_EXTENSION);
        $dir = pathinfo($clean, PATHINFO_DIRNAME);
        $stem = pathinfo($clean, PATHINFO_FILENAME);

        if ($stem !== '' && in_array(strtolower($ext), ['webp', 'jpg', 'jpeg', 'png'], true)) {
            $subDir = ($dir && $dir !== '.') ? $dir.'/' : '';
            $thumbRel = 'images/thumbs/'.$subDir.$stem.'-'.$width.'.webp';
            $thumbFull = public_path($thumbRel);
            if (is_file($thumbFull)) {
                $version = @filemtime($thumbFull);

                return self::$variantMemo[$memoKey] = asset($thumbRel).($version ? '?v='.$version : '');
            }
        }

        return self::$variantMemo[$memoKey] = self::resolve($pathOrUrl, $fallback);
    }

    /**
     * Resolve the first existing generated WebP thumbnail from an ordered list of preferred widths.
     *
     * @param  array<int, int>  $preferredWidths
     */
    public static function bestVariant(?string $pathOrUrl, array $preferredWidths, ?string $fallback = null): ?string
    {
        $raw = trim((string) $pathOrUrl);
        if ($raw === '') {
            return $fallback ? asset($fallback) : null;
        }

        $resolvedFull = self::resolve($pathOrUrl, $fallback);
        foreach ($preferredWidths as $w) {
            $candidate = self::variant($pathOrUrl, (int) $w, $fallback);
            if ($candidate && $candidate !== $resolvedFull) {
                return $candidate;
            }
        }

        return $resolvedFull;
    }

    /**
     * Build a responsive srcset string using generated thumbnails plus full-resolution master.
     *
     * @param  array<int, int>  $widths
     */
    public static function srcset(?string $pathOrUrl, array $widths, int $fullWidth = 1000): string
    {
        $fullUrl = self::resolve($pathOrUrl);
        if (! $fullUrl) {
            return '';
        }

        $entries = [];
        foreach ($widths as $w) {
            $variantUrl = self::variant($pathOrUrl, (int) $w);
            if ($variantUrl && $variantUrl !== $fullUrl) {
                $entries[] = $variantUrl.' '.((int) $w).'w';
            }
        }

        if (empty($entries)) {
            return '';
        }

        $entries[] = $fullUrl.' '.$fullWidth.'w';

        return implode(', ', $entries);
    }
}
