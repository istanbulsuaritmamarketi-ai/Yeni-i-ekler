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
                    <div class="bg-white rounded-2xl p-4 border border-amber-100 space-y-1 md:col-span-2"
                         x-data="{ copiedNeg: false, negWords: 'ücretsiz\nbedava\niş ilanı\neleman\nstaj\nnasıl yapılır\nbakımı\ntohumu\nfidanı\nresmi\nwallpaper\nfotoğraf\nindir\ntoptan\nçelenk kiralama\nyapay\nplastik' }">
                        <div class="flex items-center justify-between gap-2">
                            <div class="font-black text-gray-900">5. Hazır Çiçekçi Negatif Anahtar Kelime Listesi (Boş Tıklama Önleyici)</div>
                            <button type="button"
                                    @click="navigator.clipboard?.writeText(negWords); copiedNeg = true; setTimeout(() => copiedNeg = false, 2000)"
                                    class="px-2.5 py-1 rounded-xl bg-gray-900 text-white text-[10px] font-black cursor-pointer shrink-0">
                                <span x-text="copiedNeg ? 'Kopyalandı ✓' : 'Listeyi Kopyala'"></span>
                            </button>
                        </div>
                        <p class="text-gray-600 text-[11px] font-mono bg-gray-50 p-2 rounded-xl border border-gray-100">
                            ücretsiz, bedava, iş ilanı, eleman, nasıl yapılır, bakımı, tohumu, fidanı, resmi, fotoğraf, indir, toptan, yapay, plastik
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

        </div>
    </div>
</x-app-layout>
