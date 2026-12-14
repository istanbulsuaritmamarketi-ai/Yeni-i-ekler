@php
    $heroBannerModel = isset($banners) ? $banners->firstWhere('position', 'grid_7') : \App\Models\Banner::where('is_active', true)->where('position', 'grid_7')->first();
    $heroPreloadAttrs = \App\Models\Banner::responsiveAttributes($heroBannerModel, 'images/banners/hero-main.webp', [600, 900], 1280);
@endphp
@push('head')
    <link rel="preload" as="image" href="{{ $heroPreloadAttrs['src'] }}" @if($heroPreloadAttrs['srcset']) imagesrcset="{{ $heroPreloadAttrs['srcset'] }}" imagesizes="(max-width: 1023px) calc(100vw - 24px), 58vw" @endif fetchpriority="high">
@endpush
<x-frontend-layout>

    <!-- 1. KAMPANYA & ÖNE ÇIKANLAR BANNER VİTRİNİ -->
    <x-hero-banner-grid :banners="$banners ?? null" />

    <!-- 2. PASTEL ARKA PLANLI HIZLI KATEGORİ ŞERİDİ (Çiçeksepeti Stili) -->
    <section class="max-w-[1720px] mx-auto px-3 sm:px-6 lg:px-8 xl:px-12 pt-2 pb-5 w-full overflow-hidden">
        @php
            $quickTints = [
                'bg-rose-50 border-rose-200/70',
                'bg-purple-50 border-purple-200/70',
                'bg-amber-50 border-amber-200/70',
                'bg-pink-50 border-pink-200/70',
                'bg-emerald-50 border-emerald-200/70',
                'bg-teal-50 border-teal-200/70',
            ];

            $quickCircleItems = ($categories ?? collect())
                ->where('show_in_quick_bar', true)
                ->values()
                ->map(function ($cat, $idx) use ($quickTints) {
                    return [
                        'label' => $cat->name,
                        'url'   => route('category.show', $cat->slug),
                        'img'   => $cat->thumb_url,
                        'tint'  => $quickTints[$idx % count($quickTints)],
                    ];
                })
                ->all();

            $quickSmartItems = [
                ['label' => 'Aynı Gün Teslim', 'url' => route('products.index', ['same_day' => 1]), 'img' => \App\Support\MediaUrl::bestVariant('images/studio-products/s043.webp', [96, 160]), 'tint' => 'bg-emerald-50 border-emerald-200/70'],
                ['label' => 'Sevgiliye Çiçek', 'url' => route('products.index', ['occasions' => ['ask']]), 'img' => \App\Support\MediaUrl::bestVariant('images/studio-products/s105.webp', [96, 160]), 'tint' => 'bg-rose-50 border-rose-200/70'],
                ['label' => 'Doğum Günü', 'url' => route('products.index', ['occasions' => ['dogum-gunu']]), 'img' => \App\Support\MediaUrl::bestVariant('images/studio-products/s107.webp', [96, 160]), 'tint' => 'bg-teal-50 border-teal-200/70'],
                ['label' => 'VIP Premium', 'url' => route('products.index', ['search' => 'VIP']), 'img' => \App\Support\MediaUrl::bestVariant('images/studio-products/s111.webp', [96, 160]), 'tint' => 'bg-slate-100 border-slate-200'],
                ['label' => 'Kendi Buketin', 'url' => route('custom-bouquet.index'), 'img' => \App\Support\MediaUrl::bestVariant('images/studio-products/s046.webp', [96, 160]), 'tint' => 'bg-emerald-50 border-emerald-200/70'],
            ];

            $quickCircleItems = array_merge($quickCircleItems, $quickSmartItems);
        @endphp

        <div class="flex items-center gap-2.5 sm:gap-4 overflow-x-auto no-scrollbar pb-1">
            @foreach($quickCircleItems as $qc)
                <a href="{{ $qc['url'] }}" class="shrink-0 w-20 sm:w-24 flex flex-col items-center text-center group">
                    <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl {{ $qc['tint'] }} border p-2 surface-soft overflow-hidden transition group-hover:border-rose-400 flex items-center justify-center">
                        <img src="{{ $qc['img'] }}" alt="" aria-hidden="true" width="64" height="64" loading="lazy" decoding="async" class="w-full h-full object-contain">
                    </div>
                    <span class="text-[11px] font-extrabold text-slate-700 group-hover:text-rose-600 mt-1.5 line-clamp-2 leading-tight">
                        {{ $qc['label'] }}
                    </span>
                </a>
            @endforeach
        </div>
    </section>

    @if(($popularShowcaseActive ?? true) && $featuredProducts->isNotEmpty())
        <!-- 3. ÖNE ÇIKAN ÇİÇEK TASARIMLARI (2-5 Sütun Grid) -->
        <section class="max-w-[1720px] mx-auto px-3 sm:px-6 lg:px-8 xl:px-12 py-6 sm:py-8 w-full overflow-hidden">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-5">
                <div>
                    <div class="inline-flex items-center gap-1.5 text-[11px] font-black text-rose-600 uppercase tracking-wider mb-0.5">
                        <i class="fas fa-fire"></i> {{ $popularShowcaseEyebrow ?? 'Öne Çıkanlar' }}
                    </div>
                    <h2 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">{{ $popularShowcaseTitle ?? 'Popüler Çiçek Tasarımları' }}</h2>
                </div>
                <a href="{{ route('products.index') }}" aria-label="Popüler çiçek tasarımlarının tümünü gör" class="text-xs font-black text-rose-600 hover:underline flex items-center gap-1 self-start sm:self-auto">
                    Tümünü Gör <i class="fas fa-arrow-right text-[10px]"></i>
                </a>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-3 sm:gap-5">
                @foreach($featuredProducts as $prod)
                    <x-product-card :product="$prod" />
                @endforeach
            </div>
        </section>
    @endif

    <!-- 3.5 ÇİÇEKSEPETİ STİLİ 2'Lİ AYDINLIK PASTEL KAMPANYA BANNERLARI -->
    @php
        $b6 = $banners->firstWhere('position', 'grid_6');
        $b6Attrs = \App\Models\Banner::responsiveAttributes($b6, 'images/banners/promo-dogumgunu.webp', [480, 720], 1280);
        $colVazodaAttrs = \App\Models\Banner::responsiveAttributes(null, 'images/banners/col-vazoda.webp', [480, 720], 1280);
    @endphp
    <section class="max-w-[1720px] mx-auto px-3 sm:px-6 lg:px-8 xl:px-12 py-4 w-full overflow-hidden cv-auto">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 sm:gap-5 items-stretch">
            <a href="{{ $b6->link_url ?? route('products.index', ['search' => 'Doğum Günü']) }}"
               class="relative rounded-2xl overflow-hidden min-h-[212px] sm:min-h-[238px] group flex flex-col bg-[#FFF8EE] border border-amber-200/75 surface-soft">
                <img src="{{ $b6Attrs['src'] }}"
                     @if($b6Attrs['srcset']) srcset="{{ $b6Attrs['srcset'] }}" sizes="(max-width: 767px) calc(100vw - 24px), 48vw" @endif
                     alt="{{ $b6->title ?? 'Doğum Günü & Kutlama Buketleri' }}"
                     width="640" height="220" loading="lazy" decoding="async"
                     class="absolute inset-0 w-full h-full object-cover object-right transition-transform duration-500 group-hover:scale-[1.02]">
                <div class="absolute inset-y-0 left-0 w-[64%] sm:w-[58%] bg-gradient-to-r from-[#FFF8EE] via-[#FFF8EE]/90 sm:via-[#FFF8EE]/78 to-transparent pointer-events-none"></div>
                <div class="relative z-10 flex-1 p-5 sm:p-6 flex flex-col justify-between gap-3 max-w-[60%] sm:max-w-[56%]">
                    <div>
                        <span class="inline-block px-3 py-0.5 bg-emerald-700 text-white text-[10px] font-black uppercase rounded-full">AYNI GÜN TESLİMAT</span>
                        <h2 class="text-lg sm:text-xl font-black text-slate-900 leading-tight mt-2 line-clamp-2">{{ $b6->title ?? 'Doğum Günü & Kutlama Buketleri' }}</h2>
                        <p class="text-xs text-slate-700 font-medium mt-1 line-clamp-2">{{ $b6->subtitle ?? 'Sevdiklerinize neşe dolu taze renkler gönderin.' }}</p>
                    </div>
                    <span class="text-xs font-black text-rose-700 group-hover:text-rose-900 inline-flex items-center gap-1.5 transition">
                        <span>{{ $b6->button_text ?? 'Seçimi Gör' }}</span>
                        <i class="fas fa-arrow-right text-[10px] group-hover:translate-x-1 transition-transform"></i>
                    </span>
                </div>
            </a>

            <a href="{{ route('category.show', 'vazoda-ve-kutuda-cicekler') }}"
               class="relative rounded-2xl overflow-hidden min-h-[212px] sm:min-h-[238px] group flex flex-col bg-[#FFF3F6] border border-rose-200/75 surface-soft">
                <img src="{{ $colVazodaAttrs['src'] }}"
                     @if($colVazodaAttrs['srcset']) srcset="{{ $colVazodaAttrs['srcset'] }}" sizes="(max-width: 767px) calc(100vw - 24px), 48vw" @endif
                     alt="Özel Vazoda & Hediye Aranjmanları"
                     width="640" height="220" loading="lazy" decoding="async"
                     class="absolute inset-0 w-full h-full object-cover object-[76%_center] transition-transform duration-500 group-hover:scale-[1.02]">
                <div class="absolute inset-y-0 left-0 w-[64%] sm:w-[58%] bg-gradient-to-r from-[#FFF3F6] via-[#FFF3F6]/90 sm:via-[#FFF3F6]/80 to-transparent pointer-events-none"></div>
                <div class="relative z-10 flex-1 p-5 sm:p-6 flex flex-col justify-between gap-3 max-w-[60%] sm:max-w-[56%]">
                    <div>
                        <span class="inline-block px-3 py-0.5 bg-rose-600 text-white text-[10px] font-black uppercase rounded-full">ATÖLYE TASARIMLARI</span>
                        <h2 class="text-lg sm:text-xl font-black text-slate-900 leading-tight mt-2 line-clamp-2">Vazoda Zarif Tasarımlar</h2>
                        <p class="text-xs text-slate-700 font-medium mt-1 line-clamp-2">Cam vazoda uzun ömürlü gül, papatya ve lilyum aranjmanları.</p>
                    </div>
                    <span class="text-xs font-black text-emerald-800 group-hover:text-emerald-950 inline-flex items-center gap-1.5 transition">
                        <span>Aranjmanları İncele</span>
                        <i class="fas fa-arrow-right text-[10px] group-hover:translate-x-1 transition-transform"></i>
                    </span>
                </div>
            </a>
        </div>
    </section>

    <!-- 4. AYNI GÜN HIZLI TESLİMAT VİTRİNİ (Yatay Kaydırmalı) -->
    <section class="max-w-[1720px] mx-auto px-3 sm:px-6 lg:px-8 xl:px-12 py-4 sm:py-6 w-full overflow-hidden cv-auto"
             x-data="{
                 scrollLeft() { $refs.sameDaySlider.scrollBy({ left: -320, behavior: 'smooth' }); },
                 scrollRight() { $refs.sameDaySlider.scrollBy({ left: 320, behavior: 'smooth' }); }
             }">
        <div class="bg-white border border-rose-100/80 rounded-2xl p-4 sm:p-6 surface-soft">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4 pb-3 border-b border-slate-100">
                <div>
                    <div class="inline-flex items-center gap-1.5 px-3 py-0.5 rounded-full text-[11px] font-black text-rose-700 bg-rose-50 border border-rose-200/70 mb-1">
                        <i class="fas fa-truck-fast text-xs text-rose-600"></i>
                        <span>Ekspres Kurye</span>
                    </div>
                    <h2 class="text-lg sm:text-2xl font-black text-slate-900 tracking-tight">Aynı Gün Hızlı Teslimat</h2>
                </div>

                <div class="flex items-center gap-2 self-start sm:self-auto">
                    <a href="{{ route('products.index', ['badge' => 'AYNI GÜN']) }}"
                       aria-label="Aynı gün teslimat ürünlerinin tümünü gör"
                       class="inline-flex items-center gap-1.5 bg-rose-600 hover:bg-rose-700 text-white text-xs font-black px-4 py-2 rounded-full transition">
                        <span>Tümünü Gör</span>
                        <i class="fas fa-chevron-right text-[9px]"></i>
                    </a>
                    <button type="button" @click="scrollLeft()" aria-label="Geri"
                            class="w-8 h-8 rounded-full bg-white hover:bg-rose-50 text-slate-700 border border-slate-200 flex items-center justify-center text-xs cursor-pointer transition">
                        <i class="fas fa-chevron-left"></i>
                    </button>
                    <button type="button" @click="scrollRight()" aria-label="İleri"
                            class="w-8 h-8 rounded-full bg-white hover:bg-rose-50 text-slate-700 border border-slate-200 flex items-center justify-center text-xs cursor-pointer transition">
                        <i class="fas fa-chevron-right"></i>
                    </button>
                </div>
            </div>

            <div x-ref="sameDaySlider" class="flex gap-3 sm:gap-4 overflow-x-auto snap-x snap-mandatory scroll-smooth pb-2 no-scrollbar">
                @foreach($sameDayFlowers as $sdf)
                    <div class="w-[46vw] sm:w-[230px] lg:w-[245px] shrink-0 snap-start">
                        <x-product-card :product="$sdf" />
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- 5. KENDİ BUKETİNİ KENDİN OLUŞTUR (ATÖLYE BANNERI - TAZEBUKETLER TEMASI) -->
    <section class="max-w-[1720px] mx-auto px-3 sm:px-6 lg:px-8 xl:px-12 my-6 w-full overflow-hidden cv-auto">
        <div class="relative bg-gradient-to-br from-white via-rose-50/85 to-forest-50/75 rounded-2xl p-6 sm:p-9 lg:p-10 text-slate-900 surface-soft overflow-hidden border border-rose-200/75">
            <div class="pointer-events-none absolute -top-16 -right-16 w-56 h-56 rounded-full bg-rose-200/30 blur-2xl" aria-hidden="true"></div>
            <div class="pointer-events-none absolute -bottom-16 -left-12 w-56 h-56 rounded-full bg-forest-200/35 blur-2xl" aria-hidden="true"></div>

            <div class="relative z-10 grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                <div class="lg:col-span-7 space-y-4 text-center lg:text-left">
                    <div class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-forest-50 text-forest-700 text-[11px] font-black uppercase tracking-wider border border-forest-200/80">
                        <i class="fas fa-wand-magic-sparkles text-rose-600"></i>
                        <span>Atölye Tasarım Sihirbazı</span>
                    </div>

                    <h2 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight leading-tight">
                        Kendi Buketini <span class="text-rose-600">Kendin Tasarla!</span>
                    </h2>

                    <p class="text-xs sm:text-sm text-slate-600 font-medium max-w-xl mx-auto lg:mx-0 leading-relaxed">
                        Sevdiğiniz çiçekleri tek tek dal olarak seçin, dilediğiniz buket paket kağıdını ve kurdele rengini belirleyin. Usta çiçekçilerimiz hayalinizdeki buketi taptaze hazırlasın.
                    </p>

                    <div class="flex flex-wrap items-center justify-center lg:justify-start gap-2 pt-1">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white border border-rose-200/80 text-[11px] font-bold text-slate-700 shadow-2xs">
                            <span class="w-4 h-4 rounded-full bg-rose-600 text-white text-[10px] font-black inline-flex items-center justify-center">1</span>
                            Çiçeğini Seç
                        </span>
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white border border-rose-200/80 text-[11px] font-bold text-slate-700 shadow-2xs">
                            <span class="w-4 h-4 rounded-full bg-rose-600 text-white text-[10px] font-black inline-flex items-center justify-center">2</span>
                            Ambalaj &amp; Kurdele
                        </span>
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white border border-forest-200/80 text-[11px] font-bold text-forest-800 shadow-2xs">
                            <span class="w-4 h-4 rounded-full bg-forest-600 text-white text-[10px] font-black inline-flex items-center justify-center">3</span>
                            Ustan Hazırlasın
                        </span>
                    </div>

                    <div class="pt-2">
                        <a href="{{ route('custom-bouquet.index') }}"
                           class="inline-flex items-center gap-2 bg-rose-600 hover:bg-rose-700 text-white font-black text-xs sm:text-sm px-6 py-3 rounded-full shadow-md transition hover:-translate-y-0.5">
                            <i class="fas fa-paint-brush"></i>
                            <span>Buketi Tasarlamaya Başla &rarr;</span>
                        </a>
                    </div>
                </div>

                <div class="lg:col-span-5 flex justify-center">
                    <div class="w-full max-w-sm bg-white rounded-2xl p-4 sm:p-5 border border-rose-100 surface-soft text-center space-y-3">
                        <div class="flex items-center justify-between text-[10px] font-black uppercase tracking-wider px-1">
                            <span class="text-rose-600 flex items-center gap-1.5">
                                <i class="fas fa-spa"></i> Özel Tasarım Atölyesi
                            </span>
                            <span class="px-2.5 py-0.5 rounded-full bg-forest-50 text-forest-700 border border-forest-200/80">Canlı Önizleme</span>
                        </div>
                        <div class="w-full aspect-[4/3] rounded-xl bg-white border border-rose-100/80 p-3 flex items-center justify-center overflow-hidden">
                            <img src="{{ \App\Support\MediaUrl::variant('images/studio-products/s046.webp', 480) }}" alt="Özel Tasarım Buket Atölyesi" width="192" height="192" loading="lazy" decoding="async" class="w-44 h-44 sm:w-48 sm:h-48 object-contain">
                        </div>
                        <div class="flex items-center justify-around bg-forest-50/75 border border-forest-100 rounded-xl px-3 py-2 text-[11px] text-forest-800 font-extrabold">
                            <span>1. Çiçeğini Seç</span>
                            <span class="text-rose-500">&rarr;</span>
                            <span>2. Ambalaj Seç</span>
                            <span class="text-rose-500">&rarr;</span>
                            <span>3. Gönder</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 6. KATEGORİ BAZLI VİTRİN ŞERİTLERİ -->
    @if(isset($categoryShowcases) && $categoryShowcases->isNotEmpty())
        @foreach($categoryShowcases as $catShowcase)
            <section class="max-w-[1720px] mx-auto px-3 sm:px-6 lg:px-8 xl:px-12 py-5 w-full overflow-hidden cv-auto">
                <div class="flex items-center justify-between gap-2 mb-4 pb-2 border-b border-slate-200">
                    <div class="flex items-center gap-2.5">
                        <img src="{{ $catShowcase->thumb_url }}" alt="" aria-hidden="true" width="32" height="32" loading="lazy" decoding="async" class="w-8 h-8 rounded-sm object-contain bg-white border border-slate-200">
                        <h2 class="text-lg sm:text-xl font-black text-slate-900 tracking-tight">{{ $catShowcase->name }}</h2>
                    </div>
                    <a href="{{ route('category.show', $catShowcase->slug) }}" aria-label="{{ $catShowcase->name }} kategorisinin tümünü gör" class="text-xs font-black text-rose-700 hover:underline shrink-0">
                        Tümünü Gör &rarr;
                    </a>
                </div>

                <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-5">
                    @foreach($catShowcase->products->take(4) as $catProd)
                        <x-product-card :product="$catProd" :category-label="$catShowcase->name" />
                    @endforeach
                </div>
            </section>
        @endforeach
    @endif

    <!-- 6.5 DÖNÜŞÜMLÜ 3'LÜ SOFT PASTEL GÖNDERİM AMACI BANNERLARI -->
    @php
        $occBanners = [
            [
                'attrs' => \App\Models\Banner::responsiveAttributes(null, 'images/banners/hero-main.webp', [600, 900], 1280),
                'url' => route('products.index', ['occasions' => ['ask']]),
                'alt' => 'Sevgiliye & Yıldönümü Çiçekleri',
                'badge' => 'Aşk &amp; Yıldönümü',
                'bg' => 'bg-[#FDF0F4] border-rose-200/75',
                'grad' => 'from-[#FDF0F4] via-[#FDF0F4]/90 to-transparent',
                'badge_color' => 'text-rose-700',
                'title' => 'Sevgiliye Kırmızı Güller',
            ],
            [
                'attrs' => \App\Models\Banner::responsiveAttributes(null, 'images/banners/col-orkideler.webp', [480, 720], 1280),
                'url' => route('products.index', ['occasions' => ['yeni-is']]),
                'alt' => 'Yeni İş & Terfi Orkideleri',
                'badge' => 'Ofis &amp; Kutlama',
                'bg' => 'bg-[#EFF8F3] border-emerald-200/75',
                'grad' => 'from-[#EFF8F3] via-[#EFF8F3]/90 to-transparent',
                'badge_color' => 'text-emerald-800',
                'title' => 'Yeni İş & Terfi Orkideleri',
            ],
            [
                'attrs' => \App\Models\Banner::responsiveAttributes(null, 'images/banners/col-buketler.webp', [480, 720], 1280),
                'url' => route('products.index', ['occasions' => ['gecmis-olsun']]),
                'alt' => 'Geçmiş Olsun & Moral Buketleri',
                'badge' => 'Moral &amp; Tebessüm',
                'bg' => 'bg-[#F3EEFE] border-purple-200/75',
                'grad' => 'from-[#EFE8FD] via-[#EFE8FD]/90 to-transparent',
                'badge_color' => 'text-purple-800',
                'title' => 'Geçmiş Olsun Buketleri',
            ],
        ];
    @endphp
    <section class="max-w-[1720px] mx-auto px-3 sm:px-6 lg:px-8 xl:px-12 py-4 w-full overflow-hidden cv-auto">
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 items-stretch">
            @foreach ($occBanners as $ob)
                <a href="{{ $ob['url'] }}"
                   class="relative rounded-2xl overflow-hidden min-h-[155px] sm:min-h-[175px] group flex flex-col border {{ $ob['bg'] }} surface-soft surface-soft-hover">
                    <img src="{{ $ob['attrs']['src'] }}"
                         srcset="{{ $ob['attrs']['srcset'] }}"
                         sizes="(max-width: 639px) 94vw, (max-width: 1279px) 32vw, 540px"
                         alt="{{ $ob['alt'] }}"
                         width="440" height="175" loading="lazy" decoding="async"
                         class="absolute inset-0 w-full h-full object-cover object-right transition-transform duration-500 group-hover:scale-[1.03]">
                    <div class="absolute inset-y-0 left-0 w-[64%] sm:w-[58%] bg-gradient-to-r {{ $ob['grad'] }} pointer-events-none"></div>
                    <div class="relative z-10 flex-1 p-4 sm:p-5 flex flex-col justify-between gap-3 max-w-[62%]">
                        <div>
                            <span class="text-[10px] font-black uppercase {{ $ob['badge_color'] }} block">{!! $ob['badge'] !!}</span>
                            <h2 class="text-base sm:text-lg font-black text-slate-900 leading-tight mt-0.5">{{ $ob['title'] }}</h2>
                        </div>
                        <span class="inline-flex items-center gap-1.5 text-xs font-black text-slate-800 group-hover:text-rose-700 transition">
                            <span>Keşfet</span>
                            <i class="fas fa-arrow-right text-[10px] group-hover:translate-x-1 transition-transform" aria-hidden="true"></i>
                        </span>
                    </div>
                </a>
            @endforeach
        </div>
    </section>

    <!-- 7. FOTOĞRAFLI ONAY SÜRECİ & SON SİPARİŞ SAATLERİ TABLOSU -->
    <section class="max-w-[1720px] mx-auto px-3 sm:px-6 lg:px-8 xl:px-12 py-8 w-full overflow-hidden cv-auto">
        <div class="bg-white border border-slate-200/75 rounded-2xl p-5 sm:p-8 surface-soft space-y-8">
            <div class="text-center max-w-2xl mx-auto">
                <span class="inline-flex items-center gap-1.5 px-3.5 py-1 bg-emerald-50 text-emerald-800 border border-emerald-200/70 rounded-full text-[11px] font-black uppercase tracking-wider mb-2">
                    <i class="fas fa-camera"></i> TazeBuketler Güvencesi
                </span>
                <h2 class="text-xl sm:text-3xl font-black text-slate-900 tracking-tight">
                    Aynı Gün Çiçek Siparişi: Hazırlık &amp; Fotoğraf Onayı
                </h2>
                <p class="text-xs sm:text-sm text-slate-500 mt-1.5">
                    Gün içinde verdiğiniz tüm siparişler atölyemizde hazırlanır, yola çıkmadan önce fotoğrafıyla onayınıza sunulur.
                </p>
            </div>

            <!-- 3 Adımlı Süreç -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="p-4 sm:p-5 bg-slate-50/70 border border-slate-200/70 rounded-2xl flex items-start gap-3.5">
                    <div class="w-10 h-10 rounded-full bg-rose-600 text-white font-black flex items-center justify-center shrink-0 shadow-xs">1</div>
                    <div>
                        <h3 class="text-sm font-black text-slate-900">Atölyede Taze Hazırlık</h3>
                        <p class="text-xs text-slate-600 mt-1 leading-relaxed">Her sabah mezattan gelen taze çiçekler usta çiçekçilerimiz tarafından özenle hazırlanır.</p>
                    </div>
                </div>
                <div class="p-4 sm:p-5 bg-slate-50/70 border border-slate-200/70 rounded-2xl flex items-start gap-3.5">
                    <div class="w-10 h-10 rounded-full bg-rose-600 text-white font-black flex items-center justify-center shrink-0 shadow-xs">2</div>
                    <div>
                        <h3 class="text-sm font-black text-slate-900">Fotoğrafı Size Onaylatılır</h3>
                        <p class="text-xs text-slate-600 mt-1 leading-relaxed">Çiçeğiniz kuryeye verilmeden önce gerçek fotoğrafı paylaşılır; ne gönderdiğinizi önceden görürsünüz.</p>
                    </div>
                </div>
                <div class="p-4 sm:p-5 bg-slate-50/70 border border-slate-200/70 rounded-2xl flex items-start gap-3.5">
                    <div class="w-10 h-10 rounded-full bg-emerald-700 text-white font-black flex items-center justify-center shrink-0 shadow-xs">3</div>
                    <div>
                        <h3 class="text-sm font-black text-slate-900">Kuryemiz Adrese Teslim Eder</h3>
                        <p class="text-xs text-slate-600 mt-1 leading-relaxed">Seçtiğiniz saat diliminde güvenli çiçek kuryemizle alıcıya imza karşılığı teslim edilir.</p>
                    </div>
                </div>
            </div>

            <!-- Son Sipariş Saatleri Tablosu -->
            <div>
                <h3 class="text-sm sm:text-base font-black text-slate-900 mb-3">Teslimat Seçenekleri ve Son Sipariş Saatleri</h3>
                <div class="overflow-x-auto border border-slate-200/75 rounded-2xl">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-100 text-slate-700 font-black uppercase text-[11px]">
                            <tr>
                                <th class="px-4 py-3">Teslimat Türü</th>
                                <th class="px-4 py-3">Kapsama Alanı</th>
                                <th class="px-4 py-3">Son Sipariş Saati</th>
                                <th class="px-4 py-3">Kurye Ücreti</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 bg-white text-slate-700">
                            <tr>
                                <td class="px-4 py-3 font-bold text-slate-900">Aynı Gün Özel Kurye</td>
                                <td class="px-4 py-3">İstanbul Açık Bölgeler (Merkez: Esenyurt)</td>
                                <td class="px-4 py-3 font-bold">Saat 17:30'a kadar</td>
                                <td class="px-4 py-3"><span class="px-2 py-0.5 bg-slate-100 text-slate-800 font-black rounded-sm">Merkez Bölgeler Ücretsiz / Bölge Tarifesi</span></td>
                            </tr>
                            <tr>
                                <td class="px-4 py-3 font-bold text-slate-900">Akşam Dilimi Kurye (18:00 - 22:00)</td>
                                <td class="px-4 py-3">İstanbul Açık İlçeler</td>
                                <td class="px-4 py-3 font-bold">Saat 18:00'a kadar</td>
                                <td class="px-4 py-3"><span class="px-2 py-0.5 bg-slate-100 text-slate-800 font-black rounded-sm">Ödeme Adımında Netleşir</span></td>
                            </tr>
                            <tr>
                                <td class="px-4 py-3 font-bold text-slate-900">Planlı İleri Tarihli Teslimat</td>
                                <td class="px-4 py-3">Doğum Günü, Yıldönümü &amp; Özel Günler</td>
                                <td class="px-4 py-3 font-bold">Seçilen Tarih Saat Dilimi</td>
                                <td class="px-4 py-3"><span class="px-2 py-0.5 bg-slate-100 text-slate-800 font-black rounded-sm">Bölgeye Göre Belirlenir</span></td>
                            </tr>
                            <tr>
                                <td class="px-4 py-3 font-bold text-slate-900">VIP Hızlı Kurye (60 - 90 Dk)</td>
                                <td class="px-4 py-3">Acil &amp; Öncelikli Atölye Hazırlığı</td>
                                <td class="px-4 py-3 font-bold">09:00 - 20:00 Arası</td>
                                <td class="px-4 py-3 font-bold text-rose-600">Ödeme Adımında Belirtilir</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>

    <!-- 8. MÜŞTERİ YORUMLARI & GOOGLE HARİTALAR CANLI ENTEGRASYONU -->
    @if($googleReviews->isNotEmpty())
        <section class="max-w-[1720px] mx-auto px-3 sm:px-6 lg:px-8 xl:px-12 py-6 sm:py-10 w-full overflow-hidden cv-auto">
            <div class="bg-white border border-slate-200/90 rounded-md p-5 sm:p-8 shadow-2xs w-full max-w-full overflow-hidden">
                <div class="text-center max-w-2xl mx-auto mb-8">
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-sm bg-slate-50 text-slate-800 text-xs font-bold border border-slate-200 mb-2">
                        <i class="fas fa-star text-amber-400"></i>
                        <span>Google Haritalar Doğrulanmış Değerlendirmeleri</span>
                    </div>
                    <div class="flex items-center justify-center gap-1.5 text-amber-400 text-sm mb-1">
                        <span class="text-slate-900 font-black text-2xl mr-1">{{ $googleRating ?? '4.9' }}</span>
                        <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i>
                        <span class="text-xs text-slate-500 font-bold ml-1.5">({{ $googleReviewsTotal ?? '486' }}+ İnceleme)</span>
                    </div>
                    <h2 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">Müşterilerimizin Deneyimleri</h2>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 lg:gap-5">
                    @foreach($googleReviews as $review)
                        <div class="bg-slate-50 rounded-md p-4 sm:p-5 border border-slate-200 flex flex-col justify-between">
                            <div>
                                <div class="flex items-center justify-between mb-3">
                                    <div class="flex items-center gap-2.5">
                                        <div class="w-8 h-8 rounded-full bg-slate-800 text-white font-black text-xs flex items-center justify-center">
                                            {{ mb_substr($review->name, 0, 1) }}
                                        </div>
                                        <div>
                                            <div class="font-extrabold text-xs text-slate-900">{{ $review->name }}</div>
                                            <div class="text-[10px] text-slate-500">{{ $review->location ?: 'İstanbul' }}</div>
                                        </div>
                                    </div>
                                    <div class="flex text-amber-400 text-[10px] gap-0.5">
                                        @for($i = 1; $i <= ($review->rating ?: 5); $i++)
                                            <i class="fas fa-star"></i>
                                        @endfor
                                    </div>
                                </div>
                                <p class="text-xs text-slate-700 leading-relaxed italic">"{{ $review->comment }}"</p>
                            </div>
                            <div class="mt-3 pt-2.5 border-t border-slate-200/70 text-[10px] text-emerald-700 font-bold flex items-center gap-1">
                                <i class="fas fa-check-circle"></i>
                                <span>Doğrulanmış Teslimat</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <!-- 9. SIKÇA SORULAN SORULAR (10 MADDELİK AKORDEON) + ONLINE ÇİÇEK REHBERİ -->
    @if($faqs->isNotEmpty())
        <section class="max-w-[1720px] mx-auto px-3 sm:px-6 lg:px-8 xl:px-12 pb-10 w-full overflow-hidden cv-auto">
            <div class="bg-white border border-slate-200/75 rounded-2xl p-5 sm:p-8 surface-soft" x-data="{ openFaq: 0 }">
                <div class="mb-5 pb-3 border-b border-slate-100">
                    <span class="text-[11px] font-black uppercase text-rose-600 tracking-wider">Merak Edilenler</span>
                    <h2 class="text-xl sm:text-2xl font-black text-slate-900 mt-0.5">Çiçek Siparişi Hakkında Sıkça Sorulan Sorular</h2>
                </div>

                <div class="divide-y divide-slate-200">
                    @foreach($faqs as $idx => $faq)
                        <div>
                            <button type="button" @click="openFaq = (openFaq === {{ $idx }} ? null : {{ $idx }})"
                                    class="w-full py-3.5 text-left flex items-center justify-between gap-4 cursor-pointer group">
                                <span class="text-xs sm:text-sm font-extrabold text-slate-900 group-hover:text-rose-600 transition">
                                    {{ $faq->question }}
                                </span>
                                <i class="fas fa-chevron-down text-xs text-slate-400 transition-transform shrink-0"
                                   :class="openFaq === {{ $idx }} ? 'rotate-180 text-rose-600' : ''"></i>
                            </button>
                            <div x-show="openFaq === {{ $idx }}" x-cloak class="pb-4 text-xs sm:text-sm text-slate-600 leading-relaxed">
                                {{ $faq->answer }}
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

</x-frontend-layout>
