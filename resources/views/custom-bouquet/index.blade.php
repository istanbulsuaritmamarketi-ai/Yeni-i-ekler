<x-frontend-layout>
    <x-slot name="title">Kendi Buketini Kendin Oluştur &amp; Tasarla — {{ config('app.name', 'TazeBuketler.com') }}</x-slot>

    @php
        $hasAtelierItems = !empty($stems) && count($stems) > 0;
        $noteOccasions = ['Sevgi & Aşk', 'Doğum Günü', 'Yıldönümü', 'Tebrik & Kutlama', 'Özür Dilerim', 'Geçmiş Olsun'];
    @endphp

    <div class="py-6 sm:py-10 bg-[#fbf9fa] min-h-screen" x-data="bouquetBuilder()">
        <div class="max-w-[1536px] mx-auto px-3 sm:px-6 lg:px-8 xl:px-12 space-y-6">

            <!-- ÜST BAŞLIK -->
            <div class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200/75 surface-soft space-y-2">
                <nav class="flex items-center gap-1.5 text-[11px] text-slate-400 font-semibold">
                    <a href="{{ route('home') }}" class="hover:text-rose-600 transition">Ana Sayfa</a>
                    <i class="fas fa-chevron-right text-[8px] text-slate-300"></i>
                    <span class="text-slate-600">Kendi Buketini Oluştur</span>
                </nav>
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight flex items-center gap-2.5">
                            <span class="w-9 h-9 rounded-2xl bg-rose-50 text-rose-600 flex items-center justify-center text-base shrink-0">
                                <i class="fas fa-magic"></i>
                            </span>
                            <span>Kendi Çiçek Buketini Kendin Oluştur</span>
                        </h1>
                        <p class="text-xs text-slate-500 mt-1">
                            Çiçek dallarını tek tek seçin, ambalaj kağıdı ve kurdeleyi belirleyin; sağdaki sahnede buketinizi canlı görün.
                        </p>
                    </div>
                    <span class="inline-flex items-center gap-1.5 bg-emerald-50 text-emerald-800 text-[11px] font-black px-3.5 py-1.5 rounded-full border border-emerald-200/80 self-start sm:self-auto shrink-0">
                        <i class="fas fa-sparkles text-[10px] text-emerald-600"></i> Kişiye Özel Atölye Tasarımı
                    </span>
                </div>
            </div>

            <!-- BİLDİRİMLER -->
            @if(session('error'))
                <div class="bg-rose-50 border border-rose-200 text-rose-800 px-5 py-4 rounded-2xl text-xs font-bold flex items-center gap-2.5 surface-soft">
                    <i class="fas fa-exclamation-circle text-rose-600 text-base"></i>
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            @if(!$hasAtelierItems)
                <!-- HENÜZ YÖNETİCİ TARAFINDAN DAL EKLENMEDİĞİNDE ZARİF BEKLEME SAHNESİ -->
                <div class="bg-white rounded-3xl p-8 sm:p-14 text-center border border-rose-100/80 surface-soft max-w-3xl mx-auto space-y-5">
                    <div class="w-20 h-20 rounded-full bg-rose-50 text-rose-600 flex items-center justify-center text-3xl mx-auto border border-rose-100">
                        <i class="fas fa-spa"></i>
                    </div>
                    <div class="space-y-2">
                        <h2 class="font-black text-lg sm:text-xl text-slate-900">Atölyemizde Yeni Sezon Çiçekleri Hazırlanıyor</h2>
                        <p class="text-xs sm:text-sm text-slate-500 max-w-lg mx-auto leading-relaxed">
                            Çiçek ustalarımız günün en taze dallarını ve özel ambalaj serilerini atölyeye hazırlıyor. Çok yakında dilediğiniz çiçekleri seçip sağda canlı görerek kendi buketinizi tasarlayabileceksiniz.
                        </p>
                    </div>

                    @if(auth()->check() && (auth()->user()->is_admin || in_array(auth()->user()->role, ['admin', 'superadmin'])))
                        <div class="pt-2">
                            <a href="{{ route('admin.bouquet-items.index') }}"
                               class="inline-flex items-center gap-2 px-6 py-3 bg-rose-600 hover:bg-rose-700 text-white rounded-full text-xs sm:text-sm font-black shadow-md transition hover:-translate-y-0.5">
                                <i class="fas fa-plus"></i>
                                <span>Yönetim Paneli: İlk Çiçeklerinizi Ekleyin →</span>
                            </a>
                        </div>
                    @else
                        <div class="pt-2">
                            <a href="{{ route('products.index') }}"
                               class="inline-flex items-center gap-2 px-6 py-3 bg-slate-900 hover:bg-rose-600 text-white rounded-full text-xs sm:text-sm font-black shadow-md transition hover:-translate-y-0.5">
                                <i class="fas fa-store"></i>
                                <span>Hazır Buketlerimizi İnceleyin →</span>
                            </a>
                        </div>
                    @endif
                </div>
            @else
                <form action="{{ route('custom-bouquet.add') }}" method="POST" id="custom-bouquet-form" class="space-y-6">
                    @csrf
                    <input type="hidden" name="redirect_to" x-model="submitTarget">

                    <!-- DİNAMİK HIZLI BAŞLANGIÇ TARİFLERİ -->
                    @if(!empty($starterRecipes))
                        <div class="bg-white rounded-3xl p-4 sm:p-5 border border-slate-200/75 surface-soft">
                            <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                                <span class="text-xs font-black text-slate-900 flex items-center gap-2">
                                    <i class="fas fa-wand-magic-sparkles text-rose-600"></i>
                                    <span>Hazır Tariflerle Hızlı Başla</span>
                                </span>
                                <button type="button" x-show="totalStems > 0" x-cloak @click="resetAtelier()"
                                        class="text-[11px] font-bold text-slate-500 hover:text-rose-600 cursor-pointer transition">
                                    <i class="fas fa-rotate-left mr-1"></i> Seçimi Sıfırla
                                </button>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                @foreach($starterRecipes as $recipe)
                                    <button type="button"
                                            @click="applyRecipe(@js($recipe))"
                                            class="px-4 py-2 rounded-full border text-left transition cursor-pointer flex items-center gap-2"
                                            :class="activeRecipe === '{{ $recipe['key'] }}' ? 'border-rose-500 bg-rose-50 text-rose-800 ring-2 ring-rose-500/20' : 'border-slate-200 bg-slate-50/70 hover:border-rose-300 hover:bg-rose-50/40 text-slate-700'">
                                        <i class="fas fa-sparkles text-[10px] text-rose-500"></i>
                                        <span class="text-xs font-black">{{ $recipe['title'] }}</span>
                                        <span class="text-[10px] text-slate-500 hidden sm:inline">({{ $recipe['subtitle'] }})</span>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8 items-start">

                        <!-- SOL ATÖLYE MASASI (7 KOLON): 3 AKICI ADIM -->
                        <div class="lg:col-span-7 xl:col-span-8 space-y-5">

                            <!-- ADIM SEKMELERİ -->
                            <div class="bg-white rounded-2xl p-2 border border-slate-200/75 surface-soft grid grid-cols-3 gap-2">
                                <button type="button" @click="activeTab = 'stems'"
                                        class="py-2.5 px-3 rounded-xl text-xs font-black transition cursor-pointer flex items-center justify-center gap-2"
                                        :class="activeTab === 'stems' ? 'bg-rose-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-50'">
                                    <span class="w-5 h-5 rounded-full text-[10px] flex items-center justify-center shrink-0"
                                          :class="activeTab === 'stems' ? 'bg-white/25 text-white' : 'bg-slate-200 text-slate-700'">1</span>
                                    <span class="truncate">Çiçek Seç</span>
                                </button>
                                <button type="button" @click="activeTab = 'wrapping'"
                                        class="py-2.5 px-3 rounded-xl text-xs font-black transition cursor-pointer flex items-center justify-center gap-2"
                                        :class="activeTab === 'wrapping' ? 'bg-rose-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-50'">
                                    <span class="w-5 h-5 rounded-full text-[10px] flex items-center justify-center shrink-0"
                                          :class="activeTab === 'wrapping' ? 'bg-white/25 text-white' : 'bg-slate-200 text-slate-700'">2</span>
                                    <span class="truncate">Boyut &amp; Ambalaj</span>
                                </button>
                                <button type="button" @click="activeTab = 'finish'"
                                        class="py-2.5 px-3 rounded-xl text-xs font-black transition cursor-pointer flex items-center justify-center gap-2"
                                        :class="activeTab === 'finish' ? 'bg-rose-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-50'">
                                    <span class="w-5 h-5 rounded-full text-[10px] flex items-center justify-center shrink-0"
                                          :class="activeTab === 'finish' ? 'bg-white/25 text-white' : 'bg-slate-200 text-slate-700'">3</span>
                                    <span class="truncate">Kurdele &amp; Kart</span>
                                </button>
                            </div>

                            <!-- ==================== SEKME 1: TEKLİ DAL ÇİÇEKLER ==================== -->
                            <div x-show="activeTab === 'stems'" class="bg-white rounded-3xl p-5 sm:p-7 border border-slate-200/75 surface-soft space-y-5">
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-slate-100">
                                    <div>
                                        <h2 class="text-base sm:text-lg font-black text-slate-900">1. Çiçeklerini &amp; Dal Adetlerini Seç</h2>
                                        <p class="text-xs text-slate-500 mt-0.5">Her + tıklamasında sağdaki buket sahneniz canlı güncellenir.</p>
                                    </div>
                                    <span class="px-3.5 py-1 rounded-full font-black text-xs self-start sm:self-auto"
                                          :class="totalStems >= minStems ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800'"
                                          x-text="totalStems + ' / ' + minStems + ' Dal (Min)'"></span>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-4">
                                    @foreach($stems as $stem)
                                        @continue(isset($stem['is_active']) && !$stem['is_active'])
                                        <div class="rounded-2xl border p-3.5 flex flex-col justify-between bg-white surface-soft-hover relative"
                                             :class="stems['{{ $stem['id'] }}'] > 0 ? 'border-rose-400 ring-2 ring-rose-500/15 bg-rose-50/20' : 'border-slate-200/80 hover:border-rose-300'">
                                            <div>
                                                <div class="w-full h-36 rounded-2xl bg-slate-50/70 overflow-hidden mb-3 relative border border-slate-100">
                                                    <img src="{{ $stem['image'] }}" alt="{{ $stem['name'] }}" width="200" height="144" loading="lazy" decoding="async" class="w-full h-full object-contain p-2">
                                                    <span class="absolute top-2 left-2 w-7 h-7 rounded-full bg-white/95 border border-slate-200/70 flex items-center justify-center text-sm shadow-2xs text-rose-600">
                                                        @if(str_contains($stem['icon'] ?? '', 'fa-'))
                                                            <i class="{{ $stem['icon'] }} text-xs"></i>
                                                        @else
                                                            {{ $stem['icon'] }}
                                                        @endif
                                                    </span>
                                                    <span class="absolute bottom-2 right-2 text-[10px] font-black bg-slate-900/85 text-white px-2.5 py-0.5 rounded-full">
                                                        ₺{{ number_format($stem['price'], 0, ',', '.') }} / Dal
                                                    </span>
                                                </div>

                                                <div class="flex items-center gap-2">
                                                    <span class="w-2.5 h-2.5 rounded-full shrink-0 border border-black/10" style="background-color: {{ $stem['color'] ?? '#e11d48' }}"></span>
                                                    <h3 class="font-extrabold text-xs sm:text-sm text-slate-900 leading-snug truncate">
                                                        {{ $stem['name'] }}
                                                    </h3>
                                                </div>
                                                <p class="text-[11px] text-slate-400 mt-0.5 italic line-clamp-1">
                                                    {{ $stem['meaning'] }}
                                                </p>
                                            </div>

                                            <div class="mt-3.5 pt-3 border-t border-slate-100 flex items-center justify-between gap-2">
                                                <div class="flex items-center border border-slate-200 rounded-full overflow-hidden bg-slate-50">
                                                    <button type="button"
                                                            @click="decrementStem('{{ $stem['id'] }}')"
                                                            :disabled="!stems['{{ $stem['id'] }}'] || stems['{{ $stem['id'] }}'] <= 0"
                                                            class="w-7 h-7 flex items-center justify-center text-slate-600 hover:bg-slate-200 disabled:opacity-30 transition text-xs font-black cursor-pointer">
                                                        <i class="fas fa-minus"></i>
                                                    </button>
                                                    <input type="number"
                                                           name="stems[{{ $stem['id'] }}]"
                                                           x-model.number="stems['{{ $stem['id'] }}']"
                                                           min="0" max="99"
                                                           class="w-9 h-7 text-center text-xs font-black text-slate-900 bg-white border-x border-slate-200 focus:outline-none p-0 [appearance:textfield] [&::-webkit-outer-spin-button]:appearance-none [&::-webkit-inner-spin-button]:appearance-none">
                                                    <button type="button"
                                                            @click="incrementStem('{{ $stem['id'] }}')"
                                                            class="w-7 h-7 flex items-center justify-center text-slate-600 hover:bg-rose-100 hover:text-rose-700 transition text-xs font-black cursor-pointer">
                                                        <i class="fas fa-plus"></i>
                                                    </button>
                                                </div>

                                                <div class="flex gap-1 text-[10px] font-black">
                                                    <button type="button" @click="addStems('{{ $stem['id'] }}', 3)"
                                                            class="px-2 py-1 rounded-full bg-slate-100 hover:bg-rose-100 hover:text-rose-700 text-slate-600 transition cursor-pointer">
                                                        +3
                                                    </button>
                                                    <button type="button" @click="addStems('{{ $stem['id'] }}', 5)"
                                                            class="px-2 py-1 rounded-full bg-slate-100 hover:bg-rose-100 hover:text-rose-700 text-slate-600 transition cursor-pointer">
                                                        +5
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>

                                <div class="pt-3 border-t border-slate-100 flex justify-end">
                                    <button type="button" @click="activeTab = 'wrapping'"
                                            class="px-5 py-2.5 bg-slate-900 hover:bg-rose-600 text-white rounded-full text-xs font-black transition cursor-pointer flex items-center gap-2">
                                        <span>Devam Et: Boyut &amp; Ambalaj</span>
                                        <i class="fas fa-arrow-right text-[10px]"></i>
                                    </button>
                                </div>
                            </div>

                            <!-- ==================== SEKME 2: BOYUT & AMBALAJ ==================== -->
                            <div x-show="activeTab === 'wrapping'" x-cloak class="space-y-5">
                                <!-- Boyut -->
                                <div class="bg-white rounded-3xl p-5 sm:p-7 border border-slate-200/75 surface-soft space-y-4">
                                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                                        <div>
                                            <h2 class="text-base sm:text-lg font-black text-slate-900">2A. Buket Boyutunu Seç</h2>
                                            <p class="text-xs text-slate-500">Buketinizin sarım hacmi ve dolgunluk ölçeği</p>
                                        </div>
                                        <span class="text-xs font-black text-rose-600" x-text="sizeName"></span>
                                    </div>

                                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                                        @foreach($sizes as $size)
                                            <label class="cursor-pointer rounded-2xl border-2 p-4 transition-all flex flex-col justify-between relative"
                                                   :class="selectedSize === '{{ $size['id'] }}' ? 'border-rose-500 ring-2 ring-rose-500/15 bg-rose-50/30' : 'border-slate-200/80 hover:border-slate-300 bg-white'">
                                                <input type="radio" name="size" value="{{ $size['id'] }}" x-model="selectedSize" class="hidden">
                                                <div>
                                                    <div class="flex items-center justify-between mb-2">
                                                        <span class="w-10 h-10 rounded-2xl bg-rose-50 text-rose-600 flex items-center justify-center text-base">
                                                            @if(str_contains($size['icon'] ?? '', 'fa-'))
                                                                <i class="{{ $size['icon'] }}"></i>
                                                            @else
                                                                <i class="fas fa-spa"></i>
                                                            @endif
                                                        </span>
                                                        @if(!empty($size['badge']))
                                                            <span class="text-[10px] font-black px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200/70">
                                                                {{ $size['badge'] }}
                                                            </span>
                                                        @endif
                                                    </div>
                                                    <span class="font-extrabold text-sm text-slate-900 block leading-tight">{{ $size['name'] }}</span>
                                                    @if(!empty($size['description']))
                                                        <span class="text-[11px] text-slate-500 mt-1 block leading-relaxed">{{ $size['description'] }}</span>
                                                    @endif
                                                </div>

                                                <div class="mt-3 pt-2.5 border-t border-slate-100 flex items-center justify-between text-xs font-bold">
                                                    @if((float) $size['price'] > 0)
                                                        <span class="text-rose-600 font-black">+₺{{ number_format($size['price'], 0, ',', '.') }}</span>
                                                    @else
                                                        <span class="text-emerald-600 font-black">Standart (+₺0)</span>
                                                    @endif
                                                    <i class="fas fa-check-circle text-rose-600 text-base" x-show="selectedSize === '{{ $size['id'] }}'"></i>
                                                </div>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>

                                <!-- Ambalaj Kağıdı -->
                                <div class="bg-white rounded-3xl p-5 sm:p-7 border border-slate-200/75 surface-soft space-y-4">
                                    <div class="pb-3 border-b border-slate-100">
                                        <h2 class="text-base sm:text-lg font-black text-slate-900">2B. Ambalaj Kâğıdı &amp; Paket Rengi</h2>
                                        <p class="text-xs text-slate-500">Seçtiğiniz ambalaj rengi sağdaki canlı buket sarımına anında uygulanır.</p>
                                    </div>

                                    @if(empty($packageColors))
                                        <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/75 text-xs text-slate-500">
                                            Standart atölye ambalajıyla hazırlanacaktır.
                                        </div>
                                    @else
                                        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3">
                                            @foreach($packageColors as $pkg)
                                                <label class="cursor-pointer rounded-2xl border-2 p-3 transition-all flex flex-col justify-between"
                                                       :class="selectedPackage === '{{ $pkg['id'] }}' ? 'border-rose-500 ring-2 ring-rose-500/15 bg-rose-50/25' : 'border-slate-200/80 hover:border-slate-300 bg-white'">
                                                    <input type="radio" name="package_color" value="{{ $pkg['id'] }}" x-model="selectedPackage" class="hidden">
                                                    <div>
                                                        @if(!empty($pkg['image']))
                                                            <div class="w-full h-16 rounded-xl mb-2 overflow-hidden bg-slate-50 border border-slate-100">
                                                                <img src="{{ $pkg['image'] }}" alt="{{ $pkg['name'] }}" width="140" height="64" loading="lazy" decoding="async" class="w-full h-full object-cover">
                                                            </div>
                                                        @else
                                                            <div class="w-full h-14 rounded-xl mb-2 flex items-center justify-center shadow-inner" style="background: linear-gradient(135deg, {{ $pkg['color_hex'] }}33, {{ $pkg['color_hex'] }});">
                                                                <span class="w-6 h-6 rounded-full border-2 border-white shadow-sm" style="background-color: {{ $pkg['color_hex'] }};"></span>
                                                            </div>
                                                        @endif
                                                        <span class="font-extrabold text-xs text-slate-900 block">{{ $pkg['name'] }}</span>
                                                        <span class="text-[10px] text-slate-400 mt-0.5 line-clamp-1 block">{{ $pkg['desc'] }}</span>
                                                    </div>
                                                    <div class="mt-2 pt-2 border-t border-slate-100 flex items-center justify-between text-[11px] font-bold">
                                                        <span class="{{ (float) $pkg['price'] > 0 ? 'text-rose-600' : 'text-emerald-600' }}">
                                                            {{ (float) $pkg['price'] > 0 ? '+₺' . number_format($pkg['price'], 0, ',', '.') : 'Dahil' }}
                                                        </span>
                                                        <i class="fas fa-check-circle text-rose-600" x-show="selectedPackage === '{{ $pkg['id'] }}'"></i>
                                                    </div>
                                                </label>
                                            @endforeach
                                        </div>
                                    @endif

                                    <div class="pt-3 border-t border-slate-100 flex items-center justify-between">
                                        <button type="button" @click="activeTab = 'stems'"
                                                class="px-4 py-2 text-xs font-bold text-slate-600 hover:text-slate-900 cursor-pointer">
                                            ← Çiçeklere Dön
                                        </button>
                                        <button type="button" @click="activeTab = 'finish'"
                                                class="px-5 py-2.5 bg-slate-900 hover:bg-rose-600 text-white rounded-full text-xs font-black transition cursor-pointer flex items-center gap-2">
                                            <span>Devam Et: Kurdele &amp; Kart</span>
                                            <i class="fas fa-arrow-right text-[10px]"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <!-- ==================== SEKME 3: KURDELE & KART / USTA NOTU ==================== -->
                            <div x-show="activeTab === 'finish'" x-cloak class="space-y-5">
                                <!-- Kurdele -->
                                <div class="bg-white rounded-3xl p-5 sm:p-7 border border-slate-200/75 surface-soft space-y-4">
                                    <div class="pb-3 border-b border-slate-100">
                                        <h2 class="text-base sm:text-lg font-black text-slate-900">3A. Süsleme Kurdelesi</h2>
                                        <p class="text-xs text-slate-500">Buketin beline bağlanacak özel saten kurdele dokusu</p>
                                    </div>

                                    @if(empty($ribbonColors))
                                        <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/75 text-xs text-slate-500">
                                            Buketiniz uyumlu atölye kurdelesi ile tamamlanacaktır.
                                        </div>
                                    @else
                                        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-6 gap-2.5">
                                            @foreach($ribbonColors as $ribbon)
                                                <label class="cursor-pointer rounded-2xl border-2 p-3 text-center transition-all flex flex-col items-center justify-between gap-1.5"
                                                       :class="selectedRibbon === '{{ $ribbon['id'] }}' ? 'border-rose-500 ring-2 ring-rose-500/15 bg-rose-50/25' : 'border-slate-200/80 hover:border-slate-300 bg-white'">
                                                    <input type="radio" name="ribbon_color" value="{{ $ribbon['id'] }}" x-model="selectedRibbon" class="hidden">
                                                    <div class="w-8 h-8 rounded-full shadow-xs border border-slate-300 flex items-center justify-center" style="background-color: {{ $ribbon['color_hex'] }};">
                                                        <i class="fas fa-check text-[10px]" :class="'{{ strtolower($ribbon['color_hex']) }}' === '#ffffff' ? 'text-slate-800' : 'text-white'" x-show="selectedRibbon === '{{ $ribbon['id'] }}'"></i>
                                                    </div>
                                                    <span class="text-[11px] font-bold text-slate-800 leading-tight">{{ $ribbon['name'] }}</span>
                                                    @if((float) ($ribbon['price'] ?? 0) > 0)
                                                        <span class="text-[10px] font-black text-rose-600">+₺{{ number_format($ribbon['price'], 0, ',', '.') }}</span>
                                                    @endif
                                                </label>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>

                                <!-- Kart Notu & Çiçekçi Usta Notu -->
                                <div class="bg-white rounded-3xl p-5 sm:p-7 border border-slate-200/75 surface-soft space-y-4">
                                    <div class="pb-3 border-b border-slate-100">
                                        <h2 class="text-base sm:text-lg font-black text-slate-900">3B. Çiçek Kart Notu &amp; Atölye Detayları</h2>
                                        <p class="text-xs text-slate-500">Sevdiklerinize iletilecek mesajı burada yazarsanız ödeme adımında hazır gelir.</p>
                                    </div>

                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        <div>
                                            <label class="block text-xs font-bold text-slate-700 mb-1">Gönderim Amacı</label>
                                            <select name="card_occasion" class="w-full bg-slate-50 border border-slate-200 rounded-2xl px-3.5 py-2.5 text-xs font-bold text-slate-800">
                                                @foreach($noteOccasions as $occ)
                                                    <option value="{{ $occ }}">{{ $occ }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div>
                                            <label class="block text-xs font-bold text-slate-700 mb-1">Kartta Görünecek Adınız</label>
                                            <input type="text" name="sender_name" placeholder="İsteğe bağlı"
                                                   class="w-full bg-slate-50 border border-slate-200 rounded-2xl px-3.5 py-2.5 text-xs text-slate-800">
                                        </div>
                                    </div>

                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1">Kart Mesajınız <span class="text-slate-400 font-normal">(İsteğe bağlı)</span></label>
                                        <textarea name="card_note" rows="2" maxlength="400"
                                                  placeholder="Sevdiklerinize zarflı kart üzerinde iletilecek mesajınız..."
                                                  class="w-full bg-slate-50 border border-slate-200 rounded-2xl p-3.5 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-rose-400"></textarea>
                                    </div>

                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1">Çiçekçi Ustasına Özel Not / Sarım İsteği</label>
                                        <textarea name="instructions" rows="2"
                                                  placeholder="Örn: Güller gonca olsun, okaliptüs dalları ön planda dursun..."
                                                  class="w-full bg-slate-50 border border-slate-200 rounded-2xl p-3.5 text-xs text-slate-800 focus:bg-white focus:outline-none focus:border-rose-400"></textarea>
                                    </div>

                                    <div class="pt-2 flex items-center justify-between">
                                        <button type="button" @click="activeTab = 'wrapping'"
                                                class="px-4 py-2 text-xs font-bold text-slate-600 hover:text-slate-900 cursor-pointer">
                                            ← Ambalaja Dön
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- SAĞ PANEL (5/4 KOLON): CANLI GÖRSEL BUKET SAHNESİ & ÖZET -->
                        <div class="lg:col-span-5 xl:col-span-4 space-y-5 lg:sticky lg:top-24">
                            <div class="bg-white rounded-3xl p-5 sm:p-6 border border-rose-200/75 surface-soft space-y-5">
                                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                                    <h3 class="text-base font-black text-slate-900 flex items-center gap-2">
                                        <i class="fas fa-spa text-rose-600"></i>
                                        <span>Canlı Buket Önizlemesi</span>
                                    </h3>
                                    <span class="text-xs font-black px-3 py-1 rounded-full transition"
                                          :class="totalStems >= minStems ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800'"
                                          x-text="totalStems + ' Dal'"></span>
                                </div>

                                <!-- CANLI GÖRSEL BUKET TUVALİ -->
                                <div class="relative rounded-3xl bg-gradient-to-b from-rose-50/75 via-white to-emerald-50/45 border border-rose-100/80 h-72 overflow-hidden flex items-center justify-center select-none">
                                    <!-- Üst Sağ Boyut Rozeti -->
                                    <div class="absolute top-3 left-3 right-3 flex items-center justify-between z-20 pointer-events-none">
                                        <span class="px-2.5 py-1 rounded-full bg-white/90 backdrop-blur-xs border border-slate-200/70 text-[10px] font-black text-slate-700 shadow-2xs"
                                              x-text="sizeName"></span>
                                        <span class="px-2.5 py-1 rounded-full bg-white/90 backdrop-blur-xs border border-slate-200/70 text-[10px] font-bold text-slate-600 shadow-2xs"
                                              x-text="packageName"></span>
                                    </div>

                                    <!-- Boş Davet Durumu (0 Dal) -->
                                    <div x-show="totalStems === 0" class="text-center px-6 z-20 space-y-2">
                                        <div class="w-14 h-14 rounded-full bg-white/90 border border-rose-100 text-rose-500 flex items-center justify-center text-xl mx-auto shadow-xs">
                                            <i class="fas fa-hand-pointer"></i>
                                        </div>
                                        <p class="text-xs font-black text-slate-700">Çiçek Seçmeye Başlayın</p>
                                        <p class="text-[11px] text-slate-400">Eklediğiniz dallar seçili ambalaj ve kurdeleyle burada canlı dizilir.</p>
                                    </div>

                                    <!-- Canlı Katmanlı Buket Sahnesi -->
                                    <div class="relative w-56 h-60 transition-transform duration-300 flex items-center justify-center"
                                         :style="'transform: scale(' + bouquetVisualScale + ')'">

                                        <!-- 1. Arka Ambalaj Kağıdı Yaprakları (Ambalaj Rengine Göre) -->
                                        <div class="absolute bottom-6 left-1/2 -translate-x-1/2 w-40 h-40 rounded-t-3xl rounded-b-xl shadow-md transition-colors duration-300"
                                             :style="'background: linear-gradient(160deg, ' + packageColorHex + ', ' + packageColorHex + 'cc); transform: translateX(-50%) rotate(-7deg); opacity: 0.9;'"></div>
                                        <div class="absolute bottom-6 left-1/2 -translate-x-1/2 w-40 h-40 rounded-t-3xl rounded-b-xl shadow-md transition-colors duration-300"
                                             :style="'background: linear-gradient(200deg, ' + packageColorHex + 'ee, ' + packageColorHex + 'aa); transform: translateX(-50%) rotate(7deg);'"></div>

                                        <!-- 2. Seçilen Çiçek Başları Kümesi -->
                                        <div x-show="totalStems > 0" class="relative z-10 w-48 h-40 -mt-12">
                                            <template x-for="(bloom, bIdx) in previewBlooms" :key="'bl-' + bIdx + '-' + bloom.id">
                                                <div class="absolute w-14 h-14 rounded-full bg-white p-1 shadow-md border-2 border-white transition-all duration-300"
                                                     :style="'left: ' + bloom.x + '%; top: ' + bloom.y + '%; transform: translate(-50%, -50%) rotate(' + bloom.rot + 'deg) scale(' + bloom.scale + '); z-index: ' + bloom.z + ';'">
                                                    <img :src="bloom.image" alt="Buket çiçeği" :alt="bloom.name" width="56" height="56" decoding="async" class="w-full h-full object-contain rounded-full">
                                                </div>
                                            </template>
                                        </div>

                                        <!-- 3. Ön Ambalaj Külahı & Kurdele Beli -->
                                        <div class="absolute bottom-2 left-1/2 -translate-x-1/2 w-36 h-24 z-20 transition-colors duration-300 shadow-lg"
                                             :style="'clip-path: polygon(4% 0%, 96% 0%, 72% 100%, 28% 100%); background: linear-gradient(180deg, ' + packageColorHex + ' 0%, rgba(15,23,42,0.18) 100%); background-color: ' + packageColorHex + ';'">
                                        </div>

                                        <!-- 4. Saten Kurdele Bandı & Fiyonk -->
                                        <div class="absolute bottom-9 left-1/2 -translate-x-1/2 w-24 h-3.5 rounded-full z-30 shadow-sm flex items-center justify-center transition-colors duration-300 border border-white/40"
                                             :style="'background-color: ' + ribbonColorHex + ';'">
                                            <span class="w-4 h-4 rounded-full border-2 border-white/80 shadow-sm"
                                                  :style="'background-color: ' + ribbonColorHex + ';'"></span>
                                        </div>
                                    </div>
                                </div>

                                <!-- Doluluk Çubuğu -->
                                <div class="space-y-1.5">
                                    <div class="flex justify-between text-[11px] font-bold text-slate-500">
                                        <span x-text="fullnessStatusText"></span>
                                        <span x-text="totalStems >= minStems ? 'Atölye üretimine hazır ✓' : (minStems - totalStems) + ' dal kaldı'"></span>
                                    </div>
                                    <div class="w-full h-2.5 bg-slate-100 rounded-full overflow-hidden">
                                        <div class="h-full transition-all duration-300 rounded-full"
                                             :style="'width: ' + Math.min(100, (totalStems / minStems) * 100) + '%'"
                                             :class="totalStems >= minStems ? 'bg-emerald-500' : 'bg-rose-500'"></div>
                                    </div>
                                </div>

                                <!-- AKILLI TAMAMLAMA ASİSTANI (Minimuma Eksik Kalınca 1 Tıkla Tamamla) -->
                                <div x-show="totalStems > 0 && totalStems < minStems" x-cloak
                                     class="p-3 rounded-2xl bg-amber-50/80 border border-amber-200/80 flex items-center justify-between gap-2 text-[11px]">
                                    <span class="font-bold text-amber-900">
                                        <i class="fas fa-lightbulb text-amber-500 mr-1"></i>
                                        <span x-text="'Minimum ' + minStems + ' dala tamamlayalım mı?'"></span>
                                    </span>
                                    <button type="button" @click="autoCompleteToMin()"
                                            class="px-3 py-1 bg-amber-600 hover:bg-amber-700 text-white rounded-full font-black shrink-0 cursor-pointer transition">
                                        + Tamamla
                                    </button>
                                </div>

                                <!-- Seçilen Çiçekler Mini Düzenlenebilir Liste -->
                                <div class="space-y-2 max-h-44 overflow-y-auto pr-1">
                                    <template x-for="item in chosenStemsList" :key="'sum-' + item.id">
                                        <div class="flex items-center justify-between p-2.5 rounded-2xl bg-slate-50/80 border border-slate-100 text-xs gap-2">
                                            <div class="flex items-center gap-2 min-w-0">
                                                <img :src="item.image" alt="Seçilen çiçek dalı" :alt="item.name" width="28" height="28" decoding="async" class="w-7 h-7 rounded-full object-contain bg-white border border-slate-200/60 shrink-0">
                                                <span class="font-bold text-slate-800 truncate" x-text="item.name"></span>
                                            </div>
                                            <div class="flex items-center gap-2 shrink-0">
                                                <button type="button" @click="decrementStem(item.id)" class="w-5 h-5 rounded-full bg-white border border-slate-200 text-slate-600 hover:bg-rose-50 text-[10px] font-black cursor-pointer">-</button>
                                                <span class="font-black text-slate-700 w-5 text-center" x-text="item.quantity"></span>
                                                <button type="button" @click="incrementStem(item.id)" class="w-5 h-5 rounded-full bg-white border border-slate-200 text-slate-600 hover:bg-rose-50 text-[10px] font-black cursor-pointer">+</button>
                                                <span class="font-black text-rose-600 min-w-[46px] text-right" x-text="'₺' + item.subtotal.toLocaleString('tr-TR')"></span>
                                            </div>
                                        </div>
                                    </template>
                                </div>

                                <!-- Tercih Özeti -->
                                <div class="p-3.5 bg-rose-50/60 border border-rose-100/80 rounded-2xl text-xs space-y-1.5">
                                    <div class="flex justify-between items-center">
                                        <span class="text-slate-500 font-bold">Boyut:</span>
                                        <span class="font-black text-slate-900" x-text="sizeName + (sizePrice > 0 ? ' (+₺' + sizePrice.toLocaleString('tr-TR') + ')' : '')"></span>
                                    </div>
                                    <div class="flex justify-between items-center">
                                        <span class="text-slate-500 font-bold">Ambalaj:</span>
                                        <span class="font-black text-slate-900" x-text="packageName + (packagePrice > 0 ? ' (+₺' + packagePrice.toLocaleString('tr-TR') + ')' : '')"></span>
                                    </div>
                                    <div class="flex justify-between items-center">
                                        <span class="text-slate-500 font-bold">Kurdele:</span>
                                        <span class="font-black text-slate-900" x-text="ribbonName + (ribbonPrice > 0 ? ' (+₺' + ribbonPrice.toLocaleString('tr-TR') + ')' : '')"></span>
                                    </div>
                                </div>

                                <!-- Toplam Fiyat ve Butonlar -->
                                <div class="pt-2 border-t border-slate-100 space-y-3">
                                    <div class="flex items-baseline justify-between">
                                        <span class="text-xs font-bold text-slate-500">Toplam Buket Tutarı:</span>
                                        <div class="text-right">
                                            <div class="text-2xl font-black text-rose-600" x-text="'₺' + totalPrice.toLocaleString('tr-TR', { minimumFractionDigits: 0, maximumFractionDigits: 2 })"></div>
                                            <span class="text-[10px] text-emerald-700 font-bold">KDV Dahil • Ücretsiz Teslimat</span>
                                        </div>
                                    </div>

                                    <div class="space-y-2">
                                        <button type="submit"
                                                @click="submitTarget = 'cart'"
                                                :disabled="totalStems < minStems"
                                                class="w-full py-3.5 px-5 rounded-full text-white font-black text-sm shadow-lg transition-all flex items-center justify-center gap-2 disabled:opacity-50 disabled:cursor-not-allowed bg-rose-600 hover:bg-rose-700 cursor-pointer">
                                            <i class="fas fa-shopping-bag"></i>
                                            <span x-text="totalStems >= minStems ? 'BUKETİ SEPETE EKLE' : (minStems - totalStems) + ' DAL DAHA SEÇİNİZ'"></span>
                                        </button>

                                        <button type="submit"
                                                x-show="totalStems >= minStems" x-cloak
                                                @click="submitTarget = 'checkout'"
                                                class="w-full py-2.5 px-5 rounded-full bg-forest-700 hover:bg-forest-800 text-white font-black text-xs transition flex items-center justify-center gap-2 cursor-pointer">
                                            <span>Doğrudan Sipariş Ver &rarr;</span>
                                        </button>
                                    </div>

                                    <div class="text-center">
                                        <span class="text-[11px] text-slate-400 flex items-center justify-center gap-1.5">
                                            <i class="fas fa-camera text-rose-500"></i>
                                            <span>Hazırlanan buketinizin fotoğrafı yola çıkmadan paylaşılır</span>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            @endif
        </div>
    </div>

    <script>
        function bouquetBuilder() {
            return {
                activeTab: 'stems',
                activeRecipe: '',
                submitTarget: 'cart',
                minStems: {{ $minStems }},
                stemsData: @json(collect($stems)->keyBy('id')),
                sizesData: @json(collect($sizes)->keyBy('id')),
                packageData: @json(collect($packageColors)->keyBy('id')),
                ribbonData: @json(collect($ribbonColors)->keyBy('id')),

                stems: {
                    @foreach($stems as $s)
                        '{{ $s['id'] }}': 0,
                    @endforeach
                },
                selectedSize: '{{ $sizes[0]['id'] ?? '1' }}',
                selectedPackage: '{{ $packageColors[0]['id'] ?? '' }}',
                selectedRibbon: '{{ $ribbonColors[0]['id'] ?? '' }}',

                bloomCoords: [
                    { x: 50, y: 46, rot: 0, scale: 1.12, z: 18 },
                    { x: 32, y: 44, rot: -14, scale: 1.0, z: 16 },
                    { x: 68, y: 44, rot: 14, scale: 1.0, z: 16 },
                    { x: 50, y: 26, rot: 4, scale: 1.04, z: 15 },
                    { x: 24, y: 60, rot: -22, scale: 0.96, z: 17 },
                    { x: 76, y: 60, rot: 22, scale: 0.96, z: 17 },
                    { x: 36, y: 24, rot: -12, scale: 0.94, z: 14 },
                    { x: 64, y: 24, rot: 12, scale: 0.94, z: 14 },
                    { x: 50, y: 65, rot: 0, scale: 1.04, z: 19 },
                    { x: 18, y: 40, rot: -25, scale: 0.88, z: 12 },
                    { x: 82, y: 40, rot: 25, scale: 0.88, z: 12 },
                    { x: 26, y: 18, rot: -18, scale: 0.85, z: 11 },
                    { x: 74, y: 18, rot: 18, scale: 0.85, z: 11 },
                    { x: 38, y: 70, rot: -8, scale: 0.95, z: 20 },
                    { x: 62, y: 70, rot: 8, scale: 0.95, z: 20 }
                ],

                applyRecipe(recipe) {
                    this.activeRecipe = recipe.key || '';
                    for (const k in this.stems) {
                        this.stems[k] = 0;
                    }
                    if (recipe.stems) {
                        for (const sId in recipe.stems) {
                            if (sId in this.stems) {
                                this.stems[sId] = parseInt(recipe.stems[sId]) || 0;
                            }
                        }
                    }
                    if (recipe.size_id && this.sizesData[recipe.size_id]) this.selectedSize = recipe.size_id;
                    if (recipe.package_id && this.packageData[recipe.package_id]) this.selectedPackage = recipe.package_id;
                    if (recipe.ribbon_id && this.ribbonData[recipe.ribbon_id]) this.selectedRibbon = recipe.ribbon_id;
                },

                resetAtelier() {
                    this.activeRecipe = '';
                    for (const k in this.stems) {
                        this.stems[k] = 0;
                    }
                },

                incrementStem(id) {
                    this.activeRecipe = '';
                    if (!this.stems[id]) this.stems[id] = 0;
                    this.stems[id]++;
                },

                decrementStem(id) {
                    this.activeRecipe = '';
                    if (this.stems[id] && this.stems[id] > 0) {
                        this.stems[id]--;
                    }
                },

                addStems(id, count) {
                    this.activeRecipe = '';
                    if (!this.stems[id]) this.stems[id] = 0;
                    this.stems[id] += count;
                },

                autoCompleteToMin() {
                    const missing = Math.max(0, this.minStems - this.totalStems);
                    if (missing <= 0) return;
                    const chosen = this.chosenStemsList;
                    const targetId = chosen.length > 0 ? chosen[0].id : Object.keys(this.stems)[0];
                    if (targetId) {
                        this.addStems(targetId, missing);
                    }
                },

                get totalStems() {
                    let total = 0;
                    for (const key in this.stems) {
                        total += (parseInt(this.stems[key]) || 0);
                    }
                    return total;
                },

                get sizePrice() {
                    return this.sizesData[this.selectedSize] ? (parseFloat(this.sizesData[this.selectedSize].price) || 0) : 0;
                },

                get packagePrice() {
                    return this.packageData[this.selectedPackage] ? (parseFloat(this.packageData[this.selectedPackage].price) || 0) : 0;
                },

                get ribbonPrice() {
                    return this.ribbonData[this.selectedRibbon] ? (parseFloat(this.ribbonData[this.selectedRibbon].price) || 0) : 0;
                },

                get totalPrice() {
                    let sum = 0;
                    for (const key in this.stems) {
                        const qty = parseInt(this.stems[key]) || 0;
                        if (qty > 0 && this.stemsData[key]) {
                            sum += qty * (parseFloat(this.stemsData[key].price) || 0);
                        }
                    }
                    return sum + this.sizePrice + this.packagePrice + this.ribbonPrice;
                },

                get fullnessStatusText() {
                    const count = this.totalStems;
                    if (count < this.minStems) return 'Minimum ' + this.minStems + ' dal gereklidir';
                    if (count <= 11) return 'Zarif Klasik Form';
                    if (count <= 18) return 'Dolgun & Zengin Buket';
                    return 'İhtişamlı Mega Aranjman';
                },

                get chosenStemsList() {
                    const list = [];
                    for (const key in this.stems) {
                        const qty = parseInt(this.stems[key]) || 0;
                        if (qty > 0 && this.stemsData[key]) {
                            list.push({
                                id: key,
                                name: this.stemsData[key].name,
                                icon: this.stemsData[key].icon,
                                image: this.stemsData[key].image,
                                color: this.stemsData[key].color || '#e11d48',
                                quantity: qty,
                                subtotal: qty * (parseFloat(this.stemsData[key].price) || 0)
                            });
                        }
                    }
                    return list;
                },

                get previewBlooms() {
                    const chosen = this.chosenStemsList;
                    if (!chosen.length) return [];
                    const slots = [];
                    const maxRender = Math.min(this.bloomCoords.length, Math.max(chosen.length, this.totalStems));
                    let guard = 0;
                    while (slots.length < maxRender && guard < 40) {
                        for (const item of chosen) {
                            const ratioCount = Math.max(1, Math.round((item.quantity / this.totalStems) * maxRender));
                            for (let r = 0; r < ratioCount && slots.length < maxRender; r++) {
                                const c = this.bloomCoords[slots.length];
                                slots.push({
                                    id: item.id,
                                    name: item.name,
                                    image: item.image,
                                    x: c.x,
                                    y: c.y,
                                    rot: c.rot,
                                    scale: c.scale,
                                    z: c.z
                                });
                            }
                        }
                        guard++;
                    }
                    return slots;
                },

                get bouquetVisualScale() {
                    const countScale = this.totalStems === 0 ? 0.92 : Math.min(1.06, 0.88 + (this.totalStems * 0.01));
                    const sizeKeys = Object.keys(this.sizesData);
                    const idx = sizeKeys.indexOf(String(this.selectedSize));
                    const sizeBoost = idx >= 2 ? 0.07 : (idx === 1 ? 0.03 : 0);
                    return (countScale + sizeBoost).toFixed(2);
                },

                get sizeName() {
                    return this.sizesData[this.selectedSize] ? this.sizesData[this.selectedSize].name : 'Standart Boy';
                },

                get packageName() {
                    return this.packageData[this.selectedPackage] ? this.packageData[this.selectedPackage].name : 'Standart Ambalaj';
                },

                get packageColorHex() {
                    return this.packageData[this.selectedPackage]?.color_hex || '#f4d9e3';
                },

                get ribbonName() {
                    return this.ribbonData[this.selectedRibbon] ? this.ribbonData[this.selectedRibbon].name : 'Standart Kurdele';
                },

                get ribbonColorHex() {
                    return this.ribbonData[this.selectedRibbon]?.color_hex || '#ab1c52';
                }
            };
        }
    </script>
</x-frontend-layout>
