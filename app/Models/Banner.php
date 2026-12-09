<?php

namespace App\Models;

use App\Support\MediaUrl;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Banner extends Model
{
    use HasFactory;

    protected $guarded = [];

    public function getImageUrlAttribute(): string
    {
        if (empty($this->image_path)) {
            return asset('images/placeholder-flower.svg');
        }

        if (str_starts_with($this->image_path, 'http://') || str_starts_with($this->image_path, 'https://')) {
            return $this->image_path;
        }

        if (file_exists(public_path('storage/' . $this->image_path))) {
            return asset('storage/' . $this->image_path);
        }

        if (file_exists(public_path('images/' . $this->image_path))) {
            return asset('images/' . $this->image_path);
        }

        if (file_exists(public_path($this->image_path))) {
            return asset($this->image_path);
        }

        return asset('images/placeholder-flower.svg');
    }

    /**
     * Resolve custom banner image while overriding legacy studio-product cutouts with curated lifestyle photography.
     */
    public function resolveLifestyleUrl(string $fallbackPath): string
    {
        $path = trim((string) $this->image_path);
        if ($path === '' || str_starts_with($path, 'studio-products/') || str_starts_with($path, 'images/studio-products/')) {
            return asset($fallbackPath);
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        if (file_exists(public_path('storage/' . $path))) {
            return asset('storage/' . $path);
        }

        if (file_exists(public_path('images/' . $path))) {
            return asset('images/' . $path);
        }

        if (file_exists(public_path($path))) {
            return asset($path);
        }

        return asset($fallbackPath);
    }

    /**
     * Resolve smallest crisp banner src + responsive srcset for Lighthouse bandwidth savings.
     *
     * @param  array<int, int>  $widths
     * @return array{src: string, srcset: string}
     */
    public static function responsiveAttributes(?self $banner, string $fallbackPath, array $widths = [480, 720], int $fullWidth = 1280): array
    {
        $url = $banner ? $banner->resolveLifestyleUrl($fallbackPath) : asset($fallbackPath);
        $smallestWidth = $widths[0] ?? 480;
        $src = MediaUrl::variant($url, (int) $smallestWidth, $fallbackPath) ?: $url;
        $srcset = MediaUrl::srcset($url, $widths, $fullWidth);

        return [
            'src' => $src,
            'srcset' => $srcset,
        ];
    }
}
