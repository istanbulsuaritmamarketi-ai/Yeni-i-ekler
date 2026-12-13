<!DOCTYPE html>
<html lang="tr" class="scroll-smooth overflow-x-hidden max-w-full w-full">
<head>
    <meta charset="utf-8">
    <meta http-equiv="content-language" content="tr">
    <meta name="language" content="Turkish">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes">
    @stack('head')
    <!-- Self-Hosted Türkçe Figtree (2 Ağırlık: 400 + 700, 0 3. Parti Font İsteği) -->
    <link rel="preload" as="font" type="font/woff2" href="/fonts/figtree-latin-400.woff2" crossorigin>
    <link rel="preload" as="font" type="font/woff2" href="/fonts/figtree-latin-ext-400.woff2" crossorigin>
    <link rel="preload" as="font" type="font/woff2" href="/fonts/figtree-latin-700.woff2" crossorigin>
    <link rel="preload" as="font" type="font/woff2" href="/fonts/figtree-latin-ext-700.woff2" crossorigin>
    <meta name="HandheldFriendly" content="true">
    <meta name="MobileOptimized" content="width">
    <meta name="theme-color" content="#ab1c52">
    <meta name="format-detection" content="telephone=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    @php
        $seoTitleSetting = trim((string) ($siteSettings['seo_title'] ?? ''));
        $siteTitleSetting = trim((string) ($siteSettings['site_title'] ?? ''));
        $pageTitle = $title ?? ($seoTitleSetting !== '' ? $seoTitleSetting : ($siteTitleSetting !== '' ? $siteTitleSetting : 'TazeBuketler.com — Taze Çiçekler & En Uygun Buketler'));
        $rawDesc = trim((string) ($description ?? ($siteSettings['seo_description'] ?? ($siteSettings['site_slogan'] ?? ''))));
        $pageDescription = mb_strlen($rawDesc) >= 120
            ? $rawDesc
            : 'Taze buket, en uygun çiçekler ve en uygun buketler TazeBuketler.com\'da! Gül, orkide ve papatyalar aynı gün ücretsiz teslimat ve foto onayıyla kapıda.';
        $metaKeywords = trim((string) ($siteSettings['seo_keywords'] ?? ''));
        $metaRobots = trim((string) ($siteSettings['seo_robots'] ?? '')) ?: 'index, follow';
        $canonicalUrl = $canonical ?? url()->current();
        $ogImage = $image ?? asset('images/logo.png');
        $businessPhone = $siteSettings['phone'] ?? '+90 850 302 06 51';
        $businessWhatsapp = preg_replace('/\D+/', '', (string) ($siteSettings['whatsapp'] ?? '908503020651')) ?: '908503020651';
        $businessWhatsappChatUrl = 'https://wa.me/' . $businessWhatsapp . '?text=' . rawurlencode('Merhaba, TazeBuketler.com üzerinden çiçek siparişi ve destek almak istiyorum.');
        $businessEmail = $siteSettings['email'] ?? 'tazebuketler@gmail.com';
        $businessCompany = trim((string) ($siteSettings['company_name'] ?? '')) ?: 'Yunus Uzar — TazeBuketler.com';
        $businessAddress = trim((string) ($siteSettings['address'] ?? '')) ?: 'Sultaniye Mah. Doğan Araslı Blv. No: 152 A, Esenyurt / İstanbul';
        $instagramUrl = $siteSettings['instagram_url'] ?? 'https://instagram.com/tazebuketler';

        $googleVerification = \App\Services\TrackingService::sanitizeMetaToken($siteSettings['google_verification'] ?? null);
        $yandexVerification = \App\Services\TrackingService::sanitizeMetaToken($siteSettings['yandex_verification'] ?? null);
        $bingVerification = \App\Services\TrackingService::sanitizeMetaToken($siteSettings['bing_verification'] ?? null);

        $googleAdsId = \App\Services\TrackingService::normalizeAdsId(
            array_key_exists('google_ads_id', $siteSettings ?? []) ? ($siteSettings['google_ads_id'] ?? '') : env('GOOGLE_ADS_ID', '')
        );
        $ga4Id = trim((string) ($siteSettings['google_analytics_id'] ?? ''));
        $gtmId = trim((string) ($siteSettings['gtm_id'] ?? ''));
        $metaPixelId = preg_replace('/\D+/', '', (string) ($siteSettings['meta_pixel_id'] ?? ''));
        $clarityId = \App\Services\TrackingService::sanitizeClarityId($siteSettings['clarity_id'] ?? '');
        $customScriptSlots = \App\Services\TrackingService::renderCustomScripts($siteSettings ?? []);

        $adsConvPurchase = \App\Services\TrackingService::formatConversionTarget($googleAdsId, $siteSettings['google_ads_purchase_label'] ?? null);
        $adsConvAddToCart = \App\Services\TrackingService::formatConversionTarget($googleAdsId, $siteSettings['google_ads_add_to_cart_label'] ?? null);
        $adsConvBeginCheckout = \App\Services\TrackingService::formatConversionTarget($googleAdsId, $siteSettings['google_ads_begin_checkout_label'] ?? null);
        $adsConvWhatsapp = \App\Services\TrackingService::formatConversionTarget($googleAdsId, $siteSettings['google_ads_whatsapp_label'] ?? null);
        $adsConvPhone = \App\Services\TrackingService::formatConversionTarget($googleAdsId, $siteSettings['google_ads_phone_label'] ?? null);
        $primaryGtagId = $ga4Id !== '' ? $ga4Id : $googleAdsId;
    @endphp

    <title>{{ $pageTitle }}</title>
    <meta name="description" content="{{ $pageDescription }}">
    @if($metaKeywords !== '')
        <meta name="keywords" content="{{ $metaKeywords }}">
    @endif
    <meta name="robots" content="{{ $metaRobots }}">
    <link rel="canonical" href="{{ $canonicalUrl }}">
    @if($googleVerification)
        <meta name="google-site-verification" content="{{ $googleVerification }}">
    @endif
    @if($yandexVerification)
        <meta name="yandex-verification" content="{{ $yandexVerification }}">
    @endif
    @if($bingVerification)
        <meta name="msvalidate.01" content="{{ $bingVerification }}">
    @endif
    @php $fbDomainVerification = trim((string) ($siteSettings['facebook_domain_verification'] ?? 'gyds0mmaz6hne9rtapr6jvqhv0xd9v')); @endphp
    @if($fbDomainVerification !== '')
        <meta name="facebook-domain-verification" content="{{ $fbDomainVerification }}" />
    @endif

    <!-- Favicon & Brand Icons -->
    @php $favVer = file_exists(public_path('favicon.ico')) ? filemtime(public_path('favicon.ico')) : time(); @endphp
    <link rel="icon" type="image/x-icon" href="/favicon.ico?v={{ $favVer }}">
    <link rel="shortcut icon" type="image/x-icon" href="/favicon.ico?v={{ $favVer }}">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg?v={{ $favVer }}">
    <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png?v={{ $favVer }}">
    <link rel="icon" type="image/png" sizes="16x16" href="/favicon-16x16.png?v={{ $favVer }}">
    <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png?v={{ $favVer }}">
    <link rel="manifest" href="/site.webmanifest?v={{ $favVer }}">

    <!-- Open Graph -->
    <meta property="og:locale" content="tr_TR">
    <meta property="og:type" content="website">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ $pageDescription }}">
    <meta property="og:url" content="{{ $canonicalUrl }}">
    <meta property="og:site_name" content="TazeBuketler.com">
    <meta property="og:image" content="{{ $ogImage }}">

    <!-- Twitter Card -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $pageTitle }}">
    <meta name="twitter:description" content="{{ $pageDescription }}">
    <meta name="twitter:image" content="{{ $ogImage }}">

    <!-- Global Organization, LocalBusiness (Florist) & WebSite Schema.org JSON-LD -->
    @php
        $globalSchema = [
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => ['Florist', 'LocalBusiness', 'Organization'],
                    '@id' => url('/') . '/#organization',
                    'name' => 'TazeBuketler.com',
                    'legalName' => $businessCompany,
                    'url' => url('/'),
                    'logo' => [
                        '@type' => 'ImageObject',
                        'url' => asset('images/logo-badge.png'),
                    ],
                    'image' => asset('images/banners/hero-main.webp'),
                    'description' => $pageDescription,
                    'telephone' => '+' . ltrim($businessWhatsapp, '+'),
                    'email' => $businessEmail,
                    'address' => [
                        '@type' => 'PostalAddress',
                        'streetAddress' => $businessAddress,
                        'addressLocality' => 'Esenyurt',
                        'addressRegion' => 'İstanbul',
                        'addressCountry' => 'TR',
                    ],
                    'openingHoursSpecification' => [
                        '@type' => 'OpeningHoursSpecification',
                        'dayOfWeek' => ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'],
                        'opens' => '08:00',
                        'closes' => '23:00',
                    ],
                    'sameAs' => [$instagramUrl],
                ],
                [
                    '@type' => 'WebSite',
                    '@id' => url('/') . '/#website',
                    'url' => url('/'),
                    'name' => 'TazeBuketler.com',
                    'alternateName' => ['Taze Buket', 'Taze Buketler', 'TazeBuketler'],
                    'inLanguage' => 'tr-TR',
                    'publisher' => ['@id' => url('/') . '/#organization'],
                    'potentialAction' => [
                        '@type' => 'SearchAction',
                        'target' => route('products.index') . '?search={search_term_string}',
                        'query-input' => 'required name=search_term_string',
                    ],
                ],
            ],
        ];
    @endphp
    <script type="application/ld+json">{!! json_encode($globalSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>

    <!-- CSS Variables & Theme Styles -->
    <style>
        [x-cloak] { display: none !important; }
        :root {
            --color-primary: #ab1c52;
            --color-primary-hover: #8e1442;
            --color-primary-light: #fdf2f6;
            --color-primary-dark: #6b0d30;
            --color-secondary: #1d553c;
            --color-secondary-hover: #16422f;
            --color-secondary-light: #f2f7f4;
            --color-accent: #1d553c;
            --color-accent-hover: #16422f;
            --color-accent-light: #e2ede6;
        }
        body {
            font-family: 'Figtree', 'Figtree Fallback', system-ui, -apple-system, sans-serif;
            color: #18201a;
            background-color: #fbf9fa;
            overflow-x: clip;
            max-width: 100vw;
            -webkit-font-smoothing: antialiased;
        }
        .bg-theme-primary { background-color: var(--color-primary) !important; }
        .bg-theme-primary-hover:hover { background-color: var(--color-primary-hover) !important; }
        .text-theme-primary { color: var(--color-primary) !important; }
        .border-theme-primary { border-color: var(--color-primary) !important; }
        .bg-theme-light { background-color: var(--color-primary-light) !important; }
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
    </style>

    @php
        $isHomeRoute = request()->routeIs('home');
        $useViteHot = is_file(public_path('hot'));
        $viteCssInline = null;
        $viteJsSrc = null;
        if (! $useViteHot && is_file(public_path('build/manifest.json'))) {
            static $tbManifestCache = null;
            static $tbCssCache = [];
            if ($tbManifestCache === null) {
                $tbManifestCache = json_decode((string) @file_get_contents(public_path('build/manifest.json')), true) ?: [];
            }
            $preferredCssEntries = $isHomeRoute
                ? ['resources/css/home.css', 'resources/css/storefront.css', 'resources/css/app.css']
                : ['resources/css/storefront.css', 'resources/css/app.css'];
            $cssRel = null;
            foreach ($preferredCssEntries as $entryKey) {
                if (! empty($tbManifestCache[$entryKey]['file'])) {
                    $cssRel = $tbManifestCache[$entryKey]['file'];
                    break;
                }
            }
            $jsRel = $tbManifestCache['resources/js/app.js']['file'] ?? null;
            if ($cssRel) {
                if (! array_key_exists($cssRel, $tbCssCache)) {
                    $fullCss = public_path('build/' . $cssRel);
                    $tbCssCache[$cssRel] = is_file($fullCss) ? (@file_get_contents($fullCss) ?: null) : null;
                }
                $viteCssInline = $tbCssCache[$cssRel];
            }
            if ($jsRel && is_file(public_path('build/' . $jsRel))) {
                $viteJsSrc = '/build/' . $jsRel;
            }
        }
        $faFile = ($isHomeRoute && is_file(public_path('css/fa-home.min.css')))
            ? public_path('css/fa-home.min.css')
            : public_path('css/fa-subset.min.css');
        $faSubsetCss = is_file($faFile) ? @file_get_contents($faFile) : null;
    @endphp
    @if($faSubsetCss)
        <style>{!! $faSubsetCss !!}</style>
    @endif
    @if(! $useViteHot && $viteCssInline && $viteJsSrc)
        <style>{!! $viteCssInline !!}</style>
        <script type="module" src="{{ $viteJsSrc }}"></script>
    @else
        @vite([$isHomeRoute ? 'resources/css/home.css' : 'resources/css/storefront.css', 'resources/js/app.js'])
    @endif

    <!-- Google Tag (gtag.js / GTM), Meta Pixel & Dönüşüm Yapılandırması (Etkileşim/Idle Ertelemeli — Sıfır TBT Etkisi) -->
    @php
        $eagerTracking = request()->routeIs('cart.*', 'checkout.*', 'paytr.*', 'order.*');
    @endphp
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        window.tbTagConfig = @js([
            'adsId' => $googleAdsId,
            'ga4Id' => $ga4Id,
            'gtmId' => $gtmId,
            'pixelId' => $metaPixelId,
            'clarityId' => $clarityId,
            'collectUrl' => route('api.analytics.collect'),
            'conversions' => [
                'purchase' => $adsConvPurchase,
                'add_to_cart' => $adsConvAddToCart,
                'begin_checkout' => $adsConvBeginCheckout,
                'whatsapp' => $adsConvWhatsapp,
                'phone' => $adsConvPhone,
            ],
        ]);
        @if($gtmId !== '' || $primaryGtagId !== '' || $metaPixelId !== '' || $clarityId !== '')
        (function(){
            @if($primaryGtagId !== '' && ($gtmId === '' || $googleAdsId !== ''))
                gtag('js', new Date());
                @if($gtmId === '' && $ga4Id !== '')
                    gtag('config', @js($ga4Id));
                @endif
                @if($googleAdsId !== '' && ($gtmId !== '' || $googleAdsId !== $ga4Id))
                    gtag('config', @js($googleAdsId), { 'allow_enhanced_conversions': true });
                @endif
            @endif
            @if($metaPixelId !== '')
                if (!window.fbq) {
                    var n = window.fbq = function(){ n.callMethod ? n.callMethod.apply(n, arguments) : n.queue.push(arguments); };
                    if (!window._fbq) window._fbq = n;
                    n.push = n; n.loaded = true; n.version = '2.0'; n.queue = [];
                }
                fbq('init', @js($metaPixelId));
                fbq('track', 'PageView');
            @endif
            @if($clarityId !== '')
                window.clarity = window.clarity || function(){ (window.clarity.q = window.clarity.q || []).push(arguments); };
            @endif
            var loaded = false;
            function injectScript(src) {
                var s = document.createElement('script');
                s.async = true;
                s.src = src;
                document.head.appendChild(s);
            }
            function bootThirdPartyTags() {
                if (loaded) return;
                loaded = true;
                @if($gtmId !== '')
                    window.dataLayer.push({'gtm.start': new Date().getTime(), event: 'gtm.js'});
                    injectScript('https://www.googletagmanager.com/gtm.js?id={{ urlencode($gtmId) }}');
                @endif
                @if($gtmId === '' && $primaryGtagId !== '')
                    injectScript('https://www.googletagmanager.com/gtag/js?id={{ urlencode($primaryGtagId) }}');
                @elseif($gtmId !== '' && $googleAdsId !== '')
                    injectScript('https://www.googletagmanager.com/gtag/js?id={{ urlencode($googleAdsId) }}');
                @endif
                @if($metaPixelId !== '')
                    injectScript('https://connect.facebook.net/en_US/fbevents.js');
                @endif
                @if($clarityId !== '')
                    injectScript('https://www.clarity.ms/tag/{{ urlencode($clarityId) }}');
                @endif
            }
            window.tbBootThirdPartyTags = bootThirdPartyTags;
            @if($eagerTracking)
                bootThirdPartyTags();
            @else
                var evts = ['pointerdown', 'touchstart', 'keydown', 'scroll', 'mousemove'];
                var onInteract = function() {
                    evts.forEach(function(ev){ window.removeEventListener(ev, onInteract, { passive: true }); });
                    bootThirdPartyTags();
                };
                evts.forEach(function(ev){ window.addEventListener(ev, onInteract, { once: true, passive: true }); });
                window.addEventListener('load', function(){ setTimeout(bootThirdPartyTags, 4000); }, { once: true });
            @endif
        })();
        @endif
    </script>
    @if($customScriptSlots['head'] !== '')
        {!! $customScriptSlots['head'] !!}
    @endif
</head>
<body class="font-sans antialiased text-slate-800 bg-[#fbf9fa] flex flex-col min-h-screen overflow-x-hidden w-full max-w-full pb-16 lg:pb-0"
      x-data="{
          mobileOpen: false,
          drawerLevel: 'root',
          cartDrawer: false,
          promoBanner: true,
          searchOpen: false,
          mobileSearchOpen: false,
          searchQuery: @js(request('search', '')),
          searchLoading: false,
          searchLoaded: false,
          popularTerms: @js(\App\Services\CatalogFilterService::POPULAR_SEARCH_TERMS),
          previewProducts: [],
          searchTimer: null,
          openSearch() {
              this.searchOpen = true;
              if (!this.searchLoaded) {
                  this.fetchPreview();
              }
          },
          openMobileSearch() {
              this.mobileSearchOpen = true;
              if (!this.searchLoaded) {
                  this.fetchPreview();
              }
          },
          schedulePreview() {
              clearTimeout(this.searchTimer);
              this.searchTimer = setTimeout(() => this.fetchPreview(), 250);
          },
          async fetchPreview() {
              this.searchLoading = true;
              try {
                  const res = await fetch('{{ route('api.searchPreview') }}?q=' + encodeURIComponent(this.searchQuery || ''));
                  if (res.ok) {
                      const data = await res.json();
                      this.popularTerms = data.popular_terms || this.popularTerms;
                      this.previewProducts = data.products || [];
                      this.searchLoaded = true;
                  }
              } catch (e) {}
              this.searchLoading = false;
          },
          formatPrice(val) {
              return Number(val || 0).toLocaleString('tr-TR');
          }
      }"
      x-init="$store.location.initFromServer(@js([
          'region_id' => session('flower_delivery.region_id'),
          'label' => session('flower_delivery.recipient_district'),
          'city' => session('flower_delivery.city'),
          'district' => session('flower_delivery.district'),
      ]))"
      @click.away="searchOpen = false">
    @if($gtmId !== '')
        <noscript><iframe src="https://www.googletagmanager.com/ns.html?id={{ urlencode($gtmId) }}" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
    @endif
    @if($customScriptSlots['body_start'] !== '')
        {!! $customScriptSlots['body_start'] !!}
    @endif

    <!-- EN ÜST NANE YEŞİLİ DUYURU ŞERİDİ -->
    <div x-show="promoBanner" class="bg-emerald-100/90 border-b border-emerald-200 text-emerald-950 text-[11px] sm:text-xs font-bold px-3 py-2 min-h-[34px] flex items-center relative z-40">
        <div class="max-w-[1720px] mx-auto flex items-center justify-center gap-2 pr-6 text-center">
            <span>{{ $siteSettings['announcement_bar_text'] ?? 'Aynı Gün Hızlı Teslimat & Fotoğraflı Buket Onayı — Taze Buketler Güvencesiyle' }}</span>
            <a href="{{ route('products.index', ['badge' => 'AYNI GÜN']) }}" class="underline font-black text-emerald-900 hover:text-rose-700 whitespace-nowrap">
                Fırsatları Gör &rarr;
            </a>
        </div>
        <button type="button" @click="promoBanner = false" aria-label="Duyuruyu kapat"
                class="absolute right-2 sm:right-4 top-1/2 -translate-y-1/2 text-emerald-800 hover:text-emerald-950 p-1 text-xs cursor-pointer">
            <i class="fas fa-times"></i>
        </button>
    </div>

    <!-- ANA HEADER & ARAMA & SEPET ALANI -->
    <header class="bg-white shadow-xs sticky top-0 z-40 border-b border-rose-100 w-full max-w-full">
        <div class="max-w-[1720px] mx-auto px-3 sm:px-6 lg:px-8 xl:px-12 w-full">
            <div class="flex justify-between items-center h-16 sm:h-[74px] gap-2 sm:gap-4 w-full">
                
                <!-- Mobil Sol Hamburger + Logo (Logo asla sıkışmaz: shrink-0) -->
                <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                    <button type="button" @click="mobileOpen = true; drawerLevel = 'root'"
                            class="inline-flex lg:hidden items-center justify-center p-2 rounded-md text-slate-700 bg-slate-100 hover:bg-slate-200 transition shrink-0"
                            aria-label="Menü">
                        <i class="fas fa-bars text-base"></i>
                    </button>

                    <a href="{{ route('home') }}" class="flex items-center gap-2 sm:gap-2.5 group shrink-0">
                        @php
                            $headerLogoSrc = file_exists(public_path('images/logo-badge.webp'))
                                ? asset('images/logo-badge.webp') . '?v=' . (@filemtime(public_path('images/logo-badge.webp')) ?: 4)
                                : asset('images/logo-badge.png') . '?v=' . (@filemtime(public_path('images/logo-badge.png')) ?: 4);
                        @endphp
                        <img src="{{ $headerLogoSrc }}" alt="" aria-hidden="true" width="40" height="40" class="w-9 h-9 sm:w-10 sm:h-10 rounded-md shadow-xs shrink-0 transition-transform duration-150 group-hover:scale-105 object-contain">
                        <div class="shrink-0">
                            <span class="text-base sm:text-xl xl:text-2xl font-black text-forest-700 tracking-tight block leading-none whitespace-nowrap">Taze<span class="text-rose-600 font-extrabold italic">Buketler</span><span class="text-forest-600 text-xs sm:text-sm font-bold">.com</span></span>
                            <span class="text-[10px] font-semibold text-slate-600 tracking-wider uppercase block mt-0.5 whitespace-nowrap hidden xl:block">Aynı Gün Taze Çiçek &amp; Hediye</span>
                        </div>
                    </a>
                </div>

                <!-- Akıllı Çiçek Arama Çubuğu & Açılır Panel (Desktop) -->
                <div class="flex-1 min-w-0 max-w-sm lg:max-w-md xl:max-w-xl mx-1.5 sm:mx-2 lg:mx-3 hidden sm:block relative" @click.away="searchOpen = false">
                    <form action="{{ route('products.index') }}" method="GET" class="relative group">
                        <input type="text" name="search" x-model="searchQuery"
                               @focus="openSearch()" @input="schedulePreview()"
                               autocomplete="off"
                               placeholder="Çiçek veya buket ara..."
                               class="w-full pl-10 pr-16 py-2.5 rounded-full border-2 border-slate-200 bg-slate-50 focus:bg-white text-xs sm:text-sm font-medium focus:outline-none focus:border-rose-500 transition-all">
                        <div class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 group-focus-within:text-rose-600 transition-colors">
                            <i class="fas fa-search text-sm"></i>
                        </div>
                        <button type="submit"
                                class="absolute right-1.5 top-1/2 -translate-y-1/2 bg-rose-600 hover:bg-rose-700 text-white font-black text-xs px-4 py-2 rounded-full transition-all cursor-pointer">
                            Ara
                        </button>
                    </form>

                    <!-- AKILLI ARAMA DROPDOWN PANELİ (Lazy-mounted on focus) -->
                    <template x-if="searchOpen">
                    <div class="absolute left-0 right-0 top-full mt-2 bg-white border border-slate-200 rounded-md shadow-2xl p-4 z-50 space-y-4">
                        <!-- Popüler Aramalar -->
                        <div>
                            <div class="text-[11px] font-black uppercase tracking-wider text-slate-600 mb-2">Popüler Aramalar</div>
                            <div class="flex flex-wrap gap-1.5">
                                <template x-for="term in popularTerms" :key="term">
                                    <a :href="'{{ route('products.index') }}?search=' + encodeURIComponent(term)"
                                       class="px-3 py-1 bg-slate-100 hover:bg-rose-50 text-slate-700 hover:text-rose-700 rounded-full text-xs font-bold transition">
                                        <i class="fas fa-search text-[10px] mr-1 text-slate-500"></i>
                                        <span x-text="term"></span>
                                    </a>
                                </template>
                            </div>
                        </div>

                        <!-- Son Gezdiğin Ürünler (localStorage) -->
                        <div x-show="$store.recent.items.length > 0" class="pt-3 border-t border-slate-100">
                            <div class="text-[11px] font-black uppercase tracking-wider text-slate-600 mb-2">Son Gezdiğin Ürünler</div>
                            <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5">
                                <template x-for="rec in $store.recent.items.slice(0, 3)" :key="'rec-' + rec.id">
                                    <a :href="rec.url" class="flex items-center gap-2.5 p-2 border border-slate-200 rounded-sm hover:border-rose-400 transition bg-white">
                                        <img :src="rec.image_url" alt="" aria-hidden="true" width="44" height="44" loading="lazy" decoding="async" class="w-11 h-11 object-contain rounded-sm shrink-0 bg-slate-50">
                                        <div class="min-w-0">
                                            <div class="text-[11px] font-bold text-slate-800 line-clamp-1" x-text="rec.name"></div>
                                            <div class="flex items-center gap-1.5 mt-0.5">
                                                <span x-show="rec.discount_percent" class="text-[9px] font-black bg-rose-600 text-white px-1 py-0.5 rounded-sm" x-text="'-%' + rec.discount_percent"></span>
                                                <span class="text-xs font-black text-rose-600" x-text="'₺' + formatPrice(rec.effective_price)"></span>
                                            </div>
                                        </div>
                                    </a>
                                </template>
                            </div>
                        </div>

                        <!-- Popüler / Eşleşen Ürünler -->
                        <div class="pt-3 border-t border-slate-100">
                            <div class="flex items-center justify-between mb-2">
                                <span class="text-[11px] font-black uppercase tracking-wider text-slate-600"
                                      x-text="searchQuery.trim().length >= 2 ? 'Eşleşen Çiçekler' : 'Popüler Çiçekler'"></span>
                                <a href="{{ route('products.index') }}" class="text-[11px] font-bold text-rose-600 hover:underline">Tümünü Gör &rarr;</a>
                            </div>

                            <div x-show="searchLoading" class="py-4 text-center text-xs text-slate-600">
                                <i class="fas fa-spinner fa-spin mr-1"></i> Yükleniyor...
                            </div>

                            <div x-show="!searchLoading && previewProducts.length === 0" class="py-3 text-center text-xs text-slate-600">
                                Arama sonucu bulunamadı.
                            </div>

                            <div x-show="!searchLoading && previewProducts.length > 0" class="flex gap-2.5 overflow-x-auto pb-1 no-scrollbar">
                                <template x-for="item in previewProducts" :key="'prev-' + item.id">
                                    <a :href="item.url" class="w-36 shrink-0 border border-slate-200 hover:border-rose-400 rounded-sm p-2 bg-white transition flex flex-col justify-between">
                                        <div class="aspect-square bg-white rounded-sm overflow-hidden mb-1.5 relative">
                                            <img :src="item.image_url" alt="" aria-hidden="true" width="64" height="64" loading="lazy" decoding="async" class="w-full h-full object-contain">
                                        </div>
                                        <div>
                                            <div class="text-[11px] font-bold text-slate-800 line-clamp-2 leading-snug" x-text="item.name"></div>
                                            <div class="mt-1 flex items-baseline gap-1.5">
                                                <span x-show="item.campaign_price" class="text-[10px] text-slate-600 line-through" x-text="'₺' + formatPrice(item.price)"></span>
                                                <span class="text-xs font-black text-rose-600" x-text="'₺' + formatPrice(item.effective_price)"></span>
                                            </div>
                                        </div>
                                    </a>
                                </template>
                            </div>
                        </div>
                    </div>
                    </template>
                </div>

                <!-- Sağ Aksiyonlar: Teslimat Yeri, Takip, Favoriler, Giriş & Sepet -->
                <div class="flex items-center gap-1 sm:gap-2 shrink-0">

                    <!-- Teslimat Konumu Seçici Rozeti (Header) -->
                    <button type="button" @click="$dispatch('open-location-modal')"
                            class="hidden lg:flex items-center gap-1.5 px-2.5 py-2 rounded-md border border-emerald-200 bg-emerald-50/70 hover:bg-emerald-100/80 text-emerald-900 text-xs font-bold transition max-w-[135px] xl:max-w-[165px] cursor-pointer"
                            title="Teslimat Konumu Seçin (Mahalle, Hastane, AVM, İlçe)">
                        <i class="fas fa-map-marker-alt text-rose-600 shrink-0"></i>
                        <span class="truncate" x-text="$store.location.label || 'Teslimat Yeri'">Teslimat Yeri</span>
                        <i class="fas fa-chevron-down text-[9px] text-emerald-700 shrink-0"></i>
                    </button>

                    <!-- Sipariş Takip -->
                    <a href="{{ route('order.track') }}" class="hidden md:flex items-center gap-1.5 px-2 py-2 rounded-md hover:bg-slate-100 text-slate-700 text-xs font-bold transition" title="Sipariş Takibi">
                        <i class="fas fa-truck text-rose-600"></i>
                        <span class="hidden 2xl:inline">Sipariş Takip</span>
                    </a>

                    <!-- Favorilerim (Inline SVG kalp — fa-regular fontunu tamamen kaldırır) -->
                    <a href="{{ route('favorites.index') }}" class="relative flex items-center gap-1.5 p-2 rounded-md hover:bg-slate-100 text-slate-700 text-xs font-bold transition" title="Favorilerim">
                        <svg class="w-4 h-4 text-rose-600 shrink-0" viewBox="0 0 24 24" :fill="$store.favorites.count > 0 ? 'currentColor' : 'none'" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg>
                        <span class="hidden 2xl:inline">Favoriler</span>
                        <span x-show="$store.favorites.count > 0" x-cloak x-text="$store.favorites.count"
                              class="inline-flex items-center justify-center min-w-[18px] h-[18px] px-1 text-[10px] font-black text-white bg-rose-600 rounded-full"></span>
                    </a>

                    <!-- Admin / Giriş Butonları -->
                    @auth
                        @if(auth()->user()->is_admin || in_array(auth()->user()->role, ['admin', 'superadmin']))
                            <a href="{{ route('dashboard') }}" class="flex items-center gap-1.5 p-2 sm:px-3 sm:py-2 bg-slate-900 hover:bg-slate-800 text-white rounded-xl sm:rounded-2xl text-xs font-extrabold transition shadow-sm shrink-0" title="Yönetim Paneli">
                                <i class="fas fa-shield-alt text-amber-400"></i>
                                <span class="hidden xl:inline">Yönetim</span>
                            </a>
                        @else
                            <a href="{{ route('customer.account') }}" class="flex items-center gap-1.5 p-2 sm:px-3 sm:py-2 bg-rose-50 hover:bg-rose-100 text-rose-900 rounded-xl sm:rounded-2xl text-xs font-extrabold transition shrink-0" title="Hesabım">
                                <i class="fas fa-user text-rose-600"></i>
                                <span class="hidden xl:inline">Hesabım</span>
                            </a>
                        @endif

                        <!-- Güvenli Çıkış Butonu (Hem GET hem POST garantili) -->
                        <a href="{{ route('logout') }}" 
                           onclick="event.preventDefault(); document.getElementById('frontend-header-logout-form').submit();"
                           class="flex items-center gap-1.5 p-2 sm:px-3 sm:py-2 rounded-xl sm:rounded-2xl bg-red-50 hover:bg-red-100 text-red-600 border border-red-200 shadow-2xs text-xs font-black transition shrink-0 active:scale-95"
                           title="Güvenli Çıkış Yap">
                            <i class="fas fa-power-off text-xs"></i>
                            <span class="hidden xl:inline">Çıkış</span>
                        </a>
                        <form id="frontend-header-logout-form" method="POST" action="{{ route('logout') }}" class="hidden">
                            @csrf
                        </form>
                    @else
                        <a href="{{ route('login') }}" class="flex items-center gap-1.5 p-2 sm:px-3 sm:py-2 rounded-xl sm:rounded-2xl hover:bg-slate-100 text-slate-700 text-xs font-bold transition shrink-0" title="Giriş Yap">
                            <i class="fas fa-user-circle text-slate-500 text-base"></i>
                            <span class="hidden xl:inline">Giriş Yap</span>
                        </a>
                    @endauth

                    <!-- Sepet İkonu & Mini Drawer Tetikleyici -->
                    @php 
                        $cartItems = session()->get('cart', []);
                        $cartTotalCount = 0;
                        $cartSubtotal = 0;
                        foreach($cartItems as $cItem) {
                            $cartTotalCount += $cItem['quantity'];
                            $cartSubtotal += $cItem['price'] * $cItem['quantity'];
                        }
                    @endphp
                    <a href="{{ route('cart.index') }}" 
                       class="relative p-2 sm:px-4 sm:py-2.5 bg-rose-600 hover:bg-rose-700 text-white rounded-xl sm:rounded-2xl shadow-md shadow-rose-600/20 transition-all flex items-center gap-2 group shrink-0" title="Sepetim">
                        <i class="fas fa-shopping-bag text-base"></i>
                        <span class="hidden sm:inline text-xs font-black">Sepetim</span>
                        <span data-cart-badge
                              class="{{ $cartTotalCount > 0 ? 'inline-flex' : 'hidden' }} absolute -top-1 -right-1 sm:static items-center justify-center min-w-[16px] h-4 sm:w-auto sm:h-auto sm:px-2 sm:py-0.5 text-[10px] sm:text-[11px] font-black text-rose-700 bg-white rounded-full shadow-xs">
                            {{ $cartTotalCount }}
                        </span>
                    </a>
                </div>
            </div>

            <!-- Tam Genişlik Sabit Yükseklikli En Çok Arananlar Şeridi (CLS = 0, Sunucu Render) -->
            <div class="hidden lg:flex items-center justify-center flex-nowrap overflow-x-auto no-scrollbar whitespace-nowrap gap-x-2.5 h-8 text-[11px] border-t border-slate-100/80">
                <span class="font-bold text-slate-600 shrink-0">En çok arananlar:</span>
                @foreach(\App\Services\CatalogFilterService::POPULAR_SEARCH_TERMS as $term)
                    <a href="{{ route('products.index', ['search' => $term]) }}"
                       class="px-2 py-0.5 rounded-full bg-slate-50 hover:bg-rose-50 text-slate-700 hover:text-rose-700 border border-slate-200/80 hover:border-rose-200 font-semibold transition shrink-0">{{ $term }}</a>
                @endforeach
            </div>

            <!-- Mobil Arama Kutusu (Tam Ekran Arama Çekmecesini Açar) -->
            <div class="pb-3 px-0.5 block sm:hidden w-full">
                <button type="button" @click="openMobileSearch()"
                        class="w-full flex items-center gap-2.5 pl-3.5 pr-4 py-2 rounded-full border border-slate-200 bg-slate-50 text-xs font-medium text-slate-600 text-left">
                    <i class="fas fa-search text-rose-600 text-xs"></i>
                    <span class="truncate" x-text="searchQuery ? searchQuery : 'Çiçek, buket veya kategori ara...'"></span>
                </button>
            </div>
        </div>

        <!-- ÇİÇEK KATEGORİ GEZİNTİ ŞERİDİ (Admin Kategorileri + Akıllı Arama Menüsü) -->
        @php
            $activeNavCats = ($navCategories ?? null) instanceof \Illuminate\Support\Collection
                ? $navCategories
                : \App\Models\Category::query()
                    ->where('is_active', true)
                    ->withCount(['products' => fn ($q) => $q->where('is_active', true)])
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->get();

            $navBySlug = $activeNavCats->keyBy('slug');
            $headerCategories = $activeNavCats->where('show_in_header', true)->values();

            $resolveCatUrl = fn (string $slug, array $fallbackParams = []) => $navBySlug->has($slug)
                ? route('category.show', $slug)
                : route('products.index', $fallbackParams);

            $resolveCatImg = fn (string $slug, string $fallbackPath) => $navBySlug->has($slug)
                ? $navBySlug->get($slug)->thumb_url
                : \App\Support\MediaUrl::bestVariant($fallbackPath, [96, 160]);

            $allMenuLinks = [
                ['label' => 'Sevgi & Aşk', 'url' => route('products.index', ['occasions' => ['ask']]), 'img' => \App\Support\MediaUrl::bestVariant('images/studio-products/s105.webp', [96, 160])],
                ['label' => 'Doğum Günü & Bebek', 'url' => route('products.index', ['occasions' => ['dogum-gunu']]), 'img' => \App\Support\MediaUrl::bestVariant('images/studio-products/s107.webp', [96, 160])],
                ['label' => 'Geçmiş Olsun', 'url' => route('products.index', ['occasions' => ['gecmis-olsun']]), 'img' => \App\Support\MediaUrl::bestVariant('images/studio-products/s103.webp', [96, 160])],
                ['label' => 'Yeni İş & Terfi', 'url' => route('products.index', ['occasions' => ['yeni-is']]), 'img' => \App\Support\MediaUrl::bestVariant('images/studio-products/s018.webp', [96, 160])],
                ['label' => 'Yıldönümü', 'url' => route('products.index', ['occasions' => ['yildonumu']]), 'img' => \App\Support\MediaUrl::bestVariant('images/studio-products/s042.webp', [96, 160])],
                ['label' => 'Tebrik & Kutlama', 'url' => route('products.index', ['occasions' => ['tebrik']]), 'img' => \App\Support\MediaUrl::bestVariant('images/studio-products/s110.webp', [96, 160])],
                ['label' => 'Yeni Yıl & Kokina', 'url' => route('products.index', ['occasions' => ['yeni-yil']]), 'img' => $resolveCatImg('yeni-yil', 'images/studio-products/s106.webp')],
                ['label' => 'Tasarım Aranjmanlar', 'url' => route('products.index', ['design_types' => ['aranjman']]), 'img' => \App\Support\MediaUrl::bestVariant('images/studio-products/s114.webp', [96, 160])],
                ['label' => 'VIP Premium Seri', 'url' => route('products.index', ['search' => 'VIP']), 'img' => \App\Support\MediaUrl::bestVariant('images/studio-products/s111.webp', [96, 160])],
                ['label' => 'Aynı Gün Teslimat', 'url' => route('products.index', ['same_day' => 1]), 'img' => \App\Support\MediaUrl::bestVariant('images/studio-products/s043.webp', [96, 160])],
            ];

            $typeMenuLinks = [
                ['label' => 'Gül Buketleri', 'url' => $resolveCatUrl('gul-buketleri', ['search' => 'Gül']), 'img' => $resolveCatImg('gul-buketleri', 'images/studio-products/s104.webp')],
                ['label' => 'Orkideler', 'url' => $resolveCatUrl('orkideler', ['search' => 'Orkide']), 'img' => $resolveCatImg('orkideler', 'images/studio-products/s018.webp')],
                ['label' => 'Papatya & Mevsim', 'url' => $resolveCatUrl('papatya-ve-mevsim-buketleri', ['search' => 'Papatya']), 'img' => $resolveCatImg('papatya-ve-mevsim-buketleri', 'images/studio-products/s049.webp')],
                ['label' => 'Vazoda & Kutuda', 'url' => $resolveCatUrl('vazoda-ve-kutuda-cicekler', ['design_types' => ['vazo']]), 'img' => $resolveCatImg('vazoda-ve-kutuda-cicekler', 'images/studio-products/s112.webp')],
                ['label' => 'Yeni Yıl & Kokina', 'url' => $resolveCatUrl('yeni-yil', ['occasions' => ['yeni-yil']]), 'img' => $resolveCatImg('yeni-yil', 'images/studio-products/s124.webp')],
                ['label' => 'Açılış & Çelenk', 'url' => $resolveCatUrl('acilis-ve-merasim-celenkleri', ['search' => 'Çelenk']), 'img' => $resolveCatImg('acilis-ve-merasim-celenkleri', 'images/studio-products/s110.webp')],
                ['label' => 'Saksı Çiçekleri', 'url' => route('products.index', ['design_types' => ['saksi']]), 'img' => \App\Support\MediaUrl::bestVariant('images/studio-products/s117.webp', [96, 160])],
                ['label' => 'Renkli Buketler', 'url' => route('products.index', ['search' => 'Renkli']), 'img' => \App\Support\MediaUrl::bestVariant('images/studio-products/s107.webp', [96, 160])],
            ];

            $smartNavStrip = [
                ['label' => 'Sevgi & Aşk', 'url' => route('products.index', ['occasions' => ['ask']]), 'active' => in_array('ask', (array) request('occasions', []), true)],
                ['label' => 'Doğum Günü', 'url' => route('products.index', ['occasions' => ['dogum-gunu']]), 'active' => in_array('dogum-gunu', (array) request('occasions', []), true)],
                ['label' => 'Geçmiş Olsun', 'url' => route('products.index', ['occasions' => ['gecmis-olsun']]), 'active' => in_array('gecmis-olsun', (array) request('occasions', []), true)],
                ['label' => 'Yeni İş & Terfi', 'url' => route('products.index', ['occasions' => ['yeni-is']]), 'active' => in_array('yeni-is', (array) request('occasions', []), true)],
                ['label' => 'VIP Premium', 'url' => route('products.index', ['search' => 'VIP']), 'active' => request('search') === 'VIP'],
            ];
        @endphp

        <div class="bg-white border-t border-rose-50 shadow-2xs w-full relative z-30">
            <div class="max-w-[1720px] mx-auto px-3 sm:px-6 lg:px-8 xl:px-12 w-full">
                <nav class="flex items-center gap-1.5 py-2 text-xs font-bold text-slate-700"
                     x-data="{ activeMenu: null, isHoverable() { return window.matchMedia('(hover: hover) and (pointer: fine)').matches } }"
                     @click.away="activeMenu = null">

                    {{-- 1. TÜMÜ (Admin Resimli Kategoriler + Akıllı Arama Menüsü) --}}
                    <div class="relative shrink-0"
                         @mouseenter="if (isHoverable()) activeMenu = 'all'"
                         @mouseleave="if (isHoverable()) activeMenu = null">
                        <button type="button" @click.stop="activeMenu = (activeMenu === 'all' ? null : 'all')"
                                class="flex items-center gap-1.5 px-3 py-1.5 rounded-md bg-rose-600 text-white hover:bg-rose-700 transition font-black cursor-pointer whitespace-nowrap">
                            <i class="fas fa-th-large text-[11px]"></i>
                            <span>Tümü</span>
                            <i class="fas fa-chevron-down text-[10px] transition-transform" :class="activeMenu === 'all' ? 'rotate-180' : ''"></i>
                        </button>
                        <template x-if="activeMenu === 'all'">
                        <div class="absolute left-0 top-full pt-1 w-[340px] sm:w-[540px] z-50">
                            <div class="bg-white border border-slate-200 shadow-2xl rounded-md p-3 max-h-[80vh] overflow-y-auto">
                                <div class="grid grid-cols-2 gap-2 mb-3">
                                    <a href="{{ route('products.index') }}" class="flex items-center justify-between px-3 py-2 text-xs font-black text-rose-600 bg-rose-50 hover:bg-rose-100 rounded-sm">
                                        <span>Tüm Çiçekleri Gör</span>
                                        <i class="fas fa-arrow-right text-[10px]"></i>
                                    </a>
                                    <a href="{{ route('categories.index') }}" class="flex items-center justify-between px-3 py-2 text-xs font-black text-emerald-800 bg-emerald-50 hover:bg-emerald-100 rounded-sm">
                                        <span>Tüm Kategoriler ({{ $activeNavCats->count() }})</span>
                                        <i class="fas fa-layer-group text-[10px]"></i>
                                    </a>
                                </div>

                                @if($headerCategories->isNotEmpty())
                                    <div class="text-[10px] font-black uppercase tracking-wider text-slate-600 px-1 mb-1.5">
                                        Resimli Kategoriler
                                    </div>
                                    <div class="grid grid-cols-2 gap-1.5 mb-3 pb-3 border-b border-slate-100">
                                        @foreach($headerCategories as $cat)
                                            <a href="{{ route('category.show', $cat->slug) }}"
                                               class="flex items-center justify-between gap-2 px-2 py-1.5 text-xs font-bold text-slate-700 hover:bg-rose-50 hover:text-rose-700 rounded-sm transition">
                                                <span class="flex items-center gap-2 min-w-0">
                                                    <img src="{{ $cat->thumb_url }}" alt="" aria-hidden="true" width="24" height="24" loading="lazy" decoding="async" class="w-6 h-6 rounded-sm object-contain bg-white border border-slate-100 shrink-0">
                                                    <span class="truncate">{{ $cat->name }}</span>
                                                </span>
                                                @if(($cat->products_count ?? 0) > 0)
                                                    <span class="text-[10px] font-extrabold text-slate-600 shrink-0">{{ $cat->products_count }}</span>
                                                @endif
                                            </a>
                                        @endforeach
                                    </div>
                                @endif

                                <div class="text-[10px] font-black uppercase tracking-wider text-slate-600 px-1 mb-1.5">
                                    Gönderim Amacı (Otomatik Arama)
                                </div>
                                <div class="grid grid-cols-2 gap-1.5">
                                    @foreach($allMenuLinks as $item)
                                        <a href="{{ $item['url'] }}"
                                           class="flex items-center gap-2.5 px-2.5 py-2 text-xs font-semibold text-slate-700 hover:bg-rose-50 hover:text-rose-700 rounded-sm transition whitespace-nowrap">
                                            <img src="{{ $item['img'] }}" alt="" aria-hidden="true" width="24" height="24" loading="lazy" decoding="async" class="w-6 h-6 rounded-sm object-contain bg-white border border-slate-100 shrink-0">
                                            <span class="truncate">{{ $item['label'] }}</span>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                        </template>
                    </div>

                    {{-- 2. ÜRÜNE GÖRE (Görselli 2 Sütunlu Açılır Menü - Kategori Bağlantılı) --}}
                    <div class="relative shrink-0"
                         @mouseenter="if (isHoverable()) activeMenu = 'type'"
                         @mouseleave="if (isHoverable()) activeMenu = null">
                        <button type="button" @click.stop="activeMenu = (activeMenu === 'type' ? null : 'type')"
                                class="flex items-center gap-1.5 px-3 py-1.5 rounded-md bg-forest-700 text-white hover:bg-forest-800 transition font-black cursor-pointer whitespace-nowrap">
                            <i class="fas fa-spa text-[11px]"></i>
                            <span>Ürüne Göre</span>
                            <i class="fas fa-chevron-down text-[10px] transition-transform" :class="activeMenu === 'type' ? 'rotate-180' : ''"></i>
                        </button>
                        <template x-if="activeMenu === 'type'">
                        <div class="absolute left-0 top-full pt-1 w-[340px] sm:w-[460px] z-50">
                            <div class="bg-white border border-slate-200 shadow-2xl rounded-md p-2.5">
                                <div class="grid grid-cols-2 gap-1.5">
                                    @foreach($typeMenuLinks as $item)
                                        <a href="{{ $item['url'] }}"
                                           class="flex items-center gap-2.5 px-2.5 py-2 text-xs font-semibold text-slate-700 hover:bg-rose-50 hover:text-rose-700 rounded-sm transition whitespace-nowrap">
                                            <img src="{{ $item['img'] }}" alt="" aria-hidden="true" width="24" height="24" loading="lazy" decoding="async" class="w-6 h-6 rounded-sm object-contain bg-white border border-slate-100 shrink-0">
                                            <span class="truncate">{{ $item['label'] }}</span>
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                        </template>
                    </div>

                    {{-- 3. RESİMLİ ADMİN KATEGORİLERİ + AKILLI OTOMATİK ARAMA ŞERİDİ (Sabit tek satır yükseklik) --}}
                    <div class="flex items-center gap-1 overflow-x-auto no-scrollbar whitespace-nowrap min-w-0 flex-1 py-0.5">
                        @foreach($headerCategories as $cat)
                            @php
                                $isCatActive = request()->is('kategori/' . $cat->slug);
                            @endphp
                            <a href="{{ route('category.show', $cat->slug) }}"
                               class="inline-flex items-center gap-1.5 pl-1 pr-2.5 py-1 rounded-full border transition shrink-0 {{ $isCatActive ? 'bg-rose-600 text-white border-rose-600 font-extrabold shadow-xs' : 'bg-rose-50/40 text-slate-800 border-slate-200/80 hover:bg-rose-50 hover:border-rose-300 hover:text-rose-700 font-bold' }}">
                                <img src="{{ $cat->thumb_url }}" alt="" aria-hidden="true" width="22" height="22" decoding="async"
                                     class="w-5.5 h-5.5 rounded-full object-contain bg-white border border-slate-100 shrink-0">
                                <span>{{ $cat->name }}</span>
                            </a>
                        @endforeach

                        @if($headerCategories->isNotEmpty())
                            <span class="h-4 w-px bg-slate-200 mx-0.5 shrink-0" aria-hidden="true"></span>
                        @endif

                        @foreach($smartNavStrip as $smart)
                            <a href="{{ $smart['url'] }}"
                               class="px-2 xl:px-2.5 py-1.5 rounded-md transition shrink-0 {{ $smart['active'] ? 'bg-rose-50 text-rose-600 font-extrabold' : 'hover:bg-rose-50 hover:text-rose-600 text-slate-700' }}">
                                {{ $smart['label'] }}
                            </a>
                        @endforeach
                    </div>
                </nav>
            </div>
        </div>
    </header>

    @if(! \App\Models\FeatureFlag::enabled('online_sales', true))
        <div class="bg-[#0a2217] text-white border-b border-[#16422f] py-2.5 px-4 text-center text-xs sm:text-sm font-bold">
            <div class="max-w-[1720px] mx-auto flex items-center justify-center gap-2 flex-wrap">
                <span class="inline-block w-2 h-2 rounded-full bg-rose-400 animate-pulse"></span>
                <span>Mağazamız hazırlık aşamasındadır — Online sipariş alımı çok yakında açılacaktır.</span>
            </div>
        </div>
    @endif

    <!-- Flash Bildirimleri (Çıkış, Giriş & Bilgi Mesajları) -->
    @if(session('success'))
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 5000)" 
             class="bg-emerald-600 text-white text-xs font-bold px-4 py-2.5 shadow-md relative z-30 transition-all">
            <div class="max-w-[1720px] mx-auto flex items-center justify-between gap-3">
                <div class="flex items-center gap-2">
                    <i class="fas fa-check-circle text-sm"></i>
                    <span>{{ session('success') }}</span>
                </div>
                <button type="button" @click="show = false" class="text-white/80 hover:text-white p-1 text-sm font-black leading-none">&times;</button>
            </div>
        </div>
    @endif
    @if(session('error'))
        <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 6000)" 
             class="bg-red-600 text-white text-xs font-bold px-4 py-2.5 shadow-md relative z-30 transition-all">
            <div class="max-w-[1720px] mx-auto flex items-center justify-between gap-3">
                <div class="flex items-center gap-2">
                    <i class="fas fa-exclamation-circle text-sm"></i>
                    <span>{{ session('error') }}</span>
                </div>
                <button type="button" @click="show = false" class="text-white/80 hover:text-white p-1 text-sm font-black leading-none">&times;</button>
            </div>
        </div>
    @endif

    <!-- ANA İÇERİK -->
    <main class="flex-grow overflow-x-hidden w-full max-w-full">
        {{ $slot }}
    </main>

    <!-- FOOTER -->
    <footer class="bg-slate-900 text-white mt-16 border-t-4 border-rose-600 pb-20 lg:pb-0 cv-footer">
        <!-- 4'lü Güven Bantı -->
        <div class="bg-slate-950/80 py-8 px-4 sm:px-6 lg:px-8 border-b border-slate-800">
            <div class="max-w-[1720px] mx-auto grid grid-cols-2 lg:grid-cols-4 gap-6 text-center sm:text-left">
                <div class="flex flex-col sm:flex-row items-center gap-3">
                    <div class="w-12 h-12 rounded-2xl bg-rose-900/50 text-rose-400 flex items-center justify-center text-xl flex-shrink-0">
                        <i class="fas fa-truck-fast"></i>
                    </div>
                    <div>
                        <div class="font-black text-sm text-white">Aynı Gün Hızlı Teslimat</div>
                        <p class="text-[11px] text-slate-400 mt-0.5">81 il ve tüm ilçelerimize güvenli teslimat</p>
                    </div>
                </div>
                <div class="flex flex-col sm:flex-row items-center gap-3">
                    <div class="w-12 h-12 rounded-2xl bg-rose-900/50 text-rose-400 flex items-center justify-center text-xl flex-shrink-0">
                        <i class="fas fa-camera"></i>
                    </div>
                    <div>
                        <div class="font-black text-sm text-white">Fotoğraflı Teslimat Onayı</div>
                        <p class="text-[11px] text-slate-400 mt-0.5">Buketiniz kuryeye verilmeden önce onaylanır</p>
                    </div>
                </div>
                <div class="flex flex-col sm:flex-row items-center gap-3">
                    <div class="w-12 h-12 rounded-2xl bg-rose-900/50 text-rose-400 flex items-center justify-center text-xl flex-shrink-0">
                        <i class="fas fa-seedling"></i>
                    </div>
                    <div>
                        <div class="font-black text-sm text-white">%100 Taze Çiçek Garantisi</div>
                        <p class="text-[11px] text-slate-400 mt-0.5">Seradan özenle seçilen en taze goncalar</p>
                    </div>
                </div>
                <div class="flex flex-col sm:flex-row items-center gap-3">
                    <div class="w-12 h-12 rounded-2xl bg-rose-900/50 text-rose-400 flex items-center justify-center text-xl flex-shrink-0">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                    <div>
                        <div class="font-black text-sm text-white">256-Bit SSL Güvenli Ödeme</div>
                        <p class="text-[11px] text-slate-400 mt-0.5">PayTR 3D Secure &amp; Taksitli Kart Ödemesi</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="max-w-[1720px] mx-auto pt-14 pb-10 px-4 sm:px-6 lg:px-8 xl:px-12">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-8 lg:gap-10 mb-12">
                <!-- Col 1: Brand & Hakkımızda -->
                <div class="min-w-0">
                    <div class="flex items-center gap-2.5 mb-4 min-w-0">
                        <img src="{{ $headerLogoSrc }}" alt="" aria-hidden="true" width="40" height="40" loading="lazy" decoding="async" class="w-10 h-10 rounded-2xl shadow-md border border-slate-700 shrink-0 object-contain">
                        <span class="text-lg xl:text-xl font-black text-white tracking-tight whitespace-nowrap">Taze<span class="text-rose-500 font-extrabold italic">Buketler</span><span class="text-emerald-400 text-sm xl:text-base">.com</span></span>
                    </div>
                    <p class="text-slate-300 text-xs sm:text-sm leading-relaxed">
                        TazeBuketler.com, sevdiklerinize en taze duyguları ulaştırmak için taze mezat çiçekleri, özenli el bağlama buketler ve fotoğraflı teslimat güvencesi sunar.
                    </p>
                    <div class="flex gap-2.5 mt-6">
                        <a href="{{ $businessWhatsappChatUrl }}" target="_blank" rel="noopener" aria-label="WhatsApp Sipariş Hattı" class="w-9 h-9 bg-emerald-700 hover:bg-emerald-600 rounded-xl flex items-center justify-center text-white transition">
                            <svg class="w-4 h-4" viewBox="0 0 448 512" fill="currentColor" aria-hidden="true"><path d="M380.9 97.1C339 55.1 283.2 32 223.9 32c-122.4 0-222 99.6-222 222 0 39.1 10.2 77.3 29.6 111L0 480l117.7-30.9c32.4 17.7 68.9 27 106.1 27h.1c122.3 0 224.1-99.6 224.1-222 0-59.3-25.2-115-67.1-157zm-157 341.6c-33.2 0-65.7-8.9-94-25.7l-6.7-4-69.8 18.3L72 359.2l-4.4-7c-18.5-29.4-28.2-63.3-28.2-98.2 0-101.7 82.8-184.5 184.6-184.5 49.3 0 95.6 19.2 130.4 54.1 34.8 34.9 56.2 81.2 56.1 130.5 0 101.8-84.9 184.6-186.6 184.6zm101.2-138.2c-5.5-2.8-32.8-16.2-37.9-18-5.1-1.9-8.8-2.8-12.5 2.8-3.7 5.6-14.3 18-17.6 21.8-3.2 3.7-6.5 4.2-12 1.4-32.6-16.3-54-29.1-75.5-66-5.7-9.8 5.7-9.1 16.3-30.3 1.8-3.7.9-6.9-.5-9.7-1.4-2.8-12.5-30.1-17.1-41.2-4.5-10.8-9.1-9.3-12.5-9.5-3.2-.2-6.9-.2-10.6-.2-3.7 0-9.7 1.4-14.8 6.9-5.1 5.6-19.4 19-19.4 46.3 0 27.3 19.9 53.7 22.6 57.4 2.8 3.7 39.1 59.7 94.8 83.8 35.2 15.2 49 16.5 66.6 13.9 10.7-1.6 32.8-13.4 37.4-26.4 4.6-13 4.6-24.1 3.2-26.4-1.3-2.5-5-3.9-10.5-6.6z"/></svg>
                        </a>
                        <a href="{{ $siteSettings['instagram_url'] ?? 'https://instagram.com/tazebuketler' }}" target="_blank" rel="noopener" class="w-9 h-9 bg-rose-600 hover:bg-rose-500 rounded-xl flex items-center justify-center text-white transition" aria-label="Instagram">
                            <svg class="w-4 h-4" viewBox="0 0 448 512" fill="currentColor" aria-hidden="true"><path d="M224.1 141c-63.6 0-114.9 51.3-114.9 114.9s51.3 114.9 114.9 114.9S339 319.5 339 255.9 287.7 141 224.1 141zm0 189.6c-41.1 0-74.7-33.5-74.7-74.7s33.5-74.7 74.7-74.7 74.7 33.5 74.7 74.7-33.6 74.7-74.7 74.7zm146.4-194.3c0 14.9-12 26.8-26.8 26.8-14.9 0-26.8-12-26.8-26.8s12-26.8 26.8-26.8 26.8 12 26.8 26.8zm76.1 27.2c-1.7-35.9-9.9-67.7-36.2-93.9-26.2-26.2-58-34.4-93.9-36.2-37-2.1-147.9-2.1-184.9 0-35.8 1.7-67.6 9.9-93.9 36.1s-34.4 58-36.2 93.9c-2.1 37-2.1 147.9 0 184.9 1.7 35.9 9.9 67.7 36.2 93.9s58 34.4 93.9 36.2c37 2.1 147.9 2.1 184.9 0 35.9-1.7 67.7-9.9 93.9-36.2 26.2-26.2 34.4-58 36.2-93.9 2.1-37 2.1-147.8 0-184.8zM398.8 388c-7.8 19.6-22.9 34.7-42.6 42.6-29.5 11.7-99.5 9-132.1 9s-102.7 2.6-132.1-9c-19.6-7.8-34.7-22.9-42.6-42.6-11.7-29.5-9-99.5-9-132.1s-2.6-102.7 9-132.1c7.8-19.6 22.9-34.7 42.6-42.6 29.5-11.7 99.5-9 132.1-9s102.7-2.6 132.1 9c19.6 7.8 34.7 22.9 42.6 42.6 11.7 29.5 9 99.5 9 132.1s2.7 102.7-9 132.1z"/></svg>
                        </a>
                    </div>
                </div>

                <!-- Col 2: Popüler Kategoriler -->
                <div>
                    <h2 class="text-xs font-black uppercase tracking-widest text-rose-400 mb-4">Çiçek Kategorileri</h2>
                    <ul class="space-y-2.5 text-xs text-slate-300 font-medium">
                        <li><a href="{{ route('category.show', 'gul-buketleri') }}" class="hover:text-white transition flex items-center gap-2"><i class="fas fa-chevron-right text-[10px] text-rose-500"></i> Gül Buketleri</a></li>
                        <li><a href="{{ route('category.show', 'orkideler') }}" class="hover:text-white transition flex items-center gap-2"><i class="fas fa-chevron-right text-[10px] text-rose-500"></i> Kraliyet Orkideleri</a></li>
                        <li><a href="{{ route('category.show', 'vazoda-ve-kutuda-cicekler') }}" class="hover:text-white transition flex items-center gap-2"><i class="fas fa-chevron-right text-[10px] text-rose-500"></i> Vazoda &amp; Kutuda Çiçekler</a></li>
                        <li><a href="{{ route('category.show', 'papatya-ve-mevsim-buketleri') }}" class="hover:text-white transition flex items-center gap-2"><i class="fas fa-chevron-right text-[10px] text-rose-500"></i> Papatya &amp; Mevsim Buketleri</a></li>
                        <li><a href="{{ route('category.show', 'yeni-yil') }}" class="hover:text-white transition flex items-center gap-2"><i class="fas fa-chevron-right text-[10px] text-rose-500"></i> Yeni Yıl &amp; Kokinalar</a></li>
                        <li><a href="{{ route('category.show', 'acilis-ve-merasim-celenkleri') }}" class="hover:text-white transition flex items-center gap-2"><i class="fas fa-chevron-right text-[10px] text-rose-500"></i> Açılış &amp; Merasim Çelenkleri</a></li>
                    </ul>
                </div>

                <!-- Col 3: Hızlı Linkler & Hukuki -->
                <div>
                    <h2 class="text-xs font-black uppercase tracking-widest text-rose-400 mb-4">Müşteri Rehberi</h2>
                    <ul class="space-y-2.5 text-xs text-slate-300 font-medium">
                        <li><a href="{{ route('order.track') }}" class="hover:text-white transition flex items-center gap-2"><i class="fas fa-chevron-right text-[10px] text-rose-500"></i> Canlı Sipariş Takibi</a></li>
                        <li><a href="{{ route('contact') }}" class="hover:text-white transition flex items-center gap-2"><i class="fas fa-chevron-right text-[10px] text-rose-500"></i> İletişim &amp; Bize Ulaşın</a></li>
                        <li><a href="{{ route('page.show', 'mesafeli-satis-sozlesmesi') }}" class="hover:text-white transition flex items-center gap-2"><i class="fas fa-chevron-right text-[10px] text-rose-500"></i> Mesafeli Satış Sözleşmesi</a></li>
                        <li><a href="{{ route('page.show', 'teslimat-ve-iade-sartlari') }}" class="hover:text-white transition flex items-center gap-2"><i class="fas fa-chevron-right text-[10px] text-rose-500"></i> Teslimat, İptal &amp; İade Koşulları</a></li>
                        <li><a href="{{ route('page.show', 'kvkk-aydinlatma-metni') }}" class="hover:text-white transition flex items-center gap-2"><i class="fas fa-chevron-right text-[10px] text-rose-500"></i> 6698 KVKK Bilgilendirmesi</a></li>
                        <li><a href="{{ route('page.show', 'gizlilik-ve-cerez-politikasi') }}" class="hover:text-white transition flex items-center gap-2"><i class="fas fa-chevron-right text-[10px] text-rose-500"></i> Gizlilik &amp; Çerez Politikası</a></li>
                    </ul>
                </div>

                <!-- Col 4: İletişim & Kurye Hattı -->
                <div>
                    <h2 class="text-xs font-black uppercase tracking-widest text-rose-400 mb-4">Müşteri Hizmetleri</h2>
                    <ul class="space-y-3 text-xs text-slate-300">
                        <li class="flex items-center gap-3">
                            <span class="w-8 h-8 rounded-xl bg-slate-800 flex items-center justify-center text-rose-400"><i class="fas fa-phone"></i></span>
                            <div>
                                <span class="text-[10px] text-slate-300 block font-bold">Müşteri &amp; Sipariş Hattı</span>
                                <a href="tel:+{{ preg_replace('/\D+/', '', $businessPhone) }}" class="font-extrabold text-white text-sm hover:text-rose-300 transition">{{ $businessPhone }}</a>
                            </div>
                        </li>
                        <li class="flex items-center gap-3">
                            <span class="w-8 h-8 rounded-xl bg-slate-800 flex items-center justify-center text-emerald-400">
                                <svg class="w-4 h-4" viewBox="0 0 448 512" fill="currentColor" aria-hidden="true"><path d="M380.9 97.1C339 55.1 283.2 32 223.9 32c-122.4 0-222 99.6-222 222 0 39.1 10.2 77.3 29.6 111L0 480l117.7-30.9c32.4 17.7 68.9 27 106.1 27h.1c122.3 0 224.1-99.6 224.1-222 0-59.3-25.2-115-67.1-157zm-157 341.6c-33.2 0-65.7-8.9-94-25.7l-6.7-4-69.8 18.3L72 359.2l-4.4-7c-18.5-29.4-28.2-63.3-28.2-98.2 0-101.7 82.8-184.5 184.6-184.5 49.3 0 95.6 19.2 130.4 54.1 34.8 34.9 56.2 81.2 56.1 130.5 0 101.8-84.9 184.6-186.6 184.6zm101.2-138.2c-5.5-2.8-32.8-16.2-37.9-18-5.1-1.9-8.8-2.8-12.5 2.8-3.7 5.6-14.3 18-17.6 21.8-3.2 3.7-6.5 4.2-12 1.4-32.6-16.3-54-29.1-75.5-66-5.7-9.8 5.7-9.1 16.3-30.3 1.8-3.7.9-6.9-.5-9.7-1.4-2.8-12.5-30.1-17.1-41.2-4.5-10.8-9.1-9.3-12.5-9.5-3.2-.2-6.9-.2-10.6-.2-3.7 0-9.7 1.4-14.8 6.9-5.1 5.6-19.4 19-19.4 46.3 0 27.3 19.9 53.7 22.6 57.4 2.8 3.7 39.1 59.7 94.8 83.8 35.2 15.2 49 16.5 66.6 13.9 10.7-1.6 32.8-13.4 37.4-26.4 4.6-13 4.6-24.1 3.2-26.4-1.3-2.5-5-3.9-10.5-6.6z"/></svg>
                            </span>
                            <div>
                                <span class="text-[10px] text-slate-300 block font-bold">WhatsApp Sipariş</span>
                                <a href="{{ $businessWhatsappChatUrl }}" target="_blank" rel="noopener" class="font-extrabold text-white text-sm hover:text-emerald-300 transition">{{ $businessPhone }}</a>
                            </div>
                        </li>
                        <li class="flex items-center gap-3">
                            <span class="w-8 h-8 rounded-xl bg-slate-800 flex items-center justify-center text-rose-400"><i class="fas fa-envelope"></i></span>
                            <div>
                                <span class="text-[10px] text-slate-300 block font-bold">E-Posta Destek</span>
                                <!--email_off--><a href="mailto:{{ $businessEmail }}" class="font-bold text-white text-xs hover:text-rose-300 transition">{{ $businessEmail }}</a><!--/email_off-->
                            </div>
                        </li>
                        <li class="flex items-center gap-3">
                            <span class="w-8 h-8 rounded-xl bg-slate-800 flex items-center justify-center text-rose-400"><i class="fas fa-clock"></i></span>
                            <div>
                                <span class="text-[10px] text-slate-300 block font-bold">Çalışma Saatleri</span>
                                <span>Hergün: 08:00 - 23:00</span>
                            </div>
                        </li>
                        <li class="flex items-start gap-3">
                            <span class="w-8 h-8 rounded-xl bg-slate-800 flex items-center justify-center text-rose-400 shrink-0"><i class="fas fa-map-marker-alt"></i></span>
                            <div>
                                <span class="text-[10px] text-slate-300 block font-bold">Merkez Atölye &amp; Adres</span>
                                <span class="text-[11px] font-bold text-white block">{{ $businessCompany }}</span>
                                <span class="text-[11px] leading-relaxed text-slate-300">{{ $businessAddress }}</span>
                            </div>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Alt Güvenlik & Telif Bandı -->
            <div class="border-t border-slate-800 pt-6 pb-6 lg:pb-0 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-slate-300">
                <span>&copy; {{ date('Y') }} {{ $businessCompany }} — Tüm hakları saklıdır.</span>
                <div class="flex items-center gap-3 text-slate-300">
                    <span class="px-2 py-0.5 rounded bg-slate-800 border border-slate-700 text-[10px] font-black tracking-wider" title="Visa">VISA</span>
                    <span class="px-2 py-0.5 rounded bg-slate-800 border border-slate-700 text-[10px] font-black tracking-wider" title="Mastercard">MASTERCARD</span>
                    <i class="fas fa-shield-alt text-emerald-400 text-sm" title="256-Bit SSL"></i>
                    <span class="text-[11px] font-bold text-slate-300">PayTR Korumalı 3D Secure</span>
                </div>
            </div>
        </div>
    </footer>

    <!-- MOBİL SABİT ALT GEZİNME BARI (Bottom Navigation Bar) -->
    <div class="lg:hidden fixed bottom-0 left-0 right-0 w-full max-w-full h-16 bg-white/95 backdrop-blur-md border-t border-rose-100 z-40 shadow-lg px-2 flex items-center justify-around text-center">
        <a href="{{ route('home') }}" class="flex flex-col items-center gap-0.5 p-1 text-rose-600">
            <i class="fas fa-home text-base"></i>
            <span class="text-[10px] font-bold">Vitrin</span>
        </a>
        <a href="{{ route('products.index') }}" class="flex flex-col items-center gap-0.5 p-1 text-slate-600 hover:text-rose-600">
            <i class="fas fa-th-large text-base"></i>
            <span class="text-[10px] font-bold">Çiçekler</span>
        </a>
        <a href="{{ route('order.track') }}" class="flex flex-col items-center gap-0.5 p-1 text-slate-600 hover:text-rose-600">
            <i class="fas fa-truck text-base"></i>
            <span class="text-[10px] font-bold">Takip</span>
        </a>
        <a href="{{ $businessWhatsappChatUrl }}" target="_blank" rel="noopener" class="flex flex-col items-center gap-0.5 p-1 text-emerald-700">
            <svg class="w-4 h-4 my-0.5" viewBox="0 0 448 512" fill="currentColor" aria-hidden="true"><path d="M380.9 97.1C339 55.1 283.2 32 223.9 32c-122.4 0-222 99.6-222 222 0 39.1 10.2 77.3 29.6 111L0 480l117.7-30.9c32.4 17.7 68.9 27 106.1 27h.1c122.3 0 224.1-99.6 224.1-222 0-59.3-25.2-115-67.1-157zm-157 341.6c-33.2 0-65.7-8.9-94-25.7l-6.7-4-69.8 18.3L72 359.2l-4.4-7c-18.5-29.4-28.2-63.3-28.2-98.2 0-101.7 82.8-184.5 184.6-184.5 49.3 0 95.6 19.2 130.4 54.1 34.8 34.9 56.2 81.2 56.1 130.5 0 101.8-84.9 184.6-186.6 184.6zm101.2-138.2c-5.5-2.8-32.8-16.2-37.9-18-5.1-1.9-8.8-2.8-12.5 2.8-3.7 5.6-14.3 18-17.6 21.8-3.2 3.7-6.5 4.2-12 1.4-32.6-16.3-54-29.1-75.5-66-5.7-9.8 5.7-9.1 16.3-30.3 1.8-3.7.9-6.9-.5-9.7-1.4-2.8-12.5-30.1-17.1-41.2-4.5-10.8-9.1-9.3-12.5-9.5-3.2-.2-6.9-.2-10.6-.2-3.7 0-9.7 1.4-14.8 6.9-5.1 5.6-19.4 19-19.4 46.3 0 27.3 19.9 53.7 22.6 57.4 2.8 3.7 39.1 59.7 94.8 83.8 35.2 15.2 49 16.5 66.6 13.9 10.7-1.6 32.8-13.4 37.4-26.4 4.6-13 4.6-24.1 3.2-26.4-1.3-2.5-5-3.9-10.5-6.6z"/></svg>
            <span class="text-[10px] font-bold">Destek</span>
        </a>
        <a href="{{ route('cart.index') }}" class="flex flex-col items-center gap-0.5 p-1 text-slate-600 hover:text-rose-600 relative">
            <i class="fas fa-shopping-bag text-base"></i>
            <span data-cart-badge
                  class="{{ $cartTotalCount > 0 ? 'flex' : 'hidden' }} absolute top-0 right-1 min-w-[16px] h-4 px-1 rounded-full bg-rose-600 text-white text-[9px] font-black items-center justify-center">
                {{ $cartTotalCount }}
            </span>
            <span class="text-[10px] font-bold">Sepet</span>
        </a>
    </div>

    <!-- MASAÜSTÜ SOL ALT YÜZEN WHATSAPP DESTEK BUTONU -->
    <a href="{{ $businessWhatsappChatUrl }}" target="_blank" rel="noopener"
       aria-label="WhatsApp Destek"
       class="hidden lg:flex fixed {{ request()->routeIs('product.show') ? 'bottom-24' : 'bottom-4' }} left-3 z-40 w-11 h-11 rounded-full bg-emerald-700 hover:bg-emerald-800 text-white shadow-xl items-center justify-center text-xl transition hover:scale-105">
        <svg class="w-5 h-5" viewBox="0 0 448 512" fill="currentColor" aria-hidden="true"><path d="M380.9 97.1C339 55.1 283.2 32 223.9 32c-122.4 0-222 99.6-222 222 0 39.1 10.2 77.3 29.6 111L0 480l117.7-30.9c32.4 17.7 68.9 27 106.1 27h.1c122.3 0 224.1-99.6 224.1-222 0-59.3-25.2-115-67.1-157zm-157 341.6c-33.2 0-65.7-8.9-94-25.7l-6.7-4-69.8 18.3L72 359.2l-4.4-7c-18.5-29.4-28.2-63.3-28.2-98.2 0-101.7 82.8-184.5 184.6-184.5 49.3 0 95.6 19.2 130.4 54.1 34.8 34.9 56.2 81.2 56.1 130.5 0 101.8-84.9 184.6-186.6 184.6zm101.2-138.2c-5.5-2.8-32.8-16.2-37.9-18-5.1-1.9-8.8-2.8-12.5 2.8-3.7 5.6-14.3 18-17.6 21.8-3.2 3.7-6.5 4.2-12 1.4-32.6-16.3-54-29.1-75.5-66-5.7-9.8 5.7-9.1 16.3-30.3 1.8-3.7.9-6.9-.5-9.7-1.4-2.8-12.5-30.1-17.1-41.2-4.5-10.8-9.1-9.3-12.5-9.5-3.2-.2-6.9-.2-10.6-.2-3.7 0-9.7 1.4-14.8 6.9-5.1 5.6-19.4 19-19.4 46.3 0 27.3 19.9 53.7 22.6 57.4 2.8 3.7 39.1 59.7 94.8 83.8 35.2 15.2 49 16.5 66.6 13.9 10.7-1.6 32.8-13.4 37.4-26.4 4.6-13 4.6-24.1 3.2-26.4-1.3-2.5-5-3.9-10.5-6.6z"/></svg>
    </a>

    <!-- MOBİL TAM EKRAN ARAMA OVERLAYİ (Lazy-mounted on tap) -->
    <template x-if="mobileSearchOpen">
    <div class="fixed inset-0 z-[70] bg-white overflow-y-auto sm:hidden">
        <div class="sticky top-0 bg-white border-b border-slate-200 p-3 flex items-center gap-2">
            <button type="button" @click="mobileSearchOpen = false" class="p-2 text-slate-600" aria-label="Geri">
                <i class="fas fa-arrow-left text-base"></i>
            </button>
            <form action="{{ route('products.index') }}" method="GET" class="flex-1 relative">
                <input type="text" name="search" x-model="searchQuery" @input="schedulePreview()"
                       autofocus placeholder="Çiçek, buket veya kategori ara..."
                       class="w-full pl-3.5 pr-16 py-2.5 rounded-full border border-slate-300 bg-slate-50 text-xs font-medium focus:bg-white focus:border-rose-500 focus:outline-none">
                <button type="submit" class="absolute right-1.5 top-1/2 -translate-y-1/2 px-3 py-1 bg-rose-600 text-white text-[11px] font-bold rounded-full">
                    Ara
                </button>
            </form>
        </div>

        <div class="p-4 space-y-5">
            <div>
                <div class="text-[11px] font-black uppercase tracking-wider text-slate-400 mb-2">Popüler Aramalar</div>
                <div class="flex flex-wrap gap-1.5">
                    <template x-for="term in popularTerms" :key="'mob-term-' + term">
                        <a :href="'{{ route('products.index') }}?search=' + encodeURIComponent(term)"
                           class="px-3 py-1.5 bg-slate-100 text-slate-700 rounded-full text-xs font-bold">
                            <span x-text="term"></span>
                        </a>
                    </template>
                </div>
            </div>

            <div x-show="$store.recent.items.length > 0" class="pt-3 border-t border-slate-100">
                <div class="text-[11px] font-black uppercase tracking-wider text-slate-400 mb-2">Son Gezdiğin Ürünler</div>
                <div class="grid grid-cols-2 gap-2.5">
                    <template x-for="rec in $store.recent.items.slice(0, 4)" :key="'mob-rec-' + rec.id">
                        <a :href="rec.url" class="flex items-center gap-2 p-2 border border-slate-200 rounded-sm bg-white">
                            <img :src="rec.image_url" alt="Önerilen çiçek" :alt="rec.name" width="40" height="40" loading="lazy" decoding="async" class="w-10 h-10 object-contain shrink-0">
                            <div class="min-w-0">
                                <div class="text-[11px] font-bold text-slate-800 line-clamp-1" x-text="rec.name"></div>
                                <div class="text-xs font-black text-rose-600" x-text="'₺' + formatPrice(rec.effective_price)"></div>
                            </div>
                        </a>
                    </template>
                </div>
            </div>

            <div class="pt-3 border-t border-slate-100">
                <div class="text-[11px] font-black uppercase tracking-wider text-slate-400 mb-2"
                     x-text="searchQuery.trim().length >= 2 ? 'Eşleşen Çiçekler' : 'Popüler Çiçekler'"></div>
                <div class="grid grid-cols-2 gap-2.5">
                    <template x-for="item in previewProducts" :key="'mob-prev-' + item.id">
                        <a :href="item.url" class="border border-slate-200 rounded-sm p-2 bg-white flex flex-col justify-between">
                            <div class="aspect-square bg-white rounded-sm overflow-hidden mb-1.5 relative">
                                <img :src="item.image_url" alt="Aranan çiçek ürünü" :alt="item.name" width="64" height="64" loading="lazy" decoding="async" class="w-full h-full object-contain">
                            </div>
                            <div class="text-[11px] font-bold text-slate-800 line-clamp-2" x-text="item.name"></div>
                            <div class="mt-1 text-xs font-black text-rose-600" x-text="'₺' + formatPrice(item.effective_price)"></div>
                        </a>
                    </template>
                </div>
            </div>
        </div>
    </div>
    </template>

    <!-- ÇOK SEVİYELİ MOBİL MENÜ ÇEKMECESİ (Lazy-mounted on tap) -->
    <template x-if="mobileOpen">
    <div class="fixed inset-0 z-[70] lg:hidden flex">
        <div @click="mobileOpen = false" class="fixed inset-0 bg-slate-900/60"></div>

        <div class="relative w-[86%] max-w-sm bg-white h-full overflow-y-auto shadow-2xl flex flex-col justify-between z-10">
            <div>
                <div class="p-4 border-b border-slate-100 flex items-center justify-between sticky top-0 bg-white z-10">
                    <template x-if="drawerLevel === 'root'">
                        <span class="text-sm font-black text-slate-900">Menü</span>
                    </template>
                    <template x-if="drawerLevel !== 'root'">
                        <button type="button" @click="drawerLevel = 'root'" class="flex items-center gap-1.5 text-xs font-black text-rose-600">
                            <i class="fas fa-chevron-left text-[10px]"></i>
                            <span>Geri</span>
                        </button>
                    </template>
                    <button type="button" @click="mobileOpen = false" class="p-1.5 text-slate-500 hover:text-slate-900" aria-label="Menüyü kapat">
                        <i class="fas fa-times text-lg"></i>
                    </button>
                </div>

                <div x-show="drawerLevel === 'root'" class="p-4 space-y-2">
                    <a href="{{ route('products.index', ['same_day' => 1]) }}"
                       class="flex items-center justify-between p-3 rounded-sm bg-rose-50 text-rose-700 font-black text-xs border border-rose-100">
                        <span>⚡ Aynı Gün Hızlı Teslimat</span>
                        <i class="fas fa-chevron-right text-[10px]"></i>
                    </a>

                    <a href="{{ $resolveCatUrl('yeni-yil', ['occasions' => ['yeni-yil']]) }}"
                       class="flex items-center justify-between p-3 rounded-sm bg-emerald-50 text-emerald-800 font-black text-xs border border-emerald-200">
                        <span>🎄 Yeni Yıl &amp; Kokina Buketleri</span>
                        <i class="fas fa-chevron-right text-[10px]"></i>
                    </a>

                    <button type="button" @click="drawerLevel = 'all'"
                            class="w-full flex items-center justify-between p-3 rounded-sm hover:bg-slate-50 text-slate-800 font-bold text-xs border-b border-slate-100 text-left">
                        <span>Gönderim Amacı &amp; Tüm Kategoriler</span>
                        <i class="fas fa-chevron-right text-[10px] text-slate-400"></i>
                    </button>

                    <button type="button" @click="drawerLevel = 'type'"
                            class="w-full flex items-center justify-between p-3 rounded-sm hover:bg-slate-50 text-slate-800 font-bold text-xs border-b border-slate-100 text-left">
                        <span>Çiçek Türleri (Orkide, Gül, Papatya)</span>
                        <i class="fas fa-chevron-right text-[10px] text-slate-400"></i>
                    </button>

                    <a href="{{ route('custom-bouquet.index') }}" class="flex items-center justify-between p-3 rounded-sm bg-emerald-800 text-white font-black text-xs mt-2">
                        <span><i class="fas fa-magic mr-1.5"></i> Kendi Buketini Tasarla</span>
                        <i class="fas fa-arrow-right text-[10px]"></i>
                    </a>

                    <div class="pt-3 grid grid-cols-2 gap-2">
                        <a href="{{ route('order.track') }}" class="p-2.5 rounded-sm bg-slate-50 border border-slate-200 text-xs font-bold text-slate-800 flex items-center gap-2">
                            <i class="fas fa-truck text-rose-600"></i> Sipariş Takip
                        </a>
                        <a href="{{ route('favorites.index') }}" class="p-2.5 rounded-sm bg-slate-50 border border-slate-200 text-xs font-bold text-slate-800 flex items-center gap-2">
                            <i class="fas fa-heart text-rose-600"></i> Favorilerim
                        </a>
                        <a href="{{ route('cart.index') }}" class="p-2.5 rounded-sm bg-slate-50 border border-slate-200 text-xs font-bold text-slate-800 flex items-center gap-2">
                            <i class="fas fa-shopping-bag text-rose-600"></i> Sepetim
                        </a>
                        <a href="{{ $businessWhatsappChatUrl }}" target="_blank" class="p-2.5 rounded-sm bg-emerald-50 border border-emerald-200 text-xs font-bold text-emerald-800 flex items-center gap-2">
                            <svg class="w-3.5 h-3.5 text-emerald-600 shrink-0" viewBox="0 0 448 512" fill="currentColor" aria-hidden="true"><path d="M380.9 97.1C339 55.1 283.2 32 223.9 32c-122.4 0-222 99.6-222 222 0 39.1 10.2 77.3 29.6 111L0 480l117.7-30.9c32.4 17.7 68.9 27 106.1 27h.1c122.3 0 224.1-99.6 224.1-222 0-59.3-25.2-115-67.1-157zm-157 341.6c-33.2 0-65.7-8.9-94-25.7l-6.7-4-69.8 18.3L72 359.2l-4.4-7c-18.5-29.4-28.2-63.3-28.2-98.2 0-101.7 82.8-184.5 184.6-184.5 49.3 0 95.6 19.2 130.4 54.1 34.8 34.9 56.2 81.2 56.1 130.5 0 101.8-84.9 184.6-186.6 184.6zm101.2-138.2c-5.5-2.8-32.8-16.2-37.9-18-5.1-1.9-8.8-2.8-12.5 2.8-3.7 5.6-14.3 18-17.6 21.8-3.2 3.7-6.5 4.2-12 1.4-32.6-16.3-54-29.1-75.5-66-5.7-9.8 5.7-9.1 16.3-30.3 1.8-3.7.9-6.9-.5-9.7-1.4-2.8-12.5-30.1-17.1-41.2-4.5-10.8-9.1-9.3-12.5-9.5-3.2-.2-6.9-.2-10.6-.2-3.7 0-9.7 1.4-14.8 6.9-5.1 5.6-19.4 19-19.4 46.3 0 27.3 19.9 53.7 22.6 57.4 2.8 3.7 39.1 59.7 94.8 83.8 35.2 15.2 49 16.5 66.6 13.9 10.7-1.6 32.8-13.4 37.4-26.4 4.6-13 4.6-24.1 3.2-26.4-1.3-2.5-5-3.9-10.5-6.6z"/></svg> WhatsApp
                        </a>
                    </div>
                </div>

                <div x-show="drawerLevel === 'all'" x-cloak class="p-4 space-y-1">
                    <div class="grid grid-cols-2 gap-1.5 mb-3">
                        <a href="{{ route('products.index') }}" class="block px-3 py-2.5 rounded-sm bg-rose-50 text-rose-700 text-xs font-black text-center">
                            Tüm Çiçekler &rarr;
                        </a>
                        <a href="{{ route('categories.index') }}" class="block px-3 py-2.5 rounded-sm bg-emerald-50 text-emerald-800 text-xs font-black text-center">
                            Kategoriler &rarr;
                        </a>
                    </div>

                    @if($headerCategories->isNotEmpty())
                        <div class="text-[10px] font-black uppercase tracking-wider text-slate-400 px-1 pt-1 pb-1">
                            Resimli Kategoriler
                        </div>
                        @foreach($headerCategories as $cat)
                            <a href="{{ route('category.show', $cat->slug) }}"
                               class="flex items-center justify-between gap-3 px-3 py-2.5 border-b border-slate-100 text-xs font-bold text-slate-800 hover:text-rose-600">
                                <span class="flex items-center gap-3 min-w-0">
                                    <img src="{{ $cat->thumb_url }}" alt="{{ $cat->name }}" width="28" height="28" loading="lazy" decoding="async" class="w-7 h-7 object-contain rounded-sm border border-slate-100 shrink-0">
                                    <span class="truncate">{{ $cat->name }}</span>
                                </span>
                                @if(($cat->products_count ?? 0) > 0)
                                    <span class="text-[10px] font-extrabold text-slate-400 shrink-0">{{ $cat->products_count }}</span>
                                @endif
                            </a>
                        @endforeach
                    @endif

                    <div class="text-[10px] font-black uppercase tracking-wider text-slate-400 px-1 pt-3 pb-1">
                        Gönderim Amacı (Otomatik Arama)
                    </div>
                    @foreach($allMenuLinks as $item)
                        <a href="{{ $item['url'] }}"
                           class="flex items-center gap-3 px-3 py-2.5 border-b border-slate-100 text-xs font-bold text-slate-700 hover:text-rose-600">
                            <img src="{{ $item['img'] }}" alt="{{ $item['label'] }}" width="28" height="28" loading="lazy" decoding="async" class="w-7 h-7 object-contain rounded-sm border border-slate-100 shrink-0">
                            <span>{{ $item['label'] }}</span>
                        </a>
                    @endforeach
                </div>

                <div x-show="drawerLevel === 'type'" x-cloak class="p-4 space-y-1">
                    <a href="{{ route('products.index') }}" class="block px-3 py-2.5 rounded-sm bg-emerald-50 text-emerald-800 text-xs font-black mb-2">
                        Tüm Çiçek Çeşitleri &rarr;
                    </a>
                    @foreach($typeMenuLinks as $item)
                        <a href="{{ $item['url'] }}"
                           class="flex items-center gap-3 px-3 py-2.5 border-b border-slate-100 text-xs font-bold text-slate-700 hover:text-rose-600">
                            <img src="{{ $item['img'] }}" alt="{{ $item['label'] }}" width="28" height="28" loading="lazy" decoding="async" class="w-7 h-7 object-contain rounded-sm border border-slate-100 shrink-0">
                            <span>{{ $item['label'] }}</span>
                        </a>
                    @endforeach
                </div>
            </div>

            <div class="p-4 border-t border-slate-200 bg-slate-50">
                @auth
                    <div class="flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <div class="text-xs font-black text-slate-900 truncate">{{ auth()->user()->name }}</div>
                            <div class="text-[10px] text-slate-500 truncate">{{ auth()->user()->email }}</div>
                        </div>
                        <a href="{{ route('logout') }}" onclick="event.preventDefault(); document.getElementById('frontend-mobile-logout-form').submit();"
                           class="px-3 py-1.5 bg-red-600 text-white text-xs font-bold rounded-sm">Çıkış</a>
                    </div>
                    <form id="frontend-mobile-logout-form" method="POST" action="{{ route('logout') }}" class="hidden">@csrf</form>
                @else
                    <div class="flex gap-2">
                        <a href="{{ route('login') }}" class="flex-1 text-center py-2.5 bg-white border border-slate-300 text-slate-800 font-bold text-xs rounded-sm">Giriş Yap</a>
                        @if(Route::has('register'))
                            <a href="{{ route('register') }}" class="flex-1 text-center py-2.5 bg-rose-600 text-white font-bold text-xs rounded-sm">Üye Ol</a>
                        @endif
                    </div>
                @endauth
            </div>
        </div>
    </div>
    </template>

    <!-- ORTAK MAHALLE / HASTANE / AVM / İLÇE KONUM SEÇİM MODALI -->
    <x-location-modal />

    <!-- SAĞ ALT YÜZEN TAZE İNDİRİM GERİ SAYIM KARTI (Ana Sayfa & Katalog) -->
    @if(request()->routeIs('home', 'products.index', 'category.show'))
        <x-flash-deal-widget />
    @endif

    <!-- Birinci Taraf Analitik, Organik/Reklam İlişkilendirme ve WhatsApp/Telefon Dönüşüm Dinleyici -->
    <script>
        (function () {
            if (window.tbAnalyticsInitialized) return;
            window.tbAnalyticsInitialized = true;

            var VID_KEY = 'tb_vid_v1';
            var SID_KEY = 'tb_sid_v1';
            var ATTR_KEY = 'tb_attr_v1';

            function randId(prefix) {
                return prefix + '_' + Date.now().toString(36) + '_' + Math.random().toString(36).slice(2, 9);
            }

            function getVisitorId() {
                try {
                    var vid = localStorage.getItem(VID_KEY);
                    if (!vid) { vid = randId('v'); localStorage.setItem(VID_KEY, vid); }
                    return vid;
                } catch (e) { return randId('v'); }
            }

            function getSessionKey() {
                try {
                    var sid = sessionStorage.getItem(SID_KEY);
                    if (!sid) { sid = randId('s'); sessionStorage.setItem(SID_KEY, sid); }
                    return sid;
                } catch (e) { return randId('s'); }
            }

            function readUrlAttribution() {
                var qs = new URLSearchParams(window.location.search || '');
                var keys = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term', 'gclid', 'wbraid', 'gbraid', 'fbclid'];
                var found = {};
                var hasAny = false;
                keys.forEach(function (k) {
                    var v = qs.get(k);
                    if (v && v.trim() !== '') { found[k] = v.trim().slice(0, 190); hasAny = true; }
                });
                if (hasAny) {
                    found.referrer = document.referrer || '';
                    found.landing_path = window.location.pathname || '/';
                    try {
                        sessionStorage.setItem(ATTR_KEY, JSON.stringify(found));
                        localStorage.setItem(ATTR_KEY + '_last', JSON.stringify(found));
                    } catch (e) {}
                    return found;
                }
                try {
                    var saved = sessionStorage.getItem(ATTR_KEY) || localStorage.getItem(ATTR_KEY + '_last');
                    if (saved) return JSON.parse(saved) || {};
                } catch (e) {}
                return document.referrer ? { referrer: document.referrer } : {};
            }

            var currentAttr = readUrlAttribution();
            window.tbAttr = {
                get: function () { return currentAttr || {}; }
            };

            window.tbTrack = function (eventType, extra) {
                try {
                    var cfg = window.tbTagConfig || {};
                    if (!cfg.collectUrl) return;
                    var payload = Object.assign({
                        event_type: eventType || 'pageview',
                        path: window.location.pathname || '/',
                        page_title: (document.title || '').slice(0, 240),
                        referrer: document.referrer || (currentAttr.referrer || ''),
                        visitor_id: getVisitorId(),
                        session_key: getSessionKey(),
                        attribution: currentAttr || {}
                    }, extra || {});

                    var body = JSON.stringify(payload);
                    if (navigator.sendBeacon && body.length < 16000) {
                        var blob = new Blob([body], { type: 'application/json' });
                        navigator.sendBeacon(cfg.collectUrl, blob);
                    } else {
                        fetch(cfg.collectUrl, {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                            body: body,
                            keepalive: true
                        }).catch(function () {});
                    }
                } catch (e) {}
            };

            var scheduleView = window.requestIdleCallback || function (cb) { setTimeout(cb, 250); };
            scheduleView(function () { window.tbTrack('pageview'); });

            document.addEventListener('click', function (e) {
                var link = e.target && e.target.closest ? e.target.closest('a[href]') : null;
                if (!link) return;
                var href = (link.getAttribute('href') || '').trim();
                var cfg = window.tbTagConfig || {};
                var conv = cfg.conversions || {};

                if (href.indexOf('wa.me/') !== -1 || href.indexOf('whatsapp.com/') !== -1) {
                    window.tbTrack('whatsapp_click', { path: window.location.pathname || '/' });
                    if (typeof window.gtag === 'function') {
                        window.gtag('event', 'contact', { method: 'whatsapp', page_location: window.location.href });
                        if (conv.whatsapp) {
                            window.gtag('event', 'conversion', { send_to: conv.whatsapp });
                        }
                    }
                    if (typeof window.fbq === 'function') { window.fbq('track', 'Contact'); }
                } else if (href.indexOf('tel:') === 0) {
                    window.tbTrack('phone_click', { path: window.location.pathname || '/' });
                    if (typeof window.gtag === 'function') {
                        window.gtag('event', 'contact', { method: 'phone', page_location: window.location.href });
                        if (conv.phone) {
                            window.gtag('event', 'conversion', { send_to: conv.phone });
                        }
                    }
                    if (typeof window.fbq === 'function') { window.fbq('track', 'Contact'); }
                }
            }, { passive: true });

            window.tbRefreshCsrfToken = async function () {
                try {
                    var res = await fetch('{{ route('api.csrfToken') }}', { cache: 'no-store', credentials: 'same-origin' });
                    if (!res.ok) return null;
                    var data = await res.json();
                    if (!data || !data.token) return null;
                    var meta = document.querySelector('meta[name=csrf-token]');
                    if (meta) meta.setAttribute('content', data.token);
                    document.querySelectorAll('input[name="_token"]').forEach(function (inp) {
                        inp.value = data.token;
                    });
                    return data.token;
                } catch (e) {
                    return null;
                }
            };

            window.addEventListener('pageshow', function (evt) {
                if (evt.persisted) {
                    window.tbRefreshCsrfToken();
                }
            });
        })();
    </script>
    @stack('scripts')
    @if($customScriptSlots['body_end'] !== '')
        {!! $customScriptSlots['body_end'] !!}
    @endif

</body>
</html>
