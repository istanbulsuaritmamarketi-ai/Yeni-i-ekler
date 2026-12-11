<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="font-black text-xl text-gray-800 leading-tight flex items-center gap-2">
                <i class="fas fa-chart-line text-emerald-600"></i> Analitik &amp; İş Zekası Paneli
            </h2>
            <p class="text-xs text-gray-500 mt-0.5 truncate">Organik giriş, haftalık gidişat ve dönüşüm rehberi</p>
        </div>
    </x-slot>

    @php
        $badgeFor = static function (array $delta, bool $lowerIsBetter = false): array {
            if ($delta['direction'] === 'flat') {
                return ['text' => 'Değişim Yok (0%)', 'cls' => 'bg-gray-100 text-gray-600', 'icon' => 'fa-minus'];
            }
            $good = $delta['is_positive'];
            $arrow = $delta['direction'] === 'up' ? '▲' : '▼';
            $sign = $delta['pct'] > 0 ? '+' : '';
            $statusWord = $delta['direction'] === 'up' ? 'Artışta' : 'Ekside';
            if ($lowerIsBetter) {
                $statusWord = $good ? 'İyileşmede' : 'Yükseldi';
            }

            return [
                'text' => "{$arrow} {$sign}{$delta['pct']}% {$statusWord}",
                'cls' => $good ? 'bg-emerald-100 text-emerald-800 border border-emerald-200' : 'bg-rose-100 text-rose-800 border border-rose-200',
                'icon' => $delta['direction'] === 'up' ? 'fa-arrow-trend-up' : 'fa-arrow-trend-down',
            ];
        };

        $metricGuides = [
            [
                'title' => 'Organik Giriş (Google Arama)',
                'value' => number_format($curMetrics['organic_sessions']),
                'sub' => 'Önceki dönem: '.number_format($prevMetrics['organic_sessions']),
                'delta' => $badgeFor($comparisons['organic_sessions']),
                'icon' => 'fab fa-google text-emerald-600',
                'bg' => 'border-emerald-200 bg-emerald-50/30',
                'what' => 'Reklam parası ödemeden Google/Yandex aramalarında ("istanbul çiçek", "aynı gün gül buketi" vb.) sizi bulup giren oturumlar.',
                'action' => 'Artıştaysa SEO ve ilçe/ürün sayfalarınız güçleniyor demektir. Eksideyse ürün başlıklarını, Google yorumlarını ve blog rehberlerini güçlendirin.',
            ],
            [
                'title' => 'Toplam Site Ziyareti (Oturum)',
                'value' => number_format($curMetrics['total_sessions']),
                'sub' => 'Tekil kişi: '.number_format($curMetrics['unique_visitors']).' • '.number_format($curMetrics['pageviews']).' sayfa',
                'delta' => $badgeFor($comparisons['total_sessions']),
                'icon' => 'fas fa-users text-blue-600',
                'bg' => 'border-blue-200 bg-blue-50/30',
                'what' => 'Sitenize giren tüm ziyaret oturumlarıdır. Aynı kişi aynı saatte 4 ürün gezse 1 oturum (4 sayfa görüntüleme) sayılır.',
                'action' => 'Tekil kişi sayısının toplam oturuma yakın olması yeni müşteri keşfinin yüksek olduğunu gösterir.',
            ],
            [
                'title' => 'Hemen Çıkma Oranı (Bounce Rate)',
                'value' => $curMetrics['bounce_rate'].'%',
                'sub' => 'Önceki dönem: '.$prevMetrics['bounce_rate'].'%',
                'delta' => $badgeFor($comparisons['bounce_rate'], true),
                'icon' => 'fas fa-door-open text-amber-600',
                'bg' => 'border-amber-200 bg-amber-50/30',
                'what' => 'Tek sayfa açıp hiçbir ürüne, sepete veya WhatsApp butonuna basmadan çıkan ziyaretçilerin oranıdır. Çiçekçide %55 altı çok sağlıklıdır.',
                'action' => '%70 üstüne çıkıyorsa sayfa açılış hızı, ilk ekrandaki çiçek görselleri veya reklam kelimesi alakasızlığı var demektir.',
            ],
            [
                'title' => 'Sepete Ekleme & İletişim Niyeti',
                'value' => number_format($curMetrics['add_to_cart'] + $curMetrics['contact_intents']),
                'sub' => $curMetrics['add_to_cart'].' Sepet • '.$curMetrics['whatsapp_clicks'].' WA • '.$curMetrics['phone_clicks'].' Tel',
                'delta' => $badgeFor($comparisons['add_to_cart']),
                'icon' => 'fas fa-shopping-bag text-rose-600',
                'bg' => 'border-rose-200 bg-rose-50/30',
                'what' => 'Sıcak alıcı niyeti: Ürünü sepete ekleyen veya doğrudan WhatsApp/telefon ile sipariş sormaya basan kullanıcı sayısı.',
                'action' => 'Sepet ekleme yüksek ama sipariş düşükse teslimat saat dilimi veya ödeme ekranı sürtünmesi kontrol edilmelidir.',
            ],
            [
                'title' => 'Gerçek Sipariş Sayısı',
                'value' => number_format($curMetrics['orders_count']),
                'sub' => 'Dönüşüm oranı: %'.$curMetrics['conversion_rate'].' (Önceki: '.$prevMetrics['orders_count'].')',
                'delta' => $badgeFor($comparisons['orders_count']),
                'icon' => 'fas fa-check-circle text-emerald-700',
                'bg' => 'border-emerald-200 bg-white',
                'what' => 'İptal/başarısızlar hariç mağazanıza düşen gerçek sipariş adedi ve ziyaretçinin siparişe dönme yüzdesi.',
                'action' => 'E-ticarette %1.5 - %4 dönüşüm normaldir. Reklamı bu oranı koruyarak büyütmek net kârı artırır.',
            ],
            [
                'title' => 'Dönem Toplam Ciro',
                'value' => '₺'.number_format($curMetrics['revenue'], 0, ',', '.'),
                'sub' => 'Önceki dönem: ₺'.number_format($prevMetrics['revenue'], 0, ',', '.'),
                'delta' => $badgeFor($comparisons['revenue']),
                'icon' => 'fas fa-coins text-indigo-600',
                'bg' => 'border-indigo-200 bg-white',
                'what' => 'Seçilen dönemdeki geçerli siparişlerin toplam ciro tutarıdır (kargo & ek ürünler dahil).',
                'action' => 'Reklam cirosu ile toplam ciro dengesini Google Ads & Reklamlar panelinden günlük harcama girerek kıyaslayabilirsiniz.',
            ],
        ];
    @endphp

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <!-- Dönem Seçici -->
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="text-xs text-gray-600 font-medium">
                    Hangi ziyaretçinin nereden geldiğini, artışta mı ekside mi olduğunuzu ve her sayının işiniz için ne anlama geldiğini takip edin.
                </p>
                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    @foreach([1 => 'Bugün', 7 => 'Son 7 Gün', 14 => 'Son 14 Gün', 30 => 'Son 30 Gün'] as $dVal => $dLabel)
                        <a href="{{ route('admin.marketing.analytics', ['days' => $dVal]) }}"
                           class="px-3.5 py-1.5 rounded-2xl text-xs font-black border transition whitespace-nowrap {{ $days === $dVal ? 'bg-emerald-700 text-white border-emerald-700 shadow-sm' : 'bg-white text-gray-700 border-gray-200 hover:bg-gray-50' }}">
                            {{ $dLabel }}
                        </a>
                    @endforeach
                </div>
            </div>

            <!-- Takip Durum Şeridi -->
            <div class="bg-white rounded-3xl p-5 border border-gray-200/80 shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div class="flex items-start sm:items-center gap-3">
                    <span class="w-10 h-10 rounded-2xl bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0">
                        <i class="fas fa-satellite-dish"></i>
                    </span>
                    <div>
                        <div class="text-xs font-black text-gray-900">
                            Birinci Taraf Canlı Analitik &amp; Google Etiket Durumu
                            @if(!empty($trackingSettings['google_ads_id']))
                                <span class="ml-2 px-2 py-0.5 rounded-full text-[10px] font-black bg-emerald-100 text-emerald-800">{{ $trackingSettings['google_ads_id'] }} Aktif</span>
                            @endif
                            @if(empty($trackingSettings['google_ads_purchase_label']))
                                <span class="ml-1 px-2 py-0.5 rounded-full text-[10px] font-black bg-amber-100 text-amber-800">Satın Alma Etiketi Eksik</span>
                            @endif
                        </div>
                        <p class="text-[11px] text-gray-500 mt-0.5">
                            @if($firstEventDate)
                                İlk trafik kaydı: <strong>{{ \Carbon\Carbon::parse($firstEventDate)->format('d.m.Y H:i') }}</strong>. Sipariş sayıları tüm geçmiş veritabanından, trafik/tıklama olayları ise canlı siteden anlık toplanır.
                            @else
                                Birinci taraf trafik motoru aktif edildi! Vitrin sayfaları ziyaret edildikçe organik, reklam, sepet ve WhatsApp verileri burada anlık birikecektir. (Sipariş sayıları geçmiş verilerden otomatik okunur.)
                            @endif
                        </p>
                    </div>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <a href="{{ route('admin.marketing.ads') }}" class="px-3.5 py-2 rounded-2xl bg-amber-50 hover:bg-amber-100 text-amber-900 border border-amber-200 text-xs font-black">
                        <i class="fas fa-bullhorn mr-1"></i> Reklam Tıklamalarına Git
                    </a>
                    <a href="{{ route('admin.marketing.seo') }}" class="px-3.5 py-2 rounded-2xl bg-gray-100 hover:bg-gray-200 text-gray-800 text-xs font-bold">
                        <i class="fas fa-tags mr-1"></i> Etiket Ayarları
                    </a>
                </div>
            </div>

            <!-- 1. GİDİŞAT ÖZETİ & ANLAM REHBERİ KARTLARI -->
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
                @foreach($metricGuides as $card)
                    <div class="rounded-3xl p-5 border shadow-xs flex flex-col justify-between gap-4 {{ $card['bg'] }}">
                        <div class="space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-black text-gray-600 flex items-center gap-2">
                                    <i class="{{ $card['icon'] }}"></i>
                                    {{ $card['title'] }}
                                </span>
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black {{ $card['delta']['cls'] }} shrink-0">
                                    {{ $card['delta']['text'] }}
                                </span>
                            </div>
                            <div class="text-3xl font-black text-gray-900 tracking-tight">{{ $card['value'] }}</div>
                            <div class="text-[11px] font-semibold text-gray-500">{{ $card['sub'] }}</div>
                        </div>

                        <div class="pt-3 border-t border-gray-200/70 space-y-1.5 text-[11px] leading-relaxed">
                            <p class="text-gray-800"><strong class="text-gray-900">Ne anlama gelir?</strong> {{ $card['what'] }}</p>
                            <p class="text-emerald-900 bg-white/80 rounded-xl p-2 border border-gray-100"><strong>Nasıl yorumlamalı?</strong> {{ $card['action'] }}</p>
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- 2. İNTERAKTİF HAFTALIK & GÜNLÜK PERFORMANS GRAFİĞİ -->
            <div class="bg-white rounded-3xl p-6 border border-gray-200/80 shadow-xs space-y-5"
                 x-data="tbTrendChart(@js($dailyChart), @js($weeklyChart))">
                <div class="flex flex-col gap-3 border-b border-gray-100 pb-4">
                    <div>
                        <h3 class="text-base font-black text-gray-900 flex items-center gap-2">
                            <i class="fas fa-chart-area text-rose-600"></i> Etkileşimli Haftalık &amp; Günlük Performans Grafiği
                        </h3>
                        <p class="text-xs text-gray-500 mt-0.5">
                            Metrik sekmesini seçin; nokta veya sütunların üzerine gelerek o gün/haftadaki ciro, organik giriş ve sipariş detayını görün.
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <!-- Zaman Modu -->
                        <div class="inline-flex bg-gray-100 p-1 rounded-2xl border border-gray-200">
                            <button type="button" @click="setRange('daily')"
                                    class="px-3 py-1.5 rounded-xl text-xs font-black transition cursor-pointer whitespace-nowrap"
                                    :class="range === 'daily' ? 'bg-white text-gray-900 shadow-xs' : 'text-gray-600 hover:text-gray-900'">
                                Günlük ({{ count($dailyChart) }} Gün)
                            </button>
                            <button type="button" @click="setRange('weekly')"
                                    class="px-3 py-1.5 rounded-xl text-xs font-black transition cursor-pointer whitespace-nowrap"
                                    :class="range === 'weekly' ? 'bg-white text-gray-900 shadow-xs' : 'text-gray-600 hover:text-gray-900'">
                                Haftalık (4 Hafta)
                            </button>
                        </div>

                        <!-- Metrik Modu -->
                        <div class="inline-flex bg-slate-900 p-1 rounded-2xl">
                            <button type="button" @click="metric = 'revenue'"
                                    class="px-3 py-1.5 rounded-xl text-xs font-black transition cursor-pointer whitespace-nowrap"
                                    :class="metric === 'revenue' ? 'bg-rose-600 text-white shadow-xs' : 'text-slate-300 hover:text-white'">
                                Ciro (₺)
                            </button>
                            <button type="button" @click="metric = 'traffic'"
                                    class="px-3 py-1.5 rounded-xl text-xs font-black transition cursor-pointer whitespace-nowrap"
                                    :class="metric === 'traffic' ? 'bg-emerald-600 text-white shadow-xs' : 'text-slate-300 hover:text-white'">
                                Trafik &amp; Organik
                            </button>
                            <button type="button" @click="metric = 'funnel'"
                                    class="px-3 py-1.5 rounded-xl text-xs font-black transition cursor-pointer whitespace-nowrap"
                                    :class="metric === 'funnel' ? 'bg-blue-600 text-white shadow-xs' : 'text-slate-300 hover:text-white'">
                                Sipariş &amp; Sepet
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Seçili Gün / Hafta Canlı Özet Çubuğu -->
                <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-2.5 bg-slate-50 rounded-2xl p-3.5 border border-slate-200/80" x-show="activeRow">
                    <div class="col-span-2 sm:col-span-1">
                        <div class="text-[10px] font-black uppercase text-gray-400">Seçili Dönem</div>
                        <div class="text-xs font-black text-gray-900" x-text="activeRow?.label"></div>
                        <div class="text-[10px] text-gray-500" x-text="activeRow?.range"></div>
                    </div>
                    <div>
                        <div class="text-[10px] font-bold text-gray-400">Toplam Ziyaret</div>
                        <div class="text-sm font-black text-slate-800" x-text="activeRow?.total ?? 0"></div>
                    </div>
                    <div>
                        <div class="text-[10px] font-bold text-emerald-700">Organik (Ücretsiz)</div>
                        <div class="text-sm font-black text-emerald-700" x-text="activeRow?.organic ?? 0"></div>
                    </div>
                    <div>
                        <div class="text-[10px] font-bold text-amber-700">Reklam Tıklama</div>
                        <div class="text-sm font-black text-amber-700" x-text="activeRow?.ads ?? 0"></div>
                    </div>
                    <div>
                        <div class="text-[10px] font-bold text-blue-700">Sepet / WA-Tel</div>
                        <div class="text-sm font-black text-blue-800"><span x-text="activeRow?.carts ?? 0"></span> / <span x-text="activeRow?.contacts ?? 0"></span></div>
                    </div>
                    <div>
                        <div class="text-[10px] font-bold text-rose-700">Sipariş</div>
                        <div class="text-sm font-black text-rose-700" x-text="activeRow?.orders ?? 0"></div>
                    </div>
                    <div>
                        <div class="text-[10px] font-bold text-indigo-700">Ciro</div>
                        <div class="text-sm font-black text-indigo-900" x-text="formatTry(activeRow?.revenue ?? 0)"></div>
                    </div>
                </div>

                <!-- Açıklama / Legend -->
                <div class="flex flex-wrap items-center justify-between gap-3 text-[11px] font-bold">
                    <div class="flex flex-wrap items-center gap-4">
                        <template x-if="metric === 'revenue'">
                            <span class="inline-flex items-center gap-1.5 text-rose-700"><span class="w-3 h-3 rounded-full bg-rose-600 inline-block"></span> Toplam Ciro (₺) Trendi &amp; Günlük/Haftalık Bar</span>
                        </template>
                        <template x-if="metric === 'traffic'">
                            <div class="flex flex-wrap items-center gap-4">
                                <span class="inline-flex items-center gap-1.5 text-slate-700"><span class="w-3 h-3 rounded-full bg-slate-600 inline-block"></span> Toplam Ziyaret</span>
                                <span class="inline-flex items-center gap-1.5 text-emerald-700"><span class="w-3 h-3 rounded-full bg-emerald-600 inline-block"></span> Organik Giriş</span>
                                <span class="inline-flex items-center gap-1.5 text-amber-700"><span class="w-3 h-3 rounded-full bg-amber-500 inline-block"></span> Reklam Tıklamaları</span>
                            </div>
                        </template>
                        <template x-if="metric === 'funnel'">
                            <div class="flex flex-wrap items-center gap-4">
                                <span class="inline-flex items-center gap-1.5 text-blue-700"><span class="w-3 h-3 rounded-full bg-blue-600 inline-block"></span> Sepete Ekleme</span>
                                <span class="inline-flex items-center gap-1.5 text-emerald-700"><span class="w-3 h-3 rounded-full bg-emerald-600 inline-block"></span> WhatsApp / Telefon</span>
                                <span class="inline-flex items-center gap-1.5 text-rose-700"><span class="w-3 h-3 rounded-full bg-rose-600 inline-block"></span> Sipariş Adedi</span>
                            </div>
                        </template>
                    </div>
                    <span class="text-[11px] text-gray-400">Herhangi bir sütuna dokunarak detayları sabitleyin</span>
                </div>

                <!-- SVG Etkileşimli Grafik Alanı -->
                <div class="w-full overflow-x-auto pb-1">
                    <div class="min-w-[600px] relative select-none cursor-crosshair"
                         x-ref="chartWrap"
                         @mousemove="pickIndex($event)"
                         @click="pickIndex($event)"
                         x-html="chartSvg"></div>
                </div>

                <!-- Alt Özet Şeridi -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-2 border-t border-gray-100 text-xs">
                    <div class="bg-slate-50 rounded-2xl px-4 py-2.5 flex items-center justify-between">
                        <span class="text-gray-500 font-bold">Dönem Toplam Ciro:</span>
                        <strong class="text-gray-900 font-black" x-text="formatTry(periodTotals.revenue)"></strong>
                    </div>
                    <div class="bg-emerald-50/70 rounded-2xl px-4 py-2.5 flex items-center justify-between">
                        <span class="text-emerald-800 font-bold">Organik / Toplam Ziyaret:</span>
                        <strong class="text-emerald-900 font-black"><span x-text="periodTotals.organic"></span> / <span x-text="periodTotals.total"></span></strong>
                    </div>
                    <div class="bg-rose-50/70 rounded-2xl px-4 py-2.5 flex items-center justify-between">
                        <span class="text-rose-800 font-bold">En Yüksek Gün/Hafta:</span>
                        <strong class="text-rose-900 font-black" x-text="periodTotals.peakLabel"></strong>
                    </div>
                </div>
            </div>

            <script>
                function tbTrendChart(dailyData, weeklyData) {
                    return {
                        daily: Array.isArray(dailyData) ? dailyData : [],
                        weekly: Array.isArray(weeklyData) ? weeklyData : [],
                        range: 'daily',
                        metric: 'revenue',
                        hoverIndex: Math.max(0, (Array.isArray(dailyData) ? dailyData.length : 1) - 1),
                        padLeft: 76,
                        padRight: 28,
                        topY: 24,
                        baseY: 232,
                        width: 840,

                        get currentSeries() {
                            return this.range === 'weekly' ? this.weekly : this.daily;
                        },
                        setRange(nextRange) {
                            this.range = nextRange;
                            this.hoverIndex = Math.max(0, this.currentSeries.length - 1);
                        },
                        get activeRow() {
                            return this.currentSeries[this.hoverIndex] || this.currentSeries[this.currentSeries.length - 1] || null;
                        },
                        get colWidth() {
                            const count = Math.max(1, this.currentSeries.length);
                            return (this.width - this.padLeft - this.padRight) / count;
                        },
                        xPos(idx) {
                            const count = this.currentSeries.length;
                            if (count <= 1) return (this.padLeft + (this.width - this.padRight)) / 2;
                            return this.padLeft + (this.colWidth * idx) + (this.colWidth / 2);
                        },
                        barWidth(mode) {
                            const cw = this.colWidth;
                            if (mode === 'triple') return Math.max(6, Math.min(18, cw * 0.2));
                            return Math.max(10, Math.min(34, cw * 0.42));
                        },
                        get maxScale() {
                            const rows = this.currentSeries;
                            let rawMax = 0;
                            rows.forEach((r) => {
                                if (this.metric === 'revenue') rawMax = Math.max(rawMax, Number(r.revenue || 0));
                                else if (this.metric === 'traffic') rawMax = Math.max(rawMax, Number(r.total || 0), Number(r.organic || 0), Number(r.ads || 0));
                                else rawMax = Math.max(rawMax, Number(r.carts || 0), Number(r.contacts || 0), Number(r.orders || 0));
                            });
                            if (this.metric === 'revenue') {
                                if (rawMax <= 0) return 1000;
                                const unit = Math.max(250, Math.pow(10, Math.floor(Math.log10(rawMax))) / 4);
                                return Math.max(1000, Math.ceil((rawMax * 1.15) / (unit * 4)) * (unit * 4));
                            }
                            if (rawMax <= 0) return 4;
                            const step = rawMax <= 4 ? 1 : (rawMax <= 20 ? 2 : Math.ceil(rawMax / 8) * 2);
                            return Math.max(4, Math.ceil((rawMax * 1.15) / (step * 4)) * (step * 4));
                        },
                        get yTicks() {
                            const maxV = this.maxScale;
                            return [0, 0.25, 0.5, 0.75, 1].map((ratio) => {
                                const val = Math.round(maxV * ratio);
                                const y = this.baseY - ((this.baseY - this.topY) * ratio);
                                const label = this.metric === 'revenue' ? this.formatCompactTry(val) : String(val);
                                return { val, y, label };
                            });
                        },
                        points(field) {
                            const maxV = Math.max(1, this.maxScale);
                            const span = this.baseY - this.topY;
                            return this.currentSeries.map((r, idx) => {
                                const raw = Number(r[field] || 0);
                                const y = this.baseY - ((raw / maxV) * span);
                                return { x: this.xPos(idx), y, raw };
                            });
                        },
                        linePath(field) {
                            const pts = this.points(field);
                            if (pts.length === 0) return '';
                            if (pts.length === 1) return `M ${pts[0].x} ${pts[0].y}`;
                            let d = `M ${pts[0].x.toFixed(1)} ${pts[0].y.toFixed(1)}`;
                            for (let i = 1; i < pts.length; i++) {
                                const prev = pts[i - 1];
                                const cur = pts[i];
                                const cx = ((prev.x + cur.x) / 2).toFixed(1);
                                d += ` C ${cx} ${prev.y.toFixed(1)}, ${cx} ${cur.y.toFixed(1)}, ${cur.x.toFixed(1)} ${cur.y.toFixed(1)}`;
                            }
                            return d;
                        },
                        areaPath(field) {
                            const pts = this.points(field);
                            if (pts.length === 0) return '';
                            const line = this.linePath(field);
                            const last = pts[pts.length - 1];
                            const first = pts[0];
                            return `${line} L ${last.x.toFixed(1)} ${this.baseY} L ${first.x.toFixed(1)} ${this.baseY} Z`;
                        },
                        formatTry(val) {
                            return '₺' + Number(val || 0).toLocaleString('tr-TR', { maximumFractionDigits: 0 });
                        },
                        formatCompactTry(val) {
                            const n = Number(val || 0);
                            if (n >= 100000) return '₺' + (n / 1000).toFixed(0) + ' B';
                            return '₺' + Math.round(n).toLocaleString('tr-TR');
                        },
                        get periodTotals() {
                            let revenue = 0, total = 0, organic = 0, peakRev = -1, peakOrd = -1, peakLabel = '—';
                            this.currentSeries.forEach((r) => {
                                revenue += Number(r.revenue || 0);
                                total += Number(r.total || 0);
                                organic += Number(r.organic || 0);
                                const rev = Number(r.revenue || 0);
                                const ord = Number(r.orders || 0);
                                if (rev > peakRev || (rev === peakRev && ord > peakOrd)) {
                                    peakRev = rev;
                                    peakOrd = ord;
                                    peakLabel = `${r.label} (${this.formatTry(rev)})`;
                                }
                            });
                            return { revenue, total, organic, peakLabel };
                        },
                        esc(v) {
                            return String(v ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
                        },
                        pickIndex(e) {
                            const rect = this.$refs.chartWrap?.getBoundingClientRect();
                            if (!rect || rect.width <= 0 || this.currentSeries.length === 0) return;
                            const svgX = ((e.clientX - rect.left) / rect.width) * this.width;
                            let bestIdx = 0, bestDist = Infinity;
                            this.currentSeries.forEach((_, i) => {
                                const d = Math.abs(svgX - this.xPos(i));
                                if (d < bestDist) { bestDist = d; bestIdx = i; }
                            });
                            this.hoverIndex = bestIdx;
                        },
                        get chartSvg() {
                            const rows = this.currentSeries;
                            if (!rows.length) return '';
                            const hIdx = Math.min(rows.length - 1, Math.max(0, this.hoverIndex));
                            const parts = [];
                            parts.push(`<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ${this.width} 270" class="w-full h-[250px] sm:h-[270px]" role="img" aria-label="Haftalık ve günlük gidişat grafiği">`);
                            parts.push(`<defs>
                                <linearGradient id="tbRevFill" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" stop-color="#e11d48" stop-opacity="0.22"/><stop offset="100%" stop-color="#e11d48" stop-opacity="0.01"/></linearGradient>
                                <linearGradient id="tbOrgFill" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" stop-color="#059669" stop-opacity="0.20"/><stop offset="100%" stop-color="#059669" stop-opacity="0.01"/></linearGradient>
                            </defs>`);

                            this.yTicks.forEach((t) => {
                                parts.push(`<line x1="68" y1="${t.y.toFixed(1)}" x2="820" y2="${t.y.toFixed(1)}" stroke="${t.val === 0 ? '#cbd5e1' : '#e2e8f0'}" stroke-width="1" ${t.val === 0 ? '' : 'stroke-dasharray="4 4"'} />`);
                                parts.push(`<text x="60" y="${(t.y + 4).toFixed(1)}" text-anchor="end" font-size="11" font-weight="700" fill="#64748b">${this.esc(t.label)}</text>`);
                            });

                            const activeX = this.xPos(hIdx).toFixed(1);
                            parts.push(`<line x1="${activeX}" y1="16" x2="${activeX}" y2="${this.baseY}" stroke="#0f172a" stroke-opacity="0.16" stroke-width="1.5" stroke-dasharray="3 3" />`);

                            if (this.metric === 'revenue') {
                                const pts = this.points('revenue');
                                const bw = this.barWidth('single');
                                parts.push(`<path d="${this.areaPath('revenue')}" fill="url(#tbRevFill)" />`);
                                pts.forEach((pt, idx) => {
                                    const bh = Math.max(0, this.baseY - pt.y);
                                    const fill = idx === hIdx ? '#be123c' : '#fda4af';
                                    parts.push(`<rect x="${(pt.x - bw / 2).toFixed(1)}" y="${pt.y.toFixed(1)}" width="${bw.toFixed(1)}" height="${bh.toFixed(1)}" rx="5" fill="${fill}" fill-opacity="${idx === hIdx ? '0.65' : '0.40'}" />`);
                                });
                                parts.push(`<path d="${this.linePath('revenue')}" fill="none" stroke="#e11d48" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" />`);
                                pts.forEach((pt, idx) => {
                                    const r = idx === hIdx ? 6.5 : 4.2;
                                    parts.push(`<circle cx="${pt.x.toFixed(1)}" cy="${pt.y.toFixed(1)}" r="${r}" fill="#e11d48" stroke="#ffffff" stroke-width="2" />`);
                                    if (pt.raw > 0) {
                                        parts.push(`<text x="${pt.x.toFixed(1)}" y="${Math.max(14, pt.y - 11).toFixed(1)}" text-anchor="middle" font-size="11" font-weight="800" fill="#9f1239">${this.esc(this.formatCompactTry(pt.raw))}</text>`);
                                    }
                                });
                            } else if (this.metric === 'traffic') {
                                parts.push(`<path d="${this.areaPath('organic')}" fill="url(#tbOrgFill)" />`);
                                parts.push(`<path d="${this.linePath('total')}" fill="none" stroke="#475569" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" />`);
                                parts.push(`<path d="${this.linePath('organic')}" fill="none" stroke="#059669" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" />`);
                                parts.push(`<path d="${this.linePath('ads')}" fill="none" stroke="#d97706" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" stroke-dasharray="5 3" />`);
                                const pTot = this.points('total'), pOrg = this.points('organic'), pAds = this.points('ads');
                                rows.forEach((_, idx) => {
                                    const isH = idx === hIdx;
                                    parts.push(`<circle cx="${pTot[idx].x.toFixed(1)}" cy="${pTot[idx].y.toFixed(1)}" r="${isH ? 5.5 : 3.5}" fill="#475569" stroke="#fff" stroke-width="1.5" />`);
                                    parts.push(`<circle cx="${pOrg[idx].x.toFixed(1)}" cy="${pOrg[idx].y.toFixed(1)}" r="${isH ? 6.5 : 4}" fill="#059669" stroke="#fff" stroke-width="2" />`);
                                    parts.push(`<circle cx="${pAds[idx].x.toFixed(1)}" cy="${pAds[idx].y.toFixed(1)}" r="${isH ? 5.5 : 3.5}" fill="#d97706" stroke="#fff" stroke-width="1.5" />`);
                                    const topVal = Math.max(pTot[idx].raw, pOrg[idx].raw, pAds[idx].raw);
                                    if (topVal > 0 && (isH || rows.length <= 14)) {
                                        const topY = Math.min(pTot[idx].y, pOrg[idx].y, pAds[idx].y);
                                        parts.push(`<text x="${pTot[idx].x.toFixed(1)}" y="${Math.max(14, topY - 10).toFixed(1)}" text-anchor="middle" font-size="10.5" font-weight="800" fill="#1e293b">${topVal}</text>`);
                                    }
                                });
                            } else {
                                const pC = this.points('carts'), pCo = this.points('contacts'), pO = this.points('orders');
                                const bw = this.barWidth('triple');
                                rows.forEach((_, idx) => {
                                    const cx = pC[idx].x;
                                    const h1 = Math.max(0, this.baseY - pC[idx].y);
                                    const h2 = Math.max(0, this.baseY - pCo[idx].y);
                                    const h3 = Math.max(0, this.baseY - pO[idx].y);
                                    parts.push(`<rect x="${(cx - bw * 1.5 - 2).toFixed(1)}" y="${pC[idx].y.toFixed(1)}" width="${bw.toFixed(1)}" height="${h1.toFixed(1)}" rx="3" fill="#2563eb" />`);
                                    parts.push(`<rect x="${(cx - bw * 0.5).toFixed(1)}" y="${pCo[idx].y.toFixed(1)}" width="${bw.toFixed(1)}" height="${h2.toFixed(1)}" rx="3" fill="#059669" />`);
                                    parts.push(`<rect x="${(cx + bw * 0.5 + 2).toFixed(1)}" y="${pO[idx].y.toFixed(1)}" width="${bw.toFixed(1)}" height="${h3.toFixed(1)}" rx="3" fill="#e11d48" />`);
                                    if (pO[idx].raw > 0) {
                                        parts.push(`<text x="${(cx + bw + 2).toFixed(1)}" y="${Math.max(14, pO[idx].y - 7).toFixed(1)}" text-anchor="middle" font-size="10.5" font-weight="800" fill="#be123c">${pO[idx].raw}</text>`);
                                    }
                                });
                            }

                            rows.forEach((row, idx) => {
                                if (rows.length > 16 && idx % 2 === 1 && idx !== rows.length - 1 && idx !== hIdx) return;
                                const isH = idx === hIdx;
                                parts.push(`<text x="${this.xPos(idx).toFixed(1)}" y="${this.baseY + 20}" text-anchor="middle" font-size="11" font-weight="${isH ? '800' : '600'}" fill="${isH ? '#0f172a' : '#64748b'}">${this.esc(row.label)}</text>`);
                            });

                            parts.push('</svg>');
                            return parts.join('');
                        }
                    };
                }
            </script>

            <!-- 3. ORGANİK GİRİŞ NEDİR & HANGİ SAYFALAR ORGANİK ÇEKİYOR -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                <div class="lg:col-span-5 bg-emerald-50/60 border border-emerald-200 rounded-3xl p-6 space-y-4">
                    <h3 class="text-base font-black text-emerald-950 flex items-center gap-2">
                        <i class="fas fa-seedling text-emerald-600"></i> Organik Giriş Nedir &amp; Nasıl Artar?
                    </h3>
                    <div class="space-y-3 text-xs text-emerald-950 leading-relaxed">
                        <div class="bg-white rounded-2xl p-4 border border-emerald-100">
                            <strong>1. Organik Giriş Nedir?</strong><br>
                            Bir müşteri Google'da <em>"esenyurt çiçek gönder"</em> veya <em>"kırmızı gül buketi"</em> yazıp <strong>"Sponsorlu" olmayan normal arama sonucuna</strong> tıkladığında <strong>Organik Giriş</strong> sayılır. Tıklama başı maliyet 0 TL'dir.
                        </div>
                        <div class="bg-white rounded-2xl p-4 border border-emerald-100">
                            <strong>2. Şu An Nasıl Durumdayız?</strong><br>
                            Son {{ $days }} günde <strong>{{ $curMetrics['organic_sessions'] }} organik oturum</strong> alındı
                            (önceki dönem: {{ $prevMetrics['organic_sessions'] }} —
                            <span class="font-black {{ $comparisons['organic_sessions']['is_positive'] ? 'text-emerald-700' : 'text-rose-700' }}">
                                {{ $comparisons['organic_sessions']['pct'] > 0 ? '+' : '' }}{{ $comparisons['organic_sessions']['pct'] }}%
                            </span>).
                        </div>
                        <div class="bg-white rounded-2xl p-4 border border-emerald-100">
                            <strong>3. Organiği Hızlı Büyütme Yöntemleri:</strong>
                            <ul class="list-disc list-inside mt-1 space-y-1 text-gray-700">
                                <li>Google Search Console'a <strong>sitemap.xml</strong> ekleyin (SEO sayfasında link hazır).</li>
                                <li>Gerçek müşteri yorumlarını (<a href="{{ route('admin.reviews.index') }}" class="underline font-bold text-emerald-700">Google Yorumları</a>) güncel tutun.</li>
                                <li>Her hafta 1-2 bilgilendirici <a href="{{ route('admin.posts.index') }}" class="underline font-bold text-emerald-700">Çiçek Rehberi Yazısı</a> yayınlayın.</li>
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- Sağ: Kanallar + Organik Giriş Alan Sayfalar -->
                <div class="lg:col-span-7 space-y-6">
                    <div class="bg-white rounded-3xl p-6 border border-gray-200/80 shadow-xs space-y-4">
                        <h3 class="text-base font-black text-gray-900 flex items-center gap-2">
                            <i class="fas fa-sitemap text-purple-600"></i> Ziyaretçiler Nereden Geldi? (Kanal Kırılımı)
                        </h3>
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-xs">
                                <thead>
                                    <tr class="border-b border-gray-100 text-[11px] font-black text-gray-400 uppercase">
                                        <th class="py-2 pr-3">Kanal</th>
                                        <th class="py-2 px-2">Oturum</th>
                                        <th class="py-2 px-2">Sepet</th>
                                        <th class="py-2 px-2">WA/Tel</th>
                                        <th class="py-2 px-2">Sipariş</th>
                                        <th class="py-2 pl-2 text-right">Ciro</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    @forelse($channelRows as $ch)
                                        <tr>
                                            <td class="py-2.5 pr-3 font-bold text-gray-900">{{ $ch['label'] }}</td>
                                            <td class="py-2.5 px-2 font-black">{{ $ch['sessions'] }}</td>
                                            <td class="py-2.5 px-2">{{ $ch['carts'] }}</td>
                                            <td class="py-2.5 px-2">{{ $ch['contacts'] }}</td>
                                            <td class="py-2.5 px-2 font-black text-emerald-700">{{ $ch['orders'] }} (%{{ $ch['conversion_rate'] }})</td>
                                            <td class="py-2.5 pl-2 text-right font-black">₺{{ number_format($ch['revenue'], 0, ',', '.') }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="py-6 text-center text-gray-400">Henüz trafik verisi birikmedi. Ziyaretçiler geldikçe kanallar otomatik ayrışacak.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="bg-white rounded-3xl p-6 border border-gray-200/80 shadow-xs space-y-4">
                        <h3 class="text-base font-black text-gray-900 flex items-center gap-2">
                            <i class="fab fa-google text-emerald-600"></i> Organik Arama ile En Çok Giriş Alan Sayfalar
                        </h3>
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-xs">
                                <thead>
                                    <tr class="border-b border-gray-100 text-[11px] font-black text-gray-400 uppercase">
                                        <th class="py-2 pr-3">Sayfa Adresi</th>
                                        <th class="py-2 px-2 text-right">Organik Oturum</th>
                                        <th class="py-2 pl-2 text-right">Görüntüleme</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    @forelse($topOrganicPages as $op)
                                        <tr>
                                            <td class="py-2 pr-3 font-mono text-gray-800">{{ $op['path'] }}</td>
                                            <td class="py-2 px-2 text-right font-black text-emerald-700">{{ $op['sessions'] }}</td>
                                            <td class="py-2 pl-2 text-right text-gray-600">{{ $op['views'] }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="3" class="py-5 text-center text-gray-400">Bu dönem henüz Google/Yandex organik inişi kaydedilmedi.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 4. EN ÇOK İNCELENEN ÜRÜNLER & CİHAZ DAĞILIMI -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                <div class="lg:col-span-8 bg-white rounded-3xl p-6 border border-gray-200/80 shadow-xs space-y-4">
                    <div>
                        <h3 class="text-base font-black text-gray-900 flex items-center gap-2">
                            <i class="fas fa-spa text-rose-600"></i> Hangi Çiçeklere Bakıldı, Hangisi Sepete Girdi?
                        </h3>
                        <p class="text-[11px] text-gray-500 mt-0.5">Bir ürüne çok bakılıp az sepete ekleniyorsa (%5 altı) fotoğrafını, başlığını veya fiyatını iyileştirmek işe yarar.</p>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead>
                                <tr class="border-b border-gray-100 text-[11px] font-black text-gray-400 uppercase">
                                    <th class="py-2 pr-3">Ürün</th>
                                    <th class="py-2 px-2 text-right">İnceleme</th>
                                    <th class="py-2 px-2 text-right">Sepet</th>
                                    <th class="py-2 pl-2 text-right">Sepete Atma %</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @forelse($productInterest as $row)
                                    <tr>
                                        <td class="py-2.5 pr-3">
                                            <a href="{{ route('admin.products.edit', $row['product']->id) }}" class="font-bold text-blue-700 hover:underline">
                                                {{ $row['product']->name }}
                                            </a>
                                        </td>
                                        <td class="py-2.5 px-2 text-right font-bold">{{ $row['views'] }}</td>
                                        <td class="py-2.5 px-2 text-right font-black text-emerald-700">{{ $row['carts'] }}</td>
                                        <td class="py-2.5 pl-2 text-right font-black">%{{ $row['cart_rate'] }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="py-5 text-center text-gray-400">Henüz ürün bazlı inceleme/sepet kaydı oluşmadı.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="lg:col-span-4 bg-white rounded-3xl p-6 border border-gray-200/80 shadow-xs space-y-4">
                    <h3 class="text-base font-black text-gray-900 flex items-center gap-2">
                        <i class="fas fa-mobile-alt text-indigo-600"></i> Cihaz Dağılımı
                    </h3>
                    <div class="space-y-3">
                        @foreach($deviceBreakdown as $dev)
                            <div class="space-y-1">
                                <div class="flex justify-between text-xs font-bold">
                                    <span>{{ $dev['label'] }}</span>
                                    <span>{{ $dev['sessions'] }} (%{{ $dev['pct'] }})</span>
                                </div>
                                <div class="w-full h-2.5 bg-gray-100 rounded-full overflow-hidden">
                                    <div class="h-full bg-indigo-600 rounded-full" style="width: {{ min(100, $dev['pct']) }}%"></div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <p class="text-[11px] text-gray-500 leading-relaxed pt-2 border-t border-gray-100">
                        Türkiye'de çiçek siparişlerinin yaklaşık %80'i mobilden gelir. Mobil hız skorumuzun yüksek olması reklam dönüşüm maliyetinizi doğrudan düşürür.
                    </p>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
