@props([
    'banners' => null,
])
@php
    $bannerCollection = ($banners instanceof \Illuminate\Support\Collection)
        ? $banners
        : \App\Models\Banner::where('is_active', true)->get();
    $bannersByPos = $bannerCollection->keyBy('position');

    $b1 = $bannersByPos->get('grid_1');
    $b2 = $bannersByPos->get('grid_2');
    $b3 = $bannersByPos->get('grid_3');
    $b4 = $bannersByPos->get('grid_4');
    $b5 = $bannersByPos->get('grid_5');
    $b7 = $bannersByPos->get('grid_7');

    $heroMainAttrs = \App\Models\Banner::responsiveAttributes($b7, 'images/banners/hero-main.webp', [600, 900], 1280);
    $heroSide1Attrs = \App\Models\Banner::responsiveAttributes($b1, 'images/banners/hero-side-1.webp', [480, 720], 1280);
    $heroSide2Attrs = \App\Models\Banner::responsiveAttributes($b2, 'images/banners/hero-side-2.webp', [480, 720], 1280);
    $col1Attrs = \App\Models\Banner::responsiveAttributes($b3, 'images/banners/col-orkideler.webp', [480, 720], 1280);
    $col2Attrs = \App\Models\Banner::responsiveAttributes($b4, 'images/banners/col-buketler.webp', [480, 720], 1280);
    $col3Attrs = \App\Models\Banner::responsiveAttributes($b5, 'images/banners/col-vazoda.webp', [480, 720], 1280);
@endphp

<section class="max-w-[1720px] mx-auto px-3 sm:px-6 lg:px-8 xl:px-12 pt-4 pb-3 sm:pt-5 sm:pb-4 w-full overflow-hidden">
    <div class="space-y-3 sm:space-y-4">

        <!-- 1. AYDINLIK SOFT PASTEL 2+1 BENTO HERO BANNER -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-3 sm:gap-4 items-stretch">

            <!-- SOL ANA YAŞAM FOTOĞRAFI BANNERI (7/12 = ~%58) -->
            <a href="{{ $b7->link_url ?? route('products.index') }}"
               class="lg:col-span-7 relative rounded-2xl overflow-hidden min-h-[268px] sm:min-h-[360px] lg:min-h-[410px] group flex flex-col bg-[#FDF0F4] border border-rose-200/75 surface-soft">
                <img src="{{ $heroMainAttrs['src'] }}"
                     @if($heroMainAttrs['srcset']) srcset="{{ $heroMainAttrs['srcset'] }}" sizes="(max-width: 1023px) calc(100vw - 24px), 58vw" @endif
                     alt="{{ $b7->title ?? 'Haftanın Özel Çiçek Fırsatları' }}"
                     width="900"
                     height="420"
                     fetchpriority="high"
                     decoding="sync"
                     class="absolute inset-0 w-full h-full object-cover object-right transition-transform duration-500 group-hover:scale-[1.02]">

                <div class="absolute inset-y-0 left-0 w-[68%] sm:w-[60%] bg-gradient-to-r from-[#FDF0F4] via-[#FDF0F4]/92 sm:via-[#FDF0F4]/78 to-transparent pointer-events-none"></div>

                <div class="relative z-10 flex-1 p-5 sm:p-7 lg:p-8 flex flex-col justify-between gap-3 max-w-[66%] sm:max-w-[60%]">
                    <div>
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-rose-600 text-white text-[10px] sm:text-[11px] font-black uppercase tracking-wider rounded-full shadow-2xs">
                            <i class="fas fa-bolt text-[9px]"></i>
                            {{ $b7->badge ?? 'FIRSAT KAMPANYASI' }}
                        </span>

                        <h1 class="text-lg sm:text-2xl lg:text-3xl xl:text-[34px] font-black text-slate-900 leading-[1.15] tracking-tight mt-2.5 sm:mt-3">
                            {{ $b7->title ?? 'HAFTANIN ÖZEL ÇİÇEK FIRSATLARI' }}
                        </h1>

                        <p class="text-xs sm:text-sm text-slate-700 font-semibold mt-1.5 sm:mt-2 leading-relaxed line-clamp-2">
                            {{ $b7->subtitle ?? 'Seçili Stüdyo Buketlerde İndirim & Aynı Gün Ücretsiz Kurye' }}
                        </p>
                    </div>

                    <div class="pt-1 flex items-center gap-3">
                        <span class="inline-flex items-center gap-2 px-4 sm:px-6 py-2.5 bg-slate-900 text-white group-hover:bg-rose-600 text-xs sm:text-sm font-black rounded-full shadow-sm transition whitespace-nowrap shrink-0">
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
                   class="relative rounded-2xl overflow-hidden min-h-[180px] sm:min-h-[195px] lg:min-h-[197px] group flex flex-col bg-[#FFF8F1] border border-amber-200/75 surface-soft">
                    <img src="{{ $heroSide1Attrs['src'] }}"
                         @if($heroSide1Attrs['srcset']) srcset="{{ $heroSide1Attrs['srcset'] }}" sizes="(max-width: 639px) calc(100vw - 24px), (max-width: 1023px) 48vw, 41vw" @endif
                         alt="{{ $b1->title ?? 'VIP Gül Buketleri' }}"
                         width="540"
                         height="202"
                         decoding="async"
                         class="absolute inset-0 w-full h-full object-cover object-right sm:object-center transition-transform duration-500 group-hover:scale-[1.02]">

                    <div class="absolute inset-y-0 left-0 w-[66%] sm:w-[60%] bg-gradient-to-r from-[#FFF8F1] via-[#FFF8F1]/90 sm:via-[#FFF8F1]/78 to-transparent pointer-events-none"></div>

                    <div class="relative z-10 flex-1 p-4 sm:p-5 flex flex-col justify-between gap-3 max-w-[62%] sm:max-w-[58%]">
                        <div>
                            <span class="inline-block px-2.5 py-0.5 bg-amber-400 text-slate-950 text-[10px] font-black uppercase rounded-full">
                                {{ $b1->badge ?? 'AYNI GÜN TESLİM' }}
                            </span>
                            <h2 class="text-base sm:text-xl font-black text-slate-900 leading-tight mt-2">
                                {{ $b1->title ?? 'VIP Gül Buketleri' }}
                            </h2>
                            <p class="text-[11px] sm:text-xs text-slate-700 font-medium mt-1 line-clamp-2">
                                {{ $b1->subtitle ?? "35'li Siyah Gold & İthal Güller" }}
                            </p>
                        </div>

                        <span class="text-xs font-black text-rose-700 group-hover:text-rose-900 inline-flex items-center gap-1.5 transition">
                            <span>{{ $b1->button_text ?? 'Hemen İncele' }}</span>
                            <i class="fas fa-arrow-right text-[10px] group-hover:translate-x-1 transition-transform"></i>
                        </span>
                    </div>
                </a>

                <!-- SAĞ ALT BANNER (grid_2) -->
                <a href="{{ $b2->link_url ?? route('category.show', 'vazoda-ve-kutuda-cicekler') }}"
                   class="relative rounded-2xl overflow-hidden min-h-[180px] sm:min-h-[195px] lg:min-h-[197px] group flex flex-col bg-[#ECF8F1] border border-emerald-200/75 surface-soft">
                    <img src="{{ $heroSide2Attrs['src'] }}"
                         @if($heroSide2Attrs['srcset']) srcset="{{ $heroSide2Attrs['srcset'] }}" sizes="(max-width: 639px) calc(100vw - 24px), (max-width: 1023px) 48vw, 41vw" @endif
                         alt="{{ $b2->title ?? 'Kalp Vazoda Güller' }}"
                         width="540"
                         height="202"
                         decoding="async"
                         class="absolute inset-0 w-full h-full object-cover object-right transition-transform duration-500 group-hover:scale-[1.02]">

                    <div class="absolute inset-y-0 left-0 w-[66%] sm:w-[60%] bg-gradient-to-r from-[#E4F5EC] via-[#EAF7F0]/90 sm:via-[#EAF7F0]/78 to-transparent pointer-events-none"></div>

                    <div class="relative z-10 flex-1 p-4 sm:p-5 flex flex-col justify-between gap-3 max-w-[62%] sm:max-w-[56%]">
                        <div>
                            <span class="inline-block px-2.5 py-0.5 bg-emerald-700 text-white text-[10px] font-black uppercase rounded-full">
                                {{ $b2->badge ?? 'KALP VAZO' }}
                            </span>
                            <h2 class="text-base sm:text-xl font-black text-slate-900 leading-tight mt-2">
                                {{ $b2->title ?? 'Kalp Vazoda Güller' }}
                            </h2>
                            <p class="text-[11px] sm:text-xs text-slate-700 font-medium mt-1 line-clamp-2">
                                {{ $b2->subtitle ?? "11'li Pembe & Beyaz Gül Serisi" }}
                            </p>
                        </div>

                        <span class="text-xs font-black text-emerald-800 group-hover:text-emerald-950 inline-flex items-center gap-1.5 transition">
                            <span>{{ $b2->button_text ?? 'Keşfet' }}</span>
                            <i class="fas fa-arrow-right text-[10px] group-hover:translate-x-1 transition-transform"></i>
                        </span>
                    </div>
                </a>

            </div>
        </div>

        <!-- 2. HERO ALTI 3'LÜ SOFT PASTEL KOLEKSİYON BANNERLARI -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4 items-stretch">

            <!-- KOLEKSİYON 1 (grid_3) -->
            <a href="{{ $b3->link_url ?? route('category.show', 'orkideler') }}"
               class="relative rounded-2xl overflow-hidden min-h-[150px] sm:min-h-[168px] group flex flex-col bg-[#EFF8F3] border border-emerald-200/70 surface-soft surface-soft-hover">
                <img src="{{ $col1Attrs['src'] }}"
                     @if($col1Attrs['srcset']) srcset="{{ $col1Attrs['srcset'] }}" sizes="(max-width: 639px) calc(100vw - 24px), 32vw" @endif
                     alt="{{ $b3->title ?? 'Asil Orkideler' }}"
                     width="440" height="168" loading="lazy" decoding="async"
                     class="absolute inset-0 w-full h-full object-cover object-right transition-transform duration-500 group-hover:scale-[1.03]">
                <div class="absolute inset-y-0 left-0 w-[64%] sm:w-[58%] bg-gradient-to-r from-[#EFF8F3] via-[#EFF8F3]/90 to-transparent pointer-events-none"></div>
                <div class="relative z-10 flex-1 p-4 sm:p-5 flex flex-col justify-between gap-3 max-w-[62%]">
                    <div>
                        <span class="text-[10px] font-black uppercase text-emerald-800 tracking-wider block">{{ $b3->badge ?? 'ÇOK SATAN' }}</span>
                        <h2 class="text-base sm:text-lg font-black text-slate-900 leading-tight mt-0.5">{{ $b3->title ?? 'Asil Orkideler' }}</h2>
                    </div>
                    <span class="inline-flex items-center gap-1.5 text-xs font-black text-emerald-800 group-hover:text-rose-700 transition">
                        <span>İncele</span>
                        <span class="w-6 h-6 rounded-full bg-white border border-emerald-200 text-emerald-800 group-hover:bg-rose-600 group-hover:border-rose-600 group-hover:text-white flex items-center justify-center text-[10px] transition shrink-0">
                            <i class="fas fa-arrow-right"></i>
                        </span>
                    </span>
                </div>
            </a>

            <!-- KOLEKSİYON 2 (grid_4) -->
            <a href="{{ $b4->link_url ?? route('category.show', 'papatya-ve-mevsim-buketleri') }}"
               class="relative rounded-2xl overflow-hidden min-h-[150px] sm:min-h-[168px] group flex flex-col bg-[#F3EEFE] border border-purple-200/70 surface-soft surface-soft-hover">
                <img src="{{ $col2Attrs['src'] }}"
                     @if($col2Attrs['srcset']) srcset="{{ $col2Attrs['srcset'] }}" sizes="(max-width: 639px) calc(100vw - 24px), 32vw" @endif
                     alt="{{ $b4->title ?? 'Kır & Krizantem' }}"
                     width="440" height="168" loading="lazy" decoding="async"
                     class="absolute inset-0 w-full h-full object-cover object-right transition-transform duration-500 group-hover:scale-[1.03]">
                <div class="absolute inset-y-0 left-0 w-[64%] sm:w-[58%] bg-gradient-to-r from-[#EFE8FD] via-[#EFE8FD]/90 to-transparent pointer-events-none"></div>
                <div class="relative z-10 flex-1 p-4 sm:p-5 flex flex-col justify-between gap-3 max-w-[62%]">
                    <div>
                        <span class="text-[10px] font-black uppercase text-purple-800 tracking-wider block">{{ $b4->badge ?? 'TAPTAZE' }}</span>
                        <h2 class="text-base sm:text-lg font-black text-slate-900 leading-tight mt-0.5">{{ $b4->title ?? 'Kır & Krizantem' }}</h2>
                    </div>
                    <span class="inline-flex items-center gap-1.5 text-xs font-black text-purple-900 group-hover:text-rose-700 transition">
                        <span>İncele</span>
                        <span class="w-6 h-6 rounded-full bg-white border border-purple-200 text-purple-900 group-hover:bg-rose-600 group-hover:border-rose-600 group-hover:text-white flex items-center justify-center text-[10px] transition shrink-0">
                            <i class="fas fa-arrow-right"></i>
                        </span>
                    </span>
                </div>
            </a>

            <!-- KOLEKSİYON 3 (grid_5) -->
            <a href="{{ $b5->link_url ?? route('category.show', 'vazoda-ve-kutuda-cicekler') }}"
               class="relative rounded-2xl overflow-hidden min-h-[150px] sm:min-h-[168px] group flex flex-col bg-[#FFF3F6] border border-rose-200/70 surface-soft surface-soft-hover">
                <img src="{{ $col3Attrs['src'] }}"
                     @if($col3Attrs['srcset']) srcset="{{ $col3Attrs['srcset'] }}" sizes="(max-width: 639px) calc(100vw - 24px), 32vw" @endif
                     alt="{{ $b5->title ?? 'Vazoda & Kutuda' }}"
                     width="440" height="168" loading="lazy" decoding="async"
                     class="absolute inset-0 w-full h-full object-cover object-[76%_center] transition-transform duration-500 group-hover:scale-[1.03]">
                <div class="absolute inset-y-0 left-0 w-[64%] sm:w-[58%] bg-gradient-to-r from-[#FFF3F6] via-[#FFF3F6]/90 to-transparent pointer-events-none"></div>
                <div class="relative z-10 flex-1 p-4 sm:p-5 flex flex-col justify-between gap-3 max-w-[62%]">
                    <div>
                        <span class="text-[10px] font-black uppercase text-rose-700 tracking-wider block">{{ $b5->badge ?? 'ÖZEL SERİ' }}</span>
                        <h2 class="text-base sm:text-lg font-black text-slate-900 leading-tight mt-0.5">{{ $b5->title ?? 'Vazoda & Kutuda' }}</h2>
                    </div>
                    <span class="inline-flex items-center gap-1.5 text-xs font-black text-rose-700 group-hover:text-rose-900 transition">
                        <span>İncele</span>
                        <span class="w-6 h-6 rounded-full bg-white border border-rose-200 text-rose-700 group-hover:bg-rose-600 group-hover:border-rose-600 group-hover:text-white flex items-center justify-center text-[10px] transition shrink-0">
                            <i class="fas fa-arrow-right"></i>
                        </span>
                    </span>
                </div>
            </a>

        </div>

    </div>
</section>
