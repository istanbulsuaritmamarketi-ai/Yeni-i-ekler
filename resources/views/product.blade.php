<x-frontend-layout 
    :title="$product->name . ' — Tazecicekler.com'" 
    :description="Str::limit(strip_tags($product->short_description ?: $product->description), 155)"
    :image="$product->image_url"
    ogType="product">

    <!-- Schema.org JSON-LD -->
    @php
        $productSchema = [
            '@context' => 'https://schema.org/',
            '@type' => 'Product',
            'name' => $product->name,
            'image' => $product->image_url,
            'description' => Str::limit(strip_tags($product->short_description ?: $product->description), 160),
            'sku' => 'FLW-' . $product->id,
            'brand' => [
                '@type' => 'Brand',
                'name' => 'Tazecicekler.com'
            ],
            'offers' => [
                '@type' => 'Offer',
                'url' => route('product.show', $product->slug),
                'priceCurrency' => 'TRY',
                'price' => (string) $product->effective_price,
                'availability' => $product->in_stock ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
                'itemCondition' => 'https://schema.org/NewCondition'
            ]
        ];
    @endphp
    <script type="application/ld+json">
    {!! json_encode($productSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) !!}
    </script>

    <!-- Breadcrumb -->
    <div class="bg-rose-50/50 py-3 border-b border-rose-100">
        <div class="max-w-[1536px] mx-auto px-4 sm:px-6 lg:px-8 xl:px-12">
            <nav class="flex text-xs text-slate-500 font-bold overflow-x-auto whitespace-nowrap items-center gap-2">
                <a href="{{ route('home') }}" class="hover:text-rose-600">Ana Sayfa</a>
                <span class="text-rose-200">/</span>
                <a href="{{ route('products.index') }}" class="hover:text-rose-600">Çiçekler</a>
                <span class="text-rose-200">/</span>
                @if($product->category)
                    <a href="{{ route('category.show', $product->category->slug) }}" class="hover:text-rose-600">{{ $product->category->name }}</a>
                    <span class="text-rose-200">/</span>
                @endif
                <span class="text-slate-900 font-extrabold truncate">{{ $product->name }}</span>
            </nav>
        </div>
    </div>

    @php
        $galleryList = collect();
        if (!empty($product->image_url)) {
            $galleryList->push($product->image_url);
        }
        foreach ($product->images as $gal) {
            $galUrl = null;
            if (file_exists(public_path('storage/' . $gal->image_path))) {
                $galUrl = asset('storage/' . $gal->image_path);
            } elseif (file_exists(public_path('images/' . $gal->image_path))) {
                $galUrl = asset('images/' . $gal->image_path);
            } elseif (file_exists(public_path($gal->image_path))) {
                $galUrl = asset($gal->image_path);
            }
            if (!empty($galUrl) && !$galleryList->contains($galUrl)) {
                $galleryList->push($galUrl);
            }
        }
        if ($galleryList->isEmpty()) {
            $galleryList->push(asset('images/placeholder-flower.svg'));
        }
    @endphp

    <!-- ÇİÇEK DETAY ANA ALANI -->
    <div class="py-8 sm:py-12"
         x-data="{
             allImages: @js($galleryList->values()->all()),
             currentIndex: 0,
             touchStartX: 0,
             lightboxOpen: false,
             get mainImg() {
                 return this.allImages[this.currentIndex] || this.allImages[0];
             },
             nextImage() {
                 if (this.allImages.length <= 1) return;
                 this.currentIndex = (this.currentIndex + 1) % this.allImages.length;
             },
             prevImage() {
                 if (this.allImages.length <= 1) return;
                 this.currentIndex = (this.currentIndex - 1 + this.allImages.length) % this.allImages.length;
             },
             deliveryDate: '{{ now()->format('Y-m-d') }}',
             deliverySlot: '09:00-12:00',
             showCalendar: false,
             regionQuery: '',
             regionResults: [],
             regionLoading: false,
             regionSearchTimer: null,
             selectedRegionId: {{ session('flower_delivery.region_id') ? (int) session('flower_delivery.region_id') : 'null' }},
             selectedRegionLabel: '{{ addslashes(session('flower_delivery.recipient_district') ?? '') }}',
             regionDropdown: false,
             regionError: false,
             openRegionSearch() {
                 this.regionDropdown = true;
                 if (this.regionResults.length === 0) {
                     this.fetchLocationSuggestions('');
                 }
             },
             scheduleRegionSearch() {
                 clearTimeout(this.regionSearchTimer);
                 this.regionSearchTimer = setTimeout(() => this.fetchLocationSuggestions(this.regionQuery), 200);
             },
             async fetchLocationSuggestions(q) {
                 this.regionLoading = true;
                 try {
                     const res = await fetch('{{ route('api.locationSearch') }}?q=' + encodeURIComponent(q || ''));
                     if (res.ok) {
                         const data = await res.json();
                         this.regionResults = data.results || [];
                     }
                 } catch (e) {}
                 this.regionLoading = false;
             },
             async selectRegion(r) {
                 this.selectedRegionId = r.region_id;
                 this.selectedRegionLabel = r.display_label || r.label;
                 this.regionQuery = '';
                 this.regionDropdown = false;
                 this.regionError = false;
                 await window.Alpine?.store('location')?.select(r);
             },
             submitOrder(e) {
                 if (!this.selectedRegionId) {
                     e.preventDefault();
                     this.regionError = true;
                     this.openRegionSearch();
                     this.$nextTick(() => this.$refs.regionInput?.focus());
                 }
             },
             basePrice: {{ (float) $product->effective_price }},
             getTotalPrice() {
                 return this.basePrice;
             },
             init() {
                 this.$watch('$store.location.regionId', (val) => {
                     if (val) {
                         this.selectedRegionId = Number(val);
                         this.selectedRegionLabel = this.$store.location.label || '';
                         this.regionError = false;
                     }
                 });
                 this.$nextTick(() => {
                     window.Alpine?.store('recent')?.add({
                         id: {{ $product->id }},
                         name: @js($product->name),
                         slug: @js($product->slug),
                         url: @js(route('product.show', $product->slug)),
                         image_url: @js($product->image_url),
                         price: {{ (float) $product->price }},
                         campaign_price: {{ $product->campaign_price ? (float) $product->campaign_price : 'null' }},
                         effective_price: {{ (float) $product->effective_price }},
                         discount_percent: {{ $product->discount_percent ?? 'null' }},
                     });
                 });
             }
         }">
        <div class="max-w-[1536px] mx-auto px-4 sm:px-6 lg:px-8 xl:px-12">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12">
                
                <!-- SOL SÜTUN: GÖRSEL GALERİSİ -->
                <div class="lg:col-span-6 space-y-4">
                    <!-- Büyük Görsel -->
                    <div class="relative aspect-[4/5] bg-rose-50 rounded-3xl overflow-hidden border border-rose-100 shadow-xl group select-none"
                         @touchstart="touchStartX = $event.touches[0].clientX"
                         @touchend="if ($event.changedTouches[0].clientX < touchStartX - 40) nextImage(); else if ($event.changedTouches[0].clientX > touchStartX + 40) prevImage();"
                         @keydown.window.arrow-left="prevImage()"
                         @keydown.window.arrow-right="nextImage()">
                        
                        <img :src="mainImg" 
                             alt="{{ $product->name }}" 
                             @click="lightboxOpen = true"
                             class="w-full h-full object-cover transition-all duration-300 cursor-zoom-in">
                        
                        <!-- Rozetler -->
                        <div class="absolute top-4 left-4 z-10 flex flex-col gap-2 pointer-events-none">
                            @if($product->custom_badge)
                                <span class="bg-rose-600 text-white text-xs font-black px-3 py-1.5 rounded-full shadow-md uppercase tracking-wider">
                                    {{ $product->custom_badge }}
                                </span>
                            @endif
                            <span class="bg-emerald-600 text-white text-xs font-black px-3 py-1.5 rounded-full shadow-md flex items-center gap-1.5">
                                <i class="fas fa-camera"></i> Fotoğraflı Onay
                            </span>
                        </div>

                        <!-- Fotoğraf Değiştirme Butonları (Önceki & Sonraki) -->
                        <template x-if="allImages.length > 1">
                            <div>
                                <!-- Sol / Önceki Butonu -->
                                <button type="button" 
                                        @click.stop="prevImage()" 
                                        aria-label="Önceki Fotoğraf"
                                        class="absolute left-3 top-1/2 -translate-y-1/2 w-10 h-10 sm:w-12 sm:h-12 rounded-full bg-white/95 hover:bg-white text-slate-800 shadow-lg shadow-black/15 flex items-center justify-center transition-all duration-200 transform hover:scale-105 active:scale-90 z-20 border border-slate-200 cursor-pointer">
                                    <i class="fas fa-chevron-left text-sm sm:text-base"></i>
                                </button>

                                <!-- Sağ / Sonraki Butonu -->
                                <button type="button" 
                                        @click.stop="nextImage()" 
                                        aria-label="Sonraki Fotoğraf"
                                        class="absolute right-3 top-1/2 -translate-y-1/2 w-10 h-10 sm:w-12 sm:h-12 rounded-full bg-white/95 hover:bg-white text-slate-800 shadow-lg shadow-black/15 flex items-center justify-center transition-all duration-200 transform hover:scale-105 active:scale-90 z-20 border border-slate-200 cursor-pointer">
                                    <i class="fas fa-chevron-right text-sm sm:text-base"></i>
                                </button>

                                <!-- Fotoğraf Sayacı / İndikatör -->
                                <div class="absolute bottom-4 right-4 z-20 bg-slate-900/75 backdrop-blur-md text-white text-[11px] font-black px-3 py-1 rounded-full shadow-md flex items-center gap-1.5 pointer-events-none">
                                    <i class="fas fa-images text-[10px] text-rose-300"></i>
                                    <span x-text="(currentIndex + 1) + ' / ' + allImages.length"></span>
                                </div>

                                <!-- Alt Nokta / Bullet İndikatörleri -->
                                <div class="absolute bottom-4 left-1/2 -translate-x-1/2 z-20 flex items-center gap-1.5 bg-slate-900/40 backdrop-blur-xs px-2.5 py-1 rounded-full pointer-events-none">
                                    <template x-for="(img, idx) in allImages" :key="idx">
                                        <div class="rounded-full transition-all duration-300"
                                             :class="currentIndex === idx ? 'w-5 h-2 bg-white' : 'w-2 h-2 bg-white/50'"></div>
                                    </template>
                                </div>
                            </div>
                        </template>
                    </div>

                    <!-- Küçük Thumbnail'lar -->
                    <template x-if="allImages.length > 1">
                        <div class="flex items-center gap-3 overflow-x-auto no-scrollbar pb-2">
                            <template x-for="(imgUrl, idx) in allImages" :key="idx">
                                <button type="button" 
                                        @click="currentIndex = idx"
                                        class="w-20 h-20 rounded-2xl overflow-hidden border-2 transition-all shrink-0 cursor-pointer"
                                        :class="currentIndex === idx ? 'border-rose-600 ring-2 ring-rose-500/30 opacity-100 scale-102' : 'border-slate-200 opacity-60 hover:opacity-100'">
                                    <img :src="imgUrl" :alt="'Fotoğraf ' + (idx + 1)" class="w-full h-full object-cover">
                                </button>
                            </template>
                        </div>
                    </template>

                    <!-- Çiçek Güvence Kutusu -->
                    <div class="bg-white rounded-2xl p-4 border border-rose-100 shadow-2xs grid grid-cols-2 gap-3 text-xs">
                        <div class="flex items-center gap-2.5 text-slate-700">
                            <i class="fas fa-check-circle text-emerald-500 text-base"></i>
                            <span>%100 Taze İthal Çiçek</span>
                        </div>
                        <div class="flex items-center gap-2.5 text-slate-700">
                            <i class="fas fa-truck-fast text-rose-500 text-base"></i>
                            <span>Aynı Gün Özel Çiçek Kuryesi</span>
                        </div>
                        <div class="flex items-center gap-2.5 text-slate-700">
                            <i class="fas fa-envelope-open-text text-amber-500 text-base"></i>
                            <span>Mühürlü Zarfta Kart Notu</span>
                        </div>
                        <div class="flex items-center gap-2.5 text-slate-700">
                            <i class="fas fa-camera text-blue-500 text-base"></i>
                            <span>Kurye Öncesi Fotoğraflı Onay</span>
                        </div>
                    </div>
                </div>

                <!-- SAĞ SÜTUN: BAŞLIK, FİYAT, TESLİMAT ZAMANLAYICI & AKSİYONLAR -->
                <div class="lg:col-span-6 space-y-6">
                    
                    <!-- Başlık & Kategori & Puan -->
                    <div>
                        <span class="text-xs font-black text-rose-600 uppercase tracking-widest">
                            {{ $product->category->name ?? 'Taze Çiçek Tasarımı' }}
                        </span>
                        <h1 class="text-2xl sm:text-3xl font-black text-slate-900 mt-1 leading-snug">
                            {{ $product->name }}
                        </h1>
                        @php
                            $reviewCount = $product->reviews->count();
                            $avgRating = $reviewCount > 0 ? round($product->reviews->avg('rating'), 1) : 0;
                        @endphp
                        <div class="flex items-center gap-3 mt-2 text-xs text-slate-500 flex-wrap">
                            <a href="#degerlendirmeler" class="flex items-center hover:underline">
                                @if($reviewCount > 0)
                                    <span class="flex items-center text-amber-400">
                                        @for($star = 1; $star <= 5; $star++)
                                            <i class="fas fa-star {{ $star <= round($avgRating) ? 'text-amber-400' : 'text-slate-200' }}"></i>
                                        @endfor
                                    </span>
                                    <span class="font-bold text-slate-700 ml-1.5">{{ number_format($avgRating, 1) }} ({{ $reviewCount }} Değerlendirme)</span>
                                @else
                                    <span class="font-semibold text-slate-500 hover:text-rose-600 transition">
                                        <i class="far fa-star text-amber-400 mr-1"></i> Henüz değerlendirme yok &mdash; İlk yorumu yaz
                                    </span>
                                @endif
                            </a>
                            <span>•</span>
                            <span class="text-emerald-600 font-bold"><i class="fas fa-shield-alt"></i> Stokta Var</span>
                        </div>
                    </div>

                    <!-- Fiyat Bloğu -->
                    <div class="p-4 rounded-2xl bg-rose-50/70 border border-rose-100 flex items-center justify-between">
                        <div>
                            <span class="text-[11px] font-bold text-slate-500 block uppercase">Satış Fiyatı</span>
                            <div class="flex items-baseline gap-2">
                                @if($product->campaign_price)
                                    <span class="text-sm text-slate-400 line-through">₺{{ number_format($product->price, 0, ',', '.') }}</span>
                                    <span class="text-3xl font-black text-rose-600">₺{{ number_format($product->campaign_price, 0, ',', '.') }}</span>
                                @else
                                    <span class="text-3xl font-black text-slate-900">₺{{ number_format($product->price, 0, ',', '.') }}</span>
                                @endif
                            </div>
                        </div>
                        <div class="text-right">
                            <span class="inline-block bg-rose-600 text-white text-[10px] font-black px-2.5 py-1 rounded-full uppercase">
                                Ücretsiz Kurye
                            </span>
                            <span class="text-[11px] text-slate-500 block mt-1">İstanbul İçi Aynı Gün</span>
                        </div>
                    </div>

                    <form action="{{ route('cart.add', $product->id) }}" method="POST" id="flowerOrderForm" @submit="submitOrder($event)" class="space-y-5">
                        @csrf
                        <input type="hidden" name="redirect_to" value="checkout">
                        <input type="hidden" name="region_id" :value="selectedRegionId">
                        <input type="hidden" name="recipient_district" :value="selectedRegionLabel">
                        <input type="hidden" name="display_label" :value="selectedRegionLabel">
                        <input type="hidden" name="delivery_date" :value="deliveryDate">
                        <input type="hidden" name="delivery_time_slot" :value="deliverySlot">

                        <!-- 1. MAHALLE / AVM / HASTANE / İLÇE SEÇİCİ -->
                        <div class="bg-white rounded-md p-4 border shadow-2xs space-y-3"
                             :class="regionError ? 'border-rose-500 ring-2 ring-rose-500/20' : 'border-slate-200'">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-black text-slate-900 flex items-center gap-2">
                                    <i class="fas fa-map-marker-alt text-rose-600"></i> Gönderim Yeri Seçin
                                </span>
                                <div class="flex items-center gap-2">
                                    <span x-show="regionError" class="text-[11px] font-bold text-rose-600">Lütfen mahalle/ilçe seçin</span>
                                    <button type="button" @click="$dispatch('open-location-modal')"
                                            class="text-[11px] font-bold text-emerald-700 hover:underline cursor-pointer">
                                        Kayıtlı Adresler / Detaylı Ara
                                    </button>
                                </div>
                            </div>

                            <!-- Seçiliyse Pill Görünümü -->
                            <div x-show="selectedRegionId" x-cloak
                                 class="flex items-center justify-between gap-2 p-3 rounded-md bg-forest-50 border border-forest-200 text-forest-800">
                                <div class="flex items-center gap-2 text-xs font-extrabold min-w-0">
                                    <i class="fas fa-map-pin text-forest-700 shrink-0"></i>
                                    <span class="truncate" x-text="selectedRegionLabel"></span>
                                </div>
                                <button type="button" @click="selectedRegionId = null; selectedRegionLabel = ''; openRegionSearch(); $nextTick(() => $refs.regionInput?.focus())"
                                        class="text-xs font-black text-rose-600 hover:underline shrink-0 cursor-pointer">
                                    Düzenle
                                </button>
                            </div>

                            <!-- Seçili Değilse Canlı Mahalle/POI Autocomplete Input -->
                            <div x-show="!selectedRegionId" class="relative" @click.away="regionDropdown = false">
                                <input type="text" x-ref="regionInput" x-model="regionQuery"
                                       @focus="openRegionSearch()"
                                       @input="scheduleRegionSearch()"
                                       autocomplete="off"
                                       placeholder="Mahalle, hastane, okul, AVM veya ilçe yazın (Örn: Moda, Acıbadem)..."
                                       class="w-full pl-9 pr-8 py-2.5 text-xs font-semibold bg-slate-50 border border-slate-200 rounded-md focus:bg-white focus:border-rose-500 focus:ring-rose-500">
                                <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                                <i x-show="regionLoading" x-cloak class="fas fa-spinner fa-spin absolute right-3 top-1/2 -translate-y-1/2 text-rose-600 text-xs"></i>

                                <div x-show="regionDropdown" x-cloak
                                     class="absolute left-0 right-0 top-full mt-1 bg-white border border-slate-200 shadow-xl rounded-md max-h-60 overflow-y-auto z-40 divide-y divide-slate-100">
                                    <template x-for="(r, idx) in regionResults" :key="'pr-' + idx + '-' + r.region_id">
                                        <button type="button" @click="selectRegion(r)"
                                                class="w-full text-left px-3.5 py-2.5 hover:bg-rose-50 transition flex items-center justify-between gap-2 cursor-pointer">
                                            <div class="min-w-0">
                                                <div class="text-xs font-bold text-slate-800 truncate" x-text="r.label"></div>
                                                <div class="text-[10px] text-slate-500 truncate" x-text="r.subtitle"></div>
                                            </div>
                                            <span class="px-2 py-0.5 bg-slate-100 text-slate-600 text-[10px] font-bold rounded-sm shrink-0" x-text="r.type"></span>
                                        </button>
                                    </template>
                                    <div x-show="!regionLoading && regionResults.length === 0" class="px-4 py-3 text-xs text-slate-400">
                                        Eşleşen mahalle, nokta veya ilçe bulunamadı.
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 2. TESLİMAT GÜNÜ & SAATİ (Bölge Seçilince Veya Hazır Gösterim) -->
                        <div class="bg-white rounded-md p-4 border border-slate-200 shadow-2xs space-y-4">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-black text-slate-900 flex items-center gap-2">
                                    <i class="fas fa-calendar-alt text-rose-600"></i> Teslimat Tarihi ve Saati
                                </span>
                                <span class="text-[11px] text-forest-700 font-bold bg-forest-50 px-2 py-0.5 rounded-md border border-forest-200">
                                    Aynı Gün Teslimat Açık
                                </span>
                            </div>

                            <!-- 4 Gün Butonu (Bugün, Yarın, +2 Gün, Takvim) -->
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                                <button type="button" @click="deliveryDate = '{{ now()->format('Y-m-d') }}'; showCalendar = false"
                                        class="py-2 px-2.5 rounded-md text-center border transition-all cursor-pointer"
                                        :class="deliveryDate === '{{ now()->format('Y-m-d') }}' ? 'border-forest-700 bg-forest-50 text-forest-800 font-black' : 'border-slate-200 bg-white text-slate-700 font-bold hover:bg-slate-50'">
                                    <div class="text-[10px] uppercase text-rose-600 font-extrabold">Bugün</div>
                                    <div class="text-xs mt-0.5">{{ now()->locale('tr')->isoFormat('D MMM') }}</div>
                                </button>
                                <button type="button" @click="deliveryDate = '{{ now()->addDay()->format('Y-m-d') }}'; showCalendar = false"
                                        class="py-2 px-2.5 rounded-md text-center border transition-all cursor-pointer"
                                        :class="deliveryDate === '{{ now()->addDay()->format('Y-m-d') }}' ? 'border-forest-700 bg-forest-50 text-forest-800 font-black' : 'border-slate-200 bg-white text-slate-700 font-bold hover:bg-slate-50'">
                                    <div class="text-[10px] uppercase text-slate-400 font-extrabold">Yarın</div>
                                    <div class="text-xs mt-0.5">{{ now()->addDay()->locale('tr')->isoFormat('D MMM') }}</div>
                                </button>
                                <button type="button" @click="deliveryDate = '{{ now()->addDays(2)->format('Y-m-d') }}'; showCalendar = false"
                                        class="py-2 px-2.5 rounded-md text-center border transition-all cursor-pointer"
                                        :class="deliveryDate === '{{ now()->addDays(2)->format('Y-m-d') }}' ? 'border-forest-700 bg-forest-50 text-forest-800 font-black' : 'border-slate-200 bg-white text-slate-700 font-bold hover:bg-slate-50'">
                                    <div class="text-[10px] uppercase text-slate-400 font-extrabold">{{ now()->addDays(2)->locale('tr')->isoFormat('ddd') }}</div>
                                    <div class="text-xs mt-0.5">{{ now()->addDays(2)->locale('tr')->isoFormat('D MMM') }}</div>
                                </button>
                                <button type="button" @click="showCalendar = !showCalendar"
                                        class="py-2 px-2.5 rounded-md text-center border transition-all cursor-pointer flex flex-col items-center justify-center"
                                        :class="showCalendar || !['{{ now()->format('Y-m-d') }}','{{ now()->addDay()->format('Y-m-d') }}','{{ now()->addDays(2)->format('Y-m-d') }}'].includes(deliveryDate) ? 'border-forest-700 bg-forest-50 text-forest-800 font-black' : 'border-slate-200 bg-white text-slate-700 font-bold hover:bg-slate-50'">
                                    <i class="fas fa-calendar text-xs mb-0.5"></i>
                                    <span class="text-xs">Takvim</span>
                                </button>
                            </div>

                            <div x-show="showCalendar" x-cloak class="pt-1">
                                <input type="date" x-model="deliveryDate" min="{{ now()->format('Y-m-d') }}"
                                       class="w-full px-3 py-2 text-xs font-bold border border-slate-200 rounded-md focus:border-forest-700 focus:ring-forest-700">
                            </div>

                            <!-- 6 Saat Aralığı Butonu -->
                            <div>
                                <label class="block text-[11px] font-bold text-slate-500 mb-2">Teslimat Saat Aralığı:</label>
                                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                                    @foreach(['09:00-12:00', '10:00-14:00', '12:00-15:00', '14:00-17:00', '15:00-18:00', '18:00-22:00'] as $slotOpt)
                                        <button type="button" @click="deliverySlot = '{{ $slotOpt }}'"
                                                class="py-2 px-2.5 rounded-md border text-center text-xs font-bold transition cursor-pointer"
                                                :class="deliverySlot === '{{ $slotOpt }}' ? 'border-forest-700 bg-forest-50 text-forest-800 font-black' : 'border-slate-200 text-slate-700 hover:bg-slate-50'">
                                            {{ $slotOpt }}
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        </div>

                        <!-- SİPARİŞ VER CTA BUTONU -->
                        <div class="pt-1 space-y-3">
                            <button type="submit" 
                                    class="w-full py-4 bg-forest-700 hover:bg-forest-800 text-white rounded-md font-black text-base shadow-lg transition-all flex items-center justify-center gap-2 cursor-pointer">
                                <i class="fas fa-shopping-bag"></i>
                                <span>Sipariş Ver</span>
                                <span class="text-white/50 text-sm font-normal">•</span>
                                <span class="text-white font-extrabold">₺{{ number_format($product->effective_price, 0, ',', '.') }}</span>
                            </button>

                            <!-- Fotoğraflı Onay Bilgilendirme Kutusu -->
                            <div class="p-3.5 rounded-md bg-slate-50 border border-slate-200 flex items-start gap-3 text-xs text-slate-600">
                                <i class="fas fa-camera text-rose-600 text-base mt-0.5 shrink-0"></i>
                                <div>
                                    <strong class="text-slate-900 block">Çiçeğiniz Hazır, Kontrol Sırası Sizde!</strong>
                                    <span class="text-[11px] leading-snug block mt-0.5">Hazırlanan siparişinizin fotoğrafı sizinle paylaşılır, onayınızın ardından adresinize gönderilir.</span>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- ALT SEKMELER: ÖZELLİKLER & ÇİÇEK BAKIM REHBERİ -->
            <div class="mt-16 pt-10 border-t border-rose-100">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                    <!-- Buket Özellikleri -->
                    <div class="bg-white rounded-3xl p-6 sm:p-8 border border-rose-100 shadow-2xs">
                        <h3 class="text-base font-black text-slate-900 mb-4 flex items-center gap-2">
                            <i class="fas fa-info-circle text-rose-600"></i> Çiçek ve Buket Bilgisi
                        </h3>
                        <div class="prose prose-sm text-slate-600 leading-relaxed">
                            {!! $product->description !!}
                        </div>
                        @if($product->technical_features)
                            <div class="mt-6 pt-4 border-t border-slate-100">
                                <h4 class="text-xs font-black uppercase text-slate-500 mb-2">Teknik Ölçüler &amp; İçerik</h4>
                                <pre class="font-sans text-xs text-slate-700 whitespace-pre-wrap leading-relaxed">{{ $product->technical_features }}</pre>
                            </div>
                        @endif
                    </div>

                    <!-- Çiçek Bakım Kılavuzu -->
                    <div class="bg-gradient-to-br from-emerald-50 to-teal-50 rounded-3xl p-6 sm:p-8 border border-emerald-100 shadow-2xs">
                        <h3 class="text-base font-black text-emerald-950 mb-4 flex items-center gap-2">
                            <i class="fas fa-seedling text-emerald-600"></i> Çiçek Bakım Kılavuzu (Ömrünü Uzatın)
                        </h3>
                        <div class="space-y-4 text-xs text-emerald-900">
                            <div class="flex items-start gap-3">
                                <span class="w-6 h-6 rounded-full bg-emerald-600 text-white flex items-center justify-center text-xs font-black shrink-0">1</span>
                                <div>
                                    <strong class="block text-emerald-950">Vazo Suyu &amp; Besin:</strong>
                                    Buket teslim alındıktan sonra temiz bir vazoya soğuk musluk suyu koyun ve çiçeğin yanında gelen özel besin tozunu suya ekleyin.
                                </div>
                            </div>
                            <div class="flex items-start gap-3">
                                <span class="w-6 h-6 rounded-full bg-emerald-600 text-white flex items-center justify-center text-xs font-black shrink-0">2</span>
                                <div>
                                    <strong class="block text-emerald-950">Sapları 45° Açıyla Kesin:</strong>
                                    Her 2 günde bir sapların ucundan 1-2 cm verev (çapraz) keserek su çekme kanallarını açık tutun.
                                </div>
                            </div>
                            <div class="flex items-start gap-3">
                                <span class="w-6 h-6 rounded-full bg-emerald-600 text-white flex items-center justify-center text-xs font-black shrink-0">3</span>
                                <div>
                                    <strong class="block text-emerald-950">Doğrudan Güneşten Koruyun:</strong>
                                    Çiçeğinizi kalorifer, klima rüzgarı veya yakıcı güneş ışığı yerine aydınlık ve serin bir ortamda konumlandırın.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- MÜŞTERİ DEĞERLENDİRMELERİ & YORUM FORMU -->
            <div id="degerlendirmeler" class="mt-14 pt-10 border-t border-rose-100">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
                    <!-- Sol: Gerçek Müşteri Yorumları -->
                    <div class="lg:col-span-7 bg-white rounded-md p-6 sm:p-8 border border-rose-100 shadow-2xs space-y-5">
                        <div class="flex items-center justify-between border-b border-slate-100 pb-4">
                            <div>
                                <h3 class="text-base font-black text-slate-900 flex items-center gap-2">
                                    <i class="fas fa-star text-amber-400"></i> Müşteri Değerlendirmeleri
                                </h3>
                                <p class="text-xs text-slate-500 mt-0.5">Yalnızca gerçek müşteri yorumları yönetici onayının ardından yayınlanır.</p>
                            </div>
                            @if($reviewCount > 0)
                                <div class="text-right">
                                    <span class="text-xl font-black text-slate-900">{{ number_format($avgRating, 1) }}</span>
                                    <span class="text-xs text-slate-400 block">{{ $reviewCount }} yorum</span>
                                </div>
                            @endif
                        </div>

                        @if($reviewCount > 0)
                            <div class="space-y-4">
                                @foreach($product->reviews as $rev)
                                    <div class="p-4 rounded-md bg-slate-50 border border-slate-100 space-y-1.5">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-xs font-black text-slate-900">{{ $rev->name }}</span>
                                            <span class="text-[11px] text-slate-400">{{ $rev->created_at?->format('d.m.Y') }}</span>
                                        </div>
                                        <div class="flex items-center gap-0.5 text-xs">
                                            @for($star = 1; $star <= 5; $star++)
                                                <i class="fas fa-star {{ $star <= $rev->rating ? 'text-amber-400' : 'text-slate-200' }}"></i>
                                            @endfor
                                        </div>
                                        <p class="text-xs text-slate-700 leading-relaxed">{{ $rev->comment }}</p>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="py-10 text-center text-slate-400 space-y-2">
                                <i class="far fa-comment-dots text-3xl text-slate-300"></i>
                                <p class="text-xs font-bold text-slate-600">Bu ürün için henüz değerlendirme yapılmamış.</p>
                                <p class="text-[11px] text-slate-400">İlk değerlendirmeyi sağdaki formdan gönderebilirsiniz.</p>
                            </div>
                        @endif
                    </div>

                    <!-- Sağ: Değerlendirme Gönder Formu -->
                    <div class="lg:col-span-5 bg-white rounded-md p-6 sm:p-8 border border-rose-100 shadow-2xs"
                         x-data="{ selectedRating: {{ (int) old('rating', 5) }} }">
                        <h3 class="text-base font-black text-slate-900 mb-1">Ürünü Değerlendir</h3>
                        <p class="text-xs text-slate-500 mb-4">Deneyiminizi paylaşın, diğer müşterilerimize yol gösterin.</p>

                        @if(session('review_success'))
                            <div class="mb-4 p-3.5 rounded-md bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold">
                                {{ session('review_success') }}
                            </div>
                        @endif

                        @if($errors->any())
                            <div class="mb-4 p-3.5 rounded-md bg-red-50 border border-red-200 text-red-700 text-xs font-semibold space-y-1">
                                @foreach($errors->all() as $err)
                                    <div>{{ $err }}</div>
                                @endforeach
                            </div>
                        @endif

                        <form action="{{ route('reviews.store', $product) }}" method="POST" class="space-y-4">
                            @csrf
                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1.5">Puanınız *</label>
                                <input type="hidden" name="rating" :value="selectedRating">
                                <div class="flex items-center gap-1.5">
                                    @for($star = 1; $star <= 5; $star++)
                                        <button type="button" @click="selectedRating = {{ $star }}"
                                                class="text-xl transition hover:scale-110 cursor-pointer focus:outline-none">
                                            <i class="fas fa-star" :class="selectedRating >= {{ $star }} ? 'text-amber-400' : 'text-slate-200'"></i>
                                        </button>
                                    @endfor
                                    <span class="text-xs font-bold text-slate-600 ml-2" x-text="selectedRating + ' / 5'"></span>
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Adınız Soyadınız *</label>
                                <input type="text" name="name" value="{{ old('name', auth()->user()->name ?? '') }}" required
                                       placeholder="Örn: Ahmet Yılmaz"
                                       class="w-full px-3.5 py-2.5 text-xs border border-slate-200 rounded-md focus:border-rose-500 focus:ring-rose-500">
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">E-posta (İsteğe Bağlı)</label>
                                <input type="email" name="email" value="{{ old('email', auth()->user()->email ?? '') }}"
                                       placeholder="ornek@eposta.com"
                                       class="w-full px-3.5 py-2.5 text-xs border border-slate-200 rounded-md focus:border-rose-500 focus:ring-rose-500">
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-slate-700 mb-1">Yorumunuz *</label>
                                <textarea name="comment" rows="3" required minlength="5"
                                          placeholder="Çiçeklerin tazeliği, sunumu ve teslimat hakkında görüşlerinizi yazın..."
                                          class="w-full px-3.5 py-2.5 text-xs border border-slate-200 rounded-md focus:border-rose-500 focus:ring-rose-500">{{ old('comment') }}</textarea>
                            </div>

                            <button type="submit"
                                    class="w-full py-3 bg-rose-600 hover:bg-rose-700 text-white font-black text-xs rounded-md transition cursor-pointer shadow-xs">
                                Değerlendirmeyi Gönder
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- BENZER ÇİÇEK TASARIMLARI -->
            @if(isset($relatedProducts) && $relatedProducts->count() > 0)
            <div class="mt-16">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-6">
                    <h3 class="text-xl font-black text-slate-900">Bunu Beğenenler Bunlara da Baktı</h3>
                    <a href="{{ route('products.index') }}" class="text-xs font-bold text-rose-600 hover:underline">Tümünü Gör →</a>
                </div>
                <div class="grid grid-cols-2 sm:grid-cols-2 md:grid-cols-4 gap-3 sm:gap-4">
                    @foreach($relatedProducts as $rel)
                        <x-product-card :product="$rel" />
                    @endforeach
                </div>
            </div>
            @endif

        </div>

        <!-- TAM EKRAN FOTOĞRAF GÖRÜNTÜLEME MODALI (Lightbox) -->
        <div x-show="lightboxOpen" x-cloak 
             class="fixed inset-0 z-50 overflow-hidden flex items-center justify-center bg-slate-950/90 backdrop-blur-md"
             @keydown.escape.window="lightboxOpen = false">
            
            <!-- Kapat Butonu -->
            <button type="button" @click="lightboxOpen = false" 
                    aria-label="Kapat"
                    class="absolute top-4 right-4 z-50 w-11 h-11 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition cursor-pointer">
                <i class="fas fa-times text-lg"></i>
            </button>

            <!-- Sol Ok -->
            <button type="button" x-show="allImages.length > 1" @click="prevImage()" 
                    aria-label="Önceki Fotoğraf"
                    class="absolute left-4 top-1/2 -translate-y-1/2 z-50 w-12 h-12 rounded-full bg-white/15 hover:bg-white/30 text-white flex items-center justify-center transition cursor-pointer">
                <i class="fas fa-chevron-left text-lg"></i>
            </button>

            <!-- Sağ Ok -->
            <button type="button" x-show="allImages.length > 1" @click="nextImage()" 
                    aria-label="Sonraki Fotoğraf"
                    class="absolute right-4 top-1/2 -translate-y-1/2 z-50 w-12 h-12 rounded-full bg-white/15 hover:bg-white/30 text-white flex items-center justify-center transition cursor-pointer">
                <i class="fas fa-chevron-right text-lg"></i>
            </button>

            <!-- Büyük Fotoğraf -->
            <div class="max-w-4xl max-h-[85vh] p-4 flex items-center justify-center">
                <img :src="mainImg" alt="{{ $product->name }}" class="max-w-full max-h-[80vh] object-contain rounded-2xl shadow-2xl">
            </div>

            <!-- Sayaç -->
            <div x-show="allImages.length > 1" class="absolute bottom-6 left-1/2 -translate-x-1/2 text-white/80 font-bold text-xs bg-black/50 px-3 py-1 rounded-full">
                <span x-text="(currentIndex + 1) + ' / ' + allImages.length"></span>
            </div>
        </div>

    </div>

</x-frontend-layout>
