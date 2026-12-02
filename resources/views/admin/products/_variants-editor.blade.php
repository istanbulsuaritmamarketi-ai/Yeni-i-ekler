@php
    $initialVariants = old('variants', isset($product) && is_array($product->variants) ? $product->variants : []);
    if (! is_array($initialVariants)) {
        $initialVariants = [];
    }
    $normalizedRows = collect($initialVariants)->values()->map(function ($row, $idx) {
        return [
            'key' => (string) ($row['key'] ?? ''),
            'label' => (string) ($row['label'] ?? ''),
            'subtitle' => (string) ($row['subtitle'] ?? ''),
            'badge' => (string) ($row['badge'] ?? ''),
            'price' => $row['price'] ?? '',
            'campaign_price' => $row['campaign_price'] ?? '',
            'is_default' => ! empty($row['is_default']) || $idx === 0,
        ];
    })->all();
@endphp

<!-- Boyut / Dal Sayısı Varyant Seçenekleri (Opsiyonel) -->
<div class="bg-slate-50/80 p-5 rounded-3xl border border-slate-200 space-y-4"
     x-data="{
        rows: @js($normalizedRows),
        addRow() {
            const makeDefault = this.rows.length === 0;
            this.rows.push({
                key: '',
                label: '',
                subtitle: '',
                badge: '',
                price: '',
                campaign_price: '',
                is_default: makeDefault
            });
        },
        removeRow(idx) {
            const wasDefault = this.rows[idx]?.is_default;
            this.rows.splice(idx, 1);
            if (wasDefault && this.rows.length > 0 && !this.rows.some(r => r.is_default)) {
                this.rows[0].is_default = true;
            }
        },
        setDefault(idx) {
            this.rows.forEach((r, i) => r.is_default = (i === idx));
        }
     }">
    <input type="hidden" name="variants_submitted" value="1">

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-2 border-b border-slate-200">
        <div>
            <h3 class="font-black text-sm text-slate-900 flex items-center gap-2">
                <i class="fas fa-layer-group text-rose-600"></i> Boyut / Dal Sayısı Varyantları (İsteğe Bağlı)
            </h3>
            <p class="text-[11px] text-slate-500 mt-0.5">
                Ürün sayfasında Standart, Büyük Boy (31'li), VIP (51'li) veya Hediyeli Set seçenekleri sunmak için satır ekleyin. Boş bırakılırsa ana fiyat geçerlidir.
            </p>
        </div>
        <button type="button" @click="addRow()"
                class="inline-flex items-center gap-1.5 text-xs font-black text-white bg-rose-600 hover:bg-rose-700 px-3.5 py-2 rounded-xl transition cursor-pointer shrink-0 w-fit shadow-2xs">
            <i class="fas fa-plus"></i>
            <span>Varyant Ekle</span>
        </button>
    </div>

    <div x-show="rows.length === 0" class="text-xs text-slate-400 italic py-2">
        Henüz varyant tanımlanmadı — ürün tek fiyat üzerinden satılacak.
    </div>

    <div class="space-y-3" x-show="rows.length > 0" x-cloak>
        <template x-for="(row, idx) in rows" :key="idx">
            <div class="bg-white p-3.5 rounded-2xl border border-slate-200 grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                <input type="hidden" :name="'variants[' + idx + '][key]'" x-model="row.key">
                <input type="hidden" :name="'variants[' + idx + '][is_default]'" :value="row.is_default ? '1' : '0'">

                <div class="md:col-span-3">
                    <label class="block text-[11px] font-bold text-slate-700 mb-1">Seçenek Adı *</label>
                    <input type="text" :name="'variants[' + idx + '][label]'" x-model="row.label"
                           placeholder="Örn: Büyük Boy (31 Gül)"
                           class="w-full px-3 py-2 text-xs font-bold border border-slate-300 rounded-xl focus:border-rose-500">
                </div>

                <div class="md:col-span-3">
                    <label class="block text-[11px] font-bold text-slate-700 mb-1">Alt Açıklama</label>
                    <input type="text" :name="'variants[' + idx + '][subtitle]'" x-model="row.subtitle"
                           placeholder="Örn: Vazo & Okaliptüs dahil"
                           class="w-full px-3 py-2 text-xs border border-slate-300 rounded-xl focus:border-rose-500">
                </div>

                <div class="md:col-span-2">
                    <label class="block text-[11px] font-bold text-slate-700 mb-1">Normal (₺) *</label>
                    <input type="number" step="0.01" min="0" :name="'variants[' + idx + '][price]'" x-model="row.price"
                           placeholder="2500"
                           class="w-full px-3 py-2 text-xs font-black text-blue-700 border border-slate-300 rounded-xl">
                </div>

                <div class="md:col-span-2">
                    <label class="block text-[11px] font-bold text-rose-700 mb-1">İndirimli (₺)</label>
                    <input type="number" step="0.01" min="0" :name="'variants[' + idx + '][campaign_price]'" x-model="row.campaign_price"
                           placeholder="Opsiyonel"
                           class="w-full px-3 py-2 text-xs font-black text-rose-600 border border-rose-200 bg-rose-50/40 rounded-xl">
                </div>

                <div class="md:col-span-2 flex items-center justify-between gap-2 pb-1">
                    <button type="button" @click="setDefault(idx)"
                            class="px-2.5 py-1.5 rounded-xl text-[10px] font-black border transition cursor-pointer flex-1"
                            :class="row.is_default ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-slate-50 text-slate-600 border-slate-300 hover:border-emerald-400'">
                        <span x-text="row.is_default ? '✓ Varsayılan' : 'Varsayılan Yap'"></span>
                    </button>
                    <button type="button" @click="removeRow(idx)" title="Satırı Sil"
                            class="w-8 h-8 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-600 flex items-center justify-center text-xs cursor-pointer shrink-0">
                        <i class="fas fa-trash-alt"></i>
                    </button>
                </div>

                <div class="md:col-span-12">
                    <label class="block text-[10px] font-bold text-slate-500 mb-1">Mini Rozet (İsteğe Bağlı: Örn. En Çok Tercih Edilen, VIP)</label>
                    <input type="text" :name="'variants[' + idx + '][badge]'" x-model="row.badge"
                           placeholder="Örn: Çok Tercih Edilen"
                           class="w-full sm:w-64 px-3 py-1.5 text-[11px] border border-slate-200 rounded-xl">
                </div>
            </div>
        </template>
    </div>
</div>
