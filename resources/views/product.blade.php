@php
    $rawProdDesc = trim(preg_replace('/\s+/', ' ', strip_tags((string) ($product->short_description ?: $product->description))));
    $catLabel = $product->category->name ?? 'Butik Çiçek';
    $productMetaDesc = mb_strlen($rawProdDesc) >= 120
        ? Str::limit($rawProdDesc, 158, '')
        : Str::limit($product->name . ' (' . $catLabel . ') siparişi — TazeBuketler.com ile aynı gün teslimat ve yola çıkmadan fotoğraflı onay garantisiyle hemen gönderin.', 158, '');
    $featuredDisplayImg = $product->featured_image_url;
@endphp
<x-frontend-layout 
    :title="$product->name . ' — TazeBuketler.com'" 
    :description="$productMetaDesc"
    :image="$featuredDisplayImg"
    ogType="product">

    <!-- Schema.org JSON-LD -->
    @php
        $productSchema = [
            '@context' => 'https://schema.org/',
            '@type' => 'Product',
            'name' => $product->name,
            'image' => $featuredDisplayImg,
            'description' => Str::limit(strip_tags($product->short_description ?: $product->description), 160),
            'sku' => 'FLW-' . $product->id,
            'brand' => [
                '@type' => 'Brand',
                'name' => 'TazeBuketler.com'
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
        $galleryList = collect($product->gallery_image_urls);

        $variantOptions = $product->variant_options;
        $defaultVariant = collect($variantOptions)->firstWhere('is_default', true) ?? ($variantOptions[0] ?? null);
        $initialEffectivePrice = $defaultVariant ? (float) $defaultVariant['effective_price'] : (float) $product->effective_price;
        $initialOriginalPrice = $defaultVariant ? (float) $defaultVariant['price'] : (float) $product->price;

        $reviewCount = $product->reviews->count();
        $avgRating = $reviewCount > 0 ? round($product->reviews->avg('rating'), 1) : 0;
        $ratingBreakdown = [];
        for ($s = 5; $s >= 1; $s--) {
            $starCount = $product->reviews->where('rating', $s)->count();
            $ratingBreakdown[$s] = [
                'count' => $starCount,
                'percent' => $reviewCount > 0 ? (int) round(($starCount / $reviewCount) * 100) : 0,
            ];
        }

        $sameDayAllowed = (bool) ($product->same_day_delivery ?? true);
        $scheduleConfig = \App\Services\DeliveryScheduleService::clientConfig($sameDayAllowed);
        $resolvedSchedule = \App\Services\DeliveryScheduleService::resolveDefaultSchedule(
            old('delivery_date', session('flower_delivery.delivery_date')),
            old('delivery_time_slot', session('flower_delivery.delivery_time_slot')),
            $sameDayAllowed,
            null,
            false
        );
        $todayHasSlots = $resolvedSchedule['today_has_slots'];
        $minDeliveryDate = $resolvedSchedule['min_date'];
        $defaultDeliveryDate = $resolvedSchedule['date'];
        $defaultDeliverySlot = $resolvedSchedule['slot'];
        $hasSavedSchedule = !empty(session('flower_delivery.region_id')) && !empty($defaultDeliverySlot);
        $initialDeliveryError = $errors->first('delivery_time_slot') ?: ($errors->first('delivery_date') ?: '');

        $activeRegionPricingMap = \App\Models\Region::where('is_active', true)
            ->get(['id', 'delivery_fee', 'free_shipping_threshold'])
            ->mapWithKeys(fn ($r) => [
                (int) $r->id => [
                    'fee' => (float) ($r->delivery_fee ?? 0),
                    'threshold' => (float) ($r->free_shipping_threshold ?? 0),
                ],
            ])
            ->all();
        $productMaxFreeThreshold = \App\Services\RegionShippingService::maxActiveThreshold();
        $productHasPaidRegions = \App\Services\RegionShippingService::hasAnyPaidActiveRegion();
        $initialSelectedRegion = \App\Models\Region::resolveSelectedFromSession();
        $initialIsDeliveryFree = $initialSelectedRegion
            ? $initialSelectedRegion->isFreeForAmount($initialEffectivePrice)
            : (! $productHasPaidRegions || ($productMaxFreeThreshold > 0 && $initialEffectivePrice >= $productMaxFreeThreshold));
    @endphp

    <!-- ÇİÇEK DETAY ANA ALANI -->
    <div class="py-8 sm:py-12 {{ $product->in_stock ? 'pb-36 lg:pb-24' : '' }}"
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
             variants: @js($variantOptions),
             selectedVariantKey: @js($defaultVariant['key'] ?? ''),
             get activeVariant() {
                 if (!this.variants.length) return null;
                 return this.variants.find(v => v.key === this.selectedVariantKey) || this.variants[0];
             },
             get activePrice() {
                 return this.activeVariant ? Number(this.activeVariant.effective_price) : {{ (float) $product->effective_price }};
             },
             get activeOriginalPrice() {
                 return this.activeVariant ? Number(this.activeVariant.price) : {{ (float) $product->price }};
             },
             get activeDiscountPercent() {
                 return this.activeVariant ? this.activeVariant.discount_percent : {{ $product->discount_percent ?? 'null' }};
             },
             formatMoney(val, decimals = 0) {
                 const n = Number(val || 0);
                 return n.toLocaleString('tr-TR', { minimumFractionDigits: decimals, maximumFractionDigits: decimals });
             },
             installmentOptions: [
                 { label: 'Tek Çekim', months: 1, ratio: 1.00 },
                 { label: '2 Taksit', months: 2, ratio: 1.03 },
                 { label: '3 Taksit', months: 3, ratio: 1.045 },
                 { label: '6 Taksit', months: 6, ratio: 1.095 }
             ],
             scheduleCfg: @js($scheduleConfig),
             scheduleBootMs: Date.now(),
             deliveryDate: @js($defaultDeliveryDate),
             deliverySlot: @js($defaultDeliverySlot),
             showCalendar: false,
             deliverySummaryCollapsed: {{ $hasSavedSchedule ? 'true' : 'false' }},
             deliveryError: @js($initialDeliveryError),
             isDateAllowed(dateIso) {
                 return window.tbScheduleHelper ? window.tbScheduleHelper.isDateAllowed(this.scheduleCfg, dateIso, this.scheduleBootMs) : true;
             },
             isSlotAvailable(slotKey) {
                 return window.tbScheduleHelper ? window.tbScheduleHelper.isSlotAvailable(this.scheduleCfg, slotKey, this.deliveryDate, this.scheduleBootMs) : true;
             },
             setDeliveryDate(dateIso) {
                 if (!this.isDateAllowed(dateIso)) {
                     this.deliveryDate = this.scheduleCfg.tomorrowIso;
                     this.deliveryError = 'Seçilen gün için teslimat saatleri kapanmıştır; en erken yarın seçilebilir.';
                 } else {
                     this.deliveryDate = dateIso;
                     this.deliveryError = '';
                 }
                 this.showCalendar = false;
                 if (!this.isSlotAvailable(this.deliverySlot)) {
                     const nextSlot = window.tbScheduleHelper ? window.tbScheduleHelper.pickFirstSlot(this.scheduleCfg, this.deliveryDate, false, this.scheduleBootMs) : '';
                     this.deliverySlot = nextSlot;
                 }
             },
             showStickyCta: false,
             activeInfoTab: 'details',
             regionQuery: '',
             regionResults: [],
             regionLoading: false,
             regionSearchTimer: null,
             selectedRegionId: {{ session('flower_delivery.region_id') ? (int) session('flower_delivery.region_id') : 'null' }},
             selectedRegionLabel: '{{ addslashes(session('flower_delivery.recipient_district') ?? '') }}',
             regionPricingMap: @js($activeRegionPricingMap),
             maxFreeThreshold: {{ $productMaxFreeThreshold }},
             hasPaidRegions: {{ $productHasPaidRegions ? 'true' : 'false' }},
             get isDeliveryFree() {
                 if (this.selectedRegionId && this.regionPricingMap && this.regionPricingMap[this.selectedRegionId]) {
                     const cfg = this.regionPricingMap[this.selectedRegionId];
                     if (Number(cfg.fee || 0) <= 0) return true;
                     return Number(cfg.threshold || 0) > 0 && this.activePrice >= Number(cfg.threshold);
                 }
                 return !this.hasPaidRegions || (this.maxFreeThreshold > 0 && this.activePrice >= this.maxFreeThreshold);
             },
             regionDropdown: false,
             regionError: false,
             selectedFullAddress: @js(session('flower_delivery.full_address') ?? ''),
             addingToCart: false,
             addedToCartSuccess: false,
             geoLocating: false,
             async addToCartOnly() {
                 if (this.addingToCart) return;
                 this.addingToCart = true;
                 this.deliveryError = '';
                 try {
                     const postAddToCart = async (csrfToken) => {
                         return fetch('{{ route('cart.add', $product->id) }}', {
                             method: 'POST',
                             headers: {
                                 'Content-Type': 'application/json',
                                 'Accept': 'application/json',
                                 'X-Requested-With': 'XMLHttpRequest',
                                 'X-CSRF-TOKEN': csrfToken,
                             },
                             body: JSON.stringify(payload),
                         });
                     };
                     let token = document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || '';
                     let res = await postAddToCart(token);
                     if (res.status === 419 && typeof window.tbRefreshCsrfToken === 'function') {
                         const fresh = await window.tbRefreshCsrfToken();
                         if (fresh) {
                             res = await postAddToCart(fresh);
                         }
                     }
                     const data = await res.json().catch(() => ({}));
                     if (res.ok && data.status === 'success') {
                         this.addedToCartSuccess = true;
                         if (typeof window.tbUpdateCartBadges === 'function') {
                             window.tbUpdateCartBadges(data.cartCount);
                         }
                         const atcPrice = Number(this.activePrice || {{ (float) $product->effective_price }});
                         if (typeof window.tbTrack === 'function') {
                             window.tbTrack('add_to_cart', { product_id: {{ $product->id }}, value: atcPrice });
                         }
                         if (typeof window.gtag === 'function') {
                             window.gtag('event', 'add_to_cart', {
                                 currency: 'TRY',
                                 value: atcPrice,
                                 items: [{ item_id: 'FLW-{{ $product->id }}', item_name: @js($product->name), item_category: @js($catLabel), price: atcPrice, quantity: 1 }]
                             });
                             var atcConv = window.tbTagConfig?.conversions?.add_to_cart;
                             if (atcConv) {
                                 window.gtag('event', 'conversion', { send_to: atcConv, value: atcPrice, currency: 'TRY' });
                             }
                         }
                         if (typeof window.fbq === 'function') {
                             window.fbq('track', 'AddToCart', { content_ids: ['FLW-{{ $product->id }}'], content_type: 'product', value: atcPrice, currency: 'TRY' });
                         }
                         if (typeof window.tbShowCartToast === 'function') {
                             window.tbShowCartToast(@js($product->name) + ' sepete eklendi!', data.cartUrl || '{{ route('cart.index') }}', false);
                         }
                     } else {
                         this.deliveryError = data.message || 'Ürün sepete eklenemedi.';
                     }
                 } catch (e) {
                     this.deliveryError = 'Bağlantı hatası oluştu. Lütfen tekrar deneyin.';
                 }
                 this.addingToCart = false;
             },
             async detectCurrentLocation() {
                 if (!navigator.geolocation || this.geoLocating) return;
                 this.geoLocating = true;
                 this.deliveryError = '';
                 navigator.geolocation.getCurrentPosition(async (pos) => {
                     try {
                         const res = await fetch('{{ route('api.locationReverse') }}?lat=' + encodeURIComponent(pos.coords.latitude) + '&lng=' + encodeURIComponent(pos.coords.longitude));
                         const data = await res.json().catch(() => ({}));
                         if (res.ok && data.result && data.result.region_id) {
                             await this.selectRegion(data.result);
                         } else {
                             this.deliveryError = 'Konumunuz belirlenemedi; lütfen mahalle veya ilçe adını yazarak seçin.';
                         }
                     } catch (e) {
                         this.deliveryError = 'Konum servisine erişilemedi.';
                     }
                     this.geoLocating = false;
                 }, () => {
                     this.deliveryError = 'Tarayıcı konum izni verilmedi. Mahalle veya cadde adını yazarak hızlıca seçebilirsiniz.';
                     this.geoLocating = false;
                 }, { enableHighAccuracy: true, timeout: 8000 });
             },
             formatDateLabel(iso) {
                 if (!iso) return 'Tarih Seçiniz';
                 if (iso === '{{ now()->format('Y-m-d') }}') return 'Bugün';
                 if (iso === '{{ now()->addDay()->format('Y-m-d') }}') return 'Yarın';
                 try {
                     const d = new Date(iso + 'T12:00:00');
                     return d.toLocaleDateString('tr-TR', { day: 'numeric', month: 'short' });
                 } catch (e) {
                     return iso;
                 }
             },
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
                 if (!r || r.deliverable === false || !r.region_id) {
                     this.selectedRegionId = null;
                     this.selectedRegionLabel = '';
                     this.selectedFullAddress = '';
                     this.regionDropdown = false;
                     this.regionError = true;
                     this.deliveryError = r?.unavailable_reason || 'Seçtiğiniz bölge şu anda teslimata kapalıdır. Yalnızca açık İstanbul ilçelerine teslimat yapılmaktadır.';
                     return;
                 }
                 this.selectedRegionId = r.region_id;
                 this.selectedRegionLabel = r.display_label || r.label;
                 this.selectedFullAddress = r.full_address || '';
                 this.regionQuery = '';
                 this.regionDropdown = false;
                 this.regionError = false;
                 this.deliveryError = '';
                 await window.Alpine?.store('location')?.select(r);
             },
             selectSlot(slot) {
                 if (!this.isSlotAvailable(slot)) {
                     this.deliveryError = 'Bu saat aralığı başlamış veya kapanmıştır. Lütfen daha ileri bir saat seçiniz.';
                     return;
                 }
                 this.deliverySlot = slot;
                 this.deliveryError = '';
                 if (this.selectedRegionId && this.deliveryDate) {
                     this.deliverySummaryCollapsed = true;
                 }
             },
             openInstallmentsTab() {
                 this.activeInfoTab = 'payment';
                 this.$nextTick(() => this.$refs.infoTabsSection?.scrollIntoView({ behavior: 'smooth', block: 'start' }));
             },
             submitOrder(e) {
                 this.deliveryError = '';
                 if (!this.selectedRegionId) {
                     e.preventDefault();
                     this.deliverySummaryCollapsed = false;
                     this.regionError = true;
                     this.openRegionSearch();
                     this.$nextTick(() => {
                         this.$refs.deliveryWrapper?.scrollIntoView({ behavior: 'smooth', block: 'center' });
                         this.$refs.regionInput?.focus();
                     });
                     return;
                 }
                 if (!this.deliveryDate || !this.deliverySlot || !this.isDateAllowed(this.deliveryDate) || !this.isSlotAvailable(this.deliverySlot)) {
                     e.preventDefault();
                     if (!this.isDateAllowed(this.deliveryDate)) {
                         this.deliveryDate = this.scheduleCfg.minDate;
                     }
                     if (!this.isSlotAvailable(this.deliverySlot)) {
                         this.deliverySlot = window.tbScheduleHelper ? window.tbScheduleHelper.pickFirstSlot(this.scheduleCfg, this.deliveryDate, false, this.scheduleBootMs) : '';
                     }
                     this.deliverySummaryCollapsed = false;
                     this.deliveryError = 'Seçilen teslimat tarihi veya saat aralığı kapanmıştır. Lütfen açık bir saat aralığı seçiniz.';
                     this.$nextTick(() => this.$refs.deliveryWrapper?.scrollIntoView({ behavior: 'smooth', block: 'center' }));
                     return;
                 }
                 if (typeof window.tbTrack === 'function') {
                     window.tbTrack('add_to_cart', { product_id: {{ $product->id }}, value: Number(this.activePrice || {{ (float) $product->effective_price }}) });
                 }
                 if (typeof window.gtag === 'function') {
                     var atcPrice = Number(this.activePrice || {{ (float) $product->effective_price }});
                     window.gtag('event', 'add_to_cart', {
                         currency: 'TRY',
                         value: atcPrice,
                         items: [{ item_id: 'FLW-{{ $product->id }}', item_name: @js($product->name), item_category: @js($catLabel), price: atcPrice, quantity: 1 }]
                     });
                     var atcConv = window.tbTagConfig?.conversions?.add_to_cart;
                     if (atcConv) {
                         window.gtag('event', 'conversion', { send_to: atcConv, value: atcPrice, currency: 'TRY' });
                     }
                 }
                 if (typeof window.fbq === 'function') {
                     window.fbq('track', 'AddToCart', { content_ids: ['FLW-{{ $product->id }}'], content_type: 'product', value: Number(this.activePrice || {{ (float) $product->effective_price }}), currency: 'TRY' });
                 }
             },
             init() {
                 if (!this.isDateAllowed(this.deliveryDate)) {
                     this.deliveryDate = this.scheduleCfg.minDate;
                 }
                 if (!this.isSlotAvailable(this.deliverySlot)) {
                     this.deliverySlot = window.tbScheduleHelper ? window.tbScheduleHelper.pickFirstSlot(this.scheduleCfg, this.deliveryDate, false, this.scheduleBootMs) : '';
                 }
                 this.$watch('$store.location.regionId', (val) => {
                     if (val) {
                         this.selectedRegionId = Number(val);
                         this.selectedRegionLabel = this.$store.location.label || '';
                         this.regionError = false;
                     }
                 });
                 this.$nextTick(() => {
                     if (this.$refs.mainCtaWrap && 'IntersectionObserver' in window) {
                         const obs = new IntersectionObserver((entries) => {
                             const entry = entries[0];
                             this.showStickyCta = !entry.isIntersecting && entry.boundingClientRect.top < 0;
                         }, { threshold: 0.05 });
                         obs.observe(this.$refs.mainCtaWrap);
                     }
                     window.Alpine?.store('recent')?.add({
                         id: {{ $product->id }},
                         name: @js($product->name),
                         slug: @js($product->slug),
                         url: @js(route('product.show', $product->slug)),
                         image_url: @js($featuredDisplayImg),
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
                <div class="lg:col-span-5 space-y-4">
                    <!-- Büyük Görsel -->
                    <div class="relative aspect-square max-w-[540px] mx-auto bg-white rounded-3xl overflow-hidden border border-slate-200/80 shadow-md select-none"
                         @touchstart="touchStartX = $event.touches[0].clientX"
                         @touchend="if ($event.changedTouches[0].clientX < touchStartX - 40) nextImage(); else if ($event.changedTouches[0].clientX > touchStartX + 40) prevImage();"
                         @keydown.window.arrow-left="prevImage()"
                         @keydown.window.arrow-right="nextImage()">
                        
                        <img src="{{ $galleryList->first() }}"
                             :src="mainImg" 
                             alt="{{ $product->name }}" 
                             width="540"
                             height="540"
                             fetchpriority="high"
                             decoding="async"
                             @click="lightboxOpen = true"
                             class="w-full h-full cursor-pointer"
                             :class="mainImg && mainImg.includes('studio-lifestyle/') ? 'object-cover scale-[1.01]' : 'object-contain p-3 sm:p-4'">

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
                                        class="w-20 h-20 rounded-2xl overflow-hidden border-2 transition-opacity shrink-0 cursor-pointer bg-white"
                                        :class="currentIndex === idx ? 'border-rose-600 ring-2 ring-rose-500/30 opacity-100' : 'border-slate-200 opacity-60 hover:opacity-100'">
                                    <img :src="imgUrl" alt="{{ $product->name }} küçük önizleme" :alt="'Fotoğraf ' + (idx + 1)" width="80" height="80" loading="lazy" decoding="async" class="w-full h-full" :class="imgUrl && imgUrl.includes('studio-lifestyle/') ? 'object-cover' : 'object-contain p-1'">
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
                <div class="lg:col-span-7 space-y-6">
                    
                    <!-- Başlık & Kategori & Puan -->
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-black text-rose-600 uppercase tracking-widest">
                                {{ $product->category->name ?? 'Taze Çiçek Tasarımı' }}
                            </span>
                            <button type="button"
                                    @click="$store.favorites.toggle({{ $product->id }})"
                                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full border text-[11px] font-bold transition cursor-pointer"
                                    :class="$store.favorites.has({{ $product->id }}) ? 'bg-rose-50 border-rose-300 text-rose-700' : 'bg-white border-slate-200 text-slate-600 hover:border-rose-300 hover:text-rose-600'">
                                <i :class="$store.favorites.has({{ $product->id }}) ? 'fas fa-heart text-rose-600' : 'far fa-heart'"></i>
                                <span x-text="$store.favorites.has({{ $product->id }}) ? 'Favorilerimde' : 'Favorilere Ekle'">Favorilere Ekle</span>
                            </button>
                        </div>

                        <h1 class="text-2xl sm:text-3xl font-black text-slate-900 mt-1 leading-snug">
                            {{ $product->name }}
                        </h1>

                        <!-- Ürün Rozet & Etiketleri (Görsel Üzerinde Değil, Ürün İçerisinde Gösterilir) -->
                        <div class="flex flex-wrap items-center gap-2 mt-2.5">
                            @if($product->custom_badge)
                                <span class="bg-rose-600 text-white text-[11px] font-black px-3 py-1 rounded-full uppercase tracking-wider shadow-2xs">
                                    {{ $product->custom_badge }}
                                </span>
                            @endif
                            <span x-show="activeDiscountPercent" x-cloak
                                  class="bg-emerald-700 text-white text-[11px] font-black px-3 py-1 rounded-full shadow-2xs"
                                  x-text="'-%' + activeDiscountPercent + ' İndirim'"></span>
                            <span class="bg-emerald-50 text-emerald-800 border border-emerald-200 text-[11px] font-black px-3 py-1 rounded-full flex items-center gap-1.5">
                                <i class="fas fa-camera text-emerald-600"></i> Fotoğraflı Onay
                            </span>
                        </div>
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
                            @if($product->in_stock)
                                <span class="text-emerald-600 font-bold"><i class="fas fa-shield-alt"></i> Stokta Var</span>
                            @else
                                <span class="text-amber-700 font-bold"><i class="fas fa-clock"></i> Geçici Tükendi</span>
                            @endif
                        </div>
                    </div>

                    <!-- Fiyat Bloğu -->
                    <div class="p-4 rounded-2xl bg-rose-50/70 border border-rose-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2">
                                <span class="text-[11px] font-bold text-slate-500 uppercase">Satış Fiyatı</span>
                                <span x-show="activeDiscountPercent" x-cloak
                                      class="text-[10px] font-black bg-rose-600 text-white px-2 py-0.5 rounded-sm"
                                      x-text="'-%' + activeDiscountPercent"></span>
                            </div>
                            <div class="flex items-baseline gap-2 mt-0.5">
                                <span x-show="activeOriginalPrice > activePrice" x-cloak
                                      class="text-sm text-slate-400 line-through">₺<span x-text="formatMoney(activeOriginalPrice)"></span></span>
                                <span class="text-3xl font-black"
                                      :class="activeOriginalPrice > activePrice ? 'text-rose-600' : 'text-slate-900'">₺<span x-text="formatMoney(activePrice)">{{ number_format($initialEffectivePrice, 0, ',', '.') }}</span></span>
                            </div>
                            <div x-show="activeVariant" x-cloak class="text-[11px] font-bold text-slate-600 mt-0.5">
                                Seçili Seçenek: <span class="text-slate-900" x-text="activeVariant?.label"></span>
                            </div>
                        </div>
                        <div class="text-left sm:text-right min-w-0">
                            <span class="inline-flex items-center gap-1 text-[10px] font-black px-2.5 py-1 rounded-full uppercase max-w-full {{ $product->same_day_delivery ? 'bg-emerald-700 text-white' : 'bg-rose-600 text-white' }}">
                                <i class="fas fa-truck-fast text-[9px] shrink-0"></i>
                                <span class="truncate"
                                      x-text="isDeliveryFree ? ({{ $product->same_day_delivery ? 'true' : 'false' }} ? 'Bugün / Yarın Ücretsiz' : 'Ücretsiz Teslimat') : ({{ $product->same_day_delivery ? 'true' : 'false' }} ? 'Aynı Gün Kurye' : 'Randevulu Kurye')">{{ $initialIsDeliveryFree ? ($product->same_day_delivery ? 'Bugün / Yarın Ücretsiz' : 'Ücretsiz Teslimat') : ($product->same_day_delivery ? 'Aynı Gün Kurye' : 'Randevulu Kurye') }}</span>
                            </span>
                            <span class="text-[11px] text-slate-500 block mt-1">
                                {{ $product->same_day_delivery ? 'İstanbul İçi Aynı Gün Kurye' : 'Randevulu Çiçek Kuryesi' }}
                            </span>
                        </div>
                    </div>

                    @if(!$product->in_stock)
                        <!-- STOK DIŞI UYARISI + ALTERNATİFLER BAĞLANTISI -->
                        <div class="p-5 rounded-md bg-amber-50 border border-amber-200 space-y-3">
                            <div class="flex items-start gap-3">
                                <i class="fas fa-exclamation-triangle text-amber-600 text-lg mt-0.5"></i>
                                <div>
                                    <h2 class="text-sm font-black text-amber-950">Bu Tasarım Geçici Olarak Tükendi</h2>
                                    <p class="text-xs text-amber-800 mt-1">Stoklarımız gün içerisinde yenilenmektedir. Dilerseniz hemen aynı gün teslim edilebilen alternatif tasarımları inceleyebilirsiniz.</p>
                                </div>
                            </div>
                            @if($alternativeProducts->isNotEmpty())
                                <a href="#alternatif-tasarimlar"
                                   class="inline-flex items-center gap-2 px-4 py-2.5 bg-forest-700 hover:bg-forest-800 text-white text-xs font-black rounded-md transition">
                                    <span>Bugün Teslim Alternatifleri Gör</span>
                                    <i class="fas fa-arrow-down text-[10px]"></i>
                                </a>
                            @endif
                        </div>
                    @else
                    <form action="{{ route('cart.add', $product->id) }}" method="POST" id="flowerOrderForm" @submit="submitOrder($event)" class="space-y-4">
                        @csrf
                        <input type="hidden" name="redirect_to" value="checkout">
                        <input type="hidden" name="variant_key" :value="selectedVariantKey">
                        <input type="hidden" name="region_id" :value="selectedRegionId">
                        <input type="hidden" name="recipient_district" :value="selectedRegionLabel">
                        <input type="hidden" name="display_label" :value="selectedRegionLabel">
                        <input type="hidden" name="full_address" :value="selectedFullAddress">
                        <input type="hidden" name="delivery_date" :value="deliveryDate">
                        <input type="hidden" name="delivery_time_slot" :value="deliverySlot">

                        <!-- BOYUT / DAL SAYISI VARYANT SEÇİCİ -->
                        <div x-show="variants.length > 0" x-cloak class="bg-white rounded-2xl p-4 border border-slate-200/75 surface-soft space-y-3">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-black text-slate-900 flex items-center gap-2">
                                    <i class="fas fa-layer-group text-rose-600"></i> Boyut / Seçenek Tercihi
                                </span>
                                <span class="text-[11px] font-bold text-slate-400">Fiyat seçiminize göre güncellenir</span>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                                <template x-for="v in variants" :key="'var-' + v.key">
                                    <button type="button" @click="selectedVariantKey = v.key"
                                            class="p-3.5 rounded-2xl border text-left transition relative flex flex-col justify-between gap-1.5 cursor-pointer"
                                            :class="selectedVariantKey === v.key ? 'border-rose-500 bg-rose-50/75 ring-2 ring-rose-500/20 shadow-xs' : 'border-slate-200/80 bg-white hover:border-rose-300'">
                                        <div>
                                            <div class="flex items-center justify-between gap-1">
                                                <span class="w-4 h-4 rounded-full border flex items-center justify-center shrink-0 transition"
                                                      :class="selectedVariantKey === v.key ? 'border-rose-600 bg-rose-600' : 'border-slate-300'">
                                                    <span x-show="selectedVariantKey === v.key" class="w-1.5 h-1.5 rounded-full bg-white"></span>
                                                </span>
                                                <span x-show="v.badge" x-cloak
                                                      class="text-[9px] font-black px-2 py-0.5 rounded-full bg-emerald-700 text-white truncate"
                                                      x-text="v.badge"></span>
                                            </div>
                                            <div class="text-xs font-black text-slate-900 mt-2 leading-snug" x-text="v.label"></div>
                                            <div x-show="v.subtitle" class="text-[10px] text-slate-500 leading-snug mt-0.5" x-text="v.subtitle"></div>
                                        </div>
                                        <div class="pt-1.5 border-t border-slate-100 flex items-baseline gap-1.5">
                                            <span x-show="v.campaign_price" class="text-[10px] text-slate-400 line-through">₺<span x-text="formatMoney(v.price)"></span></span>
                                            <span class="text-xs font-black text-rose-600">₺<span x-text="formatMoney(v.effective_price)"></span></span>
                                        </div>
                                    </button>
                                </template>
                            </div>
                        </div>

                        <!-- TESLİMAT BÖLGESİ & ZAMANLAYICI SARMA ALANI -->
                        <div x-ref="deliveryWrapper" class="space-y-4">
                            <!-- DARALTILMIŞ TESLİMAT ÖZETİ (Seçim Yapılınca Katlanır) -->
                            <div x-show="deliverySummaryCollapsed && selectedRegionId" x-cloak
                                 class="p-4 rounded-2xl bg-emerald-50/75 border border-emerald-200/80 flex items-center justify-between gap-3">
                                <div class="space-y-1 min-w-0">
                                    <div class="text-[10px] font-black uppercase tracking-wider text-emerald-700">Teslimat Özeti</div>
                                    <div class="text-xs font-black text-slate-900 flex items-center gap-1.5 truncate">
                                        <i class="fas fa-map-marker-alt text-rose-600 shrink-0"></i>
                                        <span class="truncate" x-text="selectedRegionLabel"></span>
                                    </div>
                                    <div class="text-[11px] font-bold text-emerald-800 flex items-center gap-1.5">
                                        <i class="fas fa-calendar-check shrink-0"></i>
                                        <span x-text="formatDateLabel(deliveryDate) + ' • ' + deliverySlot"></span>
                                    </div>
                                </div>
                                <button type="button" @click="deliverySummaryCollapsed = false"
                                        class="px-3.5 py-1.5 bg-white hover:bg-rose-50 text-rose-600 border border-rose-200 rounded-full text-xs font-black shrink-0 cursor-pointer transition">
                                    Değiştir
                                </button>
                            </div>

                            <!-- DETAYLI TESLİMAT SEÇİM FORMU -->
                            <div x-show="!deliverySummaryCollapsed || !selectedRegionId" class="space-y-4">
                                <div x-show="deliveryError" x-cloak
                                     class="p-3.5 rounded-2xl bg-amber-50 border border-amber-200 text-amber-900 text-xs font-bold flex items-center gap-2">
                                    <i class="fas fa-exclamation-circle text-amber-600"></i>
                                    <span x-text="deliveryError"></span>
                                </div>

                                <!-- 1. MAHALLE / AVM / HASTANE / İLÇE SEÇİCİ -->
                                <div class="bg-white rounded-2xl p-4 border surface-soft space-y-3"
                                     :class="regionError ? 'border-rose-500 ring-2 ring-rose-500/20' : 'border-slate-200/75'">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-xs font-black text-slate-900 flex items-center gap-2">
                                            <i class="fas fa-map-marker-alt text-rose-600"></i> Gönderim Yeri Seçin
                                        </span>
                                        <div class="flex items-center gap-2">
                                            <span x-show="regionError" class="text-[11px] font-bold text-rose-600">Lütfen mahalle/ilçe seçin</span>
                                            <button type="button" @click="detectCurrentLocation()" :disabled="geoLocating"
                                                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-[11px] font-black cursor-pointer transition">
                                                <i class="fas" :class="geoLocating ? 'fa-spinner fa-spin' : 'fa-crosshairs'"></i>
                                                <span x-text="geoLocating ? 'Bulunuyor...' : 'Konumumu Bul'"></span>
                                            </button>
                                            <button type="button" @click="$dispatch('open-location-modal')"
                                                    class="text-[11px] font-bold text-emerald-700 hover:underline cursor-pointer">
                                                Detaylı Ara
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
                                               placeholder="Mahalle, hastane, okul, AVM veya ilçe yazın (Örn: Esenyurt, Moda)..."
                                               class="w-full pl-9 pr-8 py-2.5 text-xs font-semibold bg-slate-50 border border-slate-200 rounded-md focus:bg-white focus:border-rose-500 focus:ring-rose-500">
                                        <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                                        <i x-show="regionLoading" x-cloak class="fas fa-spinner fa-spin absolute right-3 top-1/2 -translate-y-1/2 text-rose-600 text-xs"></i>

                                        <div x-show="regionDropdown" x-cloak
                                             class="absolute left-0 right-0 top-full mt-1 bg-white border border-slate-200 shadow-xl rounded-md max-h-60 overflow-y-auto z-40 divide-y divide-slate-100">
                                            <template x-for="(r, idx) in regionResults" :key="'pr-' + idx + '-' + (r.region_id || r.label)">
                                                <button type="button" @click="selectRegion(r)"
                                                        class="w-full text-left px-3.5 py-2.5 transition flex items-center justify-between gap-2 cursor-pointer"
                                                        :class="r.deliverable === false ? 'bg-slate-50/80 hover:bg-rose-50/50 opacity-85' : 'hover:bg-rose-50'">
                                                    <div class="min-w-0">
                                                        <div class="text-xs font-bold truncate"
                                                             :class="r.deliverable === false ? 'text-slate-500 line-through' : 'text-slate-800'"
                                                             x-text="r.label"></div>
                                                        <div class="text-[10px] truncate"
                                                             :class="r.deliverable === false ? 'text-rose-700 font-semibold' : 'text-slate-500'"
                                                             x-text="r.subtitle"></div>
                                                    </div>
                                                    <span class="px-2 py-0.5 text-[10px] font-bold rounded-sm shrink-0"
                                                          :class="r.deliverable === false ? 'bg-rose-100 text-rose-700 border border-rose-200' : 'bg-slate-100 text-slate-600'"
                                                          x-text="r.type"></span>
                                                </button>
                                            </template>
                                            <div x-show="!regionLoading && regionResults.length === 0" class="px-4 py-3 text-xs text-slate-400">
                                                Eşleşen mahalle, nokta veya ilçe bulunamadı.
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- 2. TESLİMAT GÜNÜ & SAATİ -->
                                <div class="bg-white rounded-2xl p-4 border surface-soft space-y-4"
                                     :class="deliveryError ? 'border-amber-400 ring-2 ring-amber-400/25' : 'border-slate-200/75'">
                                    <div class="flex items-center justify-between">
                                        <span class="text-xs font-black text-slate-900 flex items-center gap-2">
                                            <i class="fas fa-calendar-alt text-rose-600"></i> Teslimat Tarihi ve Saati
                                        </span>
                                        <span class="text-[11px] font-bold px-2 py-0.5 rounded-md border {{ $sameDayAllowed && $todayHasSlots ? 'text-forest-700 bg-forest-50 border-forest-200' : 'text-amber-800 bg-amber-50 border-amber-200' }}">
                                            @if(!$sameDayAllowed)
                                                Tarihli Teslimat
                                            @elseif($todayHasSlots)
                                                Aynı Gün Teslimat Açık
                                            @else
                                                Bugün Saatler Doldu • Yarın Açık
                                            @endif
                                        </span>
                                    </div>

                                    <!-- 4 Gün Butonu (Bugün, Yarın, +2 Gün, Takvim) -->
                                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                                        @if($sameDayAllowed)
                                            <button type="button"
                                                    :disabled="!isDateAllowed('{{ now('Europe/Istanbul')->format('Y-m-d') }}')"
                                                    @click="setDeliveryDate('{{ now('Europe/Istanbul')->format('Y-m-d') }}')"
                                                    class="py-2 px-2.5 rounded-md text-center border transition-all"
                                                    :class="!isDateAllowed('{{ now('Europe/Istanbul')->format('Y-m-d') }}')
                                                        ? 'border-slate-200 bg-slate-100 text-slate-400 opacity-60 cursor-not-allowed'
                                                        : (deliveryDate === '{{ now('Europe/Istanbul')->format('Y-m-d') }}' ? 'border-forest-700 bg-forest-50 text-forest-800 font-black cursor-pointer' : 'border-slate-200 bg-white text-slate-700 font-bold hover:bg-slate-50 cursor-pointer')">
                                                <div class="text-[10px] uppercase font-extrabold"
                                                     :class="!isDateAllowed('{{ now('Europe/Istanbul')->format('Y-m-d') }}') ? 'text-slate-400' : 'text-rose-600'">Bugün</div>
                                                <div class="text-xs mt-0.5">{{ now('Europe/Istanbul')->locale('tr')->isoFormat('D MMM') }}</div>
                                                <div x-show="!isDateAllowed('{{ now('Europe/Istanbul')->format('Y-m-d') }}')" x-cloak class="text-[9px] font-bold text-slate-400">Kapandı</div>
                                            </button>
                                        @endif
                                        <button type="button" @click="setDeliveryDate('{{ now('Europe/Istanbul')->addDay()->format('Y-m-d') }}')"
                                                class="py-2 px-2.5 rounded-md text-center border transition-all cursor-pointer"
                                                :class="deliveryDate === '{{ now('Europe/Istanbul')->addDay()->format('Y-m-d') }}' ? 'border-forest-700 bg-forest-50 text-forest-800 font-black' : 'border-slate-200 bg-white text-slate-700 font-bold hover:bg-slate-50'">
                                            <div class="text-[10px] uppercase text-slate-400 font-extrabold">Yarın</div>
                                            <div class="text-xs mt-0.5">{{ now('Europe/Istanbul')->addDay()->locale('tr')->isoFormat('D MMM') }}</div>
                                        </button>
                                        <button type="button" @click="setDeliveryDate('{{ now('Europe/Istanbul')->addDays(2)->format('Y-m-d') }}')"
                                                class="py-2 px-2.5 rounded-md text-center border transition-all cursor-pointer"
                                                :class="deliveryDate === '{{ now('Europe/Istanbul')->addDays(2)->format('Y-m-d') }}' ? 'border-forest-700 bg-forest-50 text-forest-800 font-black' : 'border-slate-200 bg-white text-slate-700 font-bold hover:bg-slate-50'">
                                            <div class="text-[10px] uppercase text-slate-400 font-extrabold">{{ now('Europe/Istanbul')->addDays(2)->locale('tr')->isoFormat('ddd') }}</div>
                                            <div class="text-xs mt-0.5">{{ now('Europe/Istanbul')->addDays(2)->locale('tr')->isoFormat('D MMM') }}</div>
                                        </button>
                                        <button type="button" @click="showCalendar = !showCalendar"
                                                class="py-2 px-2.5 rounded-md text-center border transition-all cursor-pointer flex flex-col items-center justify-center"
                                                :class="showCalendar || !['{{ now('Europe/Istanbul')->format('Y-m-d') }}','{{ now('Europe/Istanbul')->addDay()->format('Y-m-d') }}','{{ now('Europe/Istanbul')->addDays(2)->format('Y-m-d') }}'].includes(deliveryDate) ? 'border-forest-700 bg-forest-50 text-forest-800 font-black' : 'border-slate-200 bg-white text-slate-700 font-bold hover:bg-slate-50'">
                                            <i class="fas fa-calendar text-xs mb-0.5"></i>
                                            <span class="text-xs">Takvim</span>
                                        </button>
                                    </div>

                                    <div x-show="showCalendar" x-cloak class="pt-1">
                                        <input type="date" :value="deliveryDate" min="{{ $minDeliveryDate }}"
                                               @change="setDeliveryDate($event.target.value)"
                                               class="w-full px-3 py-2 text-xs font-bold border border-slate-200 rounded-md focus:border-forest-700 focus:ring-forest-700">
                                    </div>

                                    <!-- Kronolojik 6 Saat Aralığı Butonu -->
                                    <div>
                                        <div class="flex items-center justify-between mb-2">
                                            <label class="text-[11px] font-bold text-slate-500">Teslimat Saat Aralığı (Kronolojik):</label>
                                            <button type="button" x-show="selectedRegionId && deliveryDate && deliverySlot" x-cloak
                                                    @click="deliverySummaryCollapsed = true"
                                                    class="text-[11px] font-black text-emerald-700 hover:underline cursor-pointer">
                                                Özeti Küçült ↑
                                            </button>
                                        </div>
                                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                                            @foreach(\App\Services\DeliveryScheduleService::slotKeys() as $slotOpt)
                                                <button type="button"
                                                        :disabled="!isSlotAvailable('{{ $slotOpt }}')"
                                                        @click="selectSlot('{{ $slotOpt }}')"
                                                        :title="isSlotAvailable('{{ $slotOpt }}') ? 'Teslimat için uygun' : 'Bu saat aralığı kapanmıştır'"
                                                        class="py-2 px-2.5 rounded-md border text-center text-xs font-bold transition"
                                                        :class="!isSlotAvailable('{{ $slotOpt }}')
                                                            ? 'border-slate-200 bg-slate-100 text-slate-400 line-through opacity-55 cursor-not-allowed'
                                                            : (deliverySlot === '{{ $slotOpt }}' ? 'border-forest-700 bg-forest-50 text-forest-800 font-black cursor-pointer' : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50 cursor-pointer')">
                                                    <span>{{ $slotOpt }}</span>
                                                </button>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- SEPETE EKLE & SİPARİŞ VER CTA BUTONLARI -->
                        <div class="pt-1 space-y-3" x-ref="mainCtaWrap">
                            <div class="grid grid-cols-1 sm:grid-cols-12 gap-2.5">
                                <button type="button"
                                        @click="addToCartOnly()"
                                        :disabled="addingToCart"
                                        class="sm:col-span-5 py-4 bg-white hover:bg-rose-50 text-rose-700 border-2 border-rose-600 rounded-2xl font-black text-sm sm:text-base shadow-sm transition-all flex items-center justify-center gap-2 cursor-pointer active:scale-95">
                                    <i class="fas" :class="addingToCart ? 'fa-spinner fa-spin' : (addedToCartSuccess ? 'fa-check-circle text-emerald-600' : 'fa-cart-plus')"></i>
                                    <span x-text="addingToCart ? 'Ekleniyor...' : (addedToCartSuccess ? 'Sepete Eklendi' : 'Sepete Ekle')">Sepete Ekle</span>
                                </button>
                                <button type="submit" 
                                        class="sm:col-span-7 py-4 bg-forest-700 hover:bg-forest-800 text-white rounded-2xl font-black text-base shadow-lg transition-all flex items-center justify-center gap-2 cursor-pointer hover:-translate-y-0.5">
                                    <i class="fas fa-shopping-bag"></i>
                                    <span>Hemen Sipariş Ver</span>
                                    <span class="text-white/50 text-sm font-normal">•</span>
                                    <span class="text-white font-extrabold">₺<span x-text="formatMoney(activePrice)">{{ number_format($initialEffectivePrice, 0, ',', '.') }}</span></span>
                                </button>
                            </div>

                            <!-- Sepete Eklendi Hızlı Onay Bandı -->
                            <div x-show="addedToCartSuccess" x-transition x-cloak
                                 class="p-3.5 rounded-2xl bg-emerald-50 border border-emerald-200 flex flex-wrap items-center justify-between gap-2 text-xs">
                                <span class="font-black text-emerald-900 flex items-center gap-1.5">
                                    <i class="fas fa-check-circle text-emerald-600"></i>
                                    Ürün sepetinize eklendi!
                                </span>
                                <div class="flex items-center gap-2">
                                    <a href="{{ route('cart.index') }}" class="px-3.5 py-1.5 rounded-full bg-emerald-700 hover:bg-emerald-800 text-white font-black transition">
                                        Sepete Git &rarr;
                                    </a>
                                    <a href="{{ route('products.index') }}" class="px-3 py-1.5 rounded-full bg-white border border-emerald-300 text-emerald-800 font-bold hover:bg-emerald-100 transition">
                                        Alışverişe Devam
                                    </a>
                                </div>
                            </div>

                            <!-- Hızlı Teslimat & Taksit Güveni Şeridi -->
                            <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-2.5 rounded-2xl bg-emerald-50/70 border border-emerald-200/75 text-[11px] font-bold">
                                <span class="text-emerald-800 flex items-center gap-1.5">
                                    <i class="fas fa-bolt text-emerald-600"></i>
                                    <span x-text="isDeliveryFree ? ({{ $product->same_day_delivery ? 'true' : 'false' }} ? 'Bugün / Yarın Ücretsiz Teslimat' : 'Planlı Tarihte Ücretsiz Teslimat') : ({{ $product->same_day_delivery ? 'true' : 'false' }} ? 'Aynı Gün Hızlı Kurye Teslimatı' : 'Planlı Tarihte Özel Kurye')">{{ $initialIsDeliveryFree ? ($product->same_day_delivery ? 'Bugün / Yarın Ücretsiz Teslimat' : 'Planlı Tarihte Ücretsiz Teslimat') : ($product->same_day_delivery ? 'Aynı Gün Hızlı Kurye Teslimatı' : 'Planlı Tarihte Özel Kurye') }}</span>
                                </span>
                                <button type="button" @click="openInstallmentsTab()"
                                        class="text-rose-700 hover:underline font-black flex items-center gap-1 cursor-pointer">
                                    <i class="far fa-credit-card"></i>
                                    <span>6 Aya Varan Taksit Seçenekleri →</span>
                                </button>
                            </div>

                            <!-- Fotoğraflı Onay Bilgilendirme Kutusu -->
                            <div class="p-4 rounded-2xl bg-slate-50/80 border border-slate-200/75 flex items-start gap-3 text-xs text-slate-600">
                                <i class="fas fa-camera text-rose-600 text-base mt-0.5 shrink-0"></i>
                                <div>
                                    <strong class="text-slate-900 block">Çiçeğiniz Hazır, Kontrol Sırası Sizde!</strong>
                                    <span class="text-[11px] leading-snug block mt-0.5">Hazırlanan siparişinizin fotoğrafı sizinle paylaşılır, onayınızın ardından adresinize gönderilir.</span>
                                </div>
                            </div>
                        </div>
                    </form>
                    @endif
                </div>
            </div>

            <!-- ALT SEKMELER: ÖZELLİKLER, BAKIM REHBERİ & ÖDEME / TAKSİT SEÇENEKLERİ -->
            <div id="odeme-secenekleri" x-ref="infoTabsSection" class="mt-16 pt-10 border-t border-rose-100 space-y-6">
                <div class="flex flex-wrap gap-2 border-b border-slate-200 pb-3">
                    <button type="button" @click="activeInfoTab = 'details'"
                            class="px-4 py-2 rounded-full text-xs font-black transition cursor-pointer flex items-center gap-2"
                            :class="activeInfoTab === 'details' ? 'bg-rose-600 text-white shadow-xs' : 'bg-white border border-slate-200 text-slate-700 hover:border-rose-300'">
                        <i class="fas fa-info-circle"></i>
                        <span>Çiçek ve Buket Bilgisi</span>
                    </button>
                    <button type="button" @click="activeInfoTab = 'care'"
                            class="px-4 py-2 rounded-full text-xs font-black transition cursor-pointer flex items-center gap-2"
                            :class="activeInfoTab === 'care' ? 'bg-emerald-700 text-white shadow-xs' : 'bg-white border border-slate-200 text-slate-700 hover:border-emerald-300'">
                        <i class="fas fa-seedling"></i>
                        <span>Çiçek Bakım Kılavuzu</span>
                    </button>
                    <button type="button" @click="activeInfoTab = 'payment'"
                            class="px-4 py-2 rounded-full text-xs font-black transition cursor-pointer flex items-center gap-2"
                            :class="activeInfoTab === 'payment' ? 'bg-slate-900 text-white shadow-xs' : 'bg-white border border-slate-200 text-slate-700 hover:border-slate-400'">
                        <i class="far fa-credit-card"></i>
                        <span>Ödeme &amp; Taksit Seçenekleri</span>
                    </button>
                </div>

                <!-- 1. BUKET BİLGİSİ -->
                <div x-show="activeInfoTab === 'details'" class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                    <div class="lg:col-span-7 bg-white rounded-3xl p-6 sm:p-8 border border-rose-100 shadow-2xs">
                        <h2 class="text-base font-black text-slate-900 mb-4 flex items-center gap-2">
                            <i class="fas fa-info-circle text-rose-600"></i> Çiçek ve Buket Bilgisi
                        </h2>
                        <div class="prose prose-sm text-slate-600 leading-relaxed">
                            {!! $product->description !!}
                        </div>
                        @if($product->technical_features)
                            <div class="mt-6 pt-4 border-t border-slate-100">
                                <h3 class="text-xs font-black uppercase text-slate-500 mb-2">Teknik Ölçüler &amp; İçerik</h3>
                                <pre class="font-sans text-xs text-slate-700 whitespace-pre-wrap leading-relaxed">{{ $product->technical_features }}</pre>
                            </div>
                        @endif
                    </div>

                    <div class="lg:col-span-5 bg-gradient-to-br from-emerald-50 to-teal-50 rounded-3xl p-6 sm:p-8 border border-emerald-100 shadow-2xs">
                        <h2 class="text-base font-black text-emerald-950 mb-4 flex items-center gap-2">
                            <i class="fas fa-seedling text-emerald-600"></i> Çiçek Bakım Kılavuzu (Ömrünü Uzatın)
                        </h2>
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

                <!-- 2. BAKIM KILAVUZU DETAY SEKME -->
                <div x-show="activeInfoTab === 'care'" x-cloak
                     class="bg-gradient-to-br from-emerald-50 to-teal-50 rounded-3xl p-6 sm:p-8 border border-emerald-100 shadow-2xs space-y-4">
                    <h2 class="text-base font-black text-emerald-950 flex items-center gap-2">
                        <i class="fas fa-seedling text-emerald-600"></i> Çiçek Bakım Kılavuzu &amp; Tazelik İpuçları
                    </h2>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs text-emerald-900">
                        <div class="p-4 bg-white/80 rounded-2xl border border-emerald-100">
                            <div class="font-black text-emerald-950 mb-1">1. Temiz Vazo &amp; Serin Su</div>
                            Vazoyu ılık suyla yıkadıktan sonra oda sıcaklığında içme suyu doldurun ve yanında gönderilen çiçek besinini karıştırın.
                        </div>
                        <div class="p-4 bg-white/80 rounded-2xl border border-emerald-100">
                            <div class="font-black text-emerald-950 mb-1">2. Çapraz Sap Kesimi</div>
                            Suya temas edecek yaprakları ayıklayın, her su değişiminde sap uçlarını keskin bir bıçakla verev şekilde kısaltın.
                        </div>
                        <div class="p-4 bg-white/80 rounded-2xl border border-emerald-100">
                            <div class="font-black text-emerald-950 mb-1">3. İdeal Oda Konumu</div>
                            Doğrudan güneş ışığından, ısıtıcılardan ve olgun meyvelerden uzak, aydınlık bir alanda tazeliğini günlerce korur.
                        </div>
                    </div>
                </div>

                <!-- 3. ÖDEME & TAKSİT SEÇENEKLERİ -->
                <div x-show="activeInfoTab === 'payment'" x-cloak
                     class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200 shadow-2xs space-y-5">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-slate-100">
                        <div>
                            <h2 class="text-base font-black text-slate-900 flex items-center gap-2">
                                <i class="far fa-credit-card text-rose-600"></i> Ödeme &amp; Taksit Seçenekleri
                            </h2>
                            <p class="text-xs text-slate-500 mt-0.5">
                                Seçili tutar (<strong class="text-slate-800">₺<span x-text="formatMoney(activePrice)"></span></strong>) üzerinden 256-Bit SSL PayTR güvencesiyle taksit seçenekleri:
                            </p>
                        </div>
                        <div class="flex flex-wrap gap-1.5 text-[10px] font-black">
                            <span class="px-2 py-1 bg-slate-100 text-slate-700 rounded-sm">Bonus</span>
                            <span class="px-2 py-1 bg-slate-100 text-slate-700 rounded-sm">World</span>
                            <span class="px-2 py-1 bg-slate-100 text-slate-700 rounded-sm">Axess</span>
                            <span class="px-2 py-1 bg-slate-100 text-slate-700 rounded-sm">Maximum</span>
                            <span class="px-2 py-1 bg-slate-100 text-slate-700 rounded-sm">Bankkart</span>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                        <template x-for="opt in installmentOptions" :key="'inst-' + opt.months">
                            <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/70 space-y-1">
                                <div class="text-xs font-black text-slate-900" x-text="opt.label"></div>
                                <div class="text-base font-black text-rose-600">
                                    ₺<span x-text="formatMoney((activePrice * opt.ratio) / opt.months, opt.months === 1 ? 0 : 2)"></span>
                                    <span x-show="opt.months > 1" class="text-[11px] font-bold text-slate-500">× <span x-text="opt.months"></span> ay</span>
                                </div>
                                <div class="text-[11px] text-slate-500">
                                    Toplam: ₺<span x-text="formatMoney(activePrice * opt.ratio, opt.months === 1 ? 0 : 2)"></span>
                                </div>
                            </div>
                        </template>
                    </div>

                    <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-xs text-emerald-900 flex items-center gap-2.5">
                        <i class="fas fa-shield-alt text-emerald-700"></i>
                        <span><strong>PayTR 3D Secure Güvencesi:</strong> Ödeme adımında tüm kredi ve banka kartlarıyla tek çekim veya vade farksız/uygun taksitlerle güvenle ödeyebilirsiniz.</span>
                    </div>
                </div>
            </div>

            @if(!$product->in_stock && $alternativeProducts->isNotEmpty())
                <!-- STOK DIŞI ALTERNATİF ÇİÇEKLER -->
                <div id="alternatif-tasarimlar" class="mt-14 pt-10 border-t border-rose-100">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-6">
                        <div>
                            <h2 class="text-xl font-black text-slate-900 flex items-center gap-2">
                                <i class="fas fa-bolt text-emerald-600"></i> Aynı Gün Teslim Edilebilecek Alternatif Tasarımlar
                            </h2>
                            <p class="text-xs text-slate-500 mt-0.5">Seçtiğiniz tasarım geçici olarak tükendiği için hemen hazırlanabilen en yakın tasarımları seçebilirsiniz.</p>
                        </div>
                        <a href="{{ route('products.index') }}?same_day=1" class="text-xs font-bold text-rose-600 hover:underline">Tüm Aynı Gün Tasarımlar →</a>
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-2 md:grid-cols-4 gap-3 sm:gap-4">
                        @foreach($alternativeProducts as $alt)
                            <x-product-card :product="$alt" />
                        @endforeach
                    </div>
                </div>
            @endif

            <!-- MÜŞTERİ DEĞERLENDİRMELERİ & YORUM FORMU -->
            <div id="degerlendirmeler" class="mt-14 pt-10 border-t border-rose-100">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
                    <!-- Sol: Gerçek Müşteri Yorumları + 5★..1★ Histogram -->
                    <div class="lg:col-span-7 bg-white rounded-3xl p-6 sm:p-8 border border-rose-100/80 surface-soft space-y-5"
                         x-data="{ ratingFilter: null }">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-4">
                            <div>
                                <h2 class="text-base font-black text-slate-900 flex items-center gap-2">
                                    <i class="fas fa-star text-amber-400"></i> Müşteri Değerlendirmeleri
                                </h2>
                                <p class="text-xs text-slate-500 mt-0.5">Yalnızca gerçek müşteri yorumları yönetici onayının ardından yayınlanır.</p>
                            </div>
                            <button type="button" x-show="ratingFilter !== null" x-cloak @click="ratingFilter = null"
                                    class="text-xs font-black text-rose-600 hover:underline cursor-pointer">
                                Tümünü Göster (<span x-text="ratingFilter + '★ filtresi temizle'"></span>)
                            </button>
                        </div>

                        <!-- 5★..1★ Yıldız Dağılım Histogramı (Yalnızca Onaylı Yorumlardan Hesaplanır) -->
                        <div class="p-4 rounded-md bg-slate-50 border border-slate-200/80 grid grid-cols-1 sm:grid-cols-12 gap-4 items-center">
                            <div class="sm:col-span-4 text-center sm:border-r sm:border-slate-200 sm:pr-4">
                                <div class="text-3xl font-black text-slate-900">
                                    {{ $reviewCount > 0 ? number_format($avgRating, 1) : '0,0' }}
                                </div>
                                <div class="flex items-center justify-center gap-0.5 text-xs my-1">
                                    @for($star = 1; $star <= 5; $star++)
                                        <i class="fas fa-star {{ ($reviewCount > 0 && $star <= round($avgRating)) ? 'text-amber-400' : 'text-slate-300' }}"></i>
                                    @endfor
                                </div>
                                <div class="text-[11px] font-bold text-slate-500">
                                    {{ $reviewCount > 0 ? $reviewCount . ' onaylı değerlendirme' : 'Henüz onaylı yorum yok' }}
                                </div>
                            </div>

                            <div class="sm:col-span-8 space-y-1.5">
                                @foreach($ratingBreakdown as $starLevel => $stat)
                                    @if($stat['count'] > 0)
                                        <button type="button"
                                                @click="ratingFilter = (ratingFilter === {{ $starLevel }} ? null : {{ $starLevel }})"
                                                class="w-full flex items-center gap-2 text-xs text-left rounded-sm px-1 py-0.5 transition cursor-pointer hover:bg-white"
                                                :class="ratingFilter === {{ $starLevel }} ? 'bg-amber-50 ring-1 ring-amber-300' : ''">
                                            <span class="w-8 font-black text-slate-700 shrink-0">{{ $starLevel }} <i class="fas fa-star text-amber-400 text-[10px]"></i></span>
                                            <div class="flex-1 h-2 bg-slate-200 rounded-full overflow-hidden">
                                                <div class="h-full bg-amber-400 rounded-full transition-all" style="width: {{ $stat['percent'] }}%"></div>
                                            </div>
                                            <span class="w-10 text-right text-[11px] font-bold text-slate-500 shrink-0">{{ $stat['count'] }}</span>
                                        </button>
                                    @else
                                        <div class="w-full flex items-center gap-2 text-xs text-left rounded-sm px-1 py-0.5 opacity-70">
                                            <span class="w-8 font-black text-slate-700 shrink-0">{{ $starLevel }} <i class="fas fa-star text-amber-400 text-[10px]"></i></span>
                                            <div class="flex-1 h-2 bg-slate-200 rounded-full overflow-hidden">
                                                <div class="h-full bg-amber-400 rounded-full transition-all" style="width: 0%"></div>
                                            </div>
                                            <span class="w-10 text-right text-[11px] font-bold text-slate-500 shrink-0">0</span>
                                        </div>
                                    @endif
                                @endforeach
                            </div>
                        </div>

                        @if($reviewCount > 0)
                            <div class="space-y-4">
                                @foreach($product->reviews as $rev)
                                    <div x-show="ratingFilter === null || ratingFilter === {{ (int) $rev->rating }}"
                                         class="p-4 rounded-md bg-slate-50 border border-slate-100 space-y-1.5">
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
                            <div class="py-8 text-center text-slate-400 space-y-2">
                                <i class="far fa-comment-dots text-3xl text-slate-300"></i>
                                <p class="text-xs font-bold text-slate-600">Bu ürün için henüz değerlendirme yapılmamış.</p>
                                <p class="text-[11px] text-slate-400">İlk değerlendirmeyi sağdaki formdan gönderebilirsiniz.</p>
                            </div>
                        @endif
                    </div>

                    <!-- Sağ: Değerlendirme Gönder Formu -->
                    <div class="lg:col-span-5 bg-white rounded-md p-6 sm:p-8 border border-rose-100 shadow-2xs"
                         x-data="{ selectedRating: {{ (int) old('rating', 5) }} }">
                        <h2 class="text-base font-black text-slate-900 mb-1">Ürünü Değerlendir</h2>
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
                    <h2 class="text-xl font-black text-slate-900">Bunu Beğenenler Bunlara da Baktı</h2>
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
                <img :src="mainImg" alt="{{ $product->name }}" width="850" height="850" loading="lazy" decoding="async" class="max-w-[min(850px,90vw)] max-h-[82vh] bg-white p-3 object-contain rounded-2xl shadow-2xl">
            </div>

            <!-- Sayaç -->
            <div x-show="allImages.length > 1" class="absolute bottom-6 left-1/2 -translate-x-1/2 text-white/80 font-bold text-xs bg-black/50 px-3 py-1 rounded-full">
                <span x-text="(currentIndex + 1) + ' / ' + allImages.length"></span>
            </div>
        </div>

        @if($product->in_stock)
            <!-- STICKY ALT SİPARİŞ VER ÇUBUĞU (Aşağı Kaydırılınca Açılır) -->
            <div x-show="showStickyCta" x-transition x-cloak
                 class="fixed bottom-16 lg:bottom-0 inset-x-0 z-50 bg-white/95 backdrop-blur-md border-t border-slate-200 shadow-[0_-8px_24px_rgba(15,23,42,0.08)]">
                <div class="max-w-[1536px] mx-auto px-4 sm:px-6 lg:px-8 xl:px-12 py-2.5 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <img src="{{ $featuredDisplayImg }}" alt="{{ $product->name }}" width="44" height="44" loading="lazy" decoding="async" class="hidden sm:block w-11 h-11 rounded-md {{ $product->lifestyle_image_url ? 'object-cover' : 'object-contain bg-slate-50' }} border border-slate-100 shrink-0">
                        <div class="min-w-0">
                            <div class="text-xs sm:text-sm font-black text-slate-900 truncate">{{ $product->name }}</div>
                            <div class="text-[11px] text-slate-500 flex items-center gap-2 truncate">
                                <span x-show="activeVariant" class="font-bold text-rose-600 truncate" x-text="activeVariant?.label"></span>
                                <span x-show="activeVariant && selectedRegionLabel">•</span>
                                <span class="truncate" x-text="selectedRegionLabel || 'Teslimat Bölgesi Seçin'"></span>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center gap-3 sm:gap-4 shrink-0">
                        <div class="text-right">
                            <div x-show="activeOriginalPrice > activePrice" x-cloak class="text-[10px] text-slate-400 line-through leading-none">
                                ₺<span x-text="formatMoney(activeOriginalPrice)"></span>
                            </div>
                            <div class="text-base sm:text-xl font-black text-rose-600 leading-tight">
                                ₺<span x-text="formatMoney(activePrice)"></span>
                            </div>
                        </div>
                        <button type="button" @click="addToCartOnly()" :disabled="addingToCart"
                                class="px-4 py-2.5 sm:py-3 bg-white hover:bg-rose-50 text-rose-700 border-2 border-rose-600 rounded-full font-black text-xs sm:text-sm transition cursor-pointer flex items-center gap-1.5 whitespace-nowrap">
                            <i class="fas fa-cart-plus"></i>
                            <span class="hidden sm:inline">Sepete Ekle</span>
                        </button>
                        <button type="button" @click="document.getElementById('flowerOrderForm')?.requestSubmit()"
                                class="px-5 sm:px-6 py-2.5 sm:py-3 bg-forest-700 hover:bg-forest-800 text-white rounded-full font-black text-xs sm:text-sm shadow-md transition cursor-pointer flex items-center gap-1.5 whitespace-nowrap">
                            <i class="fas fa-shopping-bag"></i>
                            <span>Sipariş Ver</span>
                        </button>
                    </div>
                </div>
            </div>
        @endif

    </div>

    @push('scripts')
    <script>
        (function () {
            var prodPrice = {{ (float) $product->effective_price }};
            var payload = {
                currency: 'TRY',
                value: prodPrice,
                items: [{
                    item_id: 'FLW-{{ $product->id }}',
                    item_name: @js($product->name),
                    item_category: @js($catLabel),
                    price: prodPrice,
                    quantity: 1
                }]
            };
            if (typeof window.gtag === 'function') {
                window.gtag('event', 'view_item', payload);
            }
            if (typeof window.fbq === 'function') {
                window.fbq('track', 'ViewContent', { content_ids: ['FLW-{{ $product->id }}'], content_type: 'product', value: prodPrice, currency: 'TRY' });
            }
            setTimeout(function () {
                if (typeof window.tbTrack === 'function') {
                    window.tbTrack('view_item', { product_id: {{ $product->id }}, value: prodPrice });
                }
            }, 350);
        })();
    </script>
    @endpush

</x-frontend-layout>
