<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="font-black text-xl text-gray-800 leading-tight flex items-center gap-2">
                <i class="fas fa-bullhorn text-amber-600"></i> Google Ads &amp; Reklam Kâr Merkezi
            </h2>
            <p class="text-xs text-gray-500 mt-0.5 truncate">Reklam tıklamaları, şüpheli trafik uyarısı ve net ROAS kontrolü</p>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <!-- Dönem Seçici -->
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="text-xs text-gray-600 font-medium">
                    Google panelinin karmaşasına takılmadan: Reklamdan kim tıkladı, ne yaptı, boşa giden veya şüpheli tıklama var mı ve kaç TL net kâr kaldı görün.
                </p>
                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    @foreach([7 => 'Son 7 Gün', 14 => 'Son 14 Gün', 30 => 'Son 30 Gün', 90 => 'Son 90 Gün'] as $dVal => $dLabel)
                        <a href="{{ route('admin.marketing.ads', ['days' => $dVal]) }}"
                           class="px-3.5 py-1.5 rounded-2xl text-xs font-black border transition whitespace-nowrap {{ $days === $dVal ? 'bg-gray-900 text-white border-gray-900 shadow-sm' : 'bg-white text-gray-700 border-gray-200 hover:bg-gray-50' }}">
                            {{ $dLabel }}
                        </a>
                    @endforeach
                </div>
            </div>

            @if(session('success'))
                <div class="bg-emerald-50 border-l-4 border-emerald-500 p-4 text-emerald-800 rounded-r-2xl shadow-xs text-sm font-bold flex items-center gap-2">
                    <i class="fas fa-check-circle text-emerald-600"></i>
                    {{ session('success') }}
                </div>
            @endif

            @if($errors->any())
                <div class="bg-rose-50 border-l-4 border-rose-500 p-4 text-rose-800 rounded-r-2xl shadow-xs text-xs font-bold">
                    {{ $errors->first() }}
                </div>
            @endif

            <!-- 1. REKLAM DURUMU HIZLI ÖZET KARTLARI -->
            <div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
                <div class="bg-white p-5 rounded-3xl border border-gray-200/80 shadow-xs">
                    <div class="text-[11px] font-bold text-gray-400 uppercase">Reklam Tıklaması (Oturum)</div>
                    <div class="text-3xl font-black text-gray-900 mt-1">{{ number_format($adSummary['clicks']) }}</div>
                    <div class="text-[11px] text-emerald-700 font-bold mt-1">{{ $adSummary['engaged_clicks'] }} ilgili gezinme</div>
                </div>

                <div class="bg-white p-5 rounded-3xl border border-rose-200 shadow-xs">
                    <div class="text-[11px] font-bold text-rose-500 uppercase">Boşa / Şüpheli Tıklama</div>
                    <div class="text-3xl font-black text-rose-700 mt-1">{{ number_format($adSummary['bounce_clicks']) }}</div>
                    <div class="text-[11px] text-gray-600 font-bold mt-1">
                        Hemen çıkan • <span class="text-rose-700">{{ $adSummary['repeat_clicks'] }} tekrar eden IP</span>
                    </div>
                </div>

                <div class="bg-white p-5 rounded-3xl border border-blue-200 shadow-xs">
                    <div class="text-[11px] font-bold text-blue-500 uppercase">Reklam Niyeti (Sepet/WA)</div>
                    <div class="text-3xl font-black text-blue-900 mt-1">{{ number_format($adSummary['cart_intents'] + $adSummary['contact_intents']) }}</div>
                    <div class="text-[11px] text-gray-600 font-bold mt-1">{{ $adSummary['cart_intents'] }} sepet • {{ $adSummary['contact_intents'] }} WA/Tel</div>
                </div>

                <div class="bg-white p-5 rounded-3xl border border-emerald-200 shadow-xs">
                    <div class="text-[11px] font-bold text-emerald-600 uppercase">Reklamdan Sipariş &amp; Ciro</div>
                    <div class="text-3xl font-black text-emerald-800 mt-1">₺{{ number_format($adSummary['revenue'], 0, ',', '.') }}</div>
                    <div class="text-[11px] text-gray-600 font-bold mt-1">{{ $adSummary['orders_count'] }} sipariş</div>
                </div>

                <div class="bg-white p-5 rounded-3xl border border-amber-200 shadow-xs">
                    <div class="text-[11px] font-bold text-amber-600 uppercase">Net Reklam Kârı / ROAS</div>
                    <div class="text-3xl font-black {{ $adSummary['gross_profit'] >= 0 ? 'text-emerald-700' : 'text-rose-700' }} mt-1">
                        ₺{{ number_format($adSummary['gross_profit'], 0, ',', '.') }}
                    </div>
                    <div class="text-[11px] text-gray-600 font-bold mt-1">
                        Harcama: ₺{{ number_format($adSummary['total_spend'], 0, ',', '.') }}
                        @if($adSummary['roas'] !== null)
                            • ROAS: <strong>{{ $adSummary['roas'] }}x</strong>
                        @endif
                    </div>
                </div>
            </div>

            <!-- 2. GOOGLE'IN PARA TUZAĞINA DÜŞMEDEN KENDİ LEHİMİZE ADS REHBERİ -->
            <div class="bg-amber-50/70 rounded-3xl p-6 border border-amber-200 space-y-5">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-amber-200/80 pb-3">
                    <div>
                        <h3 class="text-base font-black text-amber-950 flex items-center gap-2">
                            <i class="fas fa-shield-alt text-amber-600"></i> Google Ads'i Kendi Faydamıza Kullanma Rehberi (Bütçe Koruma Ayarları)
                        </h3>
                        <p class="text-xs text-amber-900 mt-0.5">
                            Google Ads paneli varsayılan olarak "tüm ayarları açık" başlatır ve bütçeyi hızlı tüketir. Aşağıdaki 5 adımı uygulayın:
                        </p>
                    </div>
                    <a href="{{ route('admin.marketing.seo') }}" class="px-3.5 py-2 rounded-2xl bg-white border border-amber-300 text-amber-900 text-xs font-black shrink-0">
                        <i class="fas fa-tags mr-1"></i> Dönüşüm Etiketlerini Kontrol Et
                    </a>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 text-xs">
                    <div class="bg-white rounded-2xl p-4 border border-amber-100 space-y-1">
                        <div class="font-black text-rose-700">1. "Arama Ağı Ortakları" ve "Görüntülü Ağ"ı Kapat</div>
                        <p class="text-gray-700 leading-relaxed">Kampanya Ayarları &gt; Ağlar bölümünde iki kutucuğu da kaldırın. Aksi halde paranız oyun içi reklam ve alakasız yan sitelerde boşa gider.</p>
                    </div>
                    <div class="bg-white rounded-2xl p-4 border border-amber-100 space-y-1">
                        <div class="font-black text-rose-700">2. Konum: "Yalnızca Bulunan Kişiler" Seç</div>
                        <p class="text-gray-700 leading-relaxed">Konum seçeneklerinde varsayılan "Bulunan veya ilgi gösteren" seçilidir. Mutlaka <strong>"Bulunan Kişiler"</strong> yapın (aksi halde başka illerden boş tıklama gelir).</p>
                    </div>
                    <div class="bg-white rounded-2xl p-4 border border-amber-100 space-y-1">
                        <div class="font-black text-rose-700">3. "Otomatik Uygulama" Önerilerini Kapat</div>
                        <p class="text-gray-700 leading-relaxed">Google öneri sekmesindeki otomatik uygulamalar açıksa kelimelerinizi gizlice Geniş Eşleme yapıp bütçeyi katlar. Tümünü kapatın.</p>
                    </div>
                    <div class="bg-white rounded-2xl p-4 border border-amber-100 space-y-1">
                        <div class="font-black text-emerald-800">4. Sadece "Satın Alma + WA/Telefon" Ölç</div>
                        <p class="text-gray-700 leading-relaxed">Google'a "Sayfa Görüntüleme" hedeflerseniz sadece tıklayan ama almayan kişileri getirir. Sadece <strong>Satın Alma (Purchase)</strong> ve <strong>WhatsApp/Arama</strong>'yı Birincil hedef yapın.</p>
                    </div>
                    @php
                        $negWordsString = implode("\n", $searchAdsKit['negative_keywords'] ?? []);
                    @endphp
                    <div class="bg-white rounded-2xl p-4 border border-amber-100 space-y-1 md:col-span-2"
                         x-data="{ copiedNeg: false, negWords: @js($negWordsString) }">
                        <div class="flex items-center justify-between gap-2">
                            <div class="font-black text-gray-900">5. Hazır Çiçekçi Negatif Anahtar Kelime Listesi (Boş Tıklama Önleyici)</div>
                            <button type="button"
                                    @click="navigator.clipboard?.writeText(negWords); copiedNeg = true; setTimeout(() => copiedNeg = false, 2000)"
                                    class="px-2.5 py-1 rounded-xl bg-gray-900 text-white text-[10px] font-black cursor-pointer shrink-0">
                                <span x-text="copiedNeg ? 'Kopyalandı ✓' : 'Listeyi Kopyala ({{ count($searchAdsKit['negative_keywords'] ?? []) }})'"></span>
                            </button>
                        </div>
                        <p class="text-gray-600 text-[11px] font-mono bg-gray-50 p-2 rounded-xl border border-gray-100 leading-relaxed">
                            {{ implode(', ', $searchAdsKit['negative_keywords'] ?? []) }}
                        </p>
                    </div>
                </div>
            </div>

            <!-- 3. CANLI REKLAM TIKLAMALARI & KAMPANYA PERFORMANSI -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                <div class="lg:col-span-5 bg-white rounded-3xl p-6 border border-gray-200/80 shadow-xs space-y-4">
                    <h3 class="text-base font-black text-gray-900 flex items-center gap-2">
                        <i class="fas fa-layer-group text-blue-600"></i> Kampanya Bazlı Sonuçlar
                    </h3>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead>
                                <tr class="border-b border-gray-100 text-[11px] font-black text-gray-400 uppercase">
                                    <th class="py-2 pr-2">Kampanya (utm_campaign)</th>
                                    <th class="py-2 px-1.5 text-right">Tık</th>
                                    <th class="py-2 px-1.5 text-right">Sepet/WA</th>
                                    <th class="py-2 px-1.5 text-right">Sip.</th>
                                    <th class="py-2 pl-1.5 text-right">Ciro</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @forelse($campaigns as $camp)
                                    <tr>
                                        <td class="py-2.5 pr-2 font-bold text-gray-900">
                                            {{ $camp['campaign'] }}
                                            @if($camp['repeats'] > 0)
                                                <span class="block text-[10px] text-rose-600">{{ $camp['repeats'] }} tekrarlayan IP tıkı</span>
                                            @endif
                                        </td>
                                        <td class="py-2.5 px-1.5 text-right font-bold">{{ $camp['clicks'] }}</td>
                                        <td class="py-2.5 px-1.5 text-right">{{ $camp['carts'] + $camp['contacts'] }}</td>
                                        <td class="py-2.5 px-1.5 text-right font-black text-emerald-700">{{ $camp['purchases'] }}</td>
                                        <td class="py-2.5 pl-1.5 text-right font-black">₺{{ number_format($camp['revenue'], 0, ',', '.') }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="py-6 text-center text-gray-400">Henüz reklam tıklaması (`gclid` veya `utm_medium=cpc`) kaydedilmedi.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="lg:col-span-7 bg-white rounded-3xl p-6 border border-gray-200/80 shadow-xs space-y-4">
                    <div>
                        <h3 class="text-base font-black text-gray-900 flex items-center gap-2">
                            <i class="fas fa-mouse-pointer text-rose-600"></i> Son Reklam Tıklamaları &amp; Ziyaretçi Ne Yaptı?
                        </h3>
                        <p class="text-[11px] text-gray-500 mt-0.5">Reklam linkinizden inen her oturumun cihazı, baktığı sayfa ve sepet/WhatsApp/sipariş sonucu.</p>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead>
                                <tr class="border-b border-gray-100 text-[11px] font-black text-gray-400 uppercase">
                                    <th class="py-2 pr-2">Saat</th>
                                    <th class="py-2 px-2">Kaynak / Kampanya</th>
                                    <th class="py-2 px-2">İniş Sayfası</th>
                                    <th class="py-2 pl-2 text-right">Durum</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @forelse($recentClicks as $clk)
                                    <tr>
                                        <td class="py-2.5 pr-2 whitespace-nowrap text-gray-600">
                                            {{ $clk['created_at']->format('d.m H:i') }}
                                            <span class="block text-[10px] text-gray-400 uppercase">{{ $clk['device_type'] }}</span>
                                        </td>
                                        <td class="py-2.5 px-2">
                                            <div class="font-bold text-gray-900">
                                                {{ $clk['utm_source'] }} / {{ $clk['utm_medium'] }}
                                                @if($clk['gclid'])
                                                    <span class="px-1.5 py-0.5 rounded bg-blue-50 text-blue-700 text-[9px] font-black">GCLID</span>
                                                @endif
                                                @if($clk['is_repeat'])
                                                    <span class="px-1.5 py-0.5 rounded bg-rose-100 text-rose-800 text-[9px] font-black">Tekrarlayan IP</span>
                                                @endif
                                            </div>
                                            <div class="text-[10px] text-gray-500">
                                                {{ $clk['utm_campaign'] }} @if($clk['utm_term']) • Kelime: <strong>{{ $clk['utm_term'] }}</strong> @endif
                                            </div>
                                        </td>
                                        <td class="py-2.5 px-2 font-mono text-[11px] text-gray-700">{{ $clk['path'] }}</td>
                                        <td class="py-2.5 pl-2 text-right whitespace-nowrap">
                                            @if($clk['has_purchase'])
                                                <span class="px-2 py-1 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-black">
                                                    Sipariş ₺{{ number_format($clk['purchase_value'], 0, ',', '.') }}
                                                </span>
                                            @elseif($clk['has_checkout'] || $clk['has_cart'])
                                                <span class="px-2 py-1 rounded-full bg-blue-100 text-blue-800 text-[10px] font-black">
                                                    {{ $clk['has_checkout'] ? 'Ödemeye Geçti' : 'Sepete Ekledi' }}
                                                </span>
                                            @elseif($clk['has_contact'])
                                                <span class="px-2 py-1 rounded-full bg-emerald-50 text-emerald-700 text-[10px] font-black">
                                                    WA / Telefon Tıkladı
                                                </span>
                                            @elseif($clk['has_product'])
                                                <span class="px-2 py-1 rounded-full bg-slate-100 text-slate-700 text-[10px] font-bold">
                                                    Ürün İnceledi ({{ $clk['events_count'] }} adım)
                                                </span>
                                            @else
                                                <span class="px-2 py-1 rounded-full bg-rose-50 text-rose-700 text-[10px] font-bold">
                                                    Hemen Çıktı (Tek Sayfa)
                                                </span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="py-6 text-center text-gray-400">Reklam tıklaması geldiğinde her tıklamanın sepet ve sipariş yolculuğu burada canlı görünecektir.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- 4. REKLAM HARCAMA GİRİŞİ & KAMPANYA UTM LİNK OLUŞTURUCU -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                <div class="lg:col-span-6 bg-white rounded-3xl p-6 border border-gray-200/80 shadow-xs space-y-4">
                    <div>
                        <h3 class="text-base font-black text-gray-900 flex items-center gap-2">
                            <i class="fas fa-wallet text-emerald-600"></i> Reklam Harcamanı Gir (Gerçek Kâr Hesapla)
                        </h3>
                        <p class="text-[11px] text-gray-500 mt-0.5">Google Ads faturanızdaki veya günlük bütçenizdeki harcamayı girin; sistem sipariş geliri ve çiçek maliyeti ile net kârı çıkarsın.</p>
                    </div>

                    <form method="POST" action="{{ route('admin.marketing.ads.spend.store') }}" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        @csrf
                        <div>
                            <label class="block text-[11px] font-bold text-gray-700 mb-1">Tarih</label>
                            <input type="date" name="spend_date" value="{{ now()->toDateString() }}" required class="w-full rounded-2xl border-gray-300 text-xs">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-gray-700 mb-1">Platform</label>
                            <select name="platform" class="w-full rounded-2xl border-gray-300 text-xs font-bold">
                                <option value="google_ads">Google Ads</option>
                                <option value="meta_ads">Instagram / Meta Ads</option>
                                <option value="other">Diğer</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-gray-700 mb-1">Harcanan Tutar (TL)</label>
                            <input type="number" step="0.01" min="0" name="amount" placeholder="Örn: 1500" required class="w-full rounded-2xl border-gray-300 text-xs font-bold">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-gray-700 mb-1">Google Paneldeki Tıklama (Opsiyonel)</label>
                            <input type="number" min="0" name="clicks_reported" placeholder="Örn: 120" class="w-full rounded-2xl border-gray-300 text-xs">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-[11px] font-bold text-gray-700 mb-1">Kampanya Adı / Not</label>
                            <input type="text" name="campaign_name" placeholder="Örn: Istanbul Gul Buketi Arama" class="w-full rounded-2xl border-gray-300 text-xs">
                        </div>
                        <div class="sm:col-span-2 flex justify-end">
                            <button type="submit" class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-black rounded-2xl cursor-pointer">
                                <i class="fas fa-plus mr-1"></i> Harcama Ekle
                            </button>
                        </div>
                    </form>

                    @if($spendLogs->isNotEmpty())
                        <div class="pt-3 border-t border-gray-100 space-y-2 max-h-48 overflow-y-auto">
                            @foreach($spendLogs as $sp)
                                <div class="flex items-center justify-between text-xs bg-gray-50 px-3 py-2 rounded-xl border border-gray-100">
                                    <div>
                                        <strong>{{ $sp->spend_date->format('d.m.Y') }}</strong> — {{ $sp->campaign_name ?: $sp->platform }}
                                        @if($sp->clicks_reported)
                                            <span class="text-gray-500">({{ $sp->clicks_reported }} tık)</span>
                                        @endif
                                    </div>
                                    <div class="flex items-center gap-3">
                                        <strong class="text-gray-900">₺{{ number_format((float) $sp->amount, 2, ',', '.') }}</strong>
                                        <form method="POST" action="{{ route('admin.marketing.ads.spend.destroy', $sp) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-rose-600 hover:text-rose-800 cursor-pointer" title="Sil">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <!-- UTM Link Oluşturucu -->
                <div class="lg:col-span-6 bg-white rounded-3xl p-6 border border-gray-200/80 shadow-xs space-y-4"
                     x-data="{
                        baseUrl: @js(url('/')),
                        source: 'google',
                        medium: 'cpc',
                        campaign: 'istanbul-cicek',
                        term: '{keyword}',
                        copied: false,
                        get finalUrl() {
                            var clean = (this.baseUrl || '').trim().replace(/\/$/, '') || @js(url('/'));
                            var sep = clean.indexOf('?') === -1 ? '?' : '&';
                            return clean + sep + 'utm_source=' + encodeURIComponent(this.source || 'google')
                                + '&utm_medium=' + encodeURIComponent(this.medium || 'cpc')
                                + '&utm_campaign=' + encodeURIComponent(this.campaign || 'genel')
                                + (this.term ? '&utm_term=' + this.term : '');
                        }
                     }">
                    <div>
                        <h3 class="text-base font-black text-gray-900 flex items-center gap-2">
                            <i class="fas fa-link text-indigo-600"></i> Takip Edilebilir Reklam Linki (UTM) Oluşturucu
                        </h3>
                        <p class="text-[11px] text-gray-500 mt-0.5">
                            Google Ads "Nihai URL" veya "İzleme Şablonu" alanına bu linki koyduğunuzda hangi kampanya ve hangi aranan kelimenin satış getirdiğini burada net görürsünüz.
                        </p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                        <div class="sm:col-span-2">
                            <label class="block text-[11px] font-bold text-gray-700 mb-1">Hedef Sayfa URL'si</label>
                            <input type="url" x-model="baseUrl" class="w-full rounded-2xl border-gray-300 text-xs font-mono">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-gray-700 mb-1">Reklam Platformu (utm_source)</label>
                            <input type="text" x-model="source" class="w-full rounded-2xl border-gray-300 text-xs font-mono">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-gray-700 mb-1">Tür (utm_medium)</label>
                            <input type="text" x-model="medium" class="w-full rounded-2xl border-gray-300 text-xs font-mono">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-gray-700 mb-1">Kampanya Adı (utm_campaign)</label>
                            <input type="text" x-model="campaign" class="w-full rounded-2xl border-gray-300 text-xs font-mono">
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold text-gray-700 mb-1">Aranan Kelime Makrosu (utm_term)</label>
                            <input type="text" x-model="term" class="w-full rounded-2xl border-gray-300 text-xs font-mono">
                        </div>
                    </div>

                    <div class="p-3.5 rounded-2xl bg-indigo-50/70 border border-indigo-200 space-y-2">
                        <div class="text-[11px] font-bold text-indigo-950 break-all font-mono" x-text="finalUrl"></div>
                        <button type="button"
                                @click="navigator.clipboard?.writeText(finalUrl); copied = true; setTimeout(() => copied = false, 2000)"
                                class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-black cursor-pointer">
                            <span x-text="copied ? 'Link Kopyalandı ✓' : 'Reklam Linkini Kopyala'"></span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- 5.5 GOOGLE ARAMA AĞI (SEARCH ADS) KOPYALA-YAPIŞTIR KURULUM PAKETİ -->
            @php
                $searchGroups = $searchAdsKit['ad_groups'] ?? [];
                $firstGroupKey = $searchGroups[0]['key'] ?? 'istanbul-genel';
                $searchSitelinks = $searchAdsKit['sitelinks'] ?? [];
                $searchCallouts = $searchAdsKit['callouts'] ?? [];
            @endphp
            @if(count($searchGroups) > 0)
                <div class="bg-white rounded-3xl border border-emerald-200/90 shadow-xs p-6 space-y-5"
                     x-data="{
                        activeGroup: @js($firstGroupKey),
                        copiedS: null,
                        copySearchText(key, text) {
                            navigator.clipboard?.writeText(text);
                            this.copiedS = key;
                            setTimeout(() => { if (this.copiedS === key) this.copiedS = null; }, 1800);
                        }
                     }">
                    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 border-b border-gray-100 pb-4">
                        <div>
                            <h3 class="text-base font-black text-gray-900 flex items-center gap-2">
                                <i class="fas fa-magnifying-glass-dollar text-emerald-600"></i> Google Arama Ağı (Search Ads) — Hazır Kurulum &amp; Kopyala-Yapıştır Paketi
                            </h3>
                            <p class="text-xs text-gray-500 mt-0.5">
                                Çiçek arayan sıcak müşteriyi yakalayın: Her reklam grubunun anahtar kelimeleri, tam/sıralı eşleme kuralları, 30/90 karakter uyumlu reklam metinleri ve site bağlantıları tek tıkla kopyalanır.
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 shrink-0 text-[11px] font-black">
                            <span class="px-3 py-1.5 rounded-xl bg-emerald-50 text-emerald-800 border border-emerald-200">
                                Odak: Esenyurt • Beylikdüzü • Avcılar • Başakşehir
                            </span>
                        </div>
                    </div>

                    <!-- Kampanya Ayarları Özet Şeridi -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-[11px]">
                        <div class="rounded-2xl bg-slate-50 border border-slate-200 p-3.5">
                            <div class="font-black text-slate-900">1. Amaç &amp; Tür</div>
                            <div class="text-slate-600 mt-0.5">Satışlar → <strong>Arama Ağı</strong> (Search). Arama Ortakları ve Görüntülü Ağ <strong>KAPALI</strong>.</div>
                        </div>
                        <div class="rounded-2xl bg-slate-50 border border-slate-200 p-3.5">
                            <div class="font-black text-slate-900">2. Hedef Konum</div>
                            <div class="text-slate-600 mt-0.5"><strong>Esenyurt, Beylikdüzü, Avcılar, Başakşehir</strong> + <strong>"Bulunan Kişiler"</strong> (İlgi gösteren kapalı).</div>
                        </div>
                        <div class="rounded-2xl bg-slate-50 border border-slate-200 p-3.5">
                            <div class="font-black text-slate-900">3. Teklif &amp; Bütçe</div>
                            <div class="text-slate-600 mt-0.5">Günlük <strong>300–500 TL</strong>. İlk hafta <strong>Tıklamaları En Üst Düzeye Çıkar</strong> (Max TBM sınırı 15 TL).</div>
                        </div>
                        <div class="rounded-2xl bg-slate-50 border border-slate-200 p-3.5">
                            <div class="font-black text-slate-900">4. Eşleme Disiplini</div>
                            <div class="text-slate-600 mt-0.5"><strong>[Tam]</strong> ve <strong>"Sıralı"</strong> eşleme kullanın; geniş eşlemeye çevirmeyin + {{ count($searchAdsKit['negative_keywords'] ?? []) }} negatifi ekleyin.</div>
                        </div>
                    </div>

                    <!-- Reklam Grubu Sekmeleri -->
                    <div class="flex flex-wrap gap-2">
                        @foreach($searchGroups as $grp)
                            <button type="button"
                                    @click="activeGroup = @js($grp['key'])"
                                    :class="activeGroup === @js($grp['key']) ? 'bg-gray-900 text-white border-gray-900 shadow-xs' : 'bg-gray-50 text-gray-700 border-gray-200 hover:bg-gray-100'"
                                    class="px-3.5 py-2 rounded-2xl text-xs font-black border transition cursor-pointer">
                                {{ $grp['name'] }}
                            </button>
                        @endforeach
                    </div>

                    @foreach($searchGroups as $grp)
                        <div x-show="activeGroup === @js($grp['key'])" class="space-y-4 rounded-2xl border border-gray-200 bg-gray-50/50 p-4 sm:p-5">
                            <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 border-b border-gray-200/80 pb-3">
                                <div>
                                    <div class="text-sm font-black text-gray-900">{{ $grp['name'] }}</div>
                                    <div class="text-xs text-gray-600">{{ $grp['intent'] }}</div>
                                </div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <code class="text-[11px] bg-white border border-gray-200 rounded-xl px-2.5 py-1.5 font-mono text-gray-800 break-all">{{ $grp['final_url'] }}</code>
                                    <button type="button"
                                            @click="copySearchText('url-' + @js($grp['key']), @js($grp['final_url']))"
                                            class="px-3 py-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-[11px] font-black cursor-pointer shrink-0">
                                        <span x-text="copiedS === 'url-' + @js($grp['key']) ? 'URL Kopyalandı ✓' : 'Nihai URL Kopyala'"></span>
                                    </button>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 text-xs">
                                <!-- Anahtar Kelimeler -->
                                <div class="lg:col-span-4 bg-white rounded-2xl border border-gray-200 p-4 space-y-2.5">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-black text-gray-900">Anahtar Kelimeler</span>
                                        <button type="button"
                                                @click="copySearchText('kw-' + @js($grp['key']), @js(implode("\n", $grp['keywords'])))"
                                                class="px-2.5 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-800 text-[11px] font-black cursor-pointer">
                                            <span x-text="copiedS === 'kw-' + @js($grp['key']) ? 'Kopyalandı ✓' : 'Tümünü Kopyala'"></span>
                                        </button>
                                    </div>
                                    <div class="bg-slate-900 text-emerald-300 font-mono text-[11px] rounded-xl p-3 space-y-1">
                                        @foreach($grp['keywords'] as $kw)
                                            <div>{{ $kw }}</div>
                                        @endforeach
                                    </div>
                                    <p class="text-[10px] text-gray-500">Köşeli <code>[...]</code> = Tam Eşleme, Tırnak <code>"..."</code> = Sıralı Eşleme. Olduğu gibi yapıştırın.</p>
                                </div>

                                <!-- Başlıklar (30 kar.) -->
                                <div class="lg:col-span-4 bg-white rounded-2xl border border-gray-200 p-4 space-y-2">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-black text-gray-900">Başlıklar (Maks. 30 Kar.)</span>
                                        <button type="button"
                                                @click="copySearchText('hl-all-' + @js($grp['key']), @js(implode("\n", $grp['headlines'])))"
                                                class="px-2.5 py-1 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-[11px] font-black cursor-pointer">
                                            <span x-text="copiedS === 'hl-all-' + @js($grp['key']) ? 'Kopyalandı ✓' : 'Tüm Başlıklar'"></span>
                                        </button>
                                    </div>
                                    <div class="space-y-1.5 max-h-60 overflow-y-auto pr-1">
                                        @foreach($grp['headlines'] as $hIdx => $hl)
                                            <div class="flex items-center justify-between gap-2 bg-gray-50 border border-gray-100 rounded-xl px-2.5 py-1.5">
                                                <div>
                                                    <div class="font-bold text-gray-900 text-[11px]">{{ $hl }}</div>
                                                    <div class="text-[10px] text-gray-400">{{ mb_strlen($hl) }} / 30</div>
                                                </div>
                                                <button type="button"
                                                        @click="copySearchText('hl-' + @js($grp['key']) + '-' + {{ $hIdx }}, @js($hl))"
                                                        class="px-2 py-0.5 rounded-lg bg-white border border-gray-200 text-gray-700 hover:bg-gray-900 hover:text-white text-[10px] font-bold cursor-pointer shrink-0">
                                                    <span x-text="copiedS === 'hl-' + @js($grp['key']) + '-' + {{ $hIdx }} ? '✓' : 'Kopyala'"></span>
                                                </button>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>

                                <!-- Açıklamalar (90 kar.) -->
                                <div class="lg:col-span-4 bg-white rounded-2xl border border-gray-200 p-4 space-y-2">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-black text-gray-900">Açıklamalar (Maks. 90 Kar.)</span>
                                        <button type="button"
                                                @click="copySearchText('ds-all-' + @js($grp['key']), @js(implode("\n", $grp['descriptions'])))"
                                                class="px-2.5 py-1 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-[11px] font-black cursor-pointer">
                                            <span x-text="copiedS === 'ds-all-' + @js($grp['key']) ? 'Kopyalandı ✓' : 'Tüm Açıklamalar'"></span>
                                        </button>
                                    </div>
                                    <div class="space-y-2">
                                        @foreach($grp['descriptions'] as $dIdx => $ds)
                                            <div class="bg-gray-50 border border-gray-100 rounded-xl p-2.5 space-y-1">
                                                <div class="text-[11px] text-gray-800 font-medium leading-snug">{{ $ds }}</div>
                                                <div class="flex items-center justify-between">
                                                    <span class="text-[10px] text-gray-400">{{ mb_strlen($ds) }} / 90</span>
                                                    <button type="button"
                                                            @click="copySearchText('ds-' + @js($grp['key']) + '-' + {{ $dIdx }}, @js($ds))"
                                                            class="px-2 py-0.5 rounded-lg bg-white border border-gray-200 text-gray-700 hover:bg-gray-900 hover:text-white text-[10px] font-bold cursor-pointer">
                                                        <span x-text="copiedS === 'ds-' + @js($grp['key']) + '-' + {{ $dIdx }} ? '✓' : 'Kopyala'"></span>
                                                    </button>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach

                    <!-- Site Bağlantıları & Açıklama Uzantıları (Öğeler) -->
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 text-xs pt-2 border-t border-gray-100">
                        <div class="lg:col-span-8 bg-slate-50 rounded-2xl border border-slate-200 p-4 space-y-3">
                            <div class="font-black text-slate-900 flex items-center gap-2">
                                <i class="fas fa-sitemap text-indigo-600"></i> Site Bağlantıları (Sitelinks — Tıklama Oranını %20+ Artırır)
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                @foreach($searchSitelinks as $slIdx => $sl)
                                    <div class="bg-white rounded-xl border border-slate-200 p-3 space-y-1">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="font-black text-indigo-800">{{ $sl['title'] }}</span>
                                            <button type="button"
                                                    @click="copySearchText('sl-' + {{ $slIdx }}, @js($sl['title'] . "\n" . $sl['desc1'] . "\n" . $sl['desc2'] . "\n" . $sl['url']))"
                                                    class="px-2 py-0.5 rounded-lg bg-indigo-50 text-indigo-700 text-[10px] font-black cursor-pointer shrink-0">
                                                <span x-text="copiedS === 'sl-' + {{ $slIdx }} ? '✓' : 'Kopyala'"></span>
                                            </button>
                                        </div>
                                        <div class="text-[11px] text-slate-700">{{ $sl['desc1'] }}</div>
                                        <div class="text-[11px] text-slate-600">{{ $sl['desc2'] }}</div>
                                        <div class="text-[10px] font-mono text-slate-400 truncate">{{ $sl['url'] }}</div>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <div class="lg:col-span-4 bg-slate-50 rounded-2xl border border-slate-200 p-4 space-y-3">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-black text-slate-900">Açıklama Metni Öğeleri (Callouts)</span>
                                <button type="button"
                                        @click="copySearchText('callouts-all', @js(implode("\n", $searchCallouts)))"
                                        class="px-2.5 py-1 rounded-lg bg-emerald-100 text-emerald-800 text-[10px] font-black cursor-pointer">
                                    <span x-text="copiedS === 'callouts-all' ? 'Kopyalandı ✓' : 'Kopyala'"></span>
                                </button>
                            </div>
                            <div class="flex flex-wrap gap-1.5">
                                @foreach($searchCallouts as $co)
                                    <span class="px-2.5 py-1 rounded-xl bg-white border border-slate-200 font-bold text-slate-800 text-[11px]">{{ $co }}</span>
                                @endforeach
                            </div>
                            <div class="pt-2 border-t border-slate-200 text-[11px] text-slate-700">
                                <strong>Telefon Öğesi:</strong> <code class="bg-white px-1.5 py-0.5 rounded border border-slate-200 font-mono">+90 850 302 06 51</code> (Çağrı/WhatsApp dönüşümü sayar).
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            <!-- 6. GOOGLE TALEP YARATMA (DEMAND GEN) HAZIR GÖRSEL & REKLAM METNİ PAKETİ -->
            @php
                $demandGenGallery = $demandGenImages ?? [];
                $demandGenCopyHeadlines = [
                    'Aynı Gün Ücretsiz Çiçek Teslimatı',
                    'Yola Çıkmadan Çiçeğini Fotoğrafla Gör',
                    'Sevdiklerine Taptaze Buket Gönder',
                    'İstanbul & Yakın Çevre Hızlı Kurye',
                    'Butik Gül & Orkide Tasarımları',
                ];
                $demandGenCopyDescriptions = [
                    'Siparişin hazırlanıp yola çıkmadan önce fotoğrafını gör. Aynı gün ücretsiz kurye & PayTR!',
                    'Gül, orkide ve kokina aranjmanlarında taptaze teslimat. Kart notunla dakikalar içinde al.',
                    'Sevdiklerini bugün mutlu et! Seçili buketlerde aynı gün ücretsiz teslimat fırsatını yakala.',
                    'Özenle hazırlanan taze çiçekler kapında. Fotoğraflı buket önizleme ve güvenli online ödeme.',
                ];
                $demandGenFinalUrl = url('/?utm_source=google&utm_medium=demandgen&utm_campaign=tazebuketler-siparis');
            @endphp

            <div class="bg-white rounded-3xl border border-gray-200/80 shadow-xs p-6 space-y-6"
                 x-data="{
                    imgFilter: 'all',
                    copiedKey: null,
                    copyText(key, text) {
                        navigator.clipboard?.writeText(text);
                        this.copiedKey = key;
                        setTimeout(() => { if (this.copiedKey === key) this.copiedKey = null; }, 1800);
                    }
                 }">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 border-b border-gray-100 pb-4">
                    <div>
                        <h3 class="text-base font-black text-gray-900 flex items-center gap-2">
                            <i class="fas fa-images text-rose-600"></i> Talep Yaratma (Demand Gen) Hazır Görsel &amp; Reklam Metni Paketi
                        </h3>
                        <p class="text-xs text-gray-500 mt-0.5">
                            Google Ads "Talep Yaratma (Demand Gen)" görsel reklamlarınız için Discover (Keşfet), Gmail ve YouTube akışına uygun tüm ölçülerde hazır görsel ve reklam metinleri.
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 shrink-0 text-[11px] font-black">
                        <span class="px-3 py-1.5 rounded-xl bg-emerald-50 text-emerald-800 border border-emerald-200">
                            {{ count($demandGenGallery) }} Görsel (4 Format + Temiz Discover Seti)
                        </span>
                    </div>
                </div>

                <!-- Hızlı Kurulum Özeti + Demand Gen UTM Linki -->
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 text-xs">
                    <div class="rounded-2xl bg-slate-50 border border-slate-200 p-4 space-y-1.5 lg:col-span-2">
                        <div class="font-black text-slate-900"><i class="fas fa-bolt text-amber-500 mr-1"></i> Google Ads Talep Yaratma Görsel Reklam Kurulum Özeti</div>
                        <ul class="text-[11px] text-slate-700 space-y-1 leading-relaxed list-disc pl-4">
                            <li><strong>Hedef &amp; Tür:</strong> Satışlar (PayTR Satın Alma dönüşümü) → <strong>Talep Yaratma (Demand Gen) → Tek Görselli / Dönen (Carousel) Reklam</strong>.</li>
                            <li><strong>Tüm Formatlar Hazır:</strong> Yatay (<code>1.91:1</code>), Kare (<code>1:1</code>), Dikey (<code>4:5</code>) ve Hikaye (<code>9:16</code>) görsellerini tek tıkla indirip yükleyebilirsiniz.</li>
                            <li><strong>Discover Avantajı:</strong> <em>"Yazısız Temiz (Discover)"</em> etiketli 4 gerçek stüdyo karesi Google Keşfet &amp; Gmail akışlarında daha yüksek tıklama oranı ve daha düşük TBM (CPC) getirir.</li>
                        </ul>
                    </div>

                    <div class="rounded-2xl bg-rose-50/70 border border-rose-200 p-4 flex flex-col justify-between gap-2">
                        <div>
                            <div class="text-[11px] font-black text-rose-950 uppercase tracking-wide">Demand Gen Nihai Reklam URL'si</div>
                            <div class="text-[11px] font-mono text-rose-900 break-all mt-1 select-all">{{ $demandGenFinalUrl }}</div>
                        </div>
                        <button type="button"
                                @click="copyText('dg-url', @js($demandGenFinalUrl))"
                                class="w-full py-2 px-3 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-black cursor-pointer transition">
                            <span x-text="copiedKey === 'dg-url' ? 'Demand Gen Linki Kopyalandı ✓' : 'Takip Linkini Kopyala'"></span>
                        </button>
                    </div>
                </div>

                <!-- HAZIR GÖRSELLER (TASARIMLI & TEMİZ DİSCOVER) -->
                <div class="space-y-3 pt-1">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <h4 class="text-sm font-black text-gray-900 flex items-center gap-2">
                            <i class="fas fa-photo-film text-indigo-600"></i> Hazır Görseller (Yatay 1.91:1 • Kare 1:1 • Dikey 4:5 • Hikaye 9:16)
                        </h4>
                        <div class="flex flex-wrap items-center gap-1.5 text-[11px] font-bold">
                            <button type="button" @click="imgFilter = 'all'"
                                    :class="imgFilter === 'all' ? 'bg-gray-900 text-white border-gray-900' : 'bg-white text-gray-700 border-gray-200 hover:bg-gray-50'"
                                    class="px-3 py-1 rounded-xl border transition cursor-pointer">
                                Tümü ({{ count($demandGenGallery) }})
                            </button>
                            <button type="button" @click="imgFilter = 'designed'"
                                    :class="imgFilter === 'designed' ? 'bg-rose-600 text-white border-rose-600' : 'bg-white text-gray-700 border-gray-200 hover:bg-gray-50'"
                                    class="px-3 py-1 rounded-xl border transition cursor-pointer">
                                Tasarımlı CTA Seti
                            </button>
                            <button type="button" @click="imgFilter = 'clean'"
                                    :class="imgFilter === 'clean' ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white text-gray-700 border-gray-200 hover:bg-gray-50'"
                                    class="px-3 py-1 rounded-xl border transition cursor-pointer">
                                Yazısız Discover Seti
                            </button>
                        </div>
                    </div>

                    @if(count($demandGenGallery) > 0)
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                            @foreach($demandGenGallery as $img)
                                <div x-show="imgFilter === 'all' || (imgFilter === 'clean' && {{ $img['is_clean'] ? 'true' : 'false' }}) || (imgFilter === 'designed' && {{ $img['is_clean'] ? 'false' : 'true' }})"
                                     class="rounded-2xl border border-gray-200 bg-gray-50/70 p-3 flex flex-col gap-2.5">
                                    <a href="{{ $img['url'] }}" target="_blank" rel="noopener" class="block rounded-xl overflow-hidden bg-white border border-gray-100">
                                        <img src="{{ $img['url'] }}" alt="{{ $img['title'] }}" loading="lazy" class="w-full h-44 object-contain">
                                    </a>
                                    <div class="flex-1 space-y-1">
                                        <div class="flex items-center justify-between gap-1">
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-black {{ $img['is_clean'] ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                                {{ $img['placement'] }}
                                            </span>
                                            <span class="text-[10px] font-semibold text-gray-400">{{ $img['size_kb'] }} KB</span>
                                        </div>
                                        <div class="font-bold text-xs text-gray-900 leading-snug">{{ $img['title'] }}</div>
                                        <div class="text-[11px] text-gray-500 font-medium">{{ $img['subtitle'] }}</div>
                                    </div>
                                    <a href="{{ $img['url'] }}" download="{{ $img['filename'] }}"
                                       class="w-full text-center py-2 px-3 rounded-xl bg-white hover:bg-gray-900 hover:text-white border border-gray-300 text-gray-800 text-xs font-black transition">
                                        <i class="fas fa-download mr-1"></i> Görseli İndir
                                    </a>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <!-- TEK TIK KOPYALANABİLİR REKLAM METİNLERİ -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 pt-2 border-t border-gray-100 text-xs">
                    <div class="rounded-2xl bg-slate-50 border border-slate-200 p-4 space-y-2.5">
                        <div class="flex items-center justify-between">
                            <span class="font-black text-slate-900"><i class="fas fa-heading text-indigo-600 mr-1"></i> Demand Gen Başlıklar (Maks. 40 Karakter)</span>
                            <span class="text-[10px] font-bold text-slate-500">En fazla 5 adet eklenir</span>
                        </div>
                        <div class="space-y-2">
                            @foreach($demandGenCopyHeadlines as $hIdx => $hText)
                                <div class="flex items-center justify-between gap-2 bg-white border border-slate-200 rounded-xl px-3 py-2">
                                    <div>
                                        <div class="font-bold text-slate-900">{{ $hText }}</div>
                                        <div class="text-[10px] text-slate-400">{{ mb_strlen($hText) }} / 40 karakter</div>
                                    </div>
                                    <button type="button" @click="copyText('dg-h-{{ $hIdx }}', @js($hText))"
                                            class="px-2.5 py-1 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-[11px] font-black shrink-0 cursor-pointer">
                                        <span x-text="copiedKey === 'dg-h-{{ $hIdx }}' ? 'Kopyalandı ✓' : 'Kopyala'"></span>
                                    </button>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="rounded-2xl bg-slate-50 border border-slate-200 p-4 space-y-2.5">
                        <div class="flex items-center justify-between">
                            <span class="font-black text-slate-900"><i class="fas fa-align-left text-emerald-600 mr-1"></i> Demand Gen Açıklamalar (Maks. 90 Karakter)</span>
                            <span class="text-[10px] font-bold text-slate-500">İşletme: TazeBuketler.com • CTA: Sipariş verin</span>
                        </div>
                        <div class="space-y-2">
                            @foreach($demandGenCopyDescriptions as $dIdx => $dText)
                                <div class="flex items-center justify-between gap-2 bg-white border border-slate-200 rounded-xl px-3 py-2">
                                    <div>
                                        <div class="font-medium text-slate-800 leading-snug">{{ $dText }}</div>
                                        <div class="text-[10px] text-slate-400 mt-0.5">{{ mb_strlen($dText) }} / 90 karakter</div>
                                    </div>
                                    <button type="button" @click="copyText('dg-d-{{ $dIdx }}', @js($dText))"
                                            class="px-2.5 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-[11px] font-black shrink-0 cursor-pointer">
                                        <span x-text="copiedKey === 'dg-d-{{ $dIdx }}' ? 'Kopyalandı ✓' : 'Kopyala'"></span>
                                    </button>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            <!-- 7. YOUTUBE / REELS / TİKTOK SESLİ VİDEO REKLAMLARI VE SENARYOLAR -->
            @php
                $creativeVideoList = $creativeVideos ?? [];
            @endphp
            <div class="bg-white rounded-3xl border border-indigo-200/80 shadow-xs p-6 space-y-6"
                 x-data="{
                    vidFilter: 'all',
                    copiedVid: null,
                    copyVidText(key, text) {
                        navigator.clipboard?.writeText(text);
                        this.copiedVid = key;
                        setTimeout(() => { if (this.copiedVid === key) this.copiedVid = null; }, 1800);
                    }
                 }">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 border-b border-gray-100 pb-4">
                    <div>
                        <h3 class="text-base font-black text-gray-900 flex items-center gap-2">
                            <i class="fas fa-film text-indigo-600"></i> YouTube, Instagram Reels &amp; TikTok Reklam Videoları &amp; Senaryolar
                        </h3>
                        <p class="text-xs text-gray-500 mt-0.5">
                            Marka logomuz, Lale maskotumuz, 16-bit Pixel Art konseptimiz ve gerçek stüdyo buketlerimizle Türkçe seslendirmeli olarak hazırlanan hazır MP4 reklam filmleri.
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-1.5 text-[11px] font-bold shrink-0">
                        @if(! empty($geminiApiConnected))
                            <a href="{{ route('admin.settings.index') }}#ai-api-section"
                               class="px-3 py-1.5 rounded-xl bg-emerald-50 text-emerald-800 border border-emerald-200 hover:bg-emerald-100 transition">
                                Gemini Video API Bağlı ✓
                            </a>
                        @else
                            <a href="{{ route('admin.settings.index') }}#ai-api-section"
                               class="px-3 py-1.5 rounded-xl bg-amber-50 text-amber-800 border border-amber-300 hover:bg-amber-100 transition">
                                Gemini Video API Anahtarı Bağla →
                            </a>
                        @endif
                        <button type="button" @click="vidFilter = 'all'"
                                :class="vidFilter === 'all' ? 'bg-gray-900 text-white border-gray-900' : 'bg-white text-gray-700 border-gray-200 hover:bg-gray-50'"
                                class="px-3 py-1.5 rounded-xl border transition cursor-pointer">
                            Tüm Videolar ({{ count($creativeVideoList) }})
                        </button>
                        <button type="button" @click="vidFilter = 'vertical'"
                                :class="vidFilter === 'vertical' ? 'bg-rose-600 text-white border-rose-600' : 'bg-white text-gray-700 border-gray-200 hover:bg-gray-50'"
                                class="px-3 py-1.5 rounded-xl border transition cursor-pointer">
                            9:16 Reels / Shorts
                        </button>
                        <button type="button" @click="vidFilter = 'horizontal'"
                                :class="vidFilter === 'horizontal' ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white text-gray-700 border-gray-200 hover:bg-gray-50'"
                                class="px-3 py-1.5 rounded-xl border transition cursor-pointer">
                            16:9 YouTube Ads
                        </button>
                    </div>
                </div>

                @if(count($creativeVideoList) > 0)
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                        @foreach($creativeVideoList as $vIdx => $vid)
                            <div x-show="vidFilter === 'all' || (vidFilter === 'vertical' && {{ $vid['is_vertical'] ? 'true' : 'false' }}) || (vidFilter === 'horizontal' && {{ $vid['is_vertical'] ? 'false' : 'true' }})"
                                 class="rounded-2xl border border-gray-200 bg-slate-50/70 p-4 flex flex-col gap-4">
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <div>
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-black {{ $vid['is_vertical'] ? 'bg-rose-100 text-rose-800' : 'bg-indigo-100 text-indigo-800' }}">
                                            {{ $vid['badge'] }}
                                        </span>
                                        <h4 class="font-black text-sm text-gray-900 mt-1">{{ $vid['title'] }}</h4>
                                        <div class="text-[11px] font-semibold text-gray-500">{{ $vid['format'] }} • {{ $vid['size_mb'] }} MB</div>
                                    </div>
                                    <a href="{{ $vid['url'] }}" download="{{ $vid['filename'] }}"
                                       class="px-3.5 py-2 rounded-xl bg-gray-900 hover:bg-black text-white text-xs font-black transition shrink-0">
                                        <i class="fas fa-download mr-1"></i> MP4 İndir
                                    </a>
                                </div>

                                <div class="rounded-2xl overflow-hidden bg-black flex items-center justify-center {{ $vid['is_vertical'] ? 'h-[420px]' : 'aspect-video' }}">
                                    <video controls preload="metadata" class="w-full h-full object-contain">
                                        <source src="{{ $vid['url'] }}" type="video/mp4">
                                    </video>
                                </div>

                                <div class="space-y-2 text-xs">
                                    @if(!empty($vid['hook']))
                                        <div class="rounded-xl bg-amber-50 border border-amber-200/80 px-3 py-2">
                                            <span class="font-black text-amber-900">İlk 3 Saniye Kanca (Hook):</span>
                                            <span class="text-amber-800">{{ $vid['hook'] }}</span>
                                        </div>
                                    @endif

                                    @if(!empty($vid['voiceover']))
                                        <div class="rounded-xl bg-white border border-gray-200 px-3 py-2.5 space-y-1">
                                            <div class="flex items-center justify-between">
                                                <span class="font-black text-gray-700 text-[11px] uppercase">Seslendirme Senaryosu</span>
                                                <button type="button" @click="copyVidText('vo-{{ $vIdx }}', @js($vid['voiceover']))"
                                                        class="text-[11px] font-black text-indigo-600 hover:text-indigo-800 cursor-pointer">
                                                    <span x-text="copiedVid === 'vo-{{ $vIdx }}' ? 'Kopyalandı ✓' : 'Metni Kopyala'"></span>
                                                </button>
                                            </div>
                                            <p class="text-[11px] text-gray-600 leading-relaxed">{{ $vid['voiceover'] }}</p>
                                        </div>
                                    @endif

                                    @if(!empty($vid['caption']))
                                        <div class="rounded-xl bg-white border border-gray-200 px-3 py-2.5 space-y-1">
                                            <div class="flex items-center justify-between">
                                                <span class="font-black text-gray-700 text-[11px] uppercase">Paylaşım Açıklaması &amp; Hashtag</span>
                                                <button type="button" @click="copyVidText('cap-{{ $vIdx }}', @js($vid['caption']))"
                                                        class="text-[11px] font-black text-emerald-700 hover:text-emerald-900 cursor-pointer">
                                                    <span x-text="copiedVid === 'cap-{{ $vIdx }}' ? 'Kopyalandı ✓' : 'Açıklamayı Kopyala'"></span>
                                                </button>
                                            </div>
                                            <p class="text-[11px] text-gray-600 whitespace-pre-line leading-relaxed">{{ $vid['caption'] }}</p>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="rounded-2xl bg-slate-50 border border-slate-200 p-6 text-center text-xs font-bold text-slate-500">
                        Henüz oluşturulmuş reklam videosu bulunamadı.
                    </div>
                @endif
            </div>

        </div>
    </div>
</x-app-layout>
