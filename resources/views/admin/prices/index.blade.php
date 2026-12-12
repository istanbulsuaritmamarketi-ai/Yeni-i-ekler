<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <span class="w-10 h-10 rounded-2xl bg-amber-500/10 text-amber-600 flex items-center justify-center text-lg shrink-0">
                    <i class="fas fa-tags"></i>
                </span>
                <div>
                    <h2 class="font-black text-xl text-slate-900 leading-tight">Özel Gün Toplu Fiyatlandırma &amp; Rollback
                    </h2>
                    <p class="text-xs text-slate-500 mt-0.5">Sevgililer Günü, Anneler Günü ve kampanyalarda tek tıkla % veya ₺ bazlı zam / indirim uygulayın; indirimi vitrinde gösterip gizleyerek tek tıkla geri dönün.</p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <span class="text-xs font-bold px-3 py-1.5 rounded-xl bg-slate-100 text-slate-700 border border-slate-200">Aktif Ürün Sayısı: <strong>{{ $totalProductCount }}</strong>
                </span>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-[1536px] mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            @if (session('status'))
                <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-semibold flex items-center justify-between shadow-xs">
                    <div class="flex items-center gap-2">
                        <i class="fas fa-check-circle text-emerald-600 text-lg"></i>
                        <span>{{ session('status') }}</span>
                    </div>
                    <button type="button" onclick="this.parentElement.remove()" class="text-emerald-700 hover:text-emerald-900 font-bold"></button>
                </div>
            @endif

            @if ($errors->any())
                <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-sm font-medium shadow-xs">
                    <ul class="list-disc pl-5 space-y-1">
                        @foreach ($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- 1. AKTİF ÖZEL GÜN FİYATLANDIRMASI BANNERI --}}
            @if($activeSnapshot)
                @php
                    $isActiveDecrease = $activeSnapshot->isDecrease();
                @endphp
                <div class="{{ $isActiveDecrease ? 'bg-gradient-to-r from-emerald-600 via-teal-600 to-emerald-700' : 'bg-gradient-to-r from-amber-500 via-amber-600 to-amber-700' }} rounded-3xl p-6 sm:p-8 text-white shadow-lg relative overflow-hidden">
                    <div class="relative z-10 flex flex-col md:flex-row md:items-center justify-between gap-6">
                        <div class="space-y-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-black/20 text-xs font-extrabold uppercase tracking-wider text-white">
                                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-300 animate-pulse"></span>Şu Anda Yürürlükte
                                </div>
                                <span class="inline-flex items-center px-3 py-1 rounded-full bg-white/20 text-xs font-black text-white">
                                    {{ $activeSnapshot->formattedChangeLabel() }}
                                </span>
                                @if($isActiveDecrease)
                                    <span class="inline-flex items-center px-3 py-1 rounded-full bg-black/20 text-xs font-bold text-emerald-100">
                                        {{ $activeSnapshot->show_discount ? 'İndirim Vitrinlerde Görünüyor (Çizili Fiyat + % Rozet)' : 'İndirim Gizli (Sadece Net Yeni Fiyat)' }}
                                    </span>
                                @endif
                            </div>
                            <h2 class="text-2xl sm:text-3xl font-black tracking-tight">
                                {{ $activeSnapshot->title }}
                            </h2>
                            <p class="text-xs sm:text-sm text-white/90 leading-relaxed max-w-2xl">
                                Bu {{ $isActiveDecrease ? 'toplu fiyat indirimi' : 'özel gün fiyat artışı' }}
                                <strong>{{ $activeSnapshot->applied_at ? $activeSnapshot->applied_at->format('d.m.Y H:i') : '' }}</strong> tarihinde
                                <strong>{{ count($activeSnapshot->snapshot_data ?? []) }}</strong> adet ürüne uygulandı.
                                Kapsam: <strong>{{ $activeSnapshot->displayScope() }}</strong>.
                            </p>
                        </div>

                        <div class="shrink-0">
                            <form action="{{ route('admin.prices.rollback', $activeSnapshot) }}" method="POST" onsubmit="return confirm('Özel gün fiyat değişikliği sonlandırılarak tüm ürünlerin fiyatları orijinal haline geri döndürülecektir. Onaylıyor musunuz?')">
                                @csrf
                                <button type="submit" class="h-12 px-6 rounded-2xl bg-white text-slate-900 font-black text-sm hover:bg-slate-50 shadow-md transition flex items-center gap-2 cursor-pointer active:scale-95">
                                    <i class="fas fa-undo {{ $isActiveDecrease ? 'text-emerald-600' : 'text-amber-600' }}"></i>
                                    <span>Tek Tıkla Eski Fiyatlara Geri Dön (Rollback)</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @endif

            {{-- 2. YENİ TOPLU FİYAT GÜNCELLEME FORMU --}}
            @php
                $initialExcludedIds = collect(old('excluded_product_ids', []))->map(fn ($id) => (int) $id)->values()->all();
                $batchPriceInitialConfig = [
                    'direction' => old('direction', 'increase'),
                    'actionType' => old('action_type', 'percentage'),
                    'actionValue' => (string) old('action_value', '20'),
                    'showDiscount' => (string) old('show_discount', '1'),
                    'catalog' => $catalogProducts ?? [],
                    'selectedCategoryId' => (string) old('category_id', ''),
                    'searchQuery' => (string) old('search_query', ''),
                    'excludedIds' => $initialExcludedIds,
                    'categoryNames' => $categories->pluck('name', 'id'),
                ];
            @endphp
            <script>
                window.batchPriceForm = function () {
                    const cfg = @js($batchPriceInitialConfig);
                    return {
                        direction: cfg.direction,
                        actionType: cfg.actionType,
                        actionValue: cfg.actionValue,
                        showDiscount: cfg.showDiscount,
                        catalog: Array.isArray(cfg.catalog) ? cfg.catalog : [],
                        selectedCategoryId: cfg.selectedCategoryId || '',
                        searchQuery: cfg.searchQuery || '',
                        onlySearchMatches: true,
                        excludedIds: Array.isArray(cfg.excludedIds) ? cfg.excludedIds : [],
                        showOnlyExcluded: false,
                        categoryNames: cfg.categoryNames || {},
                        norm(txt) {
                            return String(txt || '').toLocaleLowerCase('tr-TR').trim();
                        },
                        isExcluded(id) {
                            return this.excludedIds.includes(Number(id));
                        },
                        toggleProduct(id) {
                            const numId = Number(id);
                            if (this.isExcluded(numId)) {
                                this.excludedIds = this.excludedIds.filter(i => i !== numId);
                            } else {
                                this.excludedIds = [...this.excludedIds, numId];
                            }
                        },
                        get categoryFilteredCatalog() {
                            if (!this.selectedCategoryId) {
                                return this.catalog;
                            }
                            return this.catalog.filter(item => String(item.category_id || '') === String(this.selectedCategoryId));
                        },
                        get searchFilteredCatalog() {
                            const q = this.norm(this.searchQuery);
                            return this.categoryFilteredCatalog.filter(item => {
                                if (!q) return true;
                                return this.norm(item.name).includes(q) || this.norm(item.category_name).includes(q);
                            });
                        },
                        get visibleCatalog() {
                            const base = this.searchFilteredCatalog;
                            if (this.showOnlyExcluded) {
                                return base.filter(item => this.isExcluded(item.id));
                            }
                            return base;
                        },
                        get scopePool() {
                            const q = this.norm(this.searchQuery);
                            if (q !== '' && this.onlySearchMatches) {
                                return this.searchFilteredCatalog;
                            }
                            return this.categoryFilteredCatalog;
                        },
                        get targetProducts() {
                            return this.scopePool.filter(item => !this.isExcluded(item.id));
                        },
                        get scopeExcludedCount() {
                            return this.scopePool.filter(item => this.isExcluded(item.id)).length;
                        },
                        get targetIdsCsv() {
                            return this.targetProducts.map(item => item.id).join(',');
                        },
                        get computedScopeLabel() {
                            const count = this.targetProducts.length;
                            const excluded = this.scopeExcludedCount;
                            const catLabel = this.selectedCategoryId && this.categoryNames[this.selectedCategoryId]
                                ? this.categoryNames[this.selectedCategoryId]
                                : 'Tüm Katalog';
                            const q = this.searchQuery.trim();
                            const base = (q !== '' && this.onlySearchMatches)
                                ? ('Arama: "' + q + '"')
                                : catLabel;
                            return base + ' • ' + count + ' Ürün' + (excluded > 0 ? (' (' + excluded + ' Hariç)') : '');
                        },
                        excludeAllVisible() {
                            const toAdd = this.visibleCatalog.map(i => Number(i.id));
                            const set = new Set([...this.excludedIds, ...toAdd]);
                            this.excludedIds = Array.from(set);
                        },
                        includeAllVisible() {
                            const visibleSet = new Set(this.visibleCatalog.map(i => Number(i.id)));
                            this.excludedIds = this.excludedIds.filter(id => !visibleSet.has(Number(id)));
                        },
                        resetExclusions() {
                            this.excludedIds = [];
                            this.showOnlyExcluded = false;
                        },
                        applyPreset(title, occasion, direction, type, val, showDiscount) {
                            document.getElementById('title').value = title;
                            document.getElementById('special_occasion').value = occasion;
                            this.direction = direction;
                            this.actionType = type;
                            this.actionValue = String(val);
                            this.showDiscount = String(showDiscount ?? '1');
                        },
                        calcAdjustedFor(basePrice, campPrice) {
                            const val = parseFloat(this.actionValue) || 0;
                            const oldBase = Number(basePrice) || 0;
                            const hasCamp = campPrice !== null && campPrice !== undefined && Number(campPrice) > 0 && Number(campPrice) < oldBase;
                            const currentSelling = hasCamp ? Number(campPrice) : oldBase;
                            if (val <= 0) return currentSelling;
                            let next = currentSelling;
                            if (this.actionType === 'percentage') {
                                next = this.direction === 'decrease' ? currentSelling * (1 - val / 100) : currentSelling * (1 + val / 100);
                            } else {
                                next = this.direction === 'decrease' ? currentSelling - val : currentSelling + val;
                            }
                            return Math.max(1, Math.round(next * 100) / 100);
                        },
                        previewPrice() {
                            return this.calcAdjustedFor(1000, null);
                        },
                        formatMoney(num) {
                            return Number(num).toLocaleString('tr-TR', { minimumFractionDigits: Number(num) % 1 === 0 ? 0 : 2, maximumFractionDigits: 2 }) + ' ₺';
                        },
                        previewPercent() {
                            const res = this.previewPrice();
                            return Math.max(1, Math.round(((1000 - res) / 1000) * 100));
                        }
                    };
                };
            </script>
            <div x-data="batchPriceForm()"
                 class="bg-white rounded-3xl border border-slate-200/80 shadow-xs p-6 sm:p-8">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between border-b border-slate-100 pb-5 mb-6 gap-2">
                    <div>
                        <h3 class="text-lg font-black text-slate-900">Toplu Fiyat Artışı veya İndirimi Uygula</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Tüm ürünlere veya seçili kategoriye anında yüzdelik (%) ya da sabit TL (₺) bazlı fiyat güncellemesi yapın.</p>
                    </div>
                </div>

                {{-- Hızlı Şablon Butonları (Presets) --}}
                <div class="mb-6 bg-slate-50 rounded-2xl p-4 border border-slate-200/60 space-y-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-2">
                            <i class="fas fa-arrow-trend-up text-rose-500 mr-1"></i> Özel Gün Artış (Zam) Şablonları:
                        </label>
                        <div class="flex flex-wrap gap-2">
                            <button type="button" @click="applyPreset('14 Şubat Sevgililer Günü %25 Zam', 'sevgililer_gunu', 'increase', 'percentage', 25, '0')" class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-rose-50 hover:border-rose-300 text-xs font-bold text-slate-800 transition shadow-2xs cursor-pointer">
                                14 Şubat Sevgililer Günü (+%25)
                            </button>
                            <button type="button" @click="applyPreset('Anneler Günü %20 Özel Fiyatlandırma', 'anneler_gunu', 'increase', 'percentage', 20, '0')" class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-rose-50 hover:border-rose-300 text-xs font-bold text-slate-800 transition shadow-2xs cursor-pointer">
                                Anneler Günü (+%20)
                            </button>
                            <button type="button" @click="applyPreset('Öğretmenler Günü +150 TL Artış', 'ogretmenler_gunu', 'increase', 'fixed', 150, '0')" class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-rose-50 hover:border-rose-300 text-xs font-bold text-slate-800 transition shadow-2xs cursor-pointer">
                                Öğretmenler Günü (+150 ₺)
                            </button>
                            <button type="button" @click="applyPreset('Kadınlar Günü %15 Fiyat Güncellemesi', 'kadinlar_gunu', 'increase', 'percentage', 15, '0')" class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-rose-50 hover:border-rose-300 text-xs font-bold text-slate-800 transition shadow-2xs cursor-pointer">
                                8 Mart Dünya Kadınlar Günü (+%15)
                            </button>
                        </div>
                    </div>

                    <div class="pt-2 border-t border-slate-200/70">
                        <label class="block text-xs font-bold text-emerald-700 uppercase tracking-wider mb-2">
                            <i class="fas fa-arrow-trend-down text-emerald-600 mr-1"></i> Kampanya &amp; İndirim (Fiyat Azaltma) Şablonları:
                        </label>
                        <div class="flex flex-wrap gap-2">
                            <button type="button" @click="applyPreset('Hafta Sonu %20 Çiçek İndirimi', 'hafta_sonu_indirim', 'decrease', 'percentage', 20, '1')" class="px-3.5 py-2 rounded-xl border border-emerald-200 bg-white hover:bg-emerald-50 hover:border-emerald-400 text-xs font-bold text-emerald-800 transition shadow-2xs cursor-pointer">
                                Hafta Sonu (-%20 • İndirimi Göster)
                            </button>
                            <button type="button" @click="applyPreset('Seçili Buketlerde 150 TL İndirim', 'stok_indirim', 'decrease', 'fixed', 150, '1')" class="px-3.5 py-2 rounded-xl border border-emerald-200 bg-white hover:bg-emerald-50 hover:border-emerald-400 text-xs font-bold text-emerald-800 transition shadow-2xs cursor-pointer">
                                Hızlı Fırsat (-150 ₺ • İndirimi Göster)
                            </button>
                            <button type="button" @click="applyPreset('Mevsim Geçişi Net Fiyat Düşüşü %15', 'net_fiyat_dususu', 'decrease', 'percentage', 15, '0')" class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-100 hover:border-slate-400 text-xs font-bold text-slate-700 transition shadow-2xs cursor-pointer">
                                Sessiz Fiyat Düşüşü (-%15 • İndirim Gizli)
                            </button>
                            <button type="button" @click="applyPreset('Genel Fiyat Optimizasyonu -100 TL', 'sabit_net_dususu', 'decrease', 'fixed', 100, '0')" class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-100 hover:border-slate-400 text-xs font-bold text-slate-700 transition shadow-2xs cursor-pointer">
                                Net 100 TL Düşür (-100 ₺ • İndirim Gizli)
                            </button>
                        </div>
                    </div>
                </div>

                <form method="POST" action="{{ route('admin.prices.store') }}" class="space-y-6">
                    @csrf

                    {{-- İşlem Yönü: Zam mı, İndirim mi? --}}
                    <div>
                        <label class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">İşlem Yönü *</label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <label :class="direction === 'increase' ? 'border-rose-500 bg-rose-50/70 ring-2 ring-rose-500/20' : 'border-slate-200 bg-white hover:border-slate-300'"
                                   class="flex items-start gap-3 p-4 rounded-2xl border cursor-pointer transition">
                                <input type="radio" name="direction" value="increase" x-model="direction" class="mt-1 text-rose-600 focus:ring-rose-500">
                                <div>
                                    <div class="text-sm font-black text-slate-900 flex items-center gap-1.5">
                                        <span class="w-5 h-5 rounded-full bg-rose-100 text-rose-600 inline-flex items-center justify-center text-xs">+</span>
                                        Fiyat Artır (Zam)
                                    </div>
                                    <p class="text-xs text-slate-500 mt-0.5">Sevgililer Günü, Anneler Günü gibi yoğun günler için fiyatları yukarı çeker.</p>
                                </div>
                            </label>

                            <label :class="direction === 'decrease' ? 'border-emerald-500 bg-emerald-50/70 ring-2 ring-emerald-500/20' : 'border-slate-200 bg-white hover:border-slate-300'"
                                   class="flex items-start gap-3 p-4 rounded-2xl border cursor-pointer transition">
                                <input type="radio" name="direction" value="decrease" x-model="direction" class="mt-1 text-emerald-600 focus:ring-emerald-500">
                                <div>
                                    <div class="text-sm font-black text-slate-900 flex items-center gap-1.5">
                                        <span class="w-5 h-5 rounded-full bg-emerald-100 text-emerald-700 inline-flex items-center justify-center text-xs">−</span>
                                        Fiyat Azalt (İndirim)
                                    </div>
                                    <p class="text-xs text-slate-500 mt-0.5">Yüzdelik (%) veya sabit TL (₺) olarak fiyatları aşağı çeker; vitrin görünümünü seçebilirsiniz.</p>
                                </div>
                            </label>
                        </div>
                    </div>

                    {{-- İndirim Görünümü: İndirimi Göster / Gizle --}}
                    <div x-show="direction === 'decrease'" x-cloak class="rounded-2xl border border-emerald-200 bg-emerald-50/40 p-4 space-y-2.5">
                        <label class="block text-xs font-extrabold text-emerald-900 uppercase tracking-wider">
                            <i class="fas fa-eye mr-1"></i> İndirim Vitrinlerde Nasıl Görünsün? *
                        </label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <label :class="showDiscount === '1' ? 'border-emerald-600 bg-white shadow-xs ring-2 ring-emerald-500/20' : 'border-emerald-200/80 bg-white/60 hover:bg-white'"
                                   class="flex items-start gap-3 p-3.5 rounded-xl border cursor-pointer transition">
                                <input type="radio" name="show_discount" value="1" x-model="showDiscount" :disabled="direction !== 'decrease'" class="mt-1 text-emerald-600 focus:ring-emerald-500">
                                <div>
                                    <div class="text-xs sm:text-sm font-black text-slate-900">İndirimi Göster (Kampanya Modu)</div>
                                    <p class="text-[11px] text-slate-600 mt-0.5 leading-relaxed">Eski fiyatın <strong>üstü çizilir</strong>, kırmızı <strong>-% İndirim</strong> rozeti gösterilir ve Google Merchant’a indirimli fiyat olarak bildirilir.</p>
                                </div>
                            </label>

                            <label :class="showDiscount === '0' ? 'border-slate-700 bg-white shadow-xs ring-2 ring-slate-500/20' : 'border-emerald-200/80 bg-white/60 hover:bg-white'"
                                   class="flex items-start gap-3 p-3.5 rounded-xl border cursor-pointer transition">
                                <input type="radio" name="show_discount" value="0" x-model="showDiscount" :disabled="direction !== 'decrease'" class="mt-1 text-slate-700 focus:ring-slate-500">
                                <div>
                                    <div class="text-xs sm:text-sm font-black text-slate-900">İndirimi Gizle (Sadece Yeni Net Fiyat)</div>
                                    <p class="text-[11px] text-slate-600 mt-0.5 leading-relaxed">Üstü çizili eski fiyat ve <strong>% rozeti gösterilmez</strong>; ürün doğrudan yeni düşük fiyattan satılır (Rollback yine mevcuttur).</p>
                                </div>
                            </label>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div>
                            <label for="title" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Başlık / Kampanya Adı *</label>
                            <input type="text" id="title" name="title" value="{{ old('title') }}" required placeholder="Örn: Hafta Sonu %20 İndirim veya 14 Şubat %25 Zam" class="w-full h-12 px-4 rounded-xl border border-slate-200 text-sm font-semibold text-slate-900 focus:border-rose-600 focus:ring-rose-600">
                        </div>

                        <div>
                            <label for="category_id" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Kapsam / Kategori</label>
                            <select id="category_id" name="category_id" x-model="selectedCategoryId" class="w-full h-12 px-4 rounded-xl border border-slate-200 text-sm font-semibold text-slate-900 focus:border-rose-600 focus:ring-rose-600">
                                <option value="">Tüm Katalog Ürünleri (Genel)</option>
                                @foreach($categories as $category)
                                    <option value="{{ $category->id }}" {{ old('category_id') == $category->id ? 'selected' : '' }}>
                                        {{ $category->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    {{-- HEDEF ÜRÜN ARAMA & TIKLAYARAK HARİÇ TUTMA PANELİ --}}
                    <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4 sm:p-5 space-y-4">
                        <input type="hidden" name="has_product_selection" value="1">
                        <input type="hidden" name="selected_product_ids_csv" :value="targetIdsCsv">
                        <input type="hidden" name="scope_label" :value="computedScopeLabel">
                        <template x-for="exId in excludedIds" :key="'ex-' + exId">
                            <input type="hidden" name="excluded_product_ids[]" :value="exId">
                        </template>

                        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                            <div>
                                <div class="text-xs sm:text-sm font-black text-slate-900 flex items-center gap-2">
                                    <i class="fas fa-search text-emerald-600"></i>
                                    <span>Ürün Ara &amp; Tıklayarak Hariç Tut (İstediğin Çiçekleri Ayır)</span>
                                </div>
                                <p class="text-[11px] text-slate-500 mt-0.5">
                                    Örn: <strong>"Orkide"</strong> yazıp sadece orkidelerde indirim yapabilir veya tüm kataloğa uygularken istemediğin ürünlere tıklayıp dışarıda bırakabilirsin.
                                </p>
                            </div>

                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                <span class="px-3 py-1.5 rounded-xl bg-emerald-100 text-emerald-800 text-xs font-black border border-emerald-200"
                                      x-text="'Dahil: ' + targetProducts.length + ' Ürün'"></span>
                                <span x-show="scopeExcludedCount > 0" x-cloak
                                      class="px-3 py-1.5 rounded-xl bg-rose-100 text-rose-700 text-xs font-black border border-rose-200"
                                      x-text="'Hariç: ' + scopeExcludedCount + ' Ürün'"></span>
                            </div>
                        </div>

                        {{-- Arama Çubuğu ve Hızlı Çiçek Etiketleri --}}
                        <div class="space-y-2.5">
                            <div class="flex flex-col sm:flex-row gap-2.5">
                                <div class="relative flex-1">
                                    <i class="fas fa-search absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
                                    <input type="text"
                                           name="search_query"
                                           x-model="searchQuery"
                                           placeholder="Ürün adı veya çiçek türü ara (ör: Orkide, Gül, Papatya, Kokina, Vazo...)"
                                           class="w-full h-11 pl-9 pr-9 rounded-xl border border-slate-300 bg-white text-xs sm:text-sm font-bold text-slate-900 focus:border-emerald-600 focus:ring-emerald-600">
                                    <button type="button"
                                            x-show="searchQuery.length > 0"
                                            x-cloak
                                            @click="searchQuery = ''"
                                            class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-700 font-black text-sm cursor-pointer">
                                        &times;
                                    </button>
                                </div>

                                <div class="flex flex-wrap items-center gap-1.5 shrink-0">
                                    <button type="button" @click="includeAllVisible()"
                                            class="px-3 py-2 rounded-xl bg-white hover:bg-emerald-50 border border-slate-300 hover:border-emerald-400 text-[11px] font-extrabold text-slate-700 transition cursor-pointer">
                                        ✓ Görünenleri Dahil Et
                                    </button>
                                    <button type="button" @click="excludeAllVisible()"
                                            class="px-3 py-2 rounded-xl bg-white hover:bg-rose-50 border border-slate-300 hover:border-rose-300 text-[11px] font-extrabold text-rose-700 transition cursor-pointer">
                                        ✕ Görünenleri Hariç Tut
                                    </button>
                                    <button type="button" x-show="excludedIds.length > 0" x-cloak @click="resetExclusions()"
                                            class="px-3 py-2 rounded-xl bg-amber-50 hover:bg-amber-100 border border-amber-200 text-[11px] font-extrabold text-amber-800 transition cursor-pointer">
                                        Hariçleri Sıfırla (<span x-text="excludedIds.length"></span>)
                                    </button>
                                </div>
                            </div>

                            {{-- Hızlı Tür Filtreleri + Arama Modu Anahtarı --}}
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="text-[11px] font-bold text-slate-500 mr-1">Hızlı Ara:</span>
                                    @foreach(['Orkide', 'Gül', 'Papatya', 'Kokina', 'Çelenk', 'Vazo', 'Kutu'] as $quickKw)
                                        <button type="button"
                                                @click="searchQuery = searchQuery === '{{ $quickKw }}' ? '' : '{{ $quickKw }}'"
                                                :class="norm(searchQuery) === norm('{{ $quickKw }}') ? 'bg-slate-900 text-white border-slate-900' : 'bg-white text-slate-700 border-slate-200 hover:border-slate-400'"
                                                class="px-2.5 py-1 rounded-full border text-[11px] font-bold transition cursor-pointer">
                                            {{ $quickKw }}
                                        </button>
                                    @endforeach
                                </div>

                                <div class="flex flex-wrap items-center gap-3">
                                    <label x-show="searchQuery.trim() !== ''" x-cloak
                                           class="inline-flex items-center gap-2 px-3 py-1 rounded-xl bg-emerald-50 border border-emerald-200 text-[11px] font-extrabold text-emerald-900 cursor-pointer">
                                        <input type="checkbox" x-model="onlySearchMatches" class="rounded text-emerald-600 focus:ring-emerald-500">
                                        <span>Sadece arama sonuçlarına (<span x-text="searchFilteredCatalog.length"></span> ürün) uygula</span>
                                    </label>

                                    <label x-show="excludedIds.length > 0" x-cloak
                                           class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-xl bg-rose-50 border border-rose-200 text-[11px] font-bold text-rose-700 cursor-pointer">
                                        <input type="checkbox" x-model="showOnlyExcluded" class="rounded text-rose-600 focus:ring-rose-500">
                                        <span>Sadece Hariç Tutulanları Gör</span>
                                    </label>
                                </div>
                            </div>
                        </div>

                        {{-- Tıklanabilir Ürün Kartları Gridi --}}
                        <div class="max-h-96 overflow-y-auto pr-1 grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-2.5 pt-1">
                            <template x-for="item in visibleCatalog" :key="'bp-item-' + item.id">
                                <button type="button"
                                        @click="toggleProduct(item.id)"
                                        :class="isExcluded(item.id)
                                            ? 'border-rose-200 bg-rose-50/40 opacity-65 hover:opacity-90'
                                            : 'border-emerald-200/90 bg-white hover:border-emerald-400 shadow-2xs'"
                                        class="w-full text-left p-2.5 rounded-xl border flex items-center gap-2.5 transition cursor-pointer group">
                                    <img :src="item.image_url" :alt="item.name"
                                         class="w-11 h-11 rounded-lg bg-slate-50 border border-slate-100 object-contain p-0.5 shrink-0">
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center gap-1.5">
                                            <span class="text-[10px] font-bold text-slate-400 uppercase truncate" x-text="item.category_name"></span>
                                            <span x-show="!item.is_active" class="text-[9px] font-bold px-1 py-0.2 rounded bg-slate-100 text-slate-500">Pasif</span>
                                        </div>
                                        <div class="text-xs font-extrabold text-slate-900 truncate"
                                             :class="isExcluded(item.id) ? 'line-through text-slate-500' : ''"
                                             x-text="item.name"></div>
                                        <div class="text-[11px] font-bold flex items-center gap-1.5 mt-0.5">
                                            <span class="text-slate-500" x-text="formatMoney(item.campaign_price && item.campaign_price < item.price ? item.campaign_price : item.price)"></span>
                                            <span class="text-slate-300" x-show="!isExcluded(item.id)">→</span>
                                            <span x-show="!isExcluded(item.id)"
                                                  :class="direction === 'decrease' ? 'text-emerald-700 font-black' : 'text-rose-600 font-black'"
                                                  x-text="formatMoney(calcAdjustedFor(item.price, item.campaign_price))"></span>
                                        </div>
                                    </div>
                                    <span class="shrink-0 px-2 py-1 rounded-lg text-[10px] font-black"
                                          :class="isExcluded(item.id) ? 'bg-rose-100 text-rose-700' : 'bg-emerald-100 text-emerald-800'"
                                          x-text="isExcluded(item.id) ? 'Hariç ✕' : 'Dahil ✓'"></span>
                                </button>
                            </template>

                            <div x-show="visibleCatalog.length === 0" class="col-span-full py-8 text-center text-xs font-bold text-slate-400">
                                Arama veya kategori filtresine uyan ürün bulunamadı.
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
                        <div>
                            <label for="action_type" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2" x-text="direction === 'decrease' ? 'İndirim Tipi *' : 'Artış Tipi *'">Artış Tipi *</label>
                            <select id="action_type" name="action_type" x-model="actionType" class="w-full h-12 px-4 rounded-xl border border-slate-200 text-sm font-semibold text-slate-900 focus:border-rose-600 focus:ring-rose-600">
                                <option value="percentage" x-text="direction === 'decrease' ? 'Yüzdelik İndirim (%)' : 'Yüzdelik Artış (%)'">Yüzdelik (%)</option>
                                <option value="fixed" x-text="direction === 'decrease' ? 'Sabit TL İndirimi (₺)' : 'Sabit TL Artışı (₺)'">Sabit TL (₺)</option>
                            </select>
                        </div>

                        <div>
                            <label for="action_value" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2" x-text="direction === 'decrease' ? 'İndirim Değeri *' : 'Artış Değeri *'">Değer *</label>
                            <div class="relative">
                                <input type="number" step="0.01" min="0.01" :max="(direction === 'decrease' && actionType === 'percentage') ? 99 : 50000" id="action_value" name="action_value" x-model="actionValue" required placeholder="20" class="w-full h-12 px-4 pr-10 rounded-xl border border-slate-200 text-sm font-extrabold text-slate-900 focus:border-rose-600 focus:ring-rose-600">
                                <span id="value_unit" class="absolute right-4 top-1/2 -translate-y-1/2 text-xs font-black text-slate-400" x-text="actionType === 'percentage' ? '%' : '₺'">%</span>
                            </div>
                        </div>

                        <div>
                            <label for="special_occasion" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">Özel Gün / Kampanya Etiketi</label>
                            <input type="text" id="special_occasion" name="special_occasion" value="{{ old('special_occasion') }}" placeholder="sevgililer_gunu / hafta_sonu" class="w-full h-12 px-4 rounded-xl border border-slate-200 text-sm text-slate-900 focus:border-rose-600 focus:ring-rose-600">
                        </div>
                    </div>

                    {{-- Canlı Örnek Önizleme --}}
                    <div class="rounded-2xl bg-slate-50 border border-slate-200/80 px-4 py-3 flex flex-wrap items-center justify-between gap-3">
                        <div class="text-xs text-slate-600">
                            <span class="font-bold text-slate-800">Örnek Ürün Önizlemesi (1.000 ₺):</span>
                            <template x-if="direction === 'decrease' && showDiscount === '1'">
                                <span class="inline-flex items-center gap-2 ml-2">
                                    <span class="line-through text-slate-400">1.000 ₺</span>
                                    <span class="font-black text-rose-600" x-text="formatMoney(previewPrice())"></span>
                                    <span class="px-1.5 py-0.5 rounded bg-rose-600 text-white text-[10px] font-black" x-text="'-%' + previewPercent()"></span>
                                </span>
                            </template>
                            <template x-if="direction === 'decrease' && showDiscount === '0'">
                                <span class="inline-flex items-center gap-2 ml-2">
                                    <span class="font-black text-emerald-700" x-text="formatMoney(previewPrice())"></span>
                                    <span class="text-[11px] text-slate-500">(İndirim rozeti ve çizili eski fiyat gizli)</span>
                                </span>
                            </template>
                            <template x-if="direction === 'increase'">
                                <span class="inline-flex items-center gap-2 ml-2">
                                    <span class="text-slate-400">1.000 ₺ →</span>
                                    <span class="font-black text-rose-600" x-text="formatMoney(previewPrice())"></span>
                                </span>
                            </template>
                        </div>

                        <button type="submit"
                                :disabled="targetProducts.length === 0"
                                :class="targetProducts.length === 0 ? 'bg-slate-300 cursor-not-allowed' : (direction === 'decrease' ? 'bg-emerald-600 hover:bg-emerald-700 cursor-pointer active:scale-95' : 'bg-rose-600 hover:bg-rose-700 cursor-pointer active:scale-95')"
                                class="h-12 px-8 rounded-2xl text-white font-extrabold text-sm shadow-md transition flex items-center gap-2 ml-auto">
                            <i class="fas fa-bolt"></i>
                            <span x-text="targetProducts.length + (direction === 'decrease' ? ' Ürüne İndirimi Uygula & Kaydet' : ' Ürüne Fiyat Artışı Uygula & Kaydet')">Fiyatları Anında Uygula &amp; Kaydet</span>
                        </button>
                    </div>
                </form>
            </div>

            {{-- 3. GEÇMİŞ ÖZEL GÜN FİYATLANDIRMALARI TABLOSU --}}
            <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
                <div class="p-6 border-b border-slate-100 flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-black text-slate-900">Geçmiş Fiyatlandırma Kayıtları (Snapshots)</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Uygulanan tüm geçmiş zam ve indirim kayıtları güvenle saklanır.</p>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-slate-50 text-xs font-bold text-slate-500 uppercase tracking-wider border-b border-slate-100">
                            <tr>
                                <th class="py-4 px-6">Başlık</th>
                                <th class="py-4 px-6">Kapsam</th>
                                <th class="py-4 px-6 text-center">Değişim &amp; Görünüm</th>
                                <th class="py-4 px-6 text-center">Etkilenen Ürün</th>
                                <th class="py-4 px-6 text-center">Uygulanma</th>
                                <th class="py-4 px-6 text-center">Durum</th>
                                <th class="py-4 px-6 text-right">İşlem</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 font-medium">
                            @forelse($snapshots as $snap)
                                <tr class="hover:bg-slate-50/60 transition">
                                    <td class="py-4 px-6 font-bold text-slate-900">
                                        {{ $snap->title }}
                                    </td>
                                    <td class="py-4 px-6 text-xs text-slate-600">
                                        {{ $snap->displayScope() }}
                                    </td>
                                    <td class="py-4 px-6 text-center">
                                        @php
                                            $snapDecrease = $snap->isDecrease();
                                        @endphp
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-extrabold {{ $snapDecrease ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-600 border border-rose-200' }}">
                                            {{ $snap->formattedChangeLabel() }}
                                        </span>
                                        <div class="text-[11px] font-semibold text-slate-500 mt-1">
                                            @if($snapDecrease)
                                                {{ $snap->show_discount ? 'İndirimli Göster' : 'İndirim Gizli (Net)' }}
                                            @else
                                                Fiyat Artışı
                                            @endif
                                        </div>
                                    </td>
                                    <td class="py-4 px-6 text-center text-xs font-bold text-slate-700">
                                        {{ count($snap->snapshot_data ?? []) }} Ürün
                                    </td>
                                    <td class="py-4 px-6 text-center text-xs text-slate-500">
                                        {{ $snap->applied_at ? $snap->applied_at->format('d.m.Y H:i') : '-' }}
                                    </td>
                                    <td class="py-4 px-6 text-center">
                                        @if($snap->isActive())
                                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-extrabold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>Yürürlükte
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-500 border border-slate-200">Geri Alındı
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-4 px-6 text-right">
                                        @if($snap->isActive())
                                            <form action="{{ route('admin.prices.rollback', $snap) }}" method="POST" onsubmit="return confirm('Eski fiyatlara dönmek istediğinizden emin misiniz?')" class="inline">
                                                @csrf
                                                <button type="submit" class="px-3 py-1.5 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-800 text-xs font-bold border border-amber-200 transition cursor-pointer">Geri Al (Rollback)
                                                </button>
                                            </form>
                                        @else
                                            <span class="text-xs text-slate-400">Arşivlendi</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="py-10 text-center text-sm text-slate-400">Henüz kaydedilmiş bir özel gün fiyatlandırması bulunmuyor.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($snapshots->hasPages())
                    <div class="p-6 border-t border-slate-100">
                        {{ $snapshots->links() }}
                    </div>
                @endif
            </div>

        </div>
    </div>
</x-app-layout>
