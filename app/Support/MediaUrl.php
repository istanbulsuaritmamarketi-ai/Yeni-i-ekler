<?php

namespace App\Support;

class MediaUrl
{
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

        $cleanPath = ltrim($path, '/');
        if (str_starts_with($cleanPath, 'storage/')) {
            $cleanPath = substr($cleanPath, strlen('storage/'));
        } elseif (str_starts_with($cleanPath, 'public/')) {
            $cleanPath = substr($cleanPath, strlen('public/'));
        }

        foreach (['storage/', 'images/', ''] as $prefix) {
            $relative = $prefix.$cleanPath;
            $fullPath = public_path($relative);
            if (file_exists($fullPath)) {
                $version = @filemtime($fullPath);

                return asset($relative).($version ? '?v='.$version : '');
            }
        }

        // Sunucuda public/storage sembolik bağlantısı kopuk veya devre dışıysa storage/app/public'ten sun
        $storagePath = storage_path('app/public/'.$cleanPath);
        if (is_file($storagePath)) {
            $version = @filemtime($storagePath);
            $url = \Illuminate\Support\Facades\Route::has('media.public')
                ? route('media.public', ['path' => $cleanPath])
                : url('/medya/'.$cleanPath);

            return $url.($version ? '?v='.$version : '');
        }

        return $fallback ? asset($fallback) : null;
    }
}
