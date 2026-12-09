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

            <!-- 2. HAFTALIK & GÜNLÜK TREND GRAFİĞİ -->
            <div class="bg-white rounded-3xl p-6 border border-gray-200/80 shadow-xs space-y-5"
                 x-data="{ chartTab: 'weekly' }">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-gray-100 pb-4">
                    <div>
                        <h3 class="text-base font-black text-gray-900 flex items-center gap-2">
                            <i class="fas fa-chart-bar text-blue-600"></i> Haftalık &amp; Günlük Gidişat Grafiği
                        </h3>
                        <p class="text-xs text-gray-500 mt-0.5">
                            Toplam ziyaret, ücretsiz Google organik girişi, reklam tıklamaları ve gerçek sipariş eğilimini yan yana kıyaslayın.
                        </p>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <button type="button" @click="chartTab = 'weekly'"
                                class="px-3.5 py-1.5 rounded-xl text-xs font-black transition cursor-pointer whitespace-nowrap shrink-0"
                                :class="chartTab === 'weekly' ? 'bg-gray-900 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'">
                            Son 4 Hafta
                        </button>
                        <button type="button" @click="chartTab = 'daily'"
                                class="px-3.5 py-1.5 rounded-xl text-xs font-black transition cursor-pointer whitespace-nowrap shrink-0"
                                :class="chartTab === 'daily' ? 'bg-gray-900 text-white' : 'bg-gray-100 text-gray-700 hover:bg-gray-200'">
                            Günlük ({{ count($dailyChart) }} Gün)
                        </button>
                    </div>
                </div>

                <!-- Legend -->
                <div class="flex flex-wrap items-center gap-4 text-[11px] font-bold">
                    <span class="inline-flex items-center gap-1.5 text-slate-700"><span class="w-3 h-3 rounded bg-slate-300 inline-block"></span> Toplam Oturum</span>
                    <span class="inline-flex items-center gap-1.5 text-emerald-800"><span class="w-3 h-3 rounded bg-emerald-500 inline-block"></span> Organik (Ücretsiz)</span>
                    <span class="inline-flex items-center gap-1.5 text-amber-800"><span class="w-3 h-3 rounded bg-amber-500 inline-block"></span> Reklam (Ads/Meta)</span>
                    <span class="inline-flex items-center gap-1.5 text-rose-700"><span class="w-3 h-3 rounded bg-rose-600 inline-block"></span> Sipariş Adedi</span>
                </div>

                <!-- Weekly 4-Bar Chart -->
                @php
                    $maxWeeklyVal = max(1, collect($weeklyChart)->max(fn ($w) => max($w['total'], $w['orders'])));
                    $maxDailyVal = max(1, collect($dailyChart)->max(fn ($d) => max($d['total'], $d['orders'])));
                @endphp
                <div x-show="chartTab === 'weekly'" class="grid grid-cols-1 sm:grid-cols-4 gap-4 items-end pt-2">
                    @foreach($weeklyChart as $wk)
                        <div class="bg-slate-50 rounded-2xl p-4 border border-slate-200/70 space-y-3">
                            <div class="h-36 flex items-end justify-center gap-2 border-b border-slate-200 pb-2">
                                <div class="w-6 rounded-t-lg bg-slate-300 transition-all" title="Toplam: {{ $wk['total'] }}"
                                     style="height: {{ max(6, round(($wk['total'] / $maxWeeklyVal) * 100)) }}%"></div>
                                <div class="w-6 rounded-t-lg bg-emerald-500 transition-all" title="Organik: {{ $wk['organic'] }}"
                                     style="height: {{ max(6, round(($wk['organic'] / $maxWeeklyVal) * 100)) }}%"></div>
                                <div class="w-6 rounded-t-lg bg-amber-500 transition-all" title="Reklam: {{ $wk['ads'] }}"
                                     style="height: {{ max(6, round(($wk['ads'] / $maxWeeklyVal) * 100)) }}%"></div>
                                <div class="w-6 rounded-t-lg bg-rose-600 transition-all" title="Sipariş: {{ $wk['orders'] }}"
                                     style="height: {{ max(6, round(($wk['orders'] / $maxWeeklyVal) * 100)) }}%"></div>
                            </div>
                            <div class="text-center">
                                <div class="text-xs font-black text-gray-900">{{ $wk['label'] }}</div>
                                <div class="text-[10px] text-gray-500">{{ $wk['range'] }}</div>
                            </div>
                            <div class="grid grid-cols-2 gap-1.5 text-[11px] pt-1 border-t border-slate-200/70">
                                <div>Ziyaret: <strong>{{ $wk['total'] }}</strong></div>
                                <div class="text-emerald-700">Organik: <strong>{{ $wk['organic'] }}</strong></div>
                                <div class="text-amber-700">Reklam: <strong>{{ $wk['ads'] }}</strong></div>
                                <div class="text-rose-700">Sipariş: <strong>{{ $wk['orders'] }}</strong></div>
                            </div>
                            <div class="text-center text-xs font-black text-gray-900 bg-white py-1 rounded-xl border border-slate-200">
                                ₺{{ number_format($wk['revenue'], 0, ',', '.') }} Ciro
                            </div>
                        </div>
                    @endforeach
                </div>

                <!-- Daily Scrollable Bar Chart -->
                <div x-show="chartTab === 'daily'" x-cloak class="overflow-x-auto pb-2">
                    <div class="min-w-[680px] flex items-end gap-2 h-52 pt-4 px-2 border-b border-gray-200">
                        @foreach($dailyChart as $dy)
                            <div class="flex-1 flex flex-col items-center gap-1.5">
                                <div class="w-full h-36 flex items-end justify-center gap-0.5">
                                    <div class="w-2.5 rounded-t bg-slate-300" title="Toplam {{ $dy['total'] }}"
                                         style="height: {{ max(4, round(($dy['total'] / $maxDailyVal) * 100)) }}%"></div>
                                    <div class="w-2.5 rounded-t bg-emerald-500" title="Organik {{ $dy['organic'] }}"
                                         style="height: {{ max(4, round(($dy['organic'] / $maxDailyVal) * 100)) }}%"></div>
                                    <div class="w-2.5 rounded-t bg-amber-500" title="Reklam {{ $dy['ads'] }}"
                                         style="height: {{ max(4, round(($dy['ads'] / $maxDailyVal) * 100)) }}%"></div>
                                    <div class="w-2.5 rounded-t bg-rose-600" title="Sipariş {{ $dy['orders'] }}"
                                         style="height: {{ max(4, round(($dy['orders'] / $maxDailyVal) * 100)) }}%"></div>
                                </div>
                                <div class="text-[10px] font-bold text-gray-600 whitespace-nowrap">{{ $dy['label'] }}</div>
                                <div class="text-[10px] font-black text-rose-700">{{ $dy['orders'] }} sip.</div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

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
