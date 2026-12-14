<x-frontend-layout title="Sipariş &amp; Ödeme — TazeBuketler">
    @php
        $regionsByCity = $regions->groupBy('city')->map(fn ($items) => $items->map(fn ($r) => [
            'id' => $r->id,
            'name' => $r->name,
            'delivery_fee' => (float) ($r->delivery_fee ?? 0),
            'free_shipping_threshold' => (float) ($r->free_shipping_threshold ?? 0),
        ])->values());
        $defaultCity = old('delivery_city', $selectedRegion?->city ?? ($regionsByCity->keys()->first() ?? 'İstanbul'));
        $defaultRegionId = old('region_id', $selectedRegion?->id ?? ($flowerDelivery['region_id'] ?? ''));
        $regionShippingSloganVal = $regionShippingSlogan ?? \App\Services\RegionShippingService::slogan();
        $regionShippingDescriptionVal = $regionShippingDescription ?? \App\Services\RegionShippingService::description();
        $maxThresholdVal = (float) ($maxShippingThreshold ?? \App\Services\RegionShippingService::maxActiveThreshold());
        $hasPaidRegionVal = (bool) ($hasAnyPaidActiveRegion ?? \App\Services\RegionShippingService::hasAnyPaidActiveRegion());
        $checkoutCfg = $checkoutScheduleConfig ?? \App\Services\DeliveryScheduleService::clientConfig();
        $resolvedCheckout = $resolvedCheckoutSchedule ?? \App\Services\DeliveryScheduleService::resolveDefaultSchedule(
            old('delivery_date', $flowerDelivery['delivery_date'] ?? null),
            old('delivery_time_slot', $flowerDelivery['delivery_time_slot'] ?? null),
            true,
            null,
            true
        );
        $defaultDeliveryDate = $resolvedCheckout['date'];
        $defaultTimeSlot = $resolvedCheckout['slot'];
        $minCheckoutDate = $resolvedCheckout['min_date'];
        $giftsPayload = $upsellGifts->map(fn ($g) => ['id' => $g->id, 'name' => $g->name, 'price' => (float) $g->price])->values();
        $firstNoteTab = Str::slug(array_key_first($readyNotes) ?? 'sevgi-ask');
    @endphp

    <div class="bg-slate-50 min-h-screen py-6 sm:py-10"
         x-data="{
            step: 'info',
            hasAddons: {{ $upsellGifts->isNotEmpty() ? 'true' : 'false' }},
            recipientName: @js(old('recipient_name', '')),
            recipientPhone: @js(old('recipient_phone', '')),
            recipientInstitution: @js(old('recipient_institution', '')),
            address: @js(old('address', $flowerDelivery['full_address'] ?? (!empty($flowerDelivery['neighborhood']) ? ($flowerDelivery['neighborhood'] . ', ') : ''))),
            savedLocationLabel: @js($flowerDelivery['recipient_district'] ?? ''),
            addrSearchQuery: '',
            addrSearchResults: [],
            addrSearchOpen: false,
            addrSearchLoading: false,
            addrSearchTimer: null,
            geoLoading: false,
            geoStatus: '',
            geoStatusError: false,
            mapVerifyLat: null,
            mapVerifyLng: null,
            scheduleAddrSearch() {
                clearTimeout(this.addrSearchTimer);
                const q = (this.addrSearchQuery || '').trim();
                if (q.length < 2) {
                    this.addrSearchResults = [];
                    this.addrSearchOpen = false;
                    return;
                }
                this.addrSearchTimer = setTimeout(() => this.fetchAddrSuggestions(q), 200);
            },
            async fetchAddrSuggestions(q) {
                this.addrSearchLoading = true;
                this.addrSearchOpen = true;
                try {
                    const res = await fetch('{{ route('api.locationSearch') }}?mode=address&q=' + encodeURIComponent(q));
                    if (res.ok) {
                        const data = await res.json();
                        this.addrSearchResults = data.results || [];
                    }
                } catch (e) {}
                this.addrSearchLoading = false;
            },
            applyFoundAddress(item) {
                if (!item) return;
                const resolved = (item.full_address || item.display_label || item.label || '').trim();
                if (item.deliverable === false || !item.region_id || !item.city || !this.regionsByCity[item.city]) {
                    this.selectedDistrictId = '';
                    this.savedLocationLabel = '';
                    this.editRegion = true;
                    this.addrSearchOpen = false;
                    this.geoStatusError = true;
                    this.geoStatus = item.unavailable_reason || ((resolved ? resolved + ' adresi ' : 'Seçtiğiniz bölge ') + 'şu anda teslimata kapalıdır. Yalnızca açık İstanbul ilçelerine teslimat ve ödeme yapılabilmektedir.');
                    this.stepError = this.geoStatus;
                    return;
                }
                if (item.city && this.regionsByCity[item.city]) {
                    this.selectedCity = item.city;
                }
                if (item.region_id) {
                    this.selectedDistrictId = String(item.region_id);
                    this.savedLocationLabel = item.display_label || ((item.city || '') + ' / ' + (item.district || ''));
                    this.editRegion = false;
                }
                if (resolved) {
                    this.address = resolved + ', ';
                }
                this.mapVerifyLat = item.lat || null;
                this.mapVerifyLng = item.lng || null;
                this.addrSearchQuery = '';
                this.addrSearchOpen = false;
                this.geoStatusError = false;
                this.stepError = '';
                this.geoStatus = 'Adres ve ilçe otomatik dolduruldu — bina no / kat / daire ekleyebilirsiniz.';
                this.$nextTick(() => this.$refs.addressTextarea?.focus());
            },
            detectCheckoutLocation() {
                if (!navigator.geolocation || this.geoLoading) return;
                this.geoLoading = true;
                this.geoStatus = 'Konumunuz bulunuyor...';
                navigator.geolocation.getCurrentPosition(async (pos) => {
                    try {
                        const res = await fetch('{{ route('api.locationReverse') }}?lat=' + encodeURIComponent(pos.coords.latitude) + '&lng=' + encodeURIComponent(pos.coords.longitude));
                        const data = await res.json().catch(() => ({}));
                        if (res.ok && data.result) {
                            this.applyFoundAddress(data.result);
                        } else {
                            this.geoStatus = data.message || 'Konum çözümlenemedi; cadde veya mahalle adını yukarıya yazabilirsiniz.';
                        }
                    } catch (e) {
                        this.geoStatus = 'Konum servisine bağlanılamadı.';
                    }
                    this.geoLoading = false;
                }, () => {
                    this.geoStatus = 'Tarayıcı konum izni reddedildi; mahalle veya cadde adını yazarak hızlıca bulabilirsiniz.';
                    this.geoLoading = false;
                }, { enableHighAccuracy: true, timeout: 8000 });
            },
            get googleMapsVerifyUrl() {
                if (this.mapVerifyLat && this.mapVerifyLng) {
                    return 'https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent(this.mapVerifyLat + ',' + this.mapVerifyLng);
                }
                const txt = (this.address || '').trim();
                if (txt.length < 5) return '';
                return 'https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent(txt + ' ' + this.selectedDistrictLabel);
            },
            customerName: @js(old('customer_name', auth()->user()->name ?? ($flowerDelivery['sender_name'] ?? ''))),
            customerEmail: @js(old('customer_email', auth()->user()->email ?? '')),
            customerPhone: @js(old('customer_phone', '')),
            couponCodeInput: '',
            formatTrPhone(raw) {
                let d = String(raw || '').replace(/\D/g, '');
                if (d.startsWith('90') && d.length > 10) d = d.slice(2);
                if (d.length > 0 && d[0] === '5') d = '0' + d;
                d = d.slice(0, 11);
                if (!d) return '';
                if (d.length <= 4) return d;
                if (d.length <= 7) return d.slice(0, 4) + ' ' + d.slice(4);
                if (d.length <= 9) return d.slice(0, 4) + ' ' + d.slice(4, 7) + ' ' + d.slice(7);
                return d.slice(0, 4) + ' ' + d.slice(4, 7) + ' ' + d.slice(7, 9) + ' ' + d.slice(9, 11);
            },
            corporateBilling: {{ old('billing_type') === 'corporate' ? 'true' : 'false' }},
            companyName: @js(old('company_name', '')),
            taxOffice: @js(old('tax_office', '')),
            taxNumber: @js(old('tax_number', '')),
            billingAddress: @js(old('billing_address', '')),

            regionsByCity: @js($regionsByCity),
            selectedCity: @js($defaultCity),
            selectedDistrictId: @js((string) $defaultRegionId),
            editRegion: {{ empty($defaultRegionId) ? 'true' : 'false' }},
            maxShippingThreshold: {{ $maxThresholdVal }},
            hasPaidRegion: {{ $hasPaidRegionVal ? 'true' : 'false' }},
            get availableDistricts() {
                return this.regionsByCity[this.selectedCity] || [];
            },
            get currentRegion() {
                const list = this.availableDistricts;
                return list.find(r => String(r.id) === String(this.selectedDistrictId)) || null;
            },
            get selectedDistrictLabel() {
                if (this.savedLocationLabel && !this.editRegion) {
                    return this.savedLocationLabel;
                }
                const found = this.currentRegion;
                return found ? (this.selectedCity + ' / ' + found.name) : 'İlçe Seçilmedi';
            },

            // Kart Notu Modalı
            noteModal: false,
            templateModal: false,
            activeNoteTab: @js($firstNoteTab),
            cardOccasion: @js(old('card_occasion', array_key_first($readyNotes) ?? 'Sevgi & Aşk')),
            cardNote: @js(old('card_note', $flowerDelivery['card_note'] ?? '')),
            senderName: @js(old('sender_name', $flowerDelivery['sender_name'] ?? '')),
            isAnonymous: {{ old('is_anonymous', $flowerDelivery['is_anonymous'] ?? false) ? 'true' : 'false' }},
            draftOccasion: @js(old('card_occasion', array_key_first($readyNotes) ?? 'Sevgi & Aşk')),
            draftNote: @js(old('card_note', $flowerDelivery['card_note'] ?? '')),
            draftSender: @js(old('sender_name', $flowerDelivery['sender_name'] ?? '')),
            draftAnonymous: {{ old('is_anonymous', $flowerDelivery['is_anonymous'] ?? false) ? 'true' : 'false' }},

            openNoteModal() {
                this.draftOccasion = this.cardOccasion;
                this.draftNote = this.cardNote;
                this.draftSender = this.senderName || this.customerName;
                this.draftAnonymous = this.isAnonymous;
                this.noteModal = true;
            },
            saveNoteModal() {
                this.cardOccasion = this.draftOccasion;
                this.cardNote = this.draftNote.slice(0, 400);
                this.senderName = this.draftSender;
                this.isAnonymous = this.draftAnonymous;
                this.noteModal = false;
            },
            pickTemplate(msg, occasion) {
                this.draftNote = msg.slice(0, 400);
                if (occasion) this.draftOccasion = occasion;
                this.templateModal = false;
            },

            // Ek Ürünler (Step 1B)
            allGifts: @js($giftsPayload),
            selectedGiftIds: @js(array_map('intval', old('selected_gifts', []))),
            toggleGift(id) {
                id = Number(id);
                if (this.selectedGiftIds.includes(id)) {
                    this.selectedGiftIds = this.selectedGiftIds.filter(x => x !== id);
                } else {
                    this.selectedGiftIds.push(id);
                }
            },
            get giftsTotal() {
                return this.allGifts
                    .filter(g => this.selectedGiftIds.includes(Number(g.id)))
                    .reduce((sum, g) => sum + Number(g.price), 0);
            },

            // Ödeme & Kurye
            deliveryType: @js(old('delivery_type', 'standard')),
            paymentMethod: 'paytr',
            expressActive: {{ $expressCourierActive ? 'true' : 'false' }},
            expressFee: {{ (float) $expressCourierFee }},
            subtotal: {{ (float) $subtotal }},
            discount: {{ (float) $discount }},
            showCouponBox: {{ $couponData ? 'true' : 'false' }},
            stepError: '',
            agreementChecked: true,
            checkoutScheduleCfg: @js($checkoutCfg),
            checkoutScheduleBootMs: Date.now(),
            deliveryDate: @js($defaultDeliveryDate),
            deliveryTimeSlot: @js($defaultTimeSlot),
            isCheckoutSlotAvailable(slotLabel) {
                return window.tbScheduleHelper ? window.tbScheduleHelper.isSlotAvailable(this.checkoutScheduleCfg, slotLabel, this.deliveryDate, this.checkoutScheduleBootMs) : true;
            },
            syncCheckoutSchedule() {
                if (window.tbScheduleHelper && !window.tbScheduleHelper.isDateAllowed(this.checkoutScheduleCfg, this.deliveryDate, this.checkoutScheduleBootMs)) {
                    this.deliveryDate = this.checkoutScheduleCfg.minDate;
                    this.stepError = 'Seçilen tarih için teslimat saatleri kapanmıştır; en erken uygun gün seçildi.';
                }
                if (window.tbScheduleHelper && !window.tbScheduleHelper.isSlotAvailable(this.checkoutScheduleCfg, this.deliveryTimeSlot, this.deliveryDate, this.checkoutScheduleBootMs)) {
                    this.deliveryTimeSlot = window.tbScheduleHelper.pickFirstSlot(this.checkoutScheduleCfg, this.deliveryDate, true, this.checkoutScheduleBootMs);
                }
            },

            get cartProductTotal() {
                return Number(this.subtotal) + Number(this.giftsTotal);
            },
            get regionThreshold() {
                return Number(this.currentRegion?.free_shipping_threshold || 0);
            },
            get regionBaseFee() {
                return Number(this.currentRegion?.delivery_fee || 0);
            },
            get regionShippingFee() {
                if (!this.currentRegion || this.regionBaseFee <= 0) return 0;
                if (this.regionThreshold > 0 && this.cartProductTotal >= this.regionThreshold) return 0;
                return this.regionBaseFee;
            },
            get remainingForFreeShipping() {
                if (this.regionShippingFee <= 0 || this.regionThreshold <= 0) return 0;
                return Math.max(0, this.regionThreshold - this.cartProductTotal);
            },
            get expressDeliveryFee() {
                return (this.deliveryType === 'express' && this.expressActive) ? this.expressFee : 0;
            },
            get deliveryFee() {
                return this.regionShippingFee + this.expressDeliveryFee;
            },
            get isDeliveryKnownFree() {
                if (this.currentRegion) return this.regionShippingFee <= 0;
                return !this.hasPaidRegion || (this.maxShippingThreshold > 0 && this.cartProductTotal >= this.maxShippingThreshold);
            },
            get grandTotal() {
                return Math.max(0, this.cartProductTotal - this.discount + this.deliveryFee);
            },

            goToAddonsOrPayment() {
                this.stepError = '';
                this.syncCheckoutSchedule();
                if (!this.deliveryDate || !this.deliveryTimeSlot || !this.isCheckoutSlotAvailable(this.deliveryTimeSlot)) {
                    this.stepError = 'Lütfen geçerli bir teslimat tarihi ve açık bir saat aralığı seçiniz.';
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                    return;
                }
                if (!this.recipientName.trim() || !this.recipientPhone.trim() || !this.address.trim() || !this.selectedDistrictId) {
                    this.stepError = 'Lütfen alıcı adı, alıcı telefonu, teslimat ilçesi ve adres bilgilerini doldurun.';
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                    return;
                }
                if (!this.customerName.trim() || !this.customerPhone.trim()) {
                    this.stepError = 'Lütfen fatura kesilecek kişi adı ve telefon numarasını doldurun.';
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                    return;
                }
                this.step = this.hasAddons ? 'addons' : 'payment';
                window.scrollTo({ top: 0, behavior: 'smooth' });
            },
            goToPayment() {
                this.stepError = '';
                this.step = 'payment';
                window.scrollTo({ top: 0, behavior: 'smooth' });
            },
            goBack() {
                this.stepError = '';
                if (this.step === 'payment') {
                    this.step = this.hasAddons ? 'addons' : 'info';
                } else if (this.step === 'addons') {
                    this.step = 'info';
                }
                window.scrollTo({ top: 0, behavior: 'smooth' });
            }
         }">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">

            <!-- ÜST 2 ADIMLI STEPPER -->
            <div class="bg-white border border-slate-200 rounded-md px-4 sm:px-6 py-4 mb-6 shadow-2xs">
                <div class="flex items-center justify-center gap-4 sm:gap-10">
                    <button type="button" @click="step = 'info'"
                            class="flex items-center gap-2.5 text-left cursor-pointer group">
                        <span class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-black transition"
                              :class="step !== 'payment' ? 'bg-rose-600 text-white' : 'bg-emerald-700 text-white'">
                            <span x-show="step !== 'payment'">1</span>
                            <i x-show="step === 'payment'" class="fas fa-check text-[11px]" x-cloak></i>
                        </span>
                        <div>
                            <div class="text-xs sm:text-sm font-black"
                                 :class="step !== 'payment' ? 'text-rose-600' : 'text-emerald-800'">
                                1. Sipariş Bilgileri
                            </div>
                            <div class="text-[11px] text-slate-400 hidden sm:block">Alıcı, Kart Notu &amp; Ek Ürünler</div>
                        </div>
                    </button>

                    <div class="w-10 sm:w-24 h-0.5"
                         :class="step === 'payment' ? 'bg-emerald-700' : 'bg-slate-200'"></div>

                    <button type="button" @click="if(step === 'payment') step = 'payment'"
                            class="flex items-center gap-2.5 text-left">
                        <span class="w-8 h-8 rounded-full flex items-center justify-center text-xs font-black transition"
                              :class="step === 'payment' ? 'bg-rose-600 text-white' : 'bg-slate-200 text-slate-500'">
                            2
                        </span>
                        <div>
                            <div class="text-xs sm:text-sm font-black"
                                 :class="step === 'payment' ? 'text-rose-600' : 'text-slate-400'">
                                2. Ödeme
                            </div>
                            <div class="text-[11px] text-slate-400 hidden sm:block">PayTR 3D Secure Kart Ödemesi</div>
                        </div>
                    </button>
                </div>
            </div>

            <!-- HATA BİLDİRİMLERİ -->
            @if (session('error'))
                <div class="mb-5 p-4 bg-rose-50 border border-rose-200 rounded-md text-xs font-bold text-rose-800 flex items-center gap-2">
                    <i class="fas fa-exclamation-circle text-rose-600"></i>
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-5 p-4 bg-rose-50 border border-rose-200 rounded-md text-xs text-rose-700">
                    <div class="font-black mb-1">Lütfen aşağıdaki alanları kontrol edin:</div>
                    <ul class="list-disc list-inside space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div x-show="stepError" x-cloak class="mb-5 p-4 bg-amber-50 border border-amber-300 rounded-md text-xs font-bold text-amber-800 flex items-center gap-2">
                <i class="fas fa-exclamation-triangle"></i>
                <span x-text="stepError"></span>
            </div>

            <!-- KUPON FORMLARI (Ana form dışında - HTML nested form önlemi) -->
            <form id="coupon-apply-form" action="{{ route('cart.coupon.apply') }}" method="POST" class="hidden">@csrf</form>
            <form id="coupon-remove-form" action="{{ route('cart.coupon.remove') }}" method="POST" class="hidden">@csrf</form>

            <!-- ANA SİPARİŞ FORMU -->
            <form action="{{ route('checkout.process') }}" method="POST" id="main-checkout-form">
                @csrf
                <input type="hidden" name="tb_attribution" id="tb-attribution-input" value="">
                <input type="hidden" name="billing_type" :value="corporateBilling ? 'corporate' : 'individual'">
                <input type="hidden" name="card_occasion" :value="cardOccasion">
                <input type="hidden" name="card_note" :value="cardNote">
                <input type="hidden" name="sender_name" :value="senderName || customerName">
                <input type="hidden" name="is_anonymous" :value="isAnonymous ? '1' : '0'">
                <input type="hidden" name="payment_method" :value="paymentMethod">
                <template x-for="gid in selectedGiftIds" :key="'hidden-gift-' + gid">
                    <input type="hidden" name="selected_gifts[]" :value="gid">
                </template>

                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

                    <!-- SOL KOLON (ADIM İÇERİKLERİ) -->
                    <div class="lg:col-span-8 space-y-5">

                        <!-- ==================== ADIM 1A: SİPARİŞ BİLGİLERİ ==================== -->
                        <div x-show="step === 'info'" class="space-y-5">

                            <!-- ALICI BİLGİLERİ -->
                            <div class="bg-white border border-slate-200/75 rounded-2xl p-5 sm:p-6 surface-soft space-y-4">
                                <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-100">
                                    <h2 class="text-base sm:text-lg font-black text-slate-900">Alıcı Bilgileri</h2>
                                    <div class="flex items-center gap-2 text-xs">
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-emerald-50 text-emerald-800 border border-emerald-200 rounded-sm font-bold">
                                            <i class="fas fa-map-marker-alt text-emerald-600"></i>
                                            <span x-text="selectedDistrictLabel"></span>
                                        </span>
                                        <button type="button" @click="editRegion = !editRegion"
                                                class="text-[11px] font-bold text-rose-600 hover:underline cursor-pointer"
                                                x-text="editRegion ? 'Kapat' : 'Değiştir'"></button>
                                    </div>
                                </div>

                                <!-- Seçili İlçe Değiştirme Alanı (Varsayılan kilitli/gizli, Değiştir'e basınca açılır) -->
                                <div x-show="editRegion" x-cloak class="grid grid-cols-1 sm:grid-cols-2 gap-3 p-3.5 bg-slate-50 border border-slate-200 rounded-sm">
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1">Teslimat İli *</label>
                                        <select name="delivery_city" x-model="selectedCity" @change="selectedDistrictId = ''"
                                                class="w-full bg-white border border-slate-300 rounded-sm px-3 py-2 text-xs font-bold text-slate-800">
                                            <template x-for="c in Object.keys(regionsByCity)" :key="c">
                                                <option :value="c" x-text="c" :selected="c === selectedCity"></option>
                                            </template>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1">Teslimat İlçesi *</label>
                                        <select name="region_id" x-model="selectedDistrictId" @change="savedLocationLabel = ''" required
                                                class="w-full bg-white border border-slate-300 rounded-sm px-3 py-2 text-xs font-bold text-slate-800">
                                            <option value="">-- İlçe Seçin --</option>
                                            <template x-for="reg in availableDistricts" :key="reg.id">
                                                <option :value="reg.id"
                                                        x-text="reg.name + (reg.delivery_fee > 0 && !(reg.free_shipping_threshold > 0 && cartProductTotal >= reg.free_shipping_threshold) ? ' (+₺' + Number(reg.delivery_fee).toLocaleString('tr-TR') + ')' : ' (Ücretsiz Teslimat)')"
                                                        :selected="String(reg.id) === String(selectedDistrictId)"></option>
                                            </template>
                                        </select>
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1">Alıcı Adı Soyadı *</label>
                                        <input type="text" name="recipient_name" x-model="recipientName" required
                                               placeholder="Örn: Ayşe Demir"
                                               class="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-sm focus:border-rose-600 focus:ring-0">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1">Alıcı Telefonu *</label>
                                        <input type="tel" name="recipient_phone" x-model="recipientPhone" required
                                               maxlength="14" inputmode="tel"
                                               @input="recipientPhone = formatTrPhone($event.target.value)"
                                               placeholder="05XX XXX XX XX"
                                               class="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-sm focus:border-rose-600 focus:ring-0">
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-slate-700 mb-1">Kurum / Hastane / AVM / Okul Adı <span class="text-slate-400 font-normal">(İsteğe Bağlı)</span></label>
                                    <input type="text" name="recipient_institution" x-model="recipientInstitution"
                                           placeholder="Örn: Acıbadem Hastanesi Kardiyoloji / İTÜ Ayazağa / Plaza B Blok"
                                           class="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-sm focus:border-rose-600 focus:ring-0">
                                </div>

                                <!-- GOOGLE HARİTALAR / HIZLI ADRES BULUCU & GPS -->
                                <div class="p-3.5 rounded-2xl bg-emerald-50/70 border border-emerald-200/80 space-y-2.5" @click.away="addrSearchOpen = false">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <label class="text-xs font-black text-emerald-950 flex items-center gap-1.5">
                                            <i class="fas fa-map-marked-alt text-emerald-700"></i>
                                            <span>Hızlı Adres Bul (Sokak, Mahalle, Hastane, AVM)</span>
                                        </label>
                                        <button type="button" @click="detectCheckoutLocation()" :disabled="geoLoading"
                                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-white hover:bg-emerald-700 hover:text-white text-emerald-800 border border-emerald-300 text-[11px] font-black transition cursor-pointer shadow-2xs">
                                            <i class="fas" :class="geoLoading ? 'fa-spinner fa-spin' : 'fa-crosshairs'"></i>
                                            <span x-text="geoLoading ? 'Konum Alınıyor...' : 'Konumumu Bul (GPS)'"></span>
                                        </button>
                                    </div>

                                    <div class="relative">
                                        <i class="fas fa-search absolute left-3.5 top-1/2 -translate-y-1/2 text-emerald-700 text-xs"></i>
                                        <input type="text"
                                               x-model="addrSearchQuery"
                                               @input="scheduleAddrSearch()"
                                               @focus="if (addrSearchResults.length > 0) addrSearchOpen = true"
                                               autocomplete="off"
                                               placeholder="Cadde, sokak, mahalle, site veya hastane yazın (Örn: Bağdat Cad, Acıbadem)..."
                                               class="w-full pl-9 pr-9 py-2.5 text-xs sm:text-sm font-semibold bg-white border border-emerald-300 rounded-xl focus:border-emerald-600 focus:ring-0">
                                        <i x-show="addrSearchLoading" x-cloak class="fas fa-spinner fa-spin absolute right-3.5 top-1/2 -translate-y-1/2 text-emerald-600 text-xs"></i>

                                        <div x-show="addrSearchOpen" x-cloak
                                             class="absolute left-0 right-0 top-full mt-1 bg-white border border-slate-200 shadow-2xl rounded-xl max-h-60 overflow-y-auto z-40 divide-y divide-slate-100">
                                            <template x-for="(item, idx) in addrSearchResults" :key="'chk-addr-' + idx">
                                                <button type="button" @click="applyFoundAddress(item)"
                                                        class="w-full text-left px-3.5 py-2.5 transition flex items-center justify-between gap-2 cursor-pointer"
                                                        :class="item.deliverable === false ? 'bg-slate-50/80 hover:bg-rose-50/50 opacity-85' : 'hover:bg-emerald-50'">
                                                    <div class="min-w-0">
                                                        <div class="text-xs font-extrabold truncate"
                                                             :class="item.deliverable === false ? 'text-slate-500 line-through' : 'text-slate-900'"
                                                             x-text="item.label"></div>
                                                        <div class="text-[11px] truncate"
                                                             :class="item.deliverable === false ? 'text-rose-700 font-semibold' : 'text-slate-500'"
                                                             x-text="item.full_address || item.subtitle"></div>
                                                    </div>
                                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold shrink-0"
                                                          :class="item.deliverable === false ? 'bg-rose-100 text-rose-700 border border-rose-200' : 'bg-emerald-50 text-emerald-800 border border-emerald-200'"
                                                          x-text="item.type"></span>
                                                </button>
                                            </template>
                                            <div x-show="!addrSearchLoading && addrSearchResults.length === 0" class="px-4 py-3 text-xs text-slate-500">
                                                Eşleşen adres bulunamadı; aşağıdaki kutuya açık adresinizi doğrudan yazabilirsiniz.
                                            </div>
                                        </div>
                                    </div>

                                    <div x-show="geoStatus" x-cloak
                                         class="text-[11px] font-bold flex items-center gap-1.5"
                                         :class="geoStatusError ? 'text-rose-700' : 'text-emerald-800'">
                                        <i class="fas" :class="geoStatusError ? 'fa-ban text-rose-600' : 'fa-check-circle text-emerald-600'"></i>
                                        <span x-text="geoStatus"></span>
                                    </div>
                                </div>

                                <div>
                                    <div class="flex items-center justify-between gap-2 mb-1">
                                        <label class="block text-xs font-bold text-slate-700">Teslimat Adresi *</label>
                                        <a x-show="googleMapsVerifyUrl" x-cloak :href="googleMapsVerifyUrl" target="_blank" rel="noopener"
                                           class="inline-flex items-center gap-1 text-[11px] font-black text-blue-700 hover:underline">
                                            <i class="fas fa-map-marker-alt text-rose-600"></i>
                                            <span>Google Haritalar'da Doğrula ↗</span>
                                        </a>
                                    </div>
                                    <textarea name="address" x-ref="addressTextarea" x-model="address" rows="3" required
                                              placeholder="Mahalle, Cadde/Sokak, Bina No, Kat, Daire, İşyeri/Kurum Adı ve varsa adres tarifi..."
                                              class="w-full p-3 text-sm border border-slate-300 rounded-sm focus:border-rose-600 focus:ring-0"></textarea>
                                </div>

                                <!-- Teslimat Tarih & Saat Özeti (Compact, Kronolojik & Geçmiş Saate Kapalı) -->
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                                    <div>
                                        <label class="block text-[11px] font-bold text-slate-500 mb-1">Teslimat Tarihi</label>
                                        <input type="date" name="delivery_date" x-model="deliveryDate" min="{{ $minCheckoutDate }}"
                                               @change="syncCheckoutSchedule()"
                                               class="w-full px-3 py-2 text-xs font-bold text-slate-800 bg-slate-50 border border-slate-200 rounded-sm">
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-bold text-slate-500 mb-1">Teslimat Saat Aralığı</label>
                                        <select name="delivery_time_slot" x-model="deliveryTimeSlot"
                                                class="w-full px-3 py-2 text-xs font-bold text-slate-800 bg-slate-50 border border-slate-200 rounded-sm">
                                            @foreach($timeSlots as $slot)
                                                <option value="{{ $slot }}" :disabled="!isCheckoutSlotAvailable('{{ $slot }}')">{{ $slot }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <!-- KART NOTU EKLE BUTONU -->
                            <div class="bg-white border border-slate-200/75 rounded-2xl p-5 sm:p-6 surface-soft">
                                <div class="flex items-center justify-between mb-3">
                                    <div>
                                        <h2 class="text-base font-black text-slate-900">Çiçek Kart Notu</h2>
                                        <p class="text-xs text-slate-500">Sevdiklerinize iletilecek mesajınızı zarflı kartımıza yazalım.</p>
                                    </div>
                                </div>

                                <button type="button" @click="openNoteModal()"
                                        class="w-full py-4 px-5 border-2 border-dashed border-rose-200 hover:border-rose-400 bg-rose-50/40 hover:bg-rose-50 rounded-2xl transition cursor-pointer flex items-center justify-between gap-3 text-left">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <div class="w-10 h-10 rounded-sm bg-rose-100 text-rose-600 flex items-center justify-center shrink-0">
                                            <i class="fas fa-envelope-open-text"></i>
                                        </div>
                                        <div class="min-w-0">
                                            <div class="text-sm font-black text-rose-700" x-text="cardNote ? 'Kart Notunuz Eklendi' : '+ Kart Notu Ekleyin'"></div>
                                            <div class="text-xs text-slate-500 truncate" x-text="cardNote ? cardNote : 'Gönderim amacı seçebilir veya hazır mesajlardan yararlanabilirsiniz.'"></div>
                                        </div>
                                    </div>
                                    <span class="text-xs font-black text-rose-600 shrink-0" x-text="cardNote ? 'Düzenle' : 'Ekle →'"></span>
                                </button>
                            </div>

                            <!-- FATURA BİLGİLERİ -->
                            <div class="bg-white border border-slate-200/75 rounded-2xl p-5 sm:p-6 surface-soft space-y-4">
                                <div class="pb-3 border-b border-slate-100">
                                    <h2 class="text-base sm:text-lg font-black text-slate-900">Fatura Bilgileri</h2>
                                    <p class="text-xs text-slate-500">Sipariş durumu ve fotoğraf onayı bu bilgilere göre iletilir.</p>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1">Fatura Kesilecek Kişi *</label>
                                        <input type="text" name="customer_name" x-model="customerName" required
                                               placeholder="Ad Soyad"
                                               class="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-sm focus:border-rose-600 focus:ring-0">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1">E-posta</label>
                                        <input type="email" name="customer_email" x-model="customerEmail"
                                               placeholder="ornek@eposta.com"
                                               class="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-sm focus:border-rose-600 focus:ring-0">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1">Telefon No *</label>
                                        <input type="tel" name="customer_phone" x-model="customerPhone" required
                                               maxlength="14" inputmode="tel"
                                               @input="customerPhone = formatTrPhone($event.target.value)"
                                               placeholder="05XX XXX XX XX"
                                               class="w-full px-3.5 py-2.5 text-sm border border-slate-300 rounded-sm focus:border-rose-600 focus:ring-0">
                                    </div>
                                </div>

                                <div class="pt-2">
                                    <label class="inline-flex items-center gap-2 cursor-pointer text-xs font-bold text-slate-700 select-none">
                                        <input type="checkbox" x-model="corporateBilling" class="rounded-sm text-rose-600 focus:ring-rose-500">
                                        <span>Firma adına (kurumsal) fatura istiyorum</span>
                                    </label>
                                </div>

                                <div x-show="corporateBilling" x-cloak class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-2 border-t border-slate-100">
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1">Firma Adı</label>
                                        <input type="text" name="company_name" x-model="companyName"
                                               placeholder="Şirket Unvanı"
                                               class="w-full px-3 py-2 text-xs border border-slate-300 rounded-sm">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1">Vergi Dairesi</label>
                                        <input type="text" name="tax_office" x-model="taxOffice"
                                               placeholder="Vergi Dairesi"
                                               class="w-full px-3 py-2 text-xs border border-slate-300 rounded-sm">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1">Vergi No / TC Kimlik No</label>
                                        <input type="text" name="tax_number" x-model="taxNumber"
                                               placeholder="10 veya 11 hane"
                                               class="w-full px-3 py-2 text-xs border border-slate-300 rounded-sm">
                                    </div>
                                    <div class="sm:col-span-3">
                                        <label class="block text-xs font-bold text-slate-700 mb-1">Fatura Adresi</label>
                                        <input type="text" name="billing_address" x-model="billingAddress"
                                               placeholder="Kurumsal fatura adresi"
                                               class="w-full px-3 py-2 text-xs border border-slate-300 rounded-sm">
                                    </div>
                                </div>
                            </div>

                            <!-- MOBİL / ALT DEVAM ET BUTONU (ADIM 1A) -->
                            <div class="lg:hidden bg-white border border-slate-200 rounded-md p-4 shadow-2xs">
                                <button type="button" @click="goToAddonsOrPayment()"
                                        class="w-full py-3.5 px-5 bg-rose-600 hover:bg-rose-700 text-white font-black text-sm rounded-sm transition cursor-pointer flex items-center justify-center gap-2">
                                    <span>Devam Et</span>
                                    <i class="fas fa-arrow-right text-xs"></i>
                                </button>
                            </div>

                        </div>

                        <!-- ==================== ADIM 1B: EK ÜRÜNLER ==================== -->
                        <div x-show="step === 'addons'" x-cloak class="bg-white border border-slate-200 rounded-md p-5 sm:p-6 shadow-2xs space-y-5">
                            <div class="pb-3 border-b border-slate-100">
                                <h2 class="text-lg sm:text-xl font-black text-slate-900">Sepetinize Ek Ürün Eklemek İster Misiniz?</h2>
                                <p class="text-xs text-slate-500 mt-0.5">Çiçeğinizin yanına butik çikolata, peluş ayıcık veya balon ekleyerek sürprizinizi taçlandırın.</p>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4">
                                @foreach($upsellGifts as $gift)
                                    <div class="border rounded-md p-3.5 flex flex-col justify-between transition"
                                         :class="selectedGiftIds.includes({{ $gift->id }}) ? 'border-rose-600 bg-rose-50/40 ring-1 ring-rose-600' : 'border-slate-200 bg-white hover:border-slate-300'">
                                        <div>
                                            <div class="aspect-square bg-slate-50 rounded-sm overflow-hidden mb-3 flex items-center justify-center">
                                                @if($gift->image_url)
                                                    <img src="{{ $gift->image_url }}" alt="{{ $gift->name }}" class="w-full h-full object-cover">
                                                @else
                                                    <i class="{{ $gift->icon ?: 'fas fa-gift' }} text-3xl text-rose-400"></i>
                                                @endif
                                            </div>
                                            <h3 class="text-xs sm:text-sm font-bold text-slate-900 line-clamp-2">{{ $gift->name }}</h3>
                                            <div class="text-sm font-black text-rose-600 mt-1">
                                                +₺{{ number_format($gift->price, 0, ',', '.') }}
                                            </div>
                                        </div>

                                        <button type="button" @click="toggleGift({{ $gift->id }})"
                                                class="mt-3 w-full py-2 px-3 rounded-sm text-xs font-black transition cursor-pointer"
                                                :class="selectedGiftIds.includes({{ $gift->id }}) ? 'bg-emerald-700 text-white hover:bg-emerald-800' : 'bg-slate-900 text-white hover:bg-rose-600'">
                                            <span x-show="!selectedGiftIds.includes({{ $gift->id }})">+ Sepete Ekle</span>
                                            <span x-show="selectedGiftIds.includes({{ $gift->id }})" x-cloak>✓ Eklendi (Kaldır)</span>
                                        </button>
                                    </div>
                                @endforeach
                            </div>

                            <!-- MOBİL / ALT İLERİ BUTONU (ADIM 1B) -->
                            <div class="lg:hidden pt-3 border-t border-slate-100">
                                <button type="button" @click="goToPayment()"
                                        class="w-full py-3.5 px-5 bg-rose-600 hover:bg-rose-700 text-white font-black text-sm rounded-sm transition cursor-pointer flex items-center justify-center gap-2">
                                    <span>İleri (Ödeme Adımına Geç)</span>
                                    <i class="fas fa-arrow-right text-xs"></i>
                                </button>
                            </div>
                        </div>

                        <!-- ==================== ADIM 2: ÖDEME ==================== -->
                        <div x-show="step === 'payment'" x-cloak class="space-y-5">

                            @if($expressCourierActive)
                                <div class="bg-white border border-slate-200 rounded-md p-5 shadow-2xs">
                                    <h3 class="text-sm font-black text-slate-900 mb-3">Teslimat Hızı</h3>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        <label class="p-3.5 border rounded-sm cursor-pointer flex items-center justify-between transition"
                                               :class="deliveryType === 'standard' ? 'border-rose-600 bg-rose-50/50' : 'border-slate-200'">
                                            <div class="flex items-center gap-2.5">
                                                <input type="radio" name="delivery_type" value="standard" x-model="deliveryType" class="text-rose-600">
                                                <div>
                                                    <div class="text-xs font-black text-slate-900">Standart Kurye</div>
                                                    <div class="text-[11px] text-slate-500">Seçilen saat diliminde</div>
                                                </div>
                                            </div>
                                            <span class="text-xs font-black"
                                                  :class="regionShippingFee > 0 ? 'text-rose-600' : 'text-emerald-700'"
                                                  x-text="regionShippingFee > 0 ? ('₺' + Number(regionShippingFee).toLocaleString('tr-TR')) : (isDeliveryKnownFree ? 'Ücretsiz' : 'Bölge Tarifesi')"></span>
                                        </label>

                                        <label class="p-3.5 border rounded-sm cursor-pointer flex items-center justify-between transition"
                                               :class="deliveryType === 'express' ? 'border-rose-600 bg-rose-50/50' : 'border-slate-200'">
                                            <div class="flex items-center gap-2.5">
                                                <input type="radio" name="delivery_type" value="express" x-model="deliveryType" class="text-rose-600">
                                                <div>
                                                    <div class="text-xs font-black text-slate-900">{{ $expressCourierTitle }}</div>
                                                    <div class="text-[11px] text-slate-500">{{ $expressCourierSubtitle }}</div>
                                                </div>
                                            </div>
                                            <div class="text-right shrink-0">
                                                <span class="text-xs font-black text-rose-600">+₺{{ number_format($expressCourierFee, 0, ',', '.') }}</span>
                                                <div x-show="regionShippingFee > 0" x-cloak class="text-[10px] font-bold text-slate-500"
                                                     x-text="'Toplam teslimat: ₺' + Number(regionShippingFee + expressFee).toLocaleString('tr-TR')"></div>
                                            </div>
                                        </label>
                                    </div>
                                </div>
                            @endif

                            <!-- BÖLGE GÖNDERİM ÜCRETİ SLOGANI & AÇIKLAMASI (Sadece Ödeme Sayfasında) -->
                            <div x-show="regionShippingFee > 0" x-cloak
                                 class="bg-amber-50/90 border border-amber-200 rounded-md p-4 sm:p-5 space-y-2 shadow-2xs">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-rose-600 text-white text-[11px] font-black tracking-wide">
                                        <i class="fas fa-store-alt text-[10px]"></i>
                                        <span>{{ $regionShippingSloganVal }}</span>
                                    </span>
                                    <span class="text-xs font-black text-rose-700"
                                          x-text="(currentRegion?.name || 'Seçili Bölge') + ' Gönderim Ücreti: ₺' + Number(regionShippingFee).toLocaleString('tr-TR')"></span>
                                </div>
                                <p class="text-xs text-slate-700 font-medium leading-relaxed">
                                    {{ $regionShippingDescriptionVal }}
                                </p>
                                <div x-show="remainingForFreeShipping > 0" x-cloak
                                     class="text-[11px] font-extrabold text-emerald-800 bg-emerald-50 border border-emerald-200 rounded px-3 py-1.5 flex items-center gap-1.5">
                                    <i class="fas fa-gift text-emerald-600 shrink-0"></i>
                                    <span x-text="Number(regionThreshold).toLocaleString('tr-TR') + ' TL ve üzeri siparişlerde bu bölgeye teslimat ücretsiz! Sepetinize ₺' + Number(remainingForFreeShipping).toLocaleString('tr-TR') + ' daha ekleyebilirsiniz.'"></span>
                                </div>
                            </div>

                            <!-- ÖDEME YÖNTEMİ -->
                            <div class="bg-white border border-slate-200 rounded-md p-5 sm:p-6 shadow-2xs space-y-5">
                                <h2 class="text-base sm:text-lg font-black text-slate-900 pb-3 border-b border-slate-100">Ödeme Yöntemi</h2>

                                <div class="w-full py-3.5 px-4 border-2 border-rose-600 bg-rose-50 text-rose-700 rounded-sm font-black text-xs sm:text-sm flex items-center justify-center gap-2">
                                    <i class="fas fa-credit-card"></i>
                                    <span>Kredi / Banka Kartı (PayTR)</span>
                                </div>

                                <div class="p-4 bg-slate-50 border border-slate-200 rounded-sm space-y-2">
                                    <div class="flex items-center gap-2 text-xs font-black text-slate-800">
                                        <i class="fas fa-shield-alt text-emerald-600"></i>
                                        <span>PayTR 256-Bit SSL Güvenli Ödeme Ekranı</span>
                                    </div>
                                    <p class="text-xs text-slate-600 leading-relaxed">
                                        Sağ taraftaki <strong>"Ödeme Yap"</strong> butonuna tıkladığınızda tüm banka ve kredi kartlarıyla (3D Secure / Taksit seçenekleriyle) güvenli ödeme sayfasına yönlendirileceksiniz.
                                    </p>
                                </div>

                                <div class="pt-2 border-t border-slate-100">
                                    <label class="flex items-start gap-2.5 cursor-pointer text-xs text-slate-700">
                                        <input type="checkbox" x-model="agreementChecked" required class="mt-0.5 rounded-sm text-rose-600 focus:ring-rose-500">
                                        <span>
                                            <strong>Ön Bilgilendirme Formunu</strong> ve <strong>Mesafeli Satış Sözleşmesini</strong> okudum ve onaylıyorum.
                                        </span>
                                    </label>
                                </div>
                            </div>

                        </div>

                    </div>

                    <!-- SAĞ KOLON (CTA + SİPARİŞ ÖZETİ + İNDİRİM KODU) -->
                    <div class="lg:col-span-4 lg:sticky lg:top-24 space-y-4">

                        <!-- ANA İŞLEM BUTONU -->
                        <div class="bg-white border border-slate-200/75 rounded-2xl p-5 surface-soft space-y-3">
                            <button type="button" x-show="step === 'info'" @click="goToAddonsOrPayment()"
                                    class="w-full py-3.5 px-5 bg-rose-600 hover:bg-rose-700 text-white font-black text-sm rounded-xl transition cursor-pointer flex items-center justify-center gap-2 shadow-sm">
                                <span>Devam Et</span>
                                <i class="fas fa-arrow-right text-xs"></i>
                            </button>

                            <button type="button" x-show="step === 'addons'" x-cloak @click="goToPayment()"
                                    class="w-full py-3.5 px-5 bg-rose-600 hover:bg-rose-700 text-white font-black text-sm rounded-xl transition cursor-pointer flex items-center justify-center gap-2 shadow-sm">
                                <span>İleri</span>
                                <i class="fas fa-arrow-right text-xs"></i>
                            </button>

                            <button type="submit" x-show="step === 'payment'" x-cloak
                                    class="w-full py-3.5 px-5 bg-emerald-700 hover:bg-emerald-800 text-white font-black text-sm rounded-xl transition cursor-pointer flex items-center justify-center gap-2 shadow-sm">
                                <i class="fas fa-lock text-xs"></i>
                                <span>Ödeme Yap</span>
                            </button>

                            <div class="flex items-center justify-between pt-1">
                                <a x-show="step === 'info'" href="{{ route('cart.index') }}" class="text-xs font-bold text-slate-500 hover:text-slate-900">
                                    ← Geri
                                </a>
                                <button type="button" x-show="step !== 'info'" x-cloak @click="goBack()"
                                        class="text-xs font-bold text-slate-500 hover:text-slate-900 cursor-pointer">
                                    ← Geri
                                </button>
                                <span class="text-[11px] font-bold text-emerald-700 flex items-center gap-1">
                                    <i class="fas fa-shield-alt"></i> 256-Bit SSL
                                </span>
                            </div>
                        </div>

                        <!-- SİPARİŞ ÖZETİ -->
                        <div class="bg-white border border-slate-200 rounded-md p-5 shadow-2xs space-y-4">
                            <h3 class="text-sm font-black text-slate-900 pb-2.5 border-b border-slate-100">Sipariş Özeti</h3>

                            <div class="space-y-3 max-h-60 overflow-y-auto pr-1">
                                @foreach($cart as $c)
                                    @php
                                        $cImg = \App\Support\MediaUrl::resolve($c['image'] ?? null, 'images/placeholder-flower.svg?v=2');
                                    @endphp
                                    <div class="flex items-center justify-between gap-2.5 text-xs">
                                        <div class="flex items-center gap-2.5 min-w-0">
                                            <img src="{{ $cImg }}" alt="{{ $c['name'] }}" class="w-11 h-11 rounded-sm object-cover bg-slate-50 shrink-0 border border-slate-100">
                                            <div class="min-w-0">
                                                <div class="font-bold text-slate-900 truncate">{{ $c['name'] }}</div>
                                                <div class="text-[11px] text-slate-400">{{ $c['quantity'] }} adet</div>
                                            </div>
                                        </div>
                                        <div class="font-black text-slate-800 shrink-0">
                                            ₺{{ number_format($c['price'] * $c['quantity'], 0, ',', '.') }}
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <div class="pt-3 border-t border-slate-100 space-y-2 text-xs text-slate-600">
                                <div class="flex justify-between">
                                    <span>Ara Toplam</span>
                                    <span class="font-bold text-slate-800">₺{{ number_format($subtotal, 0, ',', '.') }}</span>
                                </div>

                                <div x-show="giftsTotal > 0" x-cloak class="flex justify-between text-rose-700 font-bold">
                                    <span>Ek Ürünler</span>
                                    <span>+₺<span x-text="Number(giftsTotal).toLocaleString('tr-TR')"></span></span>
                                </div>

                                <div class="flex justify-between items-start gap-2">
                                    <div>
                                        <span>Bölge Gönderim Ücreti</span>
                                        <div x-show="currentRegion" x-cloak class="text-[10px] text-slate-400" x-text="currentRegion?.name"></div>
                                    </div>
                                    <span class="font-bold text-right shrink-0"
                                          :class="regionShippingFee > 0 ? 'text-rose-600' : (isDeliveryKnownFree ? 'text-emerald-700' : 'text-slate-500')"
                                          x-text="regionShippingFee > 0 ? ('+₺' + Number(regionShippingFee).toLocaleString('tr-TR')) : (isDeliveryKnownFree ? 'Ücretsiz' : 'İlçe seçilince netleşir')"></span>
                                </div>

                                <div x-show="expressDeliveryFee > 0" x-cloak class="flex justify-between text-rose-700 font-bold">
                                    <span>{{ $expressCourierTitle }}</span>
                                    <span>+₺<span x-text="Number(expressDeliveryFee).toLocaleString('tr-TR')"></span></span>
                                </div>

                                <div x-show="regionShippingFee > 0" x-cloak
                                     class="p-2.5 rounded-lg bg-amber-50 border border-amber-200/90 space-y-1 text-[11px]">
                                    <div class="font-black text-rose-700 flex items-center gap-1">
                                        <i class="fas fa-store-alt text-[10px]"></i>
                                        <span>{{ $regionShippingSloganVal }}</span>
                                    </div>
                                    <p class="text-slate-600 leading-snug">{{ $regionShippingDescriptionVal }}</p>
                                    <div x-show="remainingForFreeShipping > 0" x-cloak class="font-bold text-emerald-700 pt-0.5"
                                         x-text="'₺' + Number(remainingForFreeShipping).toLocaleString('tr-TR') + ' daha eklerseniz ücretsiz teslimat!'"></div>
                                </div>

                                @if($discount > 0)
                                    <div class="flex justify-between text-emerald-700 font-bold">
                                        <span>İndirim ({{ $couponData['code'] ?? '' }})</span>
                                        <span>-₺{{ number_format($discount, 0, ',', '.') }}</span>
                                    </div>
                                @endif

                                <div class="pt-3 border-t border-slate-200 flex justify-between items-baseline">
                                    <span class="text-sm font-black text-slate-900">Toplam</span>
                                    <span class="text-xl font-black text-rose-600">
                                        ₺<span x-text="Number(grandTotal).toLocaleString('tr-TR')">{{ number_format($total, 0, ',', '.') }}</span>
                                    </span>
                                </div>
                            </div>

                            <!-- İNDİRİM KODU GİRİN & MEVCUT KAMPANYALAR -->
                            <div class="pt-3 border-t border-slate-100">
                                <button type="button" @click="showCouponBox = !showCouponBox"
                                        class="text-xs font-bold text-slate-700 hover:text-rose-600 flex items-center justify-between w-full cursor-pointer">
                                    <span><i class="fas fa-tag mr-1.5 text-rose-500"></i>İndirim Kodu Girin / Kodları Gör</span>
                                    <i class="fas fa-chevron-down text-[10px] transition-transform" :class="showCouponBox ? 'rotate-180' : ''"></i>
                                </button>

                                <div x-show="showCouponBox" x-cloak class="mt-2.5 space-y-2.5">
                                    @if($couponData)
                                        <div class="flex items-center justify-between p-2.5 bg-emerald-50 border border-emerald-200 rounded-sm text-xs">
                                            <span class="font-black text-emerald-800">{{ $couponData['code'] }} uygulandı</span>
                                            <button type="submit" form="coupon-remove-form" class="text-rose-600 font-bold hover:underline cursor-pointer">Kaldır</button>
                                        </div>
                                    @else
                                        <div class="flex gap-1.5">
                                            <input type="text" name="code" form="coupon-apply-form" x-model="couponCodeInput" placeholder="Kupon kodu"
                                                   class="flex-1 px-3 py-2 text-xs border border-slate-300 rounded-sm uppercase font-bold">
                                            <button type="submit" form="coupon-apply-form"
                                                    class="px-3.5 py-2 bg-slate-900 hover:bg-rose-600 text-white text-xs font-bold rounded-sm cursor-pointer">
                                                Uygula
                                            </button>
                                        </div>

                                        <div class="pt-2 border-t border-slate-100 space-y-1.5">
                                            <div class="text-[10px] font-black uppercase tracking-wider text-slate-400">Mevcut İndirim Kodları</div>
                                            @if(isset($publicCoupons) && $publicCoupons->isNotEmpty())
                                                <div class="space-y-1.5">
                                                    @foreach($publicCoupons as $pubCoupon)
                                                        <button type="button"
                                                                @click="couponCodeInput = '{{ $pubCoupon->code }}'; $nextTick(() => document.getElementById('coupon-apply-form')?.submit())"
                                                                class="w-full p-2 rounded-sm border border-dashed border-rose-300 bg-rose-50/50 hover:bg-rose-50 text-left flex items-center justify-between gap-2 transition cursor-pointer">
                                                            <div class="min-w-0">
                                                                <span class="text-[11px] font-black text-rose-700 block">{{ $pubCoupon->code }}</span>
                                                                <span class="text-[10px] text-slate-500 block">
                                                                    {{ $pubCoupon->type === 'percent' ? '%' . (float) $pubCoupon->value : '₺' . number_format((float) $pubCoupon->value, 0, ',', '.') }} indirim
                                                                    @if($pubCoupon->min_order_amount > 0)
                                                                        • Min. ₺{{ number_format((float) $pubCoupon->min_order_amount, 0, ',', '.') }}
                                                                    @endif
                                                                </span>
                                                            </div>
                                                            <span class="text-[10px] font-black text-emerald-700 shrink-0">Uygula</span>
                                                        </button>
                                                    @endforeach
                                                </div>
                                            @else
                                                <p class="text-[11px] text-slate-400 leading-snug">
                                                    Şu anda tanımlı genel kampanya kodu bulunmuyor — elinizde size özel bir kod varsa yukarıdan girebilirsiniz.
                                                </p>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>

                    </div>
                </div>
            </form>
        </div>

        <!-- ==================== KART NOTU MODALI ==================== -->
        <div x-show="noteModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
            <div class="flex items-center justify-center min-h-screen px-4 py-6">
                <div @click="noteModal = false" class="fixed inset-0 bg-slate-900/60"></div>

                <div class="relative bg-white rounded-md border border-slate-200 shadow-2xl max-w-xl w-full p-5 sm:p-6 space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <h3 class="text-base sm:text-lg font-black text-slate-900">Kart Notu Ekleyin</h3>
                        <button type="button" @click="noteModal = false" class="text-slate-400 hover:text-slate-700 p-1 cursor-pointer">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 items-end">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Gönderim Amacı</label>
                            <select x-model="draftOccasion" class="w-full px-3 py-2 text-xs font-bold border border-slate-300 rounded-sm">
                                @foreach(array_keys($readyNotes) as $occasion)
                                    <option value="{{ $occasion }}">{{ $occasion }}</option>
                                @endforeach
                            </select>
                        </div>
                        <button type="button" @click="templateModal = true"
                                class="py-2 px-3 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 rounded-sm text-xs font-black transition cursor-pointer">
                            <i class="fas fa-magic mr-1"></i> Hazır Mesaj Kartı Ekle
                        </button>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Kart Mesajınızı Yazın</label>
                        <textarea x-model="draftNote" maxlength="400" rows="4"
                                  placeholder="Sevdiklerinize iletmek istediğiniz mesajınızı yazın..."
                                  class="w-full p-3 text-sm border border-slate-300 rounded-sm focus:border-rose-600 focus:ring-0"></textarea>
                        <div class="text-right text-[11px] font-bold text-slate-400 mt-1">
                            <span x-text="(400 - draftNote.length) + ' Karakter Kaldı'"></span>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 items-center">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Gönderen Adı</label>
                            <input type="text" x-model="draftSender" :disabled="draftAnonymous"
                                   placeholder="Kartta görünecek adınız"
                                   class="w-full px-3 py-2 text-xs border border-slate-300 rounded-sm disabled:bg-slate-100">
                        </div>
                        <label class="flex items-center gap-2 text-xs font-bold text-slate-700 cursor-pointer pt-4">
                            <input type="checkbox" x-model="draftAnonymous" class="rounded-sm text-rose-600">
                            <span>İsimsiz Gönder</span>
                        </label>
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2.5">
                        <button type="button" @click="noteModal = false"
                                class="px-4 py-2 text-xs font-bold text-slate-600 border border-slate-300 rounded-sm hover:bg-slate-50 cursor-pointer">
                            Vazgeç
                        </button>
                        <button type="button" @click="saveNoteModal()"
                                class="px-5 py-2 text-xs font-black text-white bg-rose-600 hover:bg-rose-700 rounded-sm cursor-pointer">
                            Kaydet
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- ==================== HAZIR MESAJ KARTI SUB-MODALI ==================== -->
        <div x-show="templateModal" x-cloak class="fixed inset-0 z-[60] overflow-y-auto" role="dialog" aria-modal="true">
            <div class="flex items-center justify-center min-h-screen px-4 py-6">
                <div @click="templateModal = false" class="fixed inset-0 bg-slate-900/70"></div>

                <div class="relative bg-white rounded-md border border-slate-200 shadow-2xl max-w-2xl w-full p-5 sm:p-6 space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <h3 class="text-base font-black text-slate-900">Hazır Mesaj Kartları</h3>
                        <button type="button" @click="templateModal = false" class="text-slate-400 hover:text-slate-700 p-1 cursor-pointer">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>

                    <div class="flex gap-1.5 overflow-x-auto pb-2 no-scrollbar">
                        @foreach($readyNotes as $occasion => $messages)
                            <button type="button" @click="activeNoteTab = '{{ Str::slug($occasion) }}'"
                                    class="px-3 py-1.5 rounded-sm text-xs font-bold shrink-0 cursor-pointer transition"
                                    :class="activeNoteTab === '{{ Str::slug($occasion) }}' ? 'bg-rose-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'">
                                {{ $occasion }}
                            </button>
                        @endforeach
                    </div>

                    <div class="space-y-2 max-h-72 overflow-y-auto pr-1">
                        @foreach($readyNotes as $occasion => $messages)
                            <div x-show="activeNoteTab === '{{ Str::slug($occasion) }}'" class="space-y-2">
                                @foreach($messages as $msg)
                                    <button type="button" @click="pickTemplate(@js($msg), @js($occasion))"
                                            class="w-full text-left p-3 rounded-sm border border-slate-200 hover:border-rose-500 hover:bg-rose-50/40 text-xs text-slate-700 flex items-center justify-between gap-3 cursor-pointer">
                                        <span>"{{ $msg }}"</span>
                                        <span class="text-[11px] font-black text-rose-600 shrink-0">Seç →</span>
                                    </button>
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

    </div>

    @push('scripts')
    <script>
        (function () {
            var attrInput = document.getElementById('tb-attribution-input');
            if (attrInput && window.tbAttr) {
                try { attrInput.value = JSON.stringify(window.tbAttr.get() || {}); } catch (e) {}
            }
            var checkoutVal = {{ (float) $subtotal }};
            if (typeof window.gtag === 'function') {
                window.gtag('event', 'begin_checkout', { currency: 'TRY', value: checkoutVal });
                var chkConv = window.tbTagConfig?.conversions?.begin_checkout;
                if (chkConv) {
                    window.gtag('event', 'conversion', { send_to: chkConv, value: checkoutVal, currency: 'TRY' });
                }
            }
            if (typeof window.fbq === 'function') {
                window.fbq('track', 'InitiateCheckout', { value: checkoutVal, currency: 'TRY' });
            }
            setTimeout(function () {
                if (typeof window.tbTrack === 'function') {
                    window.tbTrack('begin_checkout', { value: checkoutVal });
                }
            }, 350);
        })();
    </script>
    @endpush
</x-frontend-layout>
