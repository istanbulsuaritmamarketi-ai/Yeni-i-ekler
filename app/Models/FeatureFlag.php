<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class FeatureFlag extends Model
{
    public const CACHE_KEY = 'tazebuketler.feature_flags.all';

    protected $fillable = [
        'key',
        'name',
        'description',
        'is_enabled',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_enabled' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return array<string, bool>
     */
    public static function allCached(): array
    {
        return Cache::remember(self::CACHE_KEY, now()->addHours(12), function (): array {
            if (! Schema::hasTable('feature_flags')) {
                return [];
            }

            return self::query()
                ->pluck('is_enabled', 'key')
                ->map(fn ($v) => (bool) $v)
                ->all();
        });
    }

    public static function enabled(string $key, bool $default = false): bool
    {
        $flags = self::allCached();

        return array_key_exists($key, $flags) ? $flags[$key] : $default;
    }

    public static function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    protected static function booted(): void
    {
        static::saved(fn () => self::clearCache());
        static::deleted(fn () => self::clearCache());
    }
}
