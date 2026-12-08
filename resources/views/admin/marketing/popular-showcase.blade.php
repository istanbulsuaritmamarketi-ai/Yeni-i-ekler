<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-black text-2xl text-gray-800 leading-tight flex items-center gap-2.5">
                    <i class="fas fa-fire text-rose-600"></i> Popüler Çiçek Tasarımları Vitrini
                </h2>
                <p class="text-xs text-gray-500 mt-1">
                    Ana sayfadaki popüler çiçekler vitrininde hangi ürünlerin hangi sırayla görüneceğini kolayca düzenleyin.
                </p>
            </div>
            <a href="{{ route('home') }}" target="_blank" class="bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-bold px-3.5 py-2 rounded-xl transition-colors flex items-center gap-1.5">
                <i class="fas fa-external-link-alt"></i> Ana Sayfada Gör
            </a>
        </div>
    </x-slot>

    @php
        $eyebrowVal = $settings[\App\Services\PopularShowcaseService::SETTING_EYEBROW] ?? 'Öne Çıkanlar';
        $titleVal = $settings[\App\Services\PopularShowcaseService::SETTING_TITLE] ?? 'Popüler Çiçek Tasarımları';
        $showcaseActiveVal = ($settings[\App\Services\PopularShowcaseService::SETTING_ACTIVE] ?? '1') === '1';

        $productsCatalog = $products->map(fn ($p) => [
            'id' => $p->id,
            'name' => $p->name,
            'price' => (float) $p->effective_price,
            'original_price' => (float) $p->price,
            'category_id' => $p->category_id,
            'category_name' => $p->category->name ?? 'Genel',
            'category_slug' => $p->category->slug ?? '',
            'image_url' => $p->image_url,
            'in_stock' => (bool) $p->in_stock,
        ])->values();

        $productsMap = $productsCatalog->keyBy('id');
        $groupedCategories = $products->groupBy(fn ($p) => $p->category->name ?? 'Diğer')->sortKeys();

        $slotValues = [];
        for ($i = 0; $i < $showcaseCount; $i++) {
            $slotValues[] = isset($selectedIds[$i]) ? (string) $selectedIds[$i] : '';
        }
    @endphp

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if(session('success'))
                <div class="bg-emerald-50 border-l-4 border-emerald-500 p-4 text-emerald-800 rounded-r-2xl shadow-sm text-sm font-bold flex items-center gap-2">
                    <i class="fas fa-check-circle text-emerald-600 text-lg"></i>
                    {{ session('success') }}
                </div>
            @endif

            @if($errors->any())
                <div class="bg-rose-50 border-l-4 border-rose-500 p-4 text-rose-800 rounded-r-2xl shadow-sm text-xs font-bold">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- Paylaşılan Kategorili Seçim Seçenekleri -->
            <template id="popular-showcase-options-tpl">
                <option value="">-- Otomatik Dengeli Doldur (Çelenk Hariç) --</option>
                @foreach($groupedCategories as $catName => $catProducts)
                    <optgroup label="{{ $catName }} ({{ $catProducts->count() }})">
                        @foreach($catProducts as $pr)
                            <option value="{{ $pr->id }}">
                                {{ $pr->name }} — ₺{{ number_format($pr->effective_price, 0, ',', '.') }}{{ $pr->in_stock ? '' : ' [Tükendi]' }}
                            </option>
                        @endforeach
                    </optgroup>
                @endforeach
            </template>

            <form method="POST" action="{{ route('admin.marketing.popularShowcase.store') }}">
                @csrf

                <div class="space-y-6"
                     x-data="{
                        showcaseActive: {{ $showcaseActiveVal ? 'true' : 'false' }},
                        showcaseCount: {{ $showcaseCount }},
                        catalog: @js($productsCatalog),
                        productsMap: @js($productsMap),
                        slots: @js($slotValues),
                        balancedPreset: @js(array_map('strval', $balancedPresetIds)),
                        searchQuery: '',
                        selectedCategorySlug: 'all',

                        setCount(val) {
                            const nextCount = Math.max(1, Math.min(20, parseInt(val || 1, 10) || 1));
                            this.showcaseCount = nextCount;
                            while (this.slots.length < nextCount) {
                                this.slots.push('');
                            }
                            if (this.slots.length > nextCount) {
                                this.slots = this.slots.slice(0, nextCount);
                            }
                        },
                        hydrateSelect(el, idx) {
                            const tpl = document.getElementById('popular-showcase-options-tpl');
                            if (tpl && el.options.length === 0) {
                                el.appendChild(tpl.content.cloneNode(true));
                            }
                            el.value = String(this.slots[idx] || '');
                        },
                        onSelectSlot(idx, val) {
                            const strVal = String(val || '');
                            if (strVal !== '') {
                                const dupIdx = this.slots.findIndex((s, i) => i !== idx && String(s) === strVal);
                                if (dupIdx !== -1) {
                                    this.slots[dupIdx] = this.slots[idx] || '';
                                }
                            }
                            this.slots[idx] = strVal;
                            this.refreshSelectElements();
                        },
                        refreshSelectElements() {
                            this.$nextTick(() => {
                                document.querySelectorAll('[data-popular-slot-select]').forEach((el) => {
                                    const i = parseInt(el.dataset.slotIndex, 10);
                                    el.value = String(this.slots[i] || '');
                                });
                            });
                        },
                        moveSlot(idx, dir) {
                            const target = idx + dir;
                            if (target < 0 || target >= this.slots.length) return;
                            const temp = this.slots[idx];
                            this.slots[idx] = this.slots[target];
                            this.slots[target] = temp;
                            this.refreshSelectElements();
                        },
                        clearSlot(idx) {
                            this.slots[idx] = '';
                            this.refreshSelectElements();
                        },
                        applyBalancedPreset() {
                            this.slots = Array.from({ length: this.showcaseCount }, (_, i) => this.balancedPreset[i] ? String(this.balancedPreset[i]) : '');
                            this.refreshSelectElements();
                        },
                        clearAllSlots() {
                            this.slots = Array.from({ length: this.showcaseCount }, () => '');
                            this.refreshSelectElements();
                        },
                        slotPositionOf(id) {
                            const idx = this.slots.findIndex(s => String(s) === String(id));
                            return idx === -1 ? null : idx + 1;
                        },
                        addFromCatalog(id) {
                            const strId = String(id);
                            if (this.slots.includes(strId)) return;
                            const emptyIdx = this.slots.findIndex(s => !s || String(s) === '');
                            if (emptyIdx !== -1) {
                                this.slots[emptyIdx] = strId;
                            } else {
                                this.slots[this.slots.length - 1] = strId;
                            }
                            this.refreshSelectElements();
                        },
                        get filteredCatalog() {
                            const q = this.searchQuery.trim().toLowerCase();
                            return this.catalog.filter(item => {
                                if (this.selectedCategorySlug !== 'all' && item.category_slug !== this.selectedCategorySlug) {
                                    return false;
                                }
                                if (q && !item.name.toLowerCase().includes(q) && !item.category_name.toLowerCase().includes(q)) {
                                    return false;
                                }
                                return true;
                            }).slice(0, 60);
                        }
                     }">

                    <!-- ÜST AYARLAR KARTI -->
                    <div class="bg-white rounded-3xl p-6 sm:p-8 border border-gray-200/80 shadow-sm space-y-6">
                        <div class="flex flex-wrap items-center justify-between gap-4 pb-5 border-b border-gray-100">
                            <div>
                                <h3 class="text-lg font-black text-gray-900 flex items-center gap-2">
                                    <i class="fas fa-sliders-h text-rose-600"></i> Vitrin Görünüm &amp; Başlık Ayarları
                                </h3>
                                <p class="text-xs text-gray-500 mt-1">
                                    Ana sayfada görünen popüler tasarımlar bloğunun başlığını, ürün adedini ve aktiflik durumunu belirleyin.
                                </p>
                            </div>
                            <label class="inline-flex items-center cursor-pointer">
                                <input type="hidden" name="popular_showcase_active" :value="showcaseActive ? '1' : '0'">
                                <input type="checkbox" class="sr-only peer" :checked="showcaseActive" @change="showcaseActive = !showcaseActive">
                                <div class="relative w-14 h-7 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[3px] after:start-[3px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-7 after:transition-all peer-checked:bg-rose-600"></div>
                                <span class="ms-3 text-xs font-black text-gray-900" x-text="showcaseActive ? 'Vitrin Aktif' : 'Vitrin Gizli'"></span>
                            </label>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-2" for="popular_showcase_eyebrow">Üst Küçük Rozet</label>
                                <input id="popular_showcase_eyebrow" type="text" name="popular_showcase_eyebrow"
                                       value="{{ old('popular_showcase_eyebrow', $eyebrowVal) }}"
                                       class="shadow-2xs border border-gray-300 rounded-2xl w-full py-2.5 px-3.5 text-gray-900 text-xs font-bold focus:ring-rose-500 focus:border-rose-500"
                                       placeholder="Öne Çıkanlar">
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-2" for="popular_showcase_title">Ana Vitrin Başlığı</label>
                                <input id="popular_showcase_title" type="text" name="popular_showcase_title"
                                       value="{{ old('popular_showcase_title', $titleVal) }}"
                                       class="shadow-2xs border border-gray-300 rounded-2xl w-full py-2.5 px-3.5 text-gray-900 text-xs font-bold focus:ring-rose-500 focus:border-rose-500"
                                       placeholder="Popüler Çiçek Tasarımları">
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-2" for="popular_showcase_count">Ana Sayfada Gösterilecek Adet</label>
                                <div class="flex items-center gap-2">
                                    <button type="button" @click="setCount(showcaseCount - 1)" :disabled="showcaseCount <= 1"
                                            class="w-10 h-10 rounded-2xl border border-gray-300 bg-gray-50 hover:bg-gray-100 disabled:opacity-40 text-gray-800 font-black text-sm flex items-center justify-center cursor-pointer transition">
                                        -
                                    </button>
                                    <select id="popular_showcase_count" name="popular_showcase_count"
                                            x-model.number="showcaseCount"
                                            @change="setCount($event.target.value)"
                                            class="flex-1 shadow-2xs border border-gray-300 rounded-2xl py-2.5 px-3.5 text-gray-900 text-xs font-black bg-white focus:ring-rose-500 focus:border-rose-500">
                                        @for($cnt = 1; $cnt <= 20; $cnt++)
                                            <option value="{{ $cnt }}">{{ $cnt }} Çiçek Kartı</option>
                                        @endfor
                                    </select>
                                    <button type="button" @click="setCount(showcaseCount + 1)" :disabled="showcaseCount >= 20"
                                            class="w-10 h-10 rounded-2xl border border-gray-300 bg-gray-50 hover:bg-gray-100 disabled:opacity-40 text-gray-800 font-black text-sm flex items-center justify-center cursor-pointer transition">
                                        +
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ANA DÜZENLEYİCİ: HIZLI SEÇİCİ + SIRALI VİTRİN -->
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

                        <!-- SOL: HIZLI KATALOG ARAMA & EKLEME -->
                        <div class="lg:col-span-5 bg-white rounded-3xl p-5 sm:p-6 border border-gray-200/80 shadow-sm space-y-4 lg:sticky lg:top-6">
                            <div>
                                <h3 class="text-sm font-black text-gray-900 flex items-center gap-2">
                                    <i class="fas fa-search text-emerald-600"></i> Katalogdan Ara &amp; Vitrine Ekle
                                </h3>
                                <p class="text-[11px] text-gray-500 mt-0.5">
                                    İstediğiniz buket, orkide veya vazoyu arayıp <strong>"+ Ekle"</strong> ile sıraya koyun.
                                </p>
                            </div>

                            <input type="text" x-model="searchQuery"
                                   placeholder="Ürün adı ara (örn: Orkide, Kırmızı Gül, Papatya...)"
                                   class="w-full border border-gray-300 rounded-2xl py-2.5 px-3.5 text-xs font-bold text-gray-800 focus:ring-rose-500 focus:border-rose-500">

                            <div class="flex flex-wrap gap-1.5">
                                <button type="button" @click="selectedCategorySlug = 'all'"
                                        class="px-2.5 py-1 rounded-full text-[11px] font-bold transition cursor-pointer"
                                        :class="selectedCategorySlug === 'all' ? 'bg-rose-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'">
                                    Tümü
                                </button>
                                @foreach($categories as $cat)
                                    <button type="button" @click="selectedCategorySlug = '{{ $cat->slug }}'"
                                            class="px-2.5 py-1 rounded-full text-[11px] font-bold transition cursor-pointer"
                                            :class="selectedCategorySlug === '{{ $cat->slug }}' ? 'bg-rose-600 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'">
                                        {{ $cat->name }}
                                    </button>
                                @endforeach
                            </div>

                            <div class="max-h-[540px] overflow-y-auto pr-1 space-y-2 border-t border-gray-100 pt-3">
                                <template x-for="item in filteredCatalog" :key="'finder-' + item.id">
                                    <div class="p-2.5 rounded-2xl border border-gray-200 hover:border-rose-200 bg-slate-50/70 flex items-center gap-3 transition">
                                        <img :src="item.image_url" :alt="item.name" class="w-12 h-12 rounded-xl bg-white border border-gray-100 object-contain p-0.5 shrink-0">
                                        <div class="min-w-0 flex-1">
                                            <div class="text-[10px] font-bold text-rose-600 uppercase truncate" x-text="item.category_name"></div>
                                            <div class="text-xs font-extrabold text-gray-900 truncate" x-text="item.name"></div>
                                            <div class="text-[11px] font-black text-slate-700" x-text="'₺' + Number(item.price).toLocaleString('tr-TR')"></div>
                                        </div>
                                        <div class="shrink-0">
                                            <button type="button"
                                                    x-show="slotPositionOf(item.id) === null"
                                                    @click="addFromCatalog(item.id)"
                                                    class="px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-black transition cursor-pointer">
                                                + Ekle
                                            </button>
                                            <span x-show="slotPositionOf(item.id) !== null" x-cloak
                                                  class="px-2.5 py-1 rounded-xl bg-rose-100 text-rose-700 text-[10px] font-black inline-block"
                                                  x-text="'✓ ' + slotPositionOf(item.id) + '. Sırada'"></span>
                                        </div>
                                    </div>
                                </template>
                                <div x-show="filteredCatalog.length === 0" class="py-8 text-center text-xs text-gray-400 font-bold">
                                    Aramanızla eşleşen aktif ürün bulunamadı.
                                </div>
                            </div>
                        </div>

                        <!-- SAĞ: VİTRİNDEKİ SIRALI ÇİÇEKLER -->
                        <div class="lg:col-span-7 bg-white rounded-3xl p-5 sm:p-6 border border-gray-200/80 shadow-sm space-y-5">
                            <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-gray-100">
                                <div>
                                    <h3 class="text-base font-black text-gray-900 flex items-center gap-2">
                                        <i class="fas fa-list-ol text-rose-600"></i>
                                        <span>Vitrindeki Sıralı <span class="text-rose-600" x-text="showcaseCount"></span> Tasarım</span>
                                    </h3>
                                    <p class="text-[11px] text-gray-500 mt-0.5">
                                        @if($hasCustomSelection)
                                            Şu anda ana sayfada sizin seçtiğiniz özel sıralama yayında.
                                        @else
                                            Şu anda çelenksiz otomatik dengeli karma seçki öneriliyor; kaydettiğinizde vitrin sabitlenir.
                                        @endif
                                    </p>
                                </div>

                                <div class="flex flex-wrap items-center gap-2">
                                    <button type="button" @click="applyBalancedPreset()"
                                            class="px-3 py-1.5 rounded-xl bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 text-[11px] font-black transition cursor-pointer">
                                        <i class="fas fa-magic mr-1"></i> Çelenksiz Dengeli Doldur
                                    </button>
                                    <button type="button" @click="clearAllSlots()"
                                            class="px-3 py-1.5 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-700 text-[11px] font-bold transition cursor-pointer">
                                        Temizle
                                    </button>
                                </div>
                            </div>

                            <div class="space-y-3">
                                <template x-for="(slotId, slotIdx) in slots" :key="'pop-slot-' + slotIdx">
                                    <div class="p-3.5 rounded-2xl bg-slate-50/80 border border-slate-200 space-y-2.5">
                                        <div class="flex items-center justify-between gap-2">
                                            <div class="flex items-center gap-2.5 min-w-0">
                                                <span class="w-7 h-7 rounded-lg bg-rose-600 text-white text-xs font-black flex items-center justify-center shrink-0"
                                                      x-text="(slotIdx + 1)"></span>

                                                <div class="w-11 h-11 rounded-xl bg-white border border-slate-200 overflow-hidden shrink-0 flex items-center justify-center">
                                                    <img x-show="slots[slotIdx] && productsMap[slots[slotIdx]]"
                                                         :src="productsMap[slots[slotIdx]]?.image_url" alt="" class="w-full h-full object-contain p-0.5">
                                                    <i x-show="!slots[slotIdx]" class="fas fa-spa text-slate-300 text-base"></i>
                                                </div>

                                                <div class="min-w-0">
                                                    <div x-show="slots[slotIdx] && productsMap[slots[slotIdx]]" class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[11px] text-slate-500">
                                                        <span class="font-bold text-rose-600" x-text="productsMap[slots[slotIdx]]?.category_name"></span>
                                                        <span>•</span>
                                                        <span class="font-black text-slate-900" x-text="'₺' + Number(productsMap[slots[slotIdx]]?.price || 0).toLocaleString('tr-TR')"></span>
                                                        <a :href="'/admin/products/' + slots[slotIdx] + '/edit'" target="_blank" class="text-blue-600 hover:underline font-bold">
                                                            Ürünü Düzenle
                                                        </a>
                                                    </div>
                                                    <div x-show="!slots[slotIdx]" class="text-[11px] text-slate-400 font-bold">
                                                        Otomatik (Çelenk hariç dengeli seçim)
                                                    </div>
                                                </div>
                                            </div>

                                            <div class="flex items-center gap-1 shrink-0">
                                                <button type="button" @click="moveSlot(slotIdx, -1)" :disabled="slotIdx === 0" title="Yukarı Taşı"
                                                        class="w-7 h-7 rounded-lg border border-gray-300 bg-white hover:bg-gray-100 disabled:opacity-35 text-gray-700 text-[11px] font-black cursor-pointer flex items-center justify-center">
                                                    <i class="fas fa-arrow-up"></i>
                                                </button>
                                                <button type="button" @click="moveSlot(slotIdx, 1)" :disabled="slotIdx === slots.length - 1" title="Aşağı Taşı"
                                                        class="w-7 h-7 rounded-lg border border-gray-300 bg-white hover:bg-gray-100 disabled:opacity-35 text-gray-700 text-[11px] font-black cursor-pointer flex items-center justify-center">
                                                    <i class="fas fa-arrow-down"></i>
                                                </button>
                                                <button type="button" @click="clearSlot(slotIdx)" x-show="slots[slotIdx]" title="Bu Sırayı Boşalt"
                                                        class="w-7 h-7 rounded-lg border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-600 text-[11px] font-black cursor-pointer flex items-center justify-center">
                                                    <i class="fas fa-times"></i>
                                                </button>
                                            </div>
                                        </div>

                                        <select :name="'popular_showcase_slots[' + slotIdx + ']'"
                                                data-popular-slot-select="1"
                                                :data-slot-index="slotIdx"
                                                x-init="hydrateSelect($el, slotIdx)"
                                                @change="onSelectSlot(slotIdx, $event.target.value)"
                                                class="w-full max-w-full border border-gray-300 rounded-xl py-2 px-3 text-xs font-bold text-gray-800 bg-white focus:ring-rose-500 focus:border-rose-500 truncate">
                                        </select>
                                    </div>
                                </template>
                            </div>

                            <div class="pt-4 border-t border-gray-100 flex flex-wrap items-center justify-between gap-3">
                                <span class="text-[11px] text-gray-500">
                                    Boş bırakılan sıralar varsa sistem otomatik olarak çelenk harici taze buketlerle tamamlar.
                                </span>
                                <button type="submit" class="bg-rose-600 hover:bg-rose-700 text-white font-black text-xs px-6 py-3 rounded-2xl shadow-lg transition-all transform active:scale-95 flex items-center gap-2 cursor-pointer">
                                    <i class="fas fa-save"></i> Popüler Vitrini Kaydet &amp; Yayınla
                                </button>
                            </div>
                        </div>

                    </div>

                </div>
            </form>

        </div>
    </div>
</x-app-layout>
