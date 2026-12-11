@php
    $sharedSiteSettings = is_array($siteSettings ?? null) ? $siteSettings : null;
    if ($sharedSiteSettings !== null) {
        $flashSettings = [
            'flash_deal_active' => $sharedSiteSettings['flash_deal_active'] ?? null,
            'flash_deal_badge' => $sharedSiteSettings['flash_deal_badge'] ?? null,
            'flash_deal_countdown_mode' => $sharedSiteSettings['flash_deal_countdown_mode'] ?? null,
            'flash_deal_end_time' => $sharedSiteSettings['flash_deal_end_time'] ?? null,
            'flash_deal_product_ids' => $sharedSiteSettings['flash_deal_product_ids'] ?? null,
            'flash_deal_slide_count' => $sharedSiteSettings['flash_deal_slide_count'] ?? null,
        ];
    } else {
        $flashSettings = \App\Models\Setting::whereIn('key', [
            'flash_deal_active',
            'flash_deal_badge',
            'flash_deal_countdown_mode',
            'flash_deal_end_time',
            'flash_deal_product_ids',
            'flash_deal_slide_count',
        ])->pluck('value', 'key')->all();
    }

    $flashActive = ($flashSettings['flash_deal_active'] ?? '1') === '1';
    $flashBadge = trim((string) ($flashSettings['flash_deal_badge'] ?? '')) ?: 'Taze İndirim!';
    $countdownMode = $flashSettings['flash_deal_countdown_mode'] ?? 'daily';
    $customEndIso = $flashSettings['flash_deal_end_time'] ?? null;
    $slideCount = max(1, min(20, (int) ($flashSettings['flash_deal_slide_count'] ?? 4) ?: 4));

    $deals = [];
    if ($flashActive) {
        $deals = \Illuminate\Support\Facades\Cache::remember('flash_deal_widget_products', 3600, function () use ($flashSettings, $slideCount) {
            $pinnedIds = json_decode($flashSettings['flash_deal_product_ids'] ?? '[]', true);
            $collection = collect();

            if (is_array($pinnedIds) && ! empty($pinnedIds)) {
                $cleanIds = collect($pinnedIds)->map(fn ($id) => (int) $id)->filter()->unique()->take($slideCount)->values();
                if ($cleanIds->isNotEmpty()) {
                    $fetched = \App\Models\Product::where('is_active', true)->with('images')->whereIn('id', $cleanIds)->get()->keyBy('id');
                    $collection = $cleanIds->map(fn ($id) => $fetched->get($id))->filter()->values();
                }
            }

            if ($collection->count() < $slideCount) {
                $needed = $slideCount - $collection->count();
                $excludeIds = $collection->pluck('id')->all();
                $discounted = \App\Models\Product::where('is_active', true)
                    ->with('images')
                    ->when(! empty($excludeIds), fn ($q) => $q->whereNotIn('id', $excludeIds))
                    ->whereNotNull('campaign_price')
                    ->whereColumn('campaign_price', '<', 'price')
                    ->latest()
                    ->take($needed)
                    ->get();
                $collection = $collection->concat($discounted);
            }

            if ($collection->count() < $slideCount) {
                $needed = $slideCount - $collection->count();
                $excludeIds = $collection->pluck('id')->all();
                $fallback = \App\Models\Product::where('is_active', true)
                    ->with('images')
                    ->when(! empty($excludeIds), fn ($q) => $q->whereNotIn('id', $excludeIds))
                    ->latest()
                    ->take($needed)
                    ->get();
                $collection = $collection->concat($fallback);
            }

            return $collection->map(fn ($p) => [
                'id' => $p->id,
                'name' => $p->name,
                'url' => route('product.show', $p->slug),
                'image_url' => $p->featured_thumb_url,
                'price' => (float) $p->price,
                'effective_price' => (float) $p->effective_price,
                'discount_percent' => $p->discount_percent,
                'savings' => max(0, (float) $p->price - (float) $p->effective_price),
            ])->values()->all();
        });
    }
@endphp

@if($flashActive && !empty($deals))
    <script id="tb-flash-widget-config" type="application/json">@json(['deals' => $deals, 'countdownMode' => $countdownMode, 'customEndTime' => $customEndIso])</script>

    <script>
        (function () {
            const registerFlashWidget = () => {
                if (!window.Alpine || window.__tbFlashWidgetRegistered) return;
                window.__tbFlashWidgetRegistered = true;

                window.Alpine.data('flashDealWidget', () => ({
                    deals: [],
                    countdownMode: 'daily',
                    customEndTime: null,
                    idx: 0,
                    open: false,
                    dismissed: false,
                    days: '00',
                    hours: '00',
                    mins: '00',
                    secs: '00',
                    _timer: null,
                    init() {
                        try {
                            const raw = document.getElementById('tb-flash-widget-config')?.textContent || '{}';
                            const cfg = JSON.parse(raw);
                            this.deals = Array.isArray(cfg.deals) ? cfg.deals : [];
                            this.countdownMode = cfg.countdownMode || 'daily';
                            this.customEndTime = cfg.customEndTime || null;
                        } catch (e) {}

                        try {
                            this.dismissed = sessionStorage.getItem('tb_flash_dismissed') === '1';
                        } catch (e) {
                            this.dismissed = false;
                        }

                        this.tick();
                        this.onScroll();
                        this._timer = setInterval(() => this.tick(), 1000);
                    },
                    destroy() {
                        if (this._timer) clearInterval(this._timer);
                    },
                    get current() {
                        return this.deals[this.idx] || this.deals[0] || {};
                    },
                    next() {
                        if (!this.deals.length) return;
                        this.idx = (this.idx + 1) % this.deals.length;
                    },
                    prev() {
                        if (!this.deals.length) return;
                        this.idx = (this.idx - 1 + this.deals.length) % this.deals.length;
                    },
                    minimize() {
                        this.open = false;
                        try { sessionStorage.setItem('tb_flash_minimized', '1'); } catch (e) {}
                    },
                    dismiss() {
                        this.dismissed = true;
                        this.open = false;
                        try { sessionStorage.setItem('tb_flash_dismissed', '1'); } catch (e) {}
                    },
                    onScroll() {
                        if (this.dismissed || this.open) return;
                        const scrollY = Math.max(
                            window.scrollY || 0,
                            document.documentElement.scrollTop || 0,
                            document.body.scrollTop || 0
                        );
                        let minimized = false;
                        try { minimized = sessionStorage.getItem('tb_flash_minimized') === '1'; } catch (e) {}
                        if (scrollY > 520 && !minimized) {
                            this.open = true;
                        }
                    },
                    tick() {
                        const now = new Date();
                        let end = new Date(now.getFullYear(), now.getMonth(), now.getDate(), 23, 59, 59);
                        if (this.countdownMode === 'custom' && this.customEndTime) {
                            const parsed = new Date(this.customEndTime);
                            if (!isNaN(parsed.getTime())) {
                                end = parsed;
                            }
                        }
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
                }));
            };

            if (window.Alpine && window.Alpine.data) {
                registerFlashWidget();
            } else {
                document.addEventListener('alpine:init', registerFlashWidget);
            }
        })();
    </script>

    <div x-data="flashDealWidget()"
         x-cloak
         @scroll.window="onScroll()"
         x-show="!dismissed"
         class="fixed bottom-20 lg:bottom-4 right-3 sm:right-5 z-40">

        <!-- KAPALI / MİNİ ROZET -->
        <button type="button"
                x-show="!open"
                @click="open = true"
                class="flex items-center gap-2 px-4 py-2 bg-rose-700 hover:bg-rose-800 text-white rounded-full shadow-xl text-xs font-black transition hover:scale-105 cursor-pointer border border-white/30">
            <span class="w-2 h-2 rounded-full bg-emerald-300 animate-pulse"></span>
            <span>{{ $flashBadge }}</span>
            <span class="bg-white text-rose-700 px-2 py-0.5 rounded-full text-[10px] tabular-nums" x-text="hours + ':' + mins + ':' + secs"></span>
        </button>

        <!-- AÇILIR TAM FIRSAT KARTI -->
        <div x-show="open" x-transition x-cloak
             class="w-[295px] sm:w-[310px] bg-rose-50 border border-rose-200 rounded-2xl shadow-2xl p-3.5">

            <!-- Üst Bar -->
            <div class="flex items-center justify-between gap-2 mb-2.5">
                <div class="flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-emerald-600 animate-pulse"></span>
                    <span class="text-xs font-black text-rose-700">{{ $flashBadge }}</span>
                </div>
                <div class="flex items-center gap-2">
                    <span class="text-[10px] font-bold text-slate-600 tabular-nums" x-text="(idx + 1) + '/' + deals.length"></span>
                    <button type="button" @click="minimize()" aria-label="Küçült"
                            class="text-slate-600 hover:text-slate-900 text-xs p-1 cursor-pointer">
                        <i class="fas fa-minus" aria-hidden="true"></i>
                    </button>
                    <button type="button" @click="dismiss()" aria-label="Fırsat kutusunu kapat"
                            class="text-slate-600 hover:text-slate-900 text-xs p-1 cursor-pointer">
                        <i class="fas fa-times" aria-hidden="true"></i>
                    </button>
                </div>
            </div>

            <!-- Ürün Satırı -->
            <div class="flex gap-2.5 items-center bg-white border border-rose-100 rounded-2xl p-2.5">
                <a :href="current.url" class="relative w-16 h-16 shrink-0 bg-white rounded-xl overflow-hidden">
                    <img :src="current.image_url" alt="Günün indirimli çiçeği" :alt="current.name" width="64" height="64" loading="lazy" decoding="async" class="w-full h-full object-contain">
                </a>

                <div class="min-w-0 flex-1">
                    <a :href="current.url" class="text-[11px] font-extrabold text-slate-900 line-clamp-2 leading-snug hover:text-rose-700" x-text="current.name"></a>
                    <div class="flex items-baseline gap-1.5 mt-1">
                        <span x-show="current.savings > 0" class="text-[10px] text-slate-600 line-through" x-text="'₺' + formatPrice(current.price)"></span>
                        <span class="text-sm font-black text-rose-700" x-text="'₺' + formatPrice(current.effective_price)"></span>
                    </div>
                    <div x-show="current.savings > 0" class="inline-block mt-0.5 px-2 py-0.5 bg-emerald-700 text-white text-[9px] font-black rounded-full"
                         x-text="formatPrice(current.savings) + ' TL İndirim'"></div>
                </div>
            </div>

            <!-- 4 Kutulu Geri Sayım -->
            <div class="grid grid-cols-4 gap-1.5 mt-2.5 text-center">
                <div class="bg-rose-600 text-white rounded-xl py-1">
                    <div class="text-xs font-black leading-none" x-text="days">00</div>
                    <div class="text-[8px] font-bold uppercase opacity-90 mt-0.5">Gün</div>
                </div>
                <div class="bg-rose-600 text-white rounded-xl py-1">
                    <div class="text-xs font-black leading-none" x-text="hours">00</div>
                    <div class="text-[8px] font-bold uppercase opacity-90 mt-0.5">Saat</div>
                </div>
                <div class="bg-rose-600 text-white rounded-xl py-1">
                    <div class="text-xs font-black leading-none" x-text="mins">00</div>
                    <div class="text-[8px] font-bold uppercase opacity-90 mt-0.5">Dakika</div>
                </div>
                <div class="bg-rose-600 text-white rounded-xl py-1">
                    <div class="text-xs font-black leading-none" x-text="secs">00</div>
                    <div class="text-[8px] font-bold uppercase opacity-90 mt-0.5">Saniye</div>
                </div>
            </div>

            <!-- Alt Oklar & Hemen İncele CTA -->
            <div class="flex items-center gap-1.5 mt-2.5">
                <button type="button" x-show="deals.length > 1" @click="prev()" aria-label="Önceki fırsat"
                        class="w-8 h-8 bg-white border border-rose-200 text-slate-700 hover:bg-rose-100 rounded-full text-xs flex items-center justify-center cursor-pointer transition">
                    <i class="fas fa-chevron-left text-[10px]"></i>
                </button>
                <button type="button" x-show="deals.length > 1" @click="next()" aria-label="Sonraki fırsat"
                        class="w-8 h-8 bg-white border border-rose-200 text-slate-700 hover:bg-rose-100 rounded-full text-xs flex items-center justify-center cursor-pointer transition">
                    <i class="fas fa-chevron-right text-[10px]"></i>
                </button>
                <a :href="current.url"
                   class="flex-1 h-8 bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-black rounded-full flex items-center justify-center gap-1.5 transition">
                    <span>Hemen İncele</span>
                    <i class="fas fa-arrow-right text-[10px]"></i>
                </a>
            </div>
        </div>
    </div>
@endif
