@php
    $deals = \Illuminate\Support\Facades\Cache::remember('flash_deal_widget_products', 300, function () {
        $discounted = \App\Models\Product::where('is_active', true)
            ->whereNotNull('campaign_price')
            ->whereColumn('campaign_price', '<', 'price')
            ->latest()
            ->take(4)
            ->get();

        if ($discounted->isEmpty()) {
            $discounted = \App\Models\Product::where('is_active', true)->latest()->take(4)->get();
        }

        return $discounted->map(fn ($p) => [
            'id' => $p->id,
            'name' => $p->name,
            'url' => route('product.show', $p->slug),
            'image_url' => $p->image_url,
            'price' => (float) $p->price,
            'effective_price' => (float) $p->effective_price,
            'discount_percent' => $p->discount_percent,
            'savings' => max(0, (float) $p->price - (float) $p->effective_price),
        ])->values()->all();
    });
@endphp

@if(!empty($deals))
    <div x-data="{
            deals: @js($deals),
            idx: 0,
            open: false,
            dismissed: sessionStorage.getItem('tb_flash_dismissed') === '1',
            days: '00',
            hours: '00',
            mins: '00',
            secs: '00',
            get current() {
                return this.deals[this.idx] || this.deals[0];
            },
            next() {
                this.idx = (this.idx + 1) % this.deals.length;
            },
            prev() {
                this.idx = (this.idx - 1 + this.deals.length) % this.deals.length;
            },
            dismiss() {
                this.dismissed = true;
                this.open = false;
                try { sessionStorage.setItem('tb_flash_dismissed', '1'); } catch (e) {}
            },
            tick() {
                const now = new Date();
                const end = new Date(now.getFullYear(), now.getMonth(), now.getDate(), 23, 59, 59);
                const diff = Math.max(0, Math.floor((end - now) / 1000));
                const d = Math.floor(diff / 86400);
                const h = Math.floor((diff % 86400) / 3600);
                const m = Math.floor((diff % 3600) / 60);
                const s = diff % 60;
                this.days = String(d).padStart(2, '0');
                this.hours = String(h).padStart(2, '0');
                this.mins = String(m).padStart(2, '0');
                this.secs = String(s).padStart(2, '0');
            },
            formatPrice(v) {
                return Number(v || 0).toLocaleString('tr-TR');
            }
         }"
         x-init="tick(); setInterval(() => tick(), 1000)"
         @scroll.window="if (!dismissed && window.scrollY > 520 && !sessionStorage.getItem('tb_flash_minimized')) open = true"
         x-show="!dismissed"
         x-cloak
         class="fixed bottom-20 lg:bottom-4 right-3 sm:right-5 z-40">

        <!-- KAPALI / MİNİ ROZET (Üst Hero Bannerları ASLA kapatmaz) -->
        <button type="button"
                x-show="!open"
                @click="open = true"
                class="flex items-center gap-2 px-3.5 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-full shadow-xl text-xs font-black transition hover:scale-105 cursor-pointer border border-white/30">
            <span class="w-2 h-2 rounded-full bg-emerald-300 animate-pulse"></span>
            <span>Taze İndirim!</span>
            <span class="bg-white text-rose-700 px-1.5 py-0.5 rounded-full text-[10px]" x-text="hours + ':' + mins + ':' + secs"></span>
        </button>

        <!-- AÇILIR TAM FIRSAT KARTI -->
        <div x-show="open" x-transition
             class="w-[290px] sm:w-[305px] bg-rose-50 border-2 border-rose-300 rounded-md shadow-2xl p-3">

        <!-- Üst Bar -->
        <div class="flex items-center justify-between gap-2 mb-2">
            <div class="flex items-center gap-1.5">
                <span class="w-2 h-2 rounded-full bg-emerald-600 animate-pulse"></span>
                <span class="text-xs font-black text-rose-700">Taze İndirim!</span>
            </div>
            <div class="flex items-center gap-2">
                <span class="text-[10px] font-bold text-slate-500" x-text="(idx + 1) + '/' + deals.length"></span>
                <button type="button" @click="open = false; sessionStorage.setItem('tb_flash_minimized', '1')" aria-label="Küçült"
                        class="text-slate-500 hover:text-slate-900 text-xs p-0.5 cursor-pointer">
                    <i class="fas fa-minus"></i>
                </button>
                <button type="button" @click="dismiss()" aria-label="Fırsat kutusunu kapat"
                        class="text-slate-500 hover:text-slate-900 text-xs p-0.5 cursor-pointer">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        </div>

        <!-- Ürün Satırı -->
        <div class="flex gap-2.5 items-center bg-white border border-rose-200 rounded-sm p-2">
            <a :href="current.url" class="relative w-16 h-16 shrink-0 bg-white rounded-sm overflow-hidden">
                <img :src="current.image_url" :alt="current.name" class="w-full h-full object-contain">
                <span x-show="current.discount_percent"
                      class="absolute top-0.5 left-0.5 bg-emerald-700 text-white text-[9px] font-black px-1 py-0.5 rounded-sm"
                      x-text="'-%' + current.discount_percent"></span>
            </a>

            <div class="min-w-0 flex-1">
                <a :href="current.url" class="text-[11px] font-extrabold text-slate-900 line-clamp-2 leading-snug hover:text-rose-600" x-text="current.name"></a>
                <div class="flex items-baseline gap-1.5 mt-1">
                    <span x-show="current.savings > 0" class="text-[10px] text-slate-400 line-through" x-text="'₺' + formatPrice(current.price)"></span>
                    <span class="text-sm font-black text-rose-600" x-text="'₺' + formatPrice(current.effective_price)"></span>
                </div>
                <div x-show="current.savings > 0" class="inline-block mt-0.5 px-1.5 py-0.5 bg-emerald-700 text-white text-[9px] font-black rounded-sm"
                     x-text="formatPrice(current.savings) + ' TL İndirim'"></div>
            </div>
        </div>

        <!-- 4 Kutulu Geri Sayım -->
        <div class="grid grid-cols-4 gap-1.5 mt-2.5 text-center">
            <div class="bg-rose-600 text-white rounded-sm py-1">
                <div class="text-xs font-black leading-none" x-text="days">00</div>
                <div class="text-[8px] font-bold uppercase opacity-90 mt-0.5">Gün</div>
            </div>
            <div class="bg-rose-600 text-white rounded-sm py-1">
                <div class="text-xs font-black leading-none" x-text="hours">00</div>
                <div class="text-[8px] font-bold uppercase opacity-90 mt-0.5">Saat</div>
            </div>
            <div class="bg-rose-600 text-white rounded-sm py-1">
                <div class="text-xs font-black leading-none" x-text="mins">00</div>
                <div class="text-[8px] font-bold uppercase opacity-90 mt-0.5">Dakika</div>
            </div>
            <div class="bg-rose-600 text-white rounded-sm py-1">
                <div class="text-xs font-black leading-none" x-text="secs">00</div>
                <div class="text-[8px] font-bold uppercase opacity-90 mt-0.5">Saniye</div>
            </div>
        </div>

        <!-- Alt Oklar & Hemen İncele CTA -->
        <div class="flex items-center gap-1.5 mt-2.5">
            <button type="button" @click="prev()" aria-label="Önceki fırsat"
                    class="w-7 h-8 bg-white border border-rose-200 text-slate-700 hover:bg-rose-100 rounded-sm text-xs flex items-center justify-center cursor-pointer">
                <i class="fas fa-chevron-left text-[10px]"></i>
            </button>
            <button type="button" @click="next()" aria-label="Sonraki fırsat"
                    class="w-7 h-8 bg-white border border-rose-200 text-slate-700 hover:bg-rose-100 rounded-sm text-xs flex items-center justify-center cursor-pointer">
                <i class="fas fa-chevron-right text-[10px]"></i>
            </button>
            <a :href="current.url"
               class="flex-1 h-8 bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-black rounded-sm flex items-center justify-center gap-1.5 transition">
                <span>Hemen İncele</span>
                <i class="fas fa-arrow-right text-[10px]"></i>
            </a>
        </div>
        </div>
    </div>
@endif
