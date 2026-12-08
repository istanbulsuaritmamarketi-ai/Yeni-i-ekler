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

        // Share settings globally to all views (Konsol komutlarını kilitlememesi için try-catch ile korunur)
        try {
            if (!app()->runningInConsole() || app()->runningUnitTests()) {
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

                    $themeKey = $settings['theme_preset'] ?? env('THEME', 'indigo');
                    $themePalette = config("theme.palettes.{$themeKey}", config('theme.palettes.indigo'));

                    View::share('siteSettings', $settings);
                    View::share('siteMode', env('SITE_MODE', 'core'));
                    View::share('currentTheme', $themePalette);
                    View::share('currentThemeKey', $themeKey);

                    if (Schema::hasTable('regions')) {
                        $turkeyLocations = \Illuminate\Support\Facades\Cache::remember('turkey_locations_all', 86400, function () {
                            return \App\Models\Region::where('is_active', true)
                                ->orderBy('city')
                                ->orderBy('name')
                                ->get(['id', 'city', 'name'])
                                ->groupBy('city')
                                ->map(fn($districts) => $districts->pluck('name', 'id')->toArray())
                                ->toArray();
                        });
                        View::share('turkeyLocations', $turkeyLocations);
                    }

                    if (Schema::hasTable('categories')) {
                        $navCategories = Category::where('is_active', true)
                            ->withCount(['products' => fn ($q) => $q->where('is_active', true)])
                            ->orderBy('sort_order')
                            ->orderBy('id')
                            ->get();
                        View::share('navCategories', $navCategories);
                    }
                } else {
                    $themeKey = env('THEME', 'indigo');
                    $themePalette = config("theme.palettes.{$themeKey}", config('theme.palettes.indigo'));

                    View::share('siteMode', env('SITE_MODE', 'core'));
                    View::share('currentTheme', $themePalette);
                    View::share('currentThemeKey', $themeKey);
                }
            }
        } catch (\Throwable $e) {
            // Veritabanı henüz oluşmamış veya bağlantı yapılandırılmamışsa artisan komutlarını kesintiye uğratma
        }

        if (app()->environment('production')) {
            URL::forceScheme('https');
        }

        Gate::define('manage-users', function ($user) {
            return in_array($user->role, ['superadmin', 'admin']);
        });
    }
}
