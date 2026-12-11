<?php

namespace App\Providers;

use App\Models\Category;
use App\Models\Setting;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Vite::createAssetPathsUsing(function ($path, $secure = null) {
            return '/'.ltrim($path, '/');
        });

        // Cache invalidation: clear guest page cache & storefront caches whenever catalog/CMS data changes
        foreach ([
            \App\Models\Banner::class,
            \App\Models\Category::class,
            \App\Models\Faq::class,
            \App\Models\FeatureFlag::class,
            \App\Models\Gift::class,
            \App\Models\Page::class,
            \App\Models\Product::class,
            \App\Models\ProductImage::class,
            \App\Models\Region::class,
            \App\Models\Review::class,
            \App\Models\Setting::class,
        ] as $cacheModel) {
            $cacheModel::saved(fn () => \App\Http\Middleware\GuestPageCache::flushAll());
            $cacheModel::deleted(fn () => \App\Http\Middleware\GuestPageCache::flushAll());
        }

        // Lazy View::composer tied strictly to current Request object so multi-request test suites always get fresh data while GuestPageCache hits run 0 queries
        $lastRequestObjId = null;
        View::composer('*', function () use (&$lastRequestObjId): void {
            $reqObjId = app()->bound('request') ? spl_object_id(request()) : null;
            if ($reqObjId !== null && $lastRequestObjId === $reqObjId) {
                return;
            }
            $lastRequestObjId = $reqObjId;

            try {
                if (app()->runningInConsole() && ! app()->runningUnitTests()) {
                    return;
                }

                $resolveSettings = function (): array {
                    $settings = [];
                    if (Schema::hasTable('settings')) {
                        $settings = Setting::all()->pluck('value', 'key')->toArray();

                        // Eğer iletişim bilgileri boş veya eski/deneme değerleriyse resmi mağaza bilgilerini ata
                        $rawPhone = trim((string) ($settings['phone'] ?? ''));
                        if ($rawPhone === '' || str_contains($rawPhone, '555 55 55') || $rawPhone === '0501 379 82 36' || $rawPhone === '0850 300 34 34') {
                            $settings['phone'] = '+90 850 302 06 51';
                        }

                        $rawWhatsapp = preg_replace('/\D+/', '', (string) ($settings['whatsapp'] ?? ''));
                        if ($rawWhatsapp === '' || str_contains($rawWhatsapp, '5555555') || $rawWhatsapp === '905013798236') {
                            $settings['whatsapp'] = '908503020651';
                        } else {
                            $settings['whatsapp'] = $rawWhatsapp;
                        }

                        $rawEmail = trim((string) ($settings['email'] ?? ''));
                        if ($rawEmail === '' || str_contains($rawEmail, 'yigitdijital') || str_contains($rawEmail, 'destek@tazecicekler') || str_contains($rawEmail, 'destek@tazebuketler')) {
                            $settings['email'] = 'tazebuketler@gmail.com';
                        }

                        $rawAddress = trim((string) ($settings['address'] ?? ''));
                        if ($rawAddress === '' || str_contains($rawAddress, 'Bağdat Caddesi') || str_contains($rawAddress, 'Acıbadem Mah') || str_contains($rawAddress, 'Atatürk Cad')) {
                            $settings['address'] = 'Sultaniye Mah. Doğan Araslı Blv. No: 152 A, Esenyurt / İstanbul';
                        }

                        $rawCompany = trim((string) ($settings['company_name'] ?? ''));
                        if ($rawCompany === '' || $rawCompany === 'TazeBuketler.com' || str_contains($rawCompany, 'Taze Çiçekler') || str_contains($rawCompany, 'Su Arıtma')) {
                            $settings['company_name'] = 'Yunus Uzar — TazeBuketler.com';
                        }
                    }

                    $themeKey = $settings['theme_preset'] ?? env('THEME', 'indigo');
                    $themePalette = config("theme.palettes.{$themeKey}", config('theme.palettes.indigo'));

                    return [
                        'siteSettings' => $settings,
                        'themeKey' => $themeKey,
                        'themePalette' => $themePalette,
                    ];
                };

                $bootData = app()->runningUnitTests()
                    ? $resolveSettings()
                    : \Illuminate\Support\Facades\Cache::remember('tb_boot_settings_v2', 3600, $resolveSettings);

                if (! empty($bootData['siteSettings'])) {
                    View::share('siteSettings', $bootData['siteSettings']);
                }
                View::share('siteMode', env('SITE_MODE', 'core'));
                View::share('currentTheme', $bootData['themePalette']);
                View::share('currentThemeKey', $bootData['themeKey']);

                if (Schema::hasTable('categories')) {
                    $navCategories = Category::where('is_active', true)
                        ->withCount(['products' => fn ($q) => $q->where('is_active', true)])
                        ->orderBy('sort_order')
                        ->orderBy('id')
                        ->get();
                    View::share('navCategories', $navCategories);
                }
            } catch (\Throwable $e) {
                // Veritabanı henüz oluşmamış veya bağlantı yapılandırılmamışsa artisan komutlarını kesintiye uğratma
            }
        });

        if (app()->environment('production')) {
            URL::forceScheme('https');
        }

        Gate::define('manage-users', function ($user) {
            return in_array($user->role, ['superadmin', 'admin']);
        });
    }
}
