@php
    $banners = \App\Models\Banner::where('is_active', true)->get()->keyBy('position');

    $b1 = $banners->get('grid_1');
    $b2 = $banners->get('grid_2');
    $b3 = $banners->get('grid_3');
    $b4 = $banners->get('grid_4');
    $b5 = $banners->get('grid_5');
    $b7 = $banners->get('grid_7');

    $resolveBannerImg = function ($banner, string $fallback) {
        if (! $banner || ! $banner->image_path) {
            return asset($fallback);
        }
        $path = $banner->image_path;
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

        return asset($fallback);
    };

    $heroMainImg = $resolveBannerImg($b7, 'images/banners/hero-main.webp');
    $heroSide1Img = $resolveBannerImg($b1, 'images/banners/hero-side-1.webp');
    $heroSide2Img = $resolveBannerImg($b2, 'images/banners/hero-side-2.webp');
    $col1Img = $resolveBannerImg($b3, 'images/banners/col-orkideler.webp');
    $col2Img = $resolveBannerImg($b4, 'images/banners/col-buketler.webp');
    $col3Img = $resolveBannerImg($b5, 'images/banners/col-vazoda.webp');
@endphp

<section class="max-w-[1720px] mx-auto px-3 sm:px-6 lg:px-8 xl:px-12 pt-4 pb-3 sm:pt-5 sm:pb-4 w-full overflow-hidden">
    <div class="space-y-3 sm:space-y-4">

        <!-- 1. KOMPAKT 2+1 BENTO HERO BANNER (istanbulcicekleri.com Oranları ~420px) -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-3 sm:gap-4 items-stretch">

            <!-- SOL ANA YAŞAM FOTOĞRAFI BANNERI (7/12 = ~%58) -->
            <a href="{{ $b7->link_url ?? route('products.index') }}"
               class="lg:col-span-7 relative rounded-2xl overflow-hidden min-h-[250px] sm:min-h-[360px] lg:h-[420px] group block border border-slate-200/70 surface-soft">
                <img src="{{ $heroMainImg }}"
                     alt="{{ $b7->title ?? 'Haftanın Özel Çiçek Fırsatları' }}"
                     class="w-full h-full object-cover object-right sm:object-center group-hover:scale-[1.03] transition-transform duration-500">

                <div class="absolute inset-0 bg-gradient-to-r from-slate-950/85 via-slate-950/50 to-transparent"></div>

                <div class="absolute inset-0 p-5 sm:p-8 lg:p-10 flex flex-col justify-between max-w-lg">
                    <div>
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-rose-600 text-white text-[10px] sm:text-[11px] font-black uppercase tracking-wider rounded-full shadow-xs">
                            <i class="fas fa-bolt text-[9px]"></i>
                            {{ $b7->badge ?? 'FIRSAT KAMPANYASI' }}
                        </span>

                        <h2 class="text-xl sm:text-3xl lg:text-4xl font-black text-white leading-tight tracking-tight mt-3">
                            {{ $b7->title ?? 'HAFTANIN ÖZEL ÇİÇEK FIRSATLARI' }}
                        </h2>

                        <p class="text-xs sm:text-sm text-rose-100/95 font-medium mt-2 leading-relaxed line-clamp-2">
                            {{ $b7->subtitle ?? 'Seçili Stüdyo Buketlerde İndirim & Aynı Gün Ücretsiz Kurye' }}
                        </p>
                    </div>

                    <div class="pt-3 flex items-center gap-3">
                        <span class="inline-flex items-center gap-2 px-5 sm:px-6 py-2.5 bg-white text-slate-900 group-hover:bg-rose-600 group-hover:text-white text-xs sm:text-sm font-black rounded-full shadow-md transition">
                            <span>{{ $b7->button_text ?? 'Tüm Fırsatları Gör' }}</span>
                            <i class="fas fa-arrow-right text-[11px] group-hover:translate-x-1 transition-transform"></i>
                        </span>
                    </div>
                </div>
            </a>

            <!-- SAĞ İSTİFLİ 2 YATAY KAMPANYA BANNERI (5/12 = ~%42) -->
            <div class="lg:col-span-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-1 gap-3 sm:gap-4">

                <!-- SAĞ ÜST BANNER (grid_1) -->
                <a href="{{ $b1->link_url ?? route('category.show', 'gul-buketleri') }}"
                   class="relative rounded-2xl overflow-hidden h-[175px] sm:h-[195px] lg:h-[202px] group block border border-slate-200/70 surface-soft">
                    <img src="{{ $heroSide1Img }}"
                         alt="{{ $b1->title ?? 'VIP Gül Buketleri' }}"
                         class="w-full h-full object-cover object-center group-hover:scale-105 transition-transform duration-500">

                    <div class="absolute inset-0 bg-gradient-to-r from-slate-950/85 via-slate-950/45 to-transparent"></div>

                    <div class="absolute inset-0 p-4 sm:p-5 flex flex-col justify-between max-w-[72%]">
                        <div>
                            <span class="inline-block px-2.5 py-0.5 bg-amber-400 text-slate-950 text-[10px] font-black uppercase rounded-full">
                                {{ $b1->badge ?? 'AYNI GÜN TESLİM' }}
                            </span>
                            <h3 class="text-base sm:text-xl font-black text-white leading-tight mt-2">
                                {{ $b1->title ?? 'VIP Gül Buketleri' }}
                            </h3>
                            <p class="text-[11px] sm:text-xs text-slate-200 mt-1 line-clamp-2">
                                {{ $b1->subtitle ?? "35'li Siyah Gold & İthal Güller" }}
                            </p>
                        </div>

                        <span class="text-xs font-black text-rose-300 group-hover:text-white inline-flex items-center gap-1.5 transition">
                            <span>{{ $b1->button_text ?? 'Hemen İncele' }}</span>
                            <i class="fas fa-arrow-right text-[10px]"></i>
                        </span>
                    </div>
                </a>

                <!-- SAĞ ALT BANNER (grid_2) -->
                <a href="{{ $b2->link_url ?? route('category.show', 'vazoda-ve-kutuda-cicekler') }}"
                   class="relative rounded-2xl overflow-hidden h-[175px] sm:h-[195px] lg:h-[202px] group block border border-slate-200/70 surface-soft">
                    <img src="{{ $heroSide2Img }}"
                         alt="{{ $b2->title ?? 'Kalp Vazoda Güller' }}"
                         class="w-full h-full object-cover object-center group-hover:scale-105 transition-transform duration-500">

                    <div class="absolute inset-0 bg-gradient-to-r from-slate-950/85 via-slate-950/45 to-transparent"></div>

                    <div class="absolute inset-0 p-4 sm:p-5 flex flex-col justify-between max-w-[72%]">
                        <div>
                            <span class="inline-block px-2.5 py-0.5 bg-emerald-600 text-white text-[10px] font-black uppercase rounded-full">
                                {{ $b2->badge ?? 'KALP VAZO' }}
                            </span>
                            <h3 class="text-base sm:text-xl font-black text-white leading-tight mt-2">
                                {{ $b2->title ?? 'Kalp Vazoda Güller' }}
                            </h3>
                            <p class="text-[11px] sm:text-xs text-slate-200 mt-1 line-clamp-2">
                                {{ $b2->subtitle ?? "11'li Pembe & Beyaz Gül Serisi" }}
                            </p>
                        </div>

                        <span class="text-xs font-black text-emerald-300 group-hover:text-white inline-flex items-center gap-1.5 transition">
                            <span>{{ $b2->button_text ?? 'Keşfet' }}</span>
                            <i class="fas fa-arrow-right text-[10px]"></i>
                        </span>
                    </div>
                </a>

            </div>
        </div>

        <!-- 2. HERO ALTI 3'LÜ KOLEKSİYON YAŞAM BANNERLARI (~160px) -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4">

            <!-- KOLEKSİYON 1 (grid_3) -->
            <a href="{{ $b3->link_url ?? route('category.show', 'orkideler') }}"
               class="relative rounded-2xl overflow-hidden h-[135px] sm:h-[160px] group block border border-slate-200/70 surface-soft surface-soft-hover">
                <img src="{{ $col1Img }}" alt="{{ $b3->title ?? 'Asil Orkideler' }}"
                     class="w-full h-full object-cover object-center group-hover:scale-105 transition-transform duration-500">
                <div class="absolute inset-0 bg-gradient-to-t from-slate-950/85 via-slate-950/35 to-transparent"></div>
                <div class="absolute inset-x-0 bottom-0 p-4 flex items-end justify-between gap-2">
                    <div>
                        <span class="text-[10px] font-black uppercase text-emerald-300 tracking-wider block">{{ $b3->badge ?? 'ÇOK SATAN' }}</span>
                        <h3 class="text-base sm:text-lg font-black text-white leading-tight">{{ $b3->title ?? 'Asil Orkideler' }}</h3>
                    </div>
                    <span class="w-8 h-8 rounded-full bg-white/90 text-slate-900 group-hover:bg-rose-600 group-hover:text-white flex items-center justify-center text-xs transition shrink-0">
                        <i class="fas fa-arrow-right"></i>
                    </span>
                </div>
            </a>

            <!-- KOLEKSİYON 2 (grid_4) -->
            <a href="{{ $b4->link_url ?? route('category.show', 'papatya-ve-mevsim-buketleri') }}"
               class="relative rounded-2xl overflow-hidden h-[135px] sm:h-[160px] group block border border-slate-200/70 surface-soft surface-soft-hover">
                <img src="{{ $col2Img }}" alt="{{ $b4->title ?? 'Kır & Mevsim Buketleri' }}"
                     class="w-full h-full object-cover object-center group-hover:scale-105 transition-transform duration-500">
                <div class="absolute inset-0 bg-gradient-to-t from-slate-950/85 via-slate-950/35 to-transparent"></div>
                <div class="absolute inset-x-0 bottom-0 p-4 flex items-end justify-between gap-2">
                    <div>
                        <span class="text-[10px] font-black uppercase text-amber-300 tracking-wider block">{{ $b4->badge ?? 'TAPTAZE' }}</span>
                        <h3 class="text-base sm:text-lg font-black text-white leading-tight">{{ $b4->title ?? 'Kır & Krizantem' }}</h3>
                    </div>
                    <span class="w-8 h-8 rounded-full bg-white/90 text-slate-900 group-hover:bg-rose-600 group-hover:text-white flex items-center justify-center text-xs transition shrink-0">
                        <i class="fas fa-arrow-right"></i>
                    </span>
                </div>
            </a>

            <!-- KOLEKSİYON 3 (grid_5) -->
            <a href="{{ $b5->link_url ?? route('category.show', 'vazoda-ve-kutuda-cicekler') }}"
               class="relative rounded-2xl overflow-hidden h-[135px] sm:h-[160px] group block border border-slate-200/70 surface-soft surface-soft-hover">
                <img src="{{ $col3Img }}" alt="{{ $b5->title ?? 'Vazoda Tasarımlar' }}"
                     class="w-full h-full object-cover object-center group-hover:scale-105 transition-transform duration-500">
                <div class="absolute inset-0 bg-gradient-to-t from-slate-950/85 via-slate-950/35 to-transparent"></div>
                <div class="absolute inset-x-0 bottom-0 p-4 flex items-end justify-between gap-2">
                    <div>
                        <span class="text-[10px] font-black uppercase text-rose-300 tracking-wider block">{{ $b5->badge ?? 'ÖZEL SERİ' }}</span>
                        <h3 class="text-base sm:text-lg font-black text-white leading-tight">{{ $b5->title ?? 'Vazoda & Kutuda' }}</h3>
                    </div>
                    <span class="w-8 h-8 rounded-full bg-white/90 text-slate-900 group-hover:bg-rose-600 group-hover:text-white flex items-center justify-center text-xs transition shrink-0">
                        <i class="fas fa-arrow-right"></i>
                    </span>
                </div>
            </a>

        </div>

    </div>
</section>
