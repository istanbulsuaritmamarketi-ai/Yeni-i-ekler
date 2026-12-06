<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-black text-2xl text-gray-800 leading-tight flex items-center gap-2.5">
                    <i class="fas fa-bolt text-rose-600"></i> Taze İndirim! (Fırsat Kutusu Yönetimi)
                </h2>
                <p class="text-xs text-gray-500 mt-1">Ana sayfa ve katalog sağ alt köşesinde dönen indirimli çiçek kutusunun slayt adedini, ürünlerini ve fiyatlarını buradan düzenleyin.</p>
            </div>
            <a href="{{ route('home') }}" target="_blank" class="bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-bold px-3.5 py-2 rounded-xl transition-colors flex items-center gap-1.5">
                <i class="fas fa-external-link-alt"></i> Vitrinde Gör
            </a>
        </div>
    </x-slot>

    @php
        $countdownMode = $settings['flash_deal_countdown_mode'] ?? 'daily';
        $slideCount = $slideCount ?? max(1, min(20, (int) ($settings['flash_deal_slide_count'] ?? 4) ?: 4));
        $productsMap = $products->mapWithKeys(fn ($p) => [
            $p->id => [
                'id' => $p->id,
                'name' => $p->name,
                'price' => (float) $p->price,
                'campaign_price' => $p->campaign_price !== null ? (string) ((float) $p->campaign_price) : '',
                'image_url' => $p->image_url,
            ],
        ]);
        $slotValues = [];
        $slotPrices = [];
        for ($i = 0; $i < $slideCount; $i++) {
            $pid = isset($selectedIds[$i]) ? (string) $selectedIds[$i] : '';
            $slotValues[] = $pid;
            $slotPrices[] = ($pid !== '' && isset($productsMap[(int) $pid])) ? $productsMap[(int) $pid]['campaign_price'] : '';
        }
    @endphp

    <div class="py-8">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if(session('success'))
                <div class="bg-emerald-50 border-l-4 border-emerald-500 p-4 text-emerald-800 rounded-r-2xl shadow-sm text-sm font-bold flex items-center gap-2">
                    <i class="fas fa-check-circle text-emerald-600 text-lg"></i>
                    {{ session('success') }}
                </div>
            @endif

            <!-- Paylaşılan Ürün Seçenek Şablonu (Dinamik Slaytlar İçin) -->
            <template id="flash-deal-product-options-tpl">
                <option value="">-- Otomatik / Seçilmedi --</option>
                @foreach($products as $pr)
                    <option value="{{ $pr->id }}">
                        {{ $pr->name }} — ₺{{ number_format($pr->price, 0, ',', '.') }}{{ $pr->campaign_price && $pr->campaign_price < $pr->price ? ' (İnd: ₺' . number_format($pr->campaign_price, 0, ',', '.') . ')' : '' }}
                    </option>
                @endforeach
            </template>

            <form method="POST" action="{{ route('admin.marketing.store') }}">
                @csrf
                <input type="hidden" name="flash_deal_slots_submitted" value="1">

                <div class="bg-white rounded-3xl p-6 sm:p-8 border border-gray-200/80 shadow-sm space-y-8"
                     x-data="{
                        flashActive: {{ ($settings['flash_deal_active'] ?? '1') == '1' ? 'true' : 'false' }},
                        countdownMode: @js($countdownMode),
                        slideCount: {{ $slideCount }},
                        productsMap: @js($productsMap),
                        slots: @js($slotValues),
                        prices: @js($slotPrices),
                        setSlideCount(val) {
                            const nextCount = Math.max(1, Math.min(20, parseInt(val || 1, 10) || 1));
                            this.slideCount = nextCount;
                            while (this.slots.length < nextCount) {
                                this.slots.push('');
                                this.prices.push('');
                            }
                            if (this.slots.length > nextCount) {
                                this.slots = this.slots.slice(0, nextCount);
                                this.prices = this.prices.slice(0, nextCount);
                            }
                        },
                        hydrateSelect(el, idx) {
                            const tpl = document.getElementById('flash-deal-product-options-tpl');
                            if (tpl && el.options.length === 0) {
                                el.appendChild(tpl.content.cloneNode(true));
                            }
                            el.value = String(this.slots[idx] || '');
                        },
                        onSelectSlot(idx, val) {
                            this.slots[idx] = val;
                            this.prices[idx] = val && this.productsMap[val] ? this.productsMap[val].campaign_price : '';
                        }
                     }">

                    <!-- 1. DURUM & BAŞLIK -->
                    <div class="flex flex-wrap items-center justify-between gap-4 pb-6 border-b border-gray-100">
                        <div>
                            <h3 class="text-lg font-black text-gray-900 flex items-center gap-2">
                                <i class="fas fa-toggle-on text-rose-600 text-xl"></i> Sağ Alt Fırsat Kutusu Durumu
                            </h3>
                            <p class="text-xs text-gray-500 mt-1">Kapattığınızda vitrinin sağ altındaki "Taze İndirim!" kutusu tüm ziyaretçilerde gizlenir.</p>
                        </div>
                        <label class="inline-flex items-center cursor-pointer">
                            <input type="hidden" name="flash_deal_active" :value="flashActive ? '1' : '0'">
                            <input type="checkbox" class="sr-only peer" :checked="flashActive" @change="flashActive = !flashActive">
                            <div class="relative w-14 h-7 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full rtl:peer-checked:after:-translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[3px] after:start-[3px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-7 after:transition-all peer-checked:bg-rose-600"></div>
                            <span class="ms-3 text-xs font-black text-gray-900" x-text="flashActive ? 'Kutucuk Aktif' : 'Kutucuk Kapalı'"></span>
                        </label>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-2">Kutu Rozet Başlığı</label>
                            <input type="text" name="flash_deal_badge"
                                   value="{{ $settings['flash_deal_badge'] ?? 'Taze İndirim!' }}"
                                   class="shadow-2xs border border-gray-300 rounded-2xl w-full py-2.5 px-3.5 text-gray-900 text-xs font-bold focus:ring-rose-500 focus:border-rose-500" placeholder="Taze İndirim!">
                            <p class="text-[11px] text-gray-400 mt-1">Örn: Taze İndirim!, Günün Fırsatı!</p>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-2" for="flash_deal_slide_count">Gösterilecek Slayt Ürün Sayısı</label>
                            <div class="flex items-center gap-2">
                                <button type="button" @click="setSlideCount(slideCount - 1)" :disabled="slideCount <= 1"
                                        class="w-10 h-10 rounded-2xl border border-gray-300 bg-gray-50 hover:bg-gray-100 disabled:opacity-40 text-gray-800 font-black text-sm flex items-center justify-center cursor-pointer transition">
                                    -
                                </button>
                                <select id="flash_deal_slide_count" name="flash_deal_slide_count"
                                        x-model.number="slideCount"
                                        @change="setSlideCount($event.target.value)"
                                        class="flex-1 shadow-2xs border border-gray-300 rounded-2xl py-2.5 px-3.5 text-gray-900 text-xs font-black bg-white focus:ring-rose-500 focus:border-rose-500">
                                    @for($cnt = 1; $cnt <= 20; $cnt++)
                                        <option value="{{ $cnt }}">{{ $cnt }} Slayt Ürün</option>
                                    @endfor
                                </select>
                                <button type="button" @click="setSlideCount(slideCount + 1)" :disabled="slideCount >= 20"
                                        class="w-10 h-10 rounded-2xl border border-gray-300 bg-gray-50 hover:bg-gray-100 disabled:opacity-40 text-gray-800 font-black text-sm flex items-center justify-center cursor-pointer transition">
                                    +
                                </button>
                            </div>
                            <p class="text-[11px] text-gray-400 mt-1">1 ile 20 arası istediğiniz adedi seçebilirsiniz.</p>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-2">Geri Sayım Modu</label>
                            <select name="flash_deal_countdown_mode" x-model="countdownMode"
                                    class="shadow-2xs border border-gray-300 rounded-2xl w-full py-2.5 px-3.5 text-gray-900 text-xs font-bold bg-white focus:ring-rose-500 focus:border-rose-500">
                                <option value="daily">Her Gün Gece Yarısına (23:59)</option>
                                <option value="custom">Özel Bitiş Tarihi &amp; Saati</option>
                            </select>
                        </div>

                        <div x-show="countdownMode === 'custom'" x-cloak>
                            <label class="block text-xs font-bold text-gray-700 mb-2">Özel Bitiş Tarihi &amp; Saati</label>
                            <input type="datetime-local" name="flash_deal_end_time"
                                   value="{{ $settings['flash_deal_end_time'] ?? now()->addDays(2)->format('Y-m-d\TH:i') }}"
                                   class="shadow-2xs border border-gray-300 rounded-2xl w-full py-2.5 px-3.5 text-gray-900 text-xs font-bold focus:ring-rose-500 focus:border-rose-500">
                        </div>
                    </div>

                    <!-- 2. DİNAMİK VİTRİN ÇİÇEK SEÇİMİ & KAMPANYALI FİYAT -->
                    <div class="pt-6 border-t border-gray-100 space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <h3 class="text-base font-black text-gray-900 flex items-center gap-2">
                                    <i class="fas fa-spa text-emerald-600"></i>
                                    <span>Kutuda Gösterilecek <span class="text-rose-600" x-text="slideCount"></span> Çiçeği &amp; İndirimlerini Düzenleyin</span>
                                </h3>
                                <p class="text-xs text-gray-500 mt-0.5">
                                    İstediğiniz <strong x-text="slideCount"></strong> çiçeği sırayla seçip dilerseniz indirimli kampanya fiyatını da hemen buradan güncelleyebilirsiniz. Boş bırakırsanız sistem kampanyalı son <span x-text="slideCount"></span> aktif ürünü otomatik gösterir.
                                </p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <template x-for="(slotId, slotIdx) in slots" :key="slotIdx">
                                <div class="p-4 rounded-2xl bg-slate-50/80 border border-slate-200 space-y-3">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="px-2.5 py-1 rounded-full bg-rose-600 text-white text-[10px] font-black uppercase"
                                              x-text="(slotIdx + 1) + '. SLAYTTAKİ ÇİÇEK'"></span>
                                        <span x-show="slots[slotIdx] && productsMap[slots[slotIdx]]"
                                              class="text-[11px] font-bold text-slate-500">
                                            Normal Fiyat: <strong class="text-slate-900" x-text="'₺' + Number(productsMap[slots[slotIdx]]?.price || 0).toLocaleString('tr-TR')"></strong>
                                        </span>
                                    </div>

                                    <div class="flex items-center gap-3">
                                        <div class="w-14 h-14 rounded-xl bg-white border border-slate-200 overflow-hidden shrink-0 flex items-center justify-center">
                                            <img x-show="slots[slotIdx] && productsMap[slots[slotIdx]]"
                                                 :src="productsMap[slots[slotIdx]]?.image_url" alt="" class="w-full h-full object-contain p-1">
                                            <i x-show="!slots[slotIdx]" class="fas fa-spa text-slate-300 text-lg"></i>
                                        </div>
                                        <div class="flex-1 min-w-0">
                                            <select :name="'flash_deal_slots[' + slotIdx + ']'"
                                                    x-init="hydrateSelect($el, slotIdx)"
                                                    @change="onSelectSlot(slotIdx, $event.target.value)"
                                                    class="w-full border border-gray-300 rounded-xl py-2 px-3 text-xs font-bold text-gray-800 bg-white focus:ring-rose-500 focus:border-rose-500">
                                            </select>
                                        </div>
                                    </div>

                                    <div x-show="slots[slotIdx]" x-cloak class="pt-2 border-t border-slate-200/70 flex items-center justify-between gap-3">
                                        <label class="text-[11px] font-bold text-rose-700 shrink-0">Kampanyalı İndirimli Fiyat (₺):</label>
                                        <div class="flex items-center gap-2">
                                            <input type="number" step="0.01" min="0"
                                                   :name="'flash_deal_slot_prices[' + slotIdx + ']'"
                                                   x-model="prices[slotIdx]"
                                                   placeholder="Örn: 1790"
                                                   class="w-28 px-2.5 py-1.5 text-xs font-black text-rose-700 border border-rose-200 bg-white rounded-xl focus:ring-rose-500 focus:border-rose-500">
                                            <a :href="'/admin/products/' + slots[slotIdx] + '/edit'" target="_blank"
                                               class="text-[11px] font-bold text-blue-600 hover:underline shrink-0" title="Ürünü Detaylı Düzenle">
                                                Düzenle
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>

                        <div class="flex items-center justify-between pt-2">
                            <span class="text-[11px] text-gray-500 font-medium">
                                Toplam <strong class="text-gray-800" x-text="slideCount"></strong> slayt gösterilecek (Maks. 20)
                            </span>
                            <div class="flex items-center gap-2">
                                <button type="button" x-show="slideCount > 1" @click="setSlideCount(slideCount - 1)"
                                        class="px-3.5 py-2 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-bold transition cursor-pointer">
                                    - 1 Slayt Çıkar
                                </button>
                                <button type="button" x-show="slideCount < 20" @click="setSlideCount(slideCount + 1)"
                                        class="px-3.5 py-2 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-black transition cursor-pointer">
                                    + 1 Slayt Ekle
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="pt-6 border-t border-gray-100 flex justify-end">
                        <button type="submit" class="bg-rose-600 hover:bg-rose-700 text-white font-black text-xs px-6 py-3 rounded-2xl shadow-lg transition-all transform active:scale-95 flex items-center gap-2 cursor-pointer">
                            <i class="fas fa-save"></i> Taze İndirim Ayarlarını Kaydet &amp; Vitrini Güncelle
                        </button>
                    </div>

                </div>
            </form>

        </div>
    </div>
</x-app-layout>
