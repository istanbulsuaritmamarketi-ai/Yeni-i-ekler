@php
    $savedOrderAddresses = [];
    if (auth()->check()) {
        $savedOrderAddresses = \App\Models\Order::whereHas('customer', fn ($q) => $q->where('email', auth()->user()->email))
            ->with('region')
            ->latest()
            ->take(5)
            ->get()
            ->filter(fn ($o) => $o->region_id && $o->address)
            ->unique(fn ($o) => $o->region_id . '|' . mb_strtolower($o->address))
            ->take(3)
            ->map(fn ($o) => [
                'region_id' => $o->region_id,
                'city' => $o->region->city ?? 'İstanbul',
                'district' => $o->region->name ?? '',
                'label' => \Illuminate\Support\Str::limit($o->address, 42),
                'display_label' => ($o->recipient_district ?: ($o->region->name ?? '')) . ' — ' . \Illuminate\Support\Str::limit($o->address, 30),
            ])
            ->values()
            ->all();
    }
@endphp

<div x-data="{
        isOpen: false,
        query: '',
        loading: false,
        geoLoading: false,
        geoError: '',
        results: [],
        loadedInitial: false,
        timer: null,
        savedAddresses: @js($savedOrderAddresses),
        openModal() {
            this.isOpen = true;
            if (!this.loadedInitial) {
                this.fetchResults('');
            }
            this.$nextTick(() => this.$refs.locInput?.focus());
        },
        closeModal() {
            this.isOpen = false;
        },
        onInput() {
            clearTimeout(this.timer);
            this.timer = setTimeout(() => this.fetchResults(this.query), 200);
        },
        clearQuery() {
            this.query = '';
            this.fetchResults('');
        },
        async fetchResults(q) {
            this.loading = true;
            try {
                const res = await fetch('{{ route('api.locationSearch') }}?q=' + encodeURIComponent(q || ''));
                if (res.ok) {
                    const data = await res.json();
                    this.results = data.results || [];
                    this.loadedInitial = true;
                }
            } catch (e) {}
            this.loading = false;
        },
        async pick(item) {
            if (!item || item.deliverable === false || !item.region_id) {
                this.geoError = item?.unavailable_reason || 'Seçtiğiniz bölge şu anda teslimata kapalıdır. Yalnızca açık İstanbul ilçelerine teslimat ve sipariş kabul edilmektedir.';
                return;
            }
            this.geoError = '';
            await $store.location.select(item);
            this.isOpen = false;
        },
        detectModalLocation() {
            if (!navigator.geolocation || this.geoLoading) return;
            this.geoLoading = true;
            this.geoError = '';
            navigator.geolocation.getCurrentPosition(async (pos) => {
                try {
                    const res = await fetch('{{ route('api.locationReverse') }}?lat=' + encodeURIComponent(pos.coords.latitude) + '&lng=' + encodeURIComponent(pos.coords.longitude));
                    const data = await res.json().catch(() => ({}));
                    if (res.ok && data.result && data.result.region_id) {
                        await this.pick(data.result);
                    } else {
                        this.geoError = data.message || 'Konum eşleştirilemedi; mahalle veya ilçe yazabilirsiniz.';
                    }
                } catch (e) {
                    this.geoError = 'Konum servisine bağlanılamadı.';
                }
                this.geoLoading = false;
            }, () => {
                this.geoError = 'Konum izni verilmedi. Mahalle, cadde veya ilçe yazarak arayabilirsiniz.';
                this.geoLoading = false;
            }, { enableHighAccuracy: true, timeout: 8000 });
        }
     }"
     @open-location-modal.window="openModal()"
     @keydown.escape.window="if (isOpen) closeModal()">
    <template x-if="isOpen">
    <div role="dialog"
         aria-modal="true"
         class="fixed inset-0 z-[80] overflow-y-auto flex items-center justify-center px-3 py-6">

    <div @click="closeModal()" class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs"></div>

    <div class="relative bg-white border border-slate-200 rounded-md shadow-2xl w-full max-w-xl p-5 sm:p-7 space-y-4 z-10">
        <!-- Başlık -->
        <div class="flex items-start justify-between gap-3">
            <div>
                <h2 class="text-lg sm:text-xl font-black text-slate-900 tracking-tight">Siparişiniz Nereye Gönderilecek?</h2>
                <p class="text-xs text-slate-500 mt-0.5">Mahalle, sokak, hastane, okul, AVM veya ilçe seçebilirsiniz.</p>
            </div>
            <button type="button" @click="closeModal()" aria-label="Kapat"
                    class="p-1.5 text-slate-400 hover:text-slate-800 cursor-pointer">
                <i class="fas fa-times text-lg"></i>
            </button>
        </div>

        <!-- Bilgilendirme Bandı -->
        <div class="p-3 bg-blue-50/90 border border-blue-200 rounded-sm flex items-start gap-2.5 text-xs text-blue-900">
            <i class="fas fa-info-circle text-blue-600 mt-0.5 shrink-0"></i>
            <span>Size uygun taze çiçekleri ve aynı gün kurye saatlerini gösterebilmemiz için gönderim noktasını seçin.</span>
        </div>

        <!-- Tek Autocomplete Konum Arama Kutusu + 1-Tık GPS Konumumu Bul -->
        <div class="flex flex-col sm:flex-row gap-2">
            <div class="relative flex-1">
                <i class="fas fa-map-marker-alt absolute left-3.5 top-1/2 -translate-y-1/2 text-rose-600 text-sm"></i>
                <input type="text"
                       x-ref="locInput"
                       x-model="query"
                       @input="onInput()"
                       autocomplete="off"
                       placeholder="Mahalle, cadde, sokak, hastane, AVM veya ilçe yazın..."
                       class="w-full pl-10 pr-10 py-3 text-xs sm:text-sm font-semibold border border-slate-300 rounded-full bg-white focus:border-rose-600 focus:outline-none shadow-2xs">
                <button type="button" x-show="query.length > 0" @click="clearQuery()"
                        aria-label="Aramayı temizle"
                        class="absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-700 text-xs cursor-pointer">
                    <i class="fas fa-times-circle"></i>
                </button>
            </div>
            <button type="button" @click="detectModalLocation()" :disabled="geoLoading"
                    class="px-4 py-2.5 rounded-full bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-black flex items-center justify-center gap-1.5 shrink-0 cursor-pointer transition shadow-2xs">
                <i class="fas" :class="geoLoading ? 'fa-spinner fa-spin' : 'fa-crosshairs'"></i>
                <span x-text="geoLoading ? 'Bulunuyor...' : 'Konumumu Bul'"></span>
            </button>
        </div>
        <div x-show="geoError" x-cloak class="text-[11px] font-bold text-rose-600 px-1" x-text="geoError"></div>

        <!-- Önerilen Konum Sonuçları -->
        <div class="border border-slate-200 rounded-md overflow-hidden bg-slate-50/50">
            <div class="px-3.5 py-2 bg-slate-100/80 border-b border-slate-200 flex items-center justify-between text-[11px] font-black uppercase tracking-wider text-slate-500">
                <span x-text="query.trim().length >= 2 ? 'Eşleşen Teslimat Noktaları' : 'Popüler Teslimat Noktaları'"></span>
                <span x-show="loading"><i class="fas fa-spinner fa-spin text-rose-600"></i></span>
            </div>

            <div class="max-h-60 overflow-y-auto divide-y divide-slate-200/70 bg-white">
                <template x-if="!loading && results.length === 0">
                    <div class="p-4 text-center text-xs text-slate-500">
                        Eşleşen bölge bulunamadı. İstanbul içinden ilçe veya mahalle adı yazabilirsiniz (örn. Esenyurt, Beylikdüzü, Kadıköy).
                    </div>
                </template>

                <template x-for="(item, idx) in results" :key="'loc-' + idx + '-' + (item.region_id || item.label)">
                    <button type="button" @click="pick(item)"
                            class="w-full text-left px-3.5 py-2.5 transition flex items-center justify-between gap-3 cursor-pointer"
                            :class="item.deliverable === false ? 'bg-slate-50/80 hover:bg-rose-50/50 opacity-85' : 'hover:bg-rose-50/60'">
                        <div class="flex items-start gap-2.5 min-w-0">
                            <i class="fas fa-map-pin text-xs mt-1 shrink-0"
                               :class="item.deliverable === false ? 'text-slate-400' : 'text-rose-500'"></i>
                            <div class="min-w-0">
                                <div class="text-xs font-extrabold truncate"
                                     :class="item.deliverable === false ? 'text-slate-500 line-through' : 'text-slate-900'"
                                     x-text="item.label"></div>
                                <div class="text-[11px] truncate"
                                     :class="item.deliverable === false ? 'text-rose-700 font-semibold' : 'text-slate-500'"
                                     x-text="item.subtitle"></div>
                            </div>
                        </div>
                        <span class="px-2 py-0.5 text-[10px] font-bold rounded-sm shrink-0"
                              :class="item.deliverable === false ? 'bg-rose-100 text-rose-700 border border-rose-200' : 'bg-slate-100 text-slate-600'"
                              x-text="item.type"></span>
                    </button>
                </template>
            </div>
        </div>

        <!-- Kayıtlı Adresler / Giriş Yap Çağrısı -->
        @auth
            <div class="pt-1">
                <div class="text-[11px] font-black uppercase text-slate-400 mb-2">Kayıtlı Adresleriniz</div>
                <template x-if="savedAddresses.length > 0">
                    <div class="space-y-1.5">
                        <template x-for="(addr, idx) in savedAddresses" :key="'saved-' + idx">
                            <button type="button" @click="pick(addr)"
                                    class="w-full text-left px-3 py-2 border border-slate-200 hover:border-emerald-500 rounded-sm bg-emerald-50/40 text-xs flex items-center justify-between gap-2 cursor-pointer">
                                <span class="font-bold text-slate-800 truncate" x-text="addr.display_label"></span>
                                <span class="text-[10px] font-black text-emerald-700 shrink-0">Seç &rarr;</span>
                            </button>
                        </template>
                    </div>
                </template>
                <template x-if="savedAddresses.length === 0">
                    <div class="text-center py-2 text-xs text-slate-500">Henüz kayıtlı geçmiş teslimat adresiniz bulunmamaktadır.</div>
                </template>
            </div>
        @else
            <div class="p-3.5 bg-slate-50 border border-slate-200 rounded-sm text-center space-y-2">
                <div class="text-xs font-extrabold text-slate-800">Kayıtlı adresiniz bulunmamaktadır</div>
                <p class="text-[11px] text-slate-500">Geçmiş sipariş adreslerinizden tek tıkla seçmek için giriş yapabilirsiniz.</p>
                <a href="{{ route('login') }}"
                   class="inline-flex items-center justify-center px-5 py-2 bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-black rounded-sm transition">
                    Giriş Yap
                </a>
            </div>
        @endauth
    </div>
    </div>
    </template>
</div>
