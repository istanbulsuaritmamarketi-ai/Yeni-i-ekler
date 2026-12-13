<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="font-black text-2xl text-gray-800 leading-tight flex items-center gap-2.5">
                    <i class="fas fa-cog text-theme-primary"></i> Genel Ayarlar, Logo &amp; İletişim
                </h2>
                <p class="text-xs text-gray-500 mt-1">Firmanızın iletişim hatlarını, logosunu ve sosyal medya bağlantılarını yönetin</p>
            </div>
        </div>
    </x-slot>

    <div class="py-4">
        <div class="max-w-5xl mx-auto space-y-6">

            @if(session('success'))
                <div class="bg-emerald-50 border-l-4 border-emerald-500 p-4 text-emerald-800 rounded-r-2xl shadow-sm text-sm font-bold flex items-center gap-2">
                    <i class="fas fa-check-circle text-emerald-600 text-lg"></i>
                    {{ session('success') }}
                </div>
            @endif

            <form action="{{ route('admin.settings.store') }}" method="POST" enctype="multipart/form-data">
                @csrf

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

                    <!-- 1. İLETİŞİM BİLGİLERİ -->
                    <div class="bg-white p-6 sm:p-8 rounded-3xl border border-gray-200/80 shadow-sm space-y-4">
                        <div class="border-b border-gray-100 pb-3">
                            <h3 class="text-base font-black text-gray-900 flex items-center gap-2">
                                <i class="fas fa-phone-alt text-theme-primary"></i> İletişim Bilgileri
                            </h3>
                            <p class="text-xs text-gray-400 mt-0.5">Sitedeki arama ve WhatsApp butonlarında kullanılır.</p>
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Sabit / Çağrı Merkezi Telefonu</label>
                            <input class="shadow-sm border border-gray-300 rounded-2xl w-full py-2.5 px-3.5 text-gray-900 text-xs font-medium focus:ring-theme-primary focus:border-theme-primary" 
                                   name="phone" type="text" value="{{ $settings['phone'] ?? '' }}" placeholder="0850 555 55 55">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">WhatsApp Hattı (905XXXXXXXXX)</label>
                            <input class="shadow-sm border border-gray-300 rounded-2xl w-full py-2.5 px-3.5 text-gray-900 text-xs font-mono font-bold focus:ring-emerald-500 focus:border-emerald-500" 
                                   name="whatsapp" type="text" value="{{ $settings['whatsapp'] ?? '' }}" placeholder="905555555555">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">E-Posta Adresi</label>
                            <input class="shadow-sm border border-gray-300 rounded-2xl w-full py-2.5 px-3.5 text-gray-900 text-xs font-medium focus:ring-theme-primary focus:border-theme-primary" 
                                   name="email" type="email" value="{{ $settings['email'] ?? '' }}" placeholder="info@alanadiniz.com">
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Açık Adres</label>
                            <textarea class="shadow-sm border border-gray-300 rounded-2xl w-full py-2.5 px-3.5 text-gray-900 text-xs font-medium focus:ring-theme-primary focus:border-theme-primary" 
                                      name="address" rows="3" placeholder="Merkez Mah. No:1 Kadıköy / İstanbul">{{ $settings['address'] ?? '' }}</textarea>
                        </div>
                    </div>

                    <!-- 2. LOGO, FAVICON & SOSYAL MEDYA -->
                    <div class="space-y-6">
                        
                        <!-- Logo & Favicon -->
                        <div class="bg-white p-6 sm:p-8 rounded-3xl border border-gray-200/80 shadow-sm space-y-5">
                            <div class="border-b border-gray-100 pb-3">
                                <h3 class="text-base font-black text-gray-900 flex items-center gap-2">
                                    <i class="fas fa-palette text-purple-600"></i> Logo &amp; Favicon (Tarayıcı Simgesi)
                                </h3>
                                <p class="text-xs text-gray-400 mt-0.5">Sitenin ana logosunu ve tarayıcı sekmelerinde görünen küçük simgeyi değiştirin.</p>
                            </div>

                            <!-- Site Logosu -->
                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-1">Site Ana Logosu (Header &amp; Footer)</label>
                                @if(!empty($settings['logo']))
                                    <div class="mb-2 p-3 bg-gray-900 rounded-2xl inline-flex items-center gap-3 border border-gray-700">
                                        <img src="{{ asset('storage/' . $settings['logo']) }}" alt="Logo" class="h-8 w-auto">
                                        <span class="text-[10px] text-gray-300 font-bold">Mevcut Logo</span>
                                    </div>
                                @endif
                                <input class="block w-full text-xs text-gray-700 border border-gray-300 rounded-2xl cursor-pointer bg-gray-50 p-2 file:mr-3 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-purple-600 file:text-white hover:file:bg-purple-700" name="logo" type="file" accept="image/*">
                            </div>

                            <!-- Favicon -->
                            <div class="pt-2 border-t border-gray-100">
                                <label class="block text-xs font-bold text-gray-700 mb-1">Favicon (Tarayıcı Sekmesindeki Küçük Simge)
                                </label>
                                
                                <!-- Tarayıcı Sekme Önizlemesi -->
                                <div class="mb-3 p-2.5 bg-slate-100 rounded-2xl border border-slate-200 inline-flex items-center gap-2 max-w-full">
                                    <div class="w-6 h-6 rounded-lg bg-white shadow-sm flex items-center justify-center p-0.5 overflow-hidden border border-slate-200">
                                        @if(!empty($settings['favicon']))
                                            <img src="{{ asset('storage/' . $settings['favicon']) }}" alt="Favicon" class="w-full h-full object-contain">
                                        @elseif(!empty($settings['logo']))
                                            <img src="{{ asset('storage/' . $settings['logo']) }}" alt="Favicon" class="w-full h-full object-contain">
                                        @else
                                            <img src="{{ asset('favicon.svg') }}" alt="Favicon" class="w-full h-full object-contain">
                                        @endif
                                    </div>
                                    <span class="text-xs font-bold text-slate-700 truncate max-w-[200px]">{{ $settings['site_title'] ?? ($settings['site_name'] ?? config('app.name', 'TazeBuketler.com')) }}</span>
                                    <span class="text-[10px] text-slate-400 font-medium ml-1">×</span>
                                </div>

                                <input class="block w-full text-xs text-gray-700 border border-gray-300 rounded-2xl cursor-pointer bg-gray-50 p-2 file:mr-3 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-blue-600 file:text-white hover:file:bg-blue-700" name="favicon" type="file" accept="image/*,.ico,.svg">
                                <p class="text-[11px] text-gray-400 mt-1">Önerilen: 32x32, 64x64 veya 128x128 piksel kare PNG, ICO veya SVG simge.</p>
                            </div>
                        </div>

                        <!-- Sosyal Medya -->
                        <div class="bg-white p-6 sm:p-8 rounded-3xl border border-gray-200/80 shadow-sm space-y-4">
                            <div class="border-b border-gray-100 pb-3">
                                <h3 class="text-base font-black text-gray-900 flex items-center gap-2">
                                    <i class="fas fa-share-alt text-blue-600"></i> Sosyal Medya Bağlantıları
                                </h3>
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-1">Instagram Linki</label>
                                <input class="shadow-sm border border-gray-300 rounded-2xl w-full py-2.5 px-3.5 text-gray-900 text-xs focus:ring-blue-500 focus:border-blue-500" 
                                       name="instagram" type="url" value="{{ $settings['instagram'] ?? '' }}" placeholder="https://instagram.com/hesabiniz">
                            </div>

                            <div>
                                <label class="block text-xs font-bold text-gray-700 mb-1">Facebook Linki</label>
                                <input class="shadow-sm border border-gray-300 rounded-2xl w-full py-2.5 px-3.5 text-gray-900 text-xs focus:ring-blue-500 focus:border-blue-500" 
                                       name="facebook" type="url" value="{{ $settings['facebook'] ?? '' }}" placeholder="https://facebook.com/hesabiniz">
                            </div>
                        </div>

                    </div>

                </div>

                <!-- 3. EN ÜST SABİT DUYURU ŞERİDİ (KAYITSIZ SİPARİŞ BARI) -->
                <div class="bg-white p-6 sm:p-8 rounded-3xl border border-gray-200/80 shadow-sm space-y-4 mt-6">
                    <div class="border-b border-gray-100 pb-3 flex items-center justify-between">
                        <div>
                            <h3 class="text-base font-black text-gray-900 flex items-center gap-2">
                                <i class="fas fa-bullhorn text-emerald-600"></i> En Üst Sabit Duyuru Şeridi (Yeşil / Mavi Bar)
                            </h3>
                            <p class="text-xs text-gray-400 mt-0.5">Sitenin en tepesindeki sabit güven duyurusu. Artık sağa-sola kaymaz/oynamaz, sabittir.</p>
                        </div>
                        <span class="bg-emerald-50 text-emerald-700 text-[11px] font-black px-3 py-1 rounded-full border border-emerald-100">Sabit Şerit
                        </span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Duyuru Şeridi Durumu</label>
                            <select name="top_bar_active" class="shadow-sm border border-gray-300 rounded-2xl w-full py-2.5 px-3.5 text-gray-900 text-xs font-bold focus:ring-emerald-500 focus:border-emerald-500">
                                <option value="1" {{ ($settings['top_bar_active'] ?? '1') == '1' ? 'selected' : '' }}>Aktif (Gösterilsin)</option>
                                <option value="0" {{ ($settings['top_bar_active'] ?? '1') == '0' ? 'selected' : '' }}>Pasif (Gizlensin)</option>
                            </select>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold text-gray-700 mb-1">Duyuru Metni</label>
                            <input class="shadow-sm border border-gray-300 rounded-2xl w-full py-2.5 px-3.5 text-gray-900 text-xs font-bold focus:ring-emerald-500 focus:border-emerald-500" 
                                   name="top_bar_text" type="text" 
                                   value="{{ $settings['top_bar_text'] ?? 'Kayıt olmadan ve kart bilgilerinizi girmeden güvenle sipariş verebilirsiniz' }}" 
                                   placeholder="Örn: Kayıt olmadan ve kart bilgilerinizi girmeden güvenle sipariş verebilirsiniz">
                        </div>
                    </div>
                </div>

                <!-- 4. ANA SAYFA HEDİYE & PROMOSYON ŞERİDİ -->
                <div class="bg-white p-6 sm:p-8 rounded-3xl border border-gray-200/80 shadow-sm space-y-4 mt-6">
                    <div class="border-b border-gray-100 pb-3">
                        <h3 class="text-base font-black text-gray-900 flex items-center gap-2">
                            <i class="fas fa-gift text-blue-600"></i> Ana Sayfa Hediye &amp; Promosyon Şeridi
                        </h3>
                        <p class="text-xs text-gray-400 mt-0.5">Ana sayfanın en üstünde, "Tüm Ürünleri İncele" butonuyla birlikte müşterileri karşılayan promosyon duyurusunu buradan belirleyin.</p>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Hediye &amp; Kampanya Duyuru Metni</label>
                        <input class="shadow-sm border border-gray-300 rounded-2xl w-full py-2.5 px-3.5 text-gray-900 text-xs font-bold focus:ring-blue-500 focus:border-blue-500" 
                               name="hero_gift_banner" type="text" 
                               value="{{ $settings['hero_gift_banner'] ?? 'Tüm Çiçek Siparişlerinde Aynı Gün Hızlı Teslimat ve Özel Kart Notu Hediye!' }}" 
                               placeholder="Örn: Tüm Çiçek Siparişlerinde Aynı Gün Hızlı Teslimat ve Özel Kart Notu Hediye!">
                        <p class="text-[11px] text-gray-400 mt-1">Bu metin ana sayfanın en tepesinde şerit içinde yer alır ve müşteriyi hemen harekete geçirir.</p>
                    </div>
                </div>

                <!-- 5. ANA SAYFA 3 KATEGORİ KUTUCUĞU -->
                <div class="bg-white p-6 sm:p-8 rounded-3xl border border-gray-200/80 shadow-sm space-y-4 mt-6">
                    <div class="border-b border-gray-100 pb-3 flex items-center justify-between">
                        <div>
                            <h3 class="text-base font-black text-gray-900 flex items-center gap-2">
                                <i class="fas fa-th-large text-blue-600"></i> Ana Sayfa 3 Kategori Kutucuğu
                            </h3>
                            <p class="text-xs text-gray-400 mt-0.5">Ana sayfada yan yana gösterilecek 2 ana kategoriyi seçin. 3. kutucuk ise otomatik olarak müşterileri <strong>"Diğer Kategoriler"</strong> sayfasına aktarır.</p>
                        </div>
                        <a href="{{ route('admin.categories.index') }}" class="bg-blue-50 text-blue-600 text-[11px] font-black px-3 py-1 rounded-full border border-blue-100 hover:bg-blue-100 transition-colors">
                            + Kategori Ekle / Düzenle
                        </a>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-2">
                        <!-- 1. Kategori -->
                        <div class="p-4 bg-slate-50/80 rounded-2xl border border-slate-200/70">
                            <label class="block text-xs font-black text-gray-800 mb-1 flex items-center gap-1.5">
                                <span class="w-5 h-5 bg-blue-600 text-white rounded-full flex items-center justify-center text-[10px] font-black">1</span>1. Kategori Kutusu
                            </label>
                            <select name="home_cat_1" class="shadow-sm border border-gray-300 rounded-xl w-full py-2 px-3 text-gray-900 text-xs font-semibold focus:ring-blue-500 focus:border-blue-500">
                                <option value="">-- Varsayılan (Otomatik) --</option>
                                @foreach($categories as $cat)
                                    <option value="{{ $cat->id }}" {{ ($settings['home_cat_1'] ?? '') == $cat->id ? 'selected' : '' }}>
                                        {{ $cat->name }}
                                    </option>
                                @endforeach
                            </select>
                            <p class="text-[10px] text-gray-400 mt-1">Örn: Gül Buketleri</p>
                        </div>

                        <!-- 2. Kategori -->
                        <div class="p-4 bg-slate-50/80 rounded-2xl border border-slate-200/70">
                            <label class="block text-xs font-black text-gray-800 mb-1 flex items-center gap-1.5">
                                <span class="w-5 h-5 bg-emerald-600 text-white rounded-full flex items-center justify-center text-[10px] font-black">2</span>2. Kategori Kutusu
                            </label>
                            <select name="home_cat_2" class="shadow-sm border border-gray-300 rounded-xl w-full py-2 px-3 text-gray-900 text-xs font-semibold focus:ring-emerald-500 focus:border-emerald-500">
                                <option value="">-- Varsayılan (Otomatik) --</option>
                                @foreach($categories as $cat)
                                    <option value="{{ $cat->id }}" {{ ($settings['home_cat_2'] ?? '') == $cat->id ? 'selected' : '' }}>
                                        {{ $cat->name }}
                                    </option>
                                @endforeach
                            </select>
                            <p class="text-[10px] text-gray-400 mt-1">Örn: Orkideler</p>
                        </div>

                        <!-- 3. Kutu (Sabit Yönlendirme) -->
                        <div class="p-4 bg-indigo-50/70 rounded-2xl border border-indigo-200/70 flex flex-col justify-between">
                            <div>
                                <label class="block text-xs font-black text-indigo-900 mb-1 flex items-center gap-1.5">
                                    <span class="w-5 h-5 bg-indigo-600 text-white rounded-full flex items-center justify-center text-[10px] font-black">3</span>3. Kutu: Diğer Kategoriler
                                </label>
                                <p class="text-[11px] text-indigo-700/80 mt-1 leading-snug">Bu kutucuk sabittir. Tıklayan müşterileri doğrudan sistemdeki tüm kategorilerin listelendiği <strong>/kategoriler</strong> sayfasına yönlendirir.
                                </p>
                            </div>
                            <div class="mt-2 text-[10px] font-bold text-indigo-600 bg-white py-1 px-2.5 rounded-lg border border-indigo-200 inline-block text-center">
                                <i class="fas fa-link mr-1"></i> Rota: /kategoriler (Otomatik)
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 5.5 GOOGLE HARİTALAR (PLACES API) & HIZLI ADRES TAMAMLAMA -->
                @php
                    $activeGooglePlacesKey = trim((string) ($settings['google_places_api_key'] ?? config('services.google_places.key', '')));
                @endphp
                <div class="bg-gradient-to-br from-emerald-50/75 via-teal-50/40 to-white p-6 sm:p-8 rounded-3xl border border-emerald-200/80 shadow-sm space-y-4 mt-6">
                    <div class="border-b border-emerald-200/60 pb-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div>
                            <h3 class="text-base font-black text-emerald-950 flex items-center gap-2">
                                <span class="w-7 h-7 rounded-xl bg-emerald-700 text-white flex items-center justify-center text-xs shadow-xs">
                                    <i class="fas fa-map-marked-alt"></i>
                                </span>Google Haritalar (Places API) — Hızlı Adres &amp; GPS Bulucu
                            </h3>
                            <p class="text-xs text-emerald-900/80 mt-1">
                                Müşterileriniz ödeme ve ürün sayfalarında cadde, sokak, site, hastane veya AVM yazdığında ya da <strong>Konumumu Bul (GPS)</strong> tuşuna bastığında adres + ilçe otomatik dolar.
                            </p>
                        </div>
                        <span class="inline-flex items-center gap-1.5 text-[11px] font-black px-3 py-1.5 rounded-full border whitespace-nowrap {{ $activeGooglePlacesKey !== '' ? 'bg-emerald-700 text-white border-emerald-700' : 'bg-white text-emerald-800 border-emerald-300' }}">
                            <i class="fas {{ $activeGooglePlacesKey !== '' ? 'fa-check-circle' : 'fa-bolt' }}"></i>
                            {{ $activeGooglePlacesKey !== '' ? 'Google Maps Places API Aktif' : 'Ücretsiz Hızlı Harita + GPS Modu Aktif' }}
                        </span>
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 items-start">
                        <div>
                            <label class="block text-xs font-black text-gray-800 mb-1">Google Maps Places &amp; Geocoding API Anahtarı <span class="text-gray-400 font-normal">(İsteğe Bağlı)</span></label>
                            <input class="shadow-sm border border-gray-300 rounded-2xl w-full py-2.5 px-3.5 text-gray-900 text-xs font-mono bg-white focus:ring-emerald-600 focus:border-emerald-600"
                                   name="google_places_api_key"
                                   type="text"
                                   value="{{ $settings['google_places_api_key'] ?? '' }}"
                                   placeholder="AIzaSy... (Boş bırakılırsa ücretsiz Photon + OpenStreetMap + Yerel POI çalışır)">
                            <p class="text-[11px] text-gray-500 mt-1.5 leading-relaxed">
                                Anahtar girmezseniz bile sistem ücretsiz olarak <strong>974 ilçe + yerel hastane/AVM indeksi + Photon/OpenStreetMap + GPS</strong> ile anında çalışır. Daha hassas apartman/işyeri önerisi için Google API anahtarınızı buraya yapıştırıp kaydetmeniz yeterlidir (<code>.env</code> düzenlemenize gerek yok).
                            </p>
                        </div>

                        <div class="p-4 rounded-2xl bg-white border border-emerald-200/80 text-[11px] text-slate-700 space-y-1.5">
                            <div class="font-black text-emerald-950">2 Dakikada Google Maps API Bağlama Adımları:</div>
                            <ol class="list-decimal pl-4 space-y-1 leading-relaxed">
                                <li><a href="https://console.cloud.google.com/google/maps-apis/api-list" target="_blank" rel="noopener" class="text-blue-700 font-bold hover:underline">Google Cloud Maps Console</a> hesabında <strong>Places API</strong> ve <strong>Geocoding API</strong> servislerini etkinleştirin (aylık $200 ücretsiz kullanım kredisi dahildir).</li>
                                <li><strong>Credentials → Create Credentials → API Key</strong> adımıyla <code>AIza...</code> anahtarını oluşturun.</li>
                                <li>Anahtarı soldaki kutuya yapıştırıp alttaki <strong>Kaydet</strong> butonuna basın — ödeme ve ürün sayfalarında anında aktif olur.</li>
                            </ol>
                        </div>
                    </div>
                </div>

                <!-- 6. YAPAY ZEKA (AI), VİDEO & 2D PIXEL ART API AYARLARI -->
                @php
                    $geminiKeyValue = (string) ($settings['gemini_api_key'] ?? '');
                    $geminiEnvConfigured = trim((string) config('services.gemini.key', '')) !== '';
                    $geminiAnyConfigured = trim($geminiKeyValue) !== '' || $geminiEnvConfigured;
                @endphp
                <script>
                    window.geminiMediaTester = function () {
                        return {
                            showGeminiKey: false,
                            geminiKeyInput: @js($geminiKeyValue),
                            testingGemini: false,
                            geminiTestResult: null,
                            async testGeminiConnection() {
                                this.testingGemini = true;
                                this.geminiTestResult = null;
                                try {
                                    const res = await fetch(@js(route('admin.settings.geminiTest')), {
                                        method: 'POST',
                                        headers: {
                                            'Content-Type': 'application/json',
                                            'Accept': 'application/json',
                                            'X-CSRF-TOKEN': @js(csrf_token())
                                        },
                                        body: JSON.stringify({
                                            gemini_api_key: this.geminiKeyInput
                                        })
                                    });
                                    const data = await res.json();
                                    this.geminiTestResult = {
                                        ok: Boolean(data.ok),
                                        message: data.message || (data.ok ? 'Bağlantı başarılı' : 'Bağlantı doğrulanamadı'),
                                        capabilities: data.capabilities || {}
                                    };
                                } catch (e) {
                                    this.geminiTestResult = {
                                        ok: false,
                                        message: 'Google Gemini API testi sırasında ağ hatası oluştu.',
                                        capabilities: {}
                                    };
                                } finally {
                                    this.testingGemini = false;
                                }
                            }
                        };
                    };
                </script>
                <div id="ai-api-section"
                     x-data="geminiMediaTester()"
                     class="bg-gradient-to-br from-purple-50/70 via-indigo-50/50 to-white p-6 sm:p-8 rounded-3xl border border-purple-200/80 shadow-sm space-y-5 mt-6">
                    <div class="border-b border-purple-200/60 pb-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-base font-black text-purple-950 flex items-center gap-2">
                                    <span class="w-7 h-7 rounded-xl bg-purple-600 text-white flex items-center justify-center text-xs shadow-xs">
                                        <i class="fas fa-robot"></i>
                                    </span>Yapay Zeka (AI), 2D Pixel Sprite &amp; Video API Bağlantısı
                                </h3>
                                @if($geminiAnyConfigured)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-black bg-emerald-100 text-emerald-800 border border-emerald-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-600 animate-pulse"></span> Anahtar Tanımlı
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-black bg-amber-100 text-amber-800 border border-amber-200">
                                        Gemini Video API Anahtarı Bekliyor
                                    </span>
                                @endif
                            </div>
                            <p class="text-xs text-purple-800/80 mt-1">
                                <strong>Google Gemini API</strong> anahtarını bağladığınızda hem <strong>Omni 1.2 Flash</strong> gerçek video animasyonu hem <strong>Nano Banana 3</strong> 2D pixel art sprite üretimi hem de <strong>{{ $settings['site_name'] ?? config('app.name', 'TazeBuketler.com') }}</strong> akıllı metin yazarlığı aktif olur.
                            </p>
                        </div>
                        <a href="https://aistudio.google.com/app/apikey" target="_blank" class="inline-flex items-center gap-1.5 text-xs font-black bg-white hover:bg-purple-100 text-purple-700 px-3.5 py-2 rounded-xl border border-purple-200 shadow-2xs transition-colors whitespace-nowrap shrink-0">
                            <i class="fab fa-google text-blue-600"></i> Google AI Studio API Key Al <i class="fas fa-external-link-alt text-[10px] ml-0.5"></i>
                        </a>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
                        <div>
                            <label class="block text-xs font-black text-gray-800 mb-1">AI Sağlayıcısı</label>
                            <select name="ai_provider" class="shadow-sm border border-gray-300 rounded-xl w-full py-2.5 px-3 text-gray-900 text-xs font-bold focus:ring-purple-500 focus:border-purple-500 bg-white">
                                <option value="gemini" {{ ($settings['ai_provider'] ?? 'gemini') == 'gemini' ? 'selected' : '' }}>Google Gemini (Önerilen)</option>
                                <option value="openai" {{ ($settings['ai_provider'] ?? '') == 'openai' ? 'selected' : '' }}>OpenAI (ChatGPT)</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-black text-gray-800 mb-1">AI Metin Modeli</label>
                            <select name="ai_model" class="shadow-sm border border-gray-300 rounded-xl w-full py-2.5 px-3 text-gray-900 text-xs font-bold focus:ring-purple-500 focus:border-purple-500 bg-white">
                                <option value="gemini-4-hydrogen" {{ ($settings['ai_model'] ?? 'gemini-3.6-flash') == 'gemini-4-hydrogen' ? 'selected' : '' }}>Gemini 4 Hydrogen (Yeni Nesil)</option>
                                <option value="gemini-4-neon" {{ ($settings['ai_model'] ?? '') == 'gemini-4-neon' ? 'selected' : '' }}>Gemini 4 Neon</option>
                                <option value="gemini-3.6-flash" {{ ($settings['ai_model'] ?? 'gemini-3.6-flash') == 'gemini-3.6-flash' ? 'selected' : '' }}>Gemini 3.6 Flash (Hızlı &amp; Önerilen)</option>
                                <option value="gemini-3.8-flash" {{ ($settings['ai_model'] ?? '') == 'gemini-3.8-flash' ? 'selected' : '' }}>Gemini 3.8 Flash (Yüksek Zeka)</option>
                                <option value="gemini-3.7-flash" {{ ($settings['ai_model'] ?? '') == 'gemini-3.7-flash' ? 'selected' : '' }}>Gemini 3.7 Flash</option>
                                <option value="gemini-3.5-flash-lite" {{ ($settings['ai_model'] ?? '') == 'gemini-3.5-flash-lite' ? 'selected' : '' }}>Gemini 3.5 Flash Lite (Tasarruflu)</option>
                                <option value="gemini-3.1-pro" {{ ($settings['ai_model'] ?? '') == 'gemini-3.1-pro' ? 'selected' : '' }}>Gemini 3.1 Pro</option>
                                <option value="gpt-4o-mini" {{ ($settings['ai_model'] ?? '') == 'gpt-4o-mini' ? 'selected' : '' }}>OpenAI GPT-4o Mini</option>
                                <option value="gpt-4o" {{ ($settings['ai_model'] ?? '') == 'gpt-4o' ? 'selected' : '' }}>OpenAI GPT-4o</option>
                            </select>
                            <p class="text-[10px] text-gray-400 mt-1">Video için otomatik <code>gemini-omni-1.2-flash</code> kullanılır.</p>
                        </div>

                        <div>
                            <label class="block text-xs font-black text-gray-800 mb-1">Google Gemini API Anahtarı</label>
                            <div class="relative">
                                <input class="shadow-sm border border-gray-300 rounded-xl w-full py-2.5 pl-3.5 pr-9 text-gray-900 text-xs font-mono focus:ring-purple-500 focus:border-purple-500" 
                                       name="gemini_api_key"
                                       :type="showGeminiKey ? 'text' : 'password'"
                                       x-model="geminiKeyInput"
                                       placeholder="AIzaSy...">
                                <button type="button" @click="showGeminiKey = !showGeminiKey" aria-label="Anahtarı Göster"
                                        class="absolute right-2.5 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-700 text-xs cursor-pointer">
                                    <i class="fas" :class="showGeminiKey ? 'fa-eye-slash' : 'fa-eye'"></i>
                                </button>
                            </div>
                            <p class="text-[10px] text-gray-400 mt-1">2D Pixel Video (Omni 1.2 Flash) &amp; Nano Banana 3 anahtarı.</p>
                        </div>

                        <div>
                            <label class="block text-xs font-black text-gray-800 mb-1">OpenAI API Anahtarı (Opsiyonel)</label>
                            <input class="shadow-sm border border-gray-300 rounded-xl w-full py-2.5 px-3.5 text-gray-900 text-xs font-mono focus:ring-purple-500 focus:border-purple-500" 
                                   name="openai_api_key" type="password" 
                                   value="{{ $settings['openai_api_key'] ?? '' }}" 
                                   placeholder="sk-proj-...">
                            <p class="text-[10px] text-gray-400 mt-1">DALL-E 3 ve GPT-4o için kullanılabilir.</p>
                        </div>

                        <div>
                            <label class="block text-xs font-black text-gray-800 mb-1 flex items-center justify-between">
                                <span>Remove.bg API</span>
                                <a href="https://www.remove.bg/api" target="_blank" class="text-purple-600 text-[10px] hover:underline font-bold">Ücretsiz Al</a>
                            </label>
                            <input class="shadow-sm border border-gray-300 rounded-xl w-full py-2.5 px-3.5 text-gray-900 text-xs font-mono focus:ring-purple-500 focus:border-purple-500" 
                                   name="removebg_api_key" type="password" 
                                   value="{{ $settings['removebg_api_key'] ?? '' }}" 
                                   placeholder="rmbg_...">
                            <p class="text-[10px] text-gray-400 mt-1">Görselleri beyaz stüdyo fonuna çevirir.</p>
                        </div>
                    </div>

                    <!-- Canlı Gemini Video & 2D Pixel Art Bağlantı Test Kutusu -->
                    <div class="bg-white/90 rounded-2xl p-4 border border-purple-200/80 flex flex-col gap-3">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div>
                                <div class="text-xs font-black text-purple-950">Video &amp; 2D Pixel Art API Bağlantısını Doğrula</div>
                                <p class="text-[11px] text-slate-600 mt-0.5">
                                    Anahtarı yapıştırıp doğrudan test edin; ardından <strong>Tüm Ayarları Kaydet</strong> butonuna basın.
                                </p>
                            </div>
                            <button type="button" @click="testGeminiConnection()" :disabled="testingGemini"
                                    class="px-4 py-2.5 rounded-xl bg-purple-700 hover:bg-purple-800 disabled:opacity-60 text-white text-xs font-black transition cursor-pointer shrink-0 flex items-center gap-2">
                                <i class="fas fa-plug"></i>
                                <span x-text="testingGemini ? 'Test Ediliyor...' : 'Gemini Video & Pixel API Test Et'"></span>
                            </button>
                        </div>

                        <div x-show="geminiTestResult" x-cloak
                             :class="geminiTestResult?.ok ? 'bg-emerald-50 text-emerald-900 border-emerald-200' : 'bg-rose-50 text-rose-900 border-rose-200'"
                             class="p-3 rounded-xl border text-xs font-bold space-y-2">
                            <div x-text="geminiTestResult?.message"></div>
                            <div x-show="geminiTestResult?.ok" class="flex flex-wrap gap-2 text-[10px] font-black">
                                <span class="px-2.5 py-1 rounded-lg border"
                                      :class="geminiTestResult?.capabilities?.video_omni ? 'bg-emerald-100 text-emerald-800 border-emerald-300' : 'bg-amber-100 text-amber-800 border-amber-300'"
                                      x-text="geminiTestResult?.capabilities?.video_omni ? 'Omni 1.2 Flash Video ✓' : 'Omni Video (Paid Tier Gerekir)'"></span>
                                <span class="px-2.5 py-1 rounded-lg border"
                                      :class="geminiTestResult?.capabilities?.image_nano_banana ? 'bg-emerald-100 text-emerald-800 border-emerald-300' : 'bg-amber-100 text-amber-800 border-amber-300'"
                                      x-text="geminiTestResult?.capabilities?.image_nano_banana ? 'Nano Banana 2D Sprite ✓' : 'Nano Banana (Paid Tier Gerekir)'"></span>
                                <span class="px-2.5 py-1 rounded-lg border"
                                      :class="geminiTestResult?.capabilities?.music_lyria ? 'bg-emerald-100 text-emerald-800 border-emerald-300' : 'bg-slate-100 text-slate-700 border-slate-300'"
                                      x-text="geminiTestResult?.capabilities?.music_lyria ? 'Lyria 3.5 Müzik ✓' : 'Lyria Müzik Kısıtlı'"></span>
                                <span class="px-2.5 py-1 rounded-lg border"
                                      :class="geminiTestResult?.capabilities?.tts ? 'bg-emerald-100 text-emerald-800 border-emerald-300' : 'bg-slate-100 text-slate-700 border-slate-300'"
                                      x-text="geminiTestResult?.capabilities?.tts ? 'Gemini 3.8 TTS ✓' : 'Gemini TTS Kısıtlı'"></span>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-black text-gray-800 mb-1">Firma Adı &amp; Özel Yapay Zeka Talimatı (Prompt)
                        </label>
                        <textarea name="ai_system_prompt" rows="3" 
                                  class="shadow-sm border border-gray-300 rounded-2xl w-full p-3 text-xs text-gray-800 focus:ring-purple-500 focus:border-purple-500"
                                  placeholder="Yapay zekanın ürünleri nasıl yazmasını istediğinizi buraya yazın...">{{ $settings['ai_system_prompt'] ?? "Sen TazeBuketler.com firmasının uzman çiçekçilik ve e-ticaret metin yazarısın. Çekilen veya girilen ürün verisini inceleyerek rakip firma isimlerini temizle; firmamızın taze mezat çiçeği garantisi, fotoğraflı buket onayı ve aynı gün hızlı kurye teslimat güvencesini vurgulayarak sıcak, samimi ve zengin HTML olarak yeniden yaz." }}</textarea>
                        <p class="text-[10px] text-gray-500 mt-1">Yapay zeka tüm ürünleri bu talimat doğrultusunda firmanıza özel hale getirir.</p>
                    </div>
                </div>

                <!-- 7. YENİ MÜŞTERİ HOŞ GELDİN PROMOSYONU (KUPON AYARLARI) -->
                <div class="bg-gradient-to-br from-amber-50/60 via-orange-50/40 to-white p-6 sm:p-8 rounded-3xl border border-amber-200/80 shadow-sm space-y-5 mt-6">
                    <div class="border-b border-amber-200/60 pb-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div>
                            <h3 class="text-base font-black text-amber-950 flex items-center gap-2">
                                <span class="w-7 h-7 rounded-xl bg-amber-500 text-white flex items-center justify-center text-xs shadow-xs">
                                    <i class="fas fa-gift"></i>
                                </span>Yeni Müşteri Hoş Geldin Promosyonu (Otomatik Kupon)
                            </h3>
                            <p class="text-xs text-amber-800/80 mt-1">Web sitenize yeni kayıt olan her müşterinin hesabına otomatik tanımlanacak indirim kuponunu buradan yönetebilirsiniz.
                            </p>
                        </div>
                        <div class="flex items-center gap-2">
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="hidden" name="welcome_coupon_enabled" value="0">
                                <input type="checkbox" name="welcome_coupon_enabled" value="1" 
                                       {{ ($settings['welcome_coupon_enabled'] ?? '1') == '1' ? 'checked' : '' }} 
                                       class="sr-only peer">
                                <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-amber-600"></div>
                                <span class="ml-2 text-xs font-black text-amber-950">Promosyon Aktif</span>
                            </label>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                        <div>
                            <label class="block text-xs font-black text-gray-800 mb-1">Promosyon Kupon Kodu</label>
                            <input class="shadow-sm border border-gray-300 rounded-xl w-full py-2.5 px-3.5 text-gray-900 text-xs font-mono font-black focus:ring-amber-500 focus:border-amber-500 uppercase" 
                                   name="welcome_coupon_code" type="text" 
                                   value="{{ $settings['welcome_coupon_code'] ?? 'HOSGELDIN150' }}" 
                                   placeholder="HOSGELDIN150">
                            <p class="text-[10px] text-gray-400 mt-1">Kayıt olan müşterinin hesabında görünecektir.</p>
                        </div>

                        <div>
                            <label class="block text-xs font-black text-gray-800 mb-1">İndirim Türü</label>
                            <select name="welcome_coupon_type" class="shadow-sm border border-gray-300 rounded-xl w-full py-2.5 px-3 text-gray-900 text-xs font-bold focus:ring-amber-500 focus:border-amber-500 bg-white">
                                <option value="fixed" {{ ($settings['welcome_coupon_type'] ?? 'fixed') == 'fixed' ? 'selected' : '' }}>Sabit Tutar İndirimi (TL)</option>
                                <option value="percent" {{ ($settings['welcome_coupon_type'] ?? '') == 'percent' ? 'selected' : '' }}>Yüzde İndirimi (%)</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-black text-gray-800 mb-1">İndirim Miktarı (TL veya %)</label>
                            <input class="shadow-sm border border-gray-300 rounded-xl w-full py-2.5 px-3.5 text-gray-900 text-xs font-bold focus:ring-amber-500 focus:border-amber-500" 
                                   name="welcome_coupon_discount" type="number" step="1" 
                                   value="{{ $settings['welcome_coupon_discount'] ?? 150 }}" 
                                   placeholder="150">
                            <p class="text-[10px] text-gray-400 mt-1">Sabit ise TL, yüzde ise oran giriniz.</p>
                        </div>

                        <div>
                            <label class="block text-xs font-black text-gray-800 mb-1">Minimum Sepet Tutarı (TL)</label>
                            <input class="shadow-sm border border-gray-300 rounded-xl w-full py-2.5 px-3.5 text-gray-900 text-xs font-bold focus:ring-amber-500 focus:border-amber-500" 
                                   name="welcome_coupon_min_order" type="number" step="1" 
                                   value="{{ $settings['welcome_coupon_min_order'] ?? 500 }}" 
                                   placeholder="500">
                            <p class="text-[10px] text-gray-400 mt-1">Kuponun geçerli olacağı en düşük sepet tutarı.</p>
                        </div>
                    </div>
                </div>

                <!-- 8. KENDİ BUKETİNİ OLUŞTUR & ÇİÇEK ATÖLYESİ AYARLARI (DESTE MİMARİSİ) -->
                @php
                    $bouquetStems = \App\Models\BouquetStem::query()->orderBy('sort_order')->orderBy('id')->get();
                    $activeStemsCount = $bouquetStems->where('is_active', true)->count();
                    $bouquetSizesCount = \App\Models\BouquetSize::query()->where('is_active', true)->count();
                    $bouquetPackagesCount = \App\Models\BouquetPackage::query()->where('is_active', true)->count();
                    $bouquetRibbonsCount = \App\Models\BouquetRibbon::query()->where('is_active', true)->count();
                @endphp

                <div class="bg-white p-6 sm:p-8 rounded-3xl border border-slate-200/80 shadow-sm space-y-6 mt-6">
                    <div class="border-b border-slate-200/60 pb-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <h3 class="text-base font-black text-slate-900 flex items-center gap-2">
                                <span class="w-8 h-8 rounded-xl bg-emerald-700 text-white flex items-center justify-center text-xs shadow-xs">
                                    <i class="fas fa-seedling"></i>
                                </span>Kendi Buketini Tasarla &amp; Atölye Kuralları
                            </h3>
                            <p class="text-xs text-slate-500 mt-1">
                                Müşterilerin dal seçerek özel buket tasarladığı atölyenin çalışma durumunu ve minimum dal şartını belirleyin.
                            </p>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="hidden" name="custom_bouquet_enabled" value="0">
                                <input type="checkbox" name="custom_bouquet_enabled" value="1"
                                       {{ ($settings['custom_bouquet_enabled'] ?? '1') == '1' ? 'checked' : '' }}
                                       class="sr-only peer">
                                <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-emerald-700"></div>
                                <span class="ml-2 text-xs font-black text-slate-900">Buket Sihirbazı Aktif</span>
                            </label>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">
                        <!-- Minimum Dal Şartı -->
                        <div class="lg:col-span-5 bg-slate-50/80 rounded-2xl p-4 sm:p-5 border border-slate-200/80 flex flex-col justify-between space-y-3">
                            <div>
                                <label class="block text-xs font-black text-slate-900 mb-1.5">
                                    Minimum Çiçek Dalı Zorunluluğu
                                </label>
                                <div class="flex items-center gap-2.5">
                                    <input class="shadow-2xs border border-slate-300 rounded-xl w-28 py-2 px-3 text-slate-900 text-xs font-black focus:ring-emerald-600 focus:border-emerald-600 text-center bg-white"
                                           name="custom_bouquet_min_stems" type="number" min="1" max="101" step="1"
                                           value="{{ $settings['custom_bouquet_min_stems'] ?? 7 }}">
                                    <span class="text-xs font-bold text-slate-600">Dal (Önerilen: 7)</span>
                                </div>
                                <p class="text-[11px] text-slate-500 mt-2 leading-relaxed">
                                    Müşteri buket oluştururken sepette en az bu kadar çiçek dalı bulundurmalıdır.
                                </p>
                            </div>

                            <div class="pt-3 border-t border-slate-200/70 flex flex-wrap gap-1.5 text-[11px] font-bold">
                                <span class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-slate-700">
                                    🌸 {{ $activeStemsCount }}/{{ $bouquetStems->count() }} Dal Çiçek
                                </span>
                                <span class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-slate-700">
                                    💐 {{ $bouquetSizesCount }} Boyut
                                </span>
                                <span class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-slate-700">
                                    🎁 {{ $bouquetPackagesCount }} Ambalaj
                                </span>
                                <span class="px-2.5 py-1 rounded-lg bg-white border border-slate-200 text-slate-700">
                                    🎀 {{ $bouquetRibbonsCount }} Kurdele
                                </span>
                            </div>
                        </div>

                        <!-- Deste Stili Malzeme & Mezat Yönetimi Yönlendirme Kartı -->
                        <div class="lg:col-span-7 bg-emerald-50/60 border border-emerald-200/80 rounded-2xl p-4 sm:p-5 flex flex-col justify-between gap-4">
                            <div class="space-y-2">
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <span class="text-[10px] font-black uppercase tracking-wider text-emerald-800 bg-emerald-100 px-2.5 py-0.5 rounded-full">
                                            Tek Merkezden Yönetim
                                        </span>
                                        <h4 class="text-sm font-black text-slate-900 mt-1.5">
                                            Buket Malzemeleri, Görseller &amp; Günlük Mezat Dal Fiyatları
                                        </h4>
                                    </div>
                                </div>
                                <p class="text-xs text-slate-600 leading-relaxed">
                                    Tekli çiçek dalları, satır içi hızlı dal fiyatı güncellemesi, fotoğraf yükleme, buket boyutu, ambalaj kağıtları ve kurdele seçenekleri ayrı atölye modülünden yönetilir.
                                </p>

                                @if($bouquetStems->isNotEmpty())
                                    <div class="flex flex-wrap gap-1.5 pt-1">
                                        @foreach($bouquetStems->take(6) as $stemPreview)
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-white/90 border border-emerald-200/70 text-[11px] font-bold text-slate-700">
                                                <span class="w-2 h-2 rounded-full {{ $stemPreview->is_active ? 'bg-emerald-500' : 'bg-slate-300' }}"></span>
                                                <span class="truncate max-w-[130px]">{{ $stemPreview->name }}</span>
                                                <span class="font-mono text-emerald-800">₺{{ number_format((float) $stemPreview->price, 0, ',', '.') }}</span>
                                            </span>
                                        @endforeach
                                        @if($bouquetStems->count() > 6)
                                            <span class="inline-flex items-center px-2.5 py-1 rounded-lg bg-emerald-100/80 text-[11px] font-black text-emerald-900">
                                                +{{ $bouquetStems->count() - 6 }} çeşit daha
                                            </span>
                                        @endif
                                    </div>
                                @endif
                            </div>

                            <div class="flex flex-wrap items-center gap-2.5 pt-2 border-t border-emerald-200/60">
                                <a href="{{ route('admin.bouquet-items.index') }}"
                                   class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-800 hover:bg-emerald-900 text-white text-xs font-black shadow-xs transition">
                                    <i class="fas fa-sliders-h"></i>
                                    <span>Buket Malzemeleri &amp; Fiyat Yönetimine Git</span>
                                    <i class="fas fa-arrow-right text-[10px]"></i>
                                </a>
                                <a href="{{ route('custom-bouquet.index') }}" target="_blank"
                                   class="inline-flex items-center gap-1.5 px-3.5 py-2.5 rounded-xl bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 text-xs font-bold transition">
                                    <i class="fas fa-external-link-alt text-[10px]"></i>
                                    <span>Canlı Sihirbazı Gör</span>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 9. NETGSM WHATSAPP BUSINESS API & OTOMATİK BİLDİRİMLER -->
                @php
                    $netgsmService = app(\App\Services\NetgsmWhatsappService::class);
                    $netgsmEnabled = ($settings['netgsm_wp_enabled'] ?? '0') == '1';
                    $netgsmConfigured = $netgsmService->isConfigured();
                    $netgsmAuthType = $settings['netgsm_wp_auth_type'] ?? config('services.netgsm_whatsapp.auth_type', 'basic');
                @endphp

                <div x-data="{
                        authType: '{{ $netgsmAuthType }}',
                        showPass: false,
                        showToken: false,
                        testPhone: '{{ $settings['netgsm_wp_admin_phone'] ?? ($settings['whatsapp'] ?? '') }}',
                        testTemplate: '',
                        testing: false,
                        testResult: null,
                        async sendNetgsmTest() {
                            this.testing = true;
                            this.testResult = null;
                            try {
                                const res = await fetch('{{ route('admin.settings.netgsmTest') }}', {
                                    method: 'POST',
                                    headers: {
                                        'Content-Type': 'application/json',
                                        'Accept': 'application/json',
                                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                                    },
                                    body: JSON.stringify({
                                        phone: this.testPhone,
                                        template: this.testTemplate
                                    })
                                });
                                const data = await res.json();
                                this.testResult = {
                                    ok: Boolean(data.ok),
                                    message: data.message || (data.ok ? 'Başarılı' : 'Hata oluştu'),
                                    debug: data.debug || ''
                                };
                            } catch (e) {
                                this.testResult = { ok: false, message: 'İstek gönderilirken ağ hatası oluştu.' };
                            } finally {
                                this.testing = false;
                            }
                        }
                     }"
                     class="bg-gradient-to-br from-emerald-50/70 via-white to-white p-6 sm:p-8 rounded-3xl border border-emerald-200/80 shadow-sm space-y-6 mt-6">

                    <div class="border-b border-emerald-200/60 pb-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-base font-black text-emerald-950 flex items-center gap-2">
                                    <span class="w-8 h-8 rounded-xl bg-[#25D366] text-white flex items-center justify-center text-sm shadow-xs">
                                        <i class="fab fa-whatsapp"></i>
                                    </span>Netgsm WhatsApp API &amp; Otomatik Bildirimler
                                </h3>
                                @if($netgsmEnabled && $netgsmConfigured)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-black bg-emerald-100 text-emerald-800 border border-emerald-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-600 animate-pulse"></span> Aktif &amp; Bağlı
                                    </span>
                                @elseif($netgsmConfigured)
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-black bg-amber-100 text-amber-800 border border-amber-200">
                                        Bilgiler Girildi (Pasif)
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-black bg-slate-100 text-slate-600 border border-slate-200">
                                        Token / API Bekliyor
                                    </span>
                                @endif
                            </div>
                            <p class="text-xs text-slate-600 mt-1">
                                Netgsm WhatsApp Business API bilgilerinizi ve tokenlarınızı girerek yeni sipariş düştüğünde kendinize, fotoğraf ve kurye aşamalarında müşteriye otomatik WhatsApp mesajı gönderin.
                            </p>
                        </div>

                        <label class="relative inline-flex items-center cursor-pointer shrink-0">
                            <input type="hidden" name="netgsm_wp_enabled" value="0">
                            <input type="checkbox" name="netgsm_wp_enabled" value="1"
                                   {{ $netgsmEnabled ? 'checked' : '' }}
                                   class="sr-only peer">
                            <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-emerald-600"></div>
                            <span class="ml-2 text-xs font-black text-emerald-950">Entegrasyon Aktif</span>
                        </label>
                    </div>

                    <!-- Kimlik & Bağlantı Alanları -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-black text-gray-800 mb-1">Kimlik Doğrulama (Auth Tipi)</label>
                            <select name="netgsm_wp_auth_type" x-model="authType"
                                    class="shadow-sm border border-gray-300 rounded-xl w-full py-2.5 px-3 text-gray-900 text-xs font-bold focus:ring-emerald-600 focus:border-emerald-600 bg-white">
                                <option value="basic">HTTP Basic Auth (Alt Kullanıcı + Şifre — Resmi)</option>
                                <option value="bearer">Bearer Token (Hazır Token ile Doğrudan)</option>
                                <option value="auth_v3">Authorization API v3 (Otomatik Token Üretimi)</option>
                            </select>
                            <p class="text-[10px] text-gray-500 mt-1">Netgsm WhatsApp API standart olarak Basic Auth veya Bearer Token kabul eder.</p>
                        </div>

                        <div>
                            <label class="block text-xs font-black text-gray-800 mb-1">Netgsm Alt Kullanıcı Adı / Abone No</label>
                            <input class="shadow-sm border border-gray-300 rounded-xl w-full py-2.5 px-3.5 text-gray-900 text-xs font-mono font-bold focus:ring-emerald-600 focus:border-emerald-600 bg-white"
                                   name="netgsm_wp_username" type="text"
                                   value="{{ $settings['netgsm_wp_username'] ?? '' }}"
                                   placeholder="Örn: 850XXXXXXX veya alt kullanici">
                            <p class="text-[10px] text-gray-500 mt-1">Netgsm API alt kullanıcı adınız (Basic / v3 Token için).</p>
                        </div>

                        <div>
                            <label class="block text-xs font-black text-gray-800 mb-1">Netgsm API Şifresi</label>
                            <div class="relative">
                                <input class="shadow-sm border border-gray-300 rounded-xl w-full py-2.5 pl-3.5 pr-10 text-gray-900 text-xs font-mono focus:ring-emerald-600 focus:border-emerald-600 bg-white"
                                       name="netgsm_wp_password" :type="showPass ? 'text' : 'password'"
                                       value="{{ $settings['netgsm_wp_password'] ?? '' }}"
                                       placeholder="API şifreniz">
                                <button type="button" @click="showPass = !showPass" aria-label="Şifreyi Göster"
                                        class="absolute right-2.5 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-700 text-xs cursor-pointer">
                                    <i class="fas" :class="showPass ? 'fa-eye-slash' : 'fa-eye'"></i>
                                </button>
                            </div>
                        </div>

                        <div class="lg:col-span-2">
                            <label class="block text-xs font-black text-gray-800 mb-1">Netgsm Bearer / WhatsApp API Token</label>
                            <div class="relative">
                                <input class="shadow-sm border border-gray-300 rounded-xl w-full py-2.5 pl-3.5 pr-10 text-gray-900 text-xs font-mono focus:ring-emerald-600 focus:border-emerald-600 bg-white"
                                       name="netgsm_wp_token" :type="showToken ? 'text' : 'password'"
                                       value="{{ $settings['netgsm_wp_token'] ?? '' }}"
                                       placeholder="eyJhbGciOiJIUzI1NiIs... veya Netgsm WhatsApp tokenınız">
                                <button type="button" @click="showToken = !showToken" aria-label="Tokenı Göster"
                                        class="absolute right-2.5 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-700 text-xs cursor-pointer">
                                    <i class="fas" :class="showToken ? 'fa-eye-slash' : 'fa-eye'"></i>
                                </button>
                            </div>
                            <p class="text-[10px] text-gray-500 mt-1">Panelden doğrudan Bearer Token üretip aldıysanız buraya yapıştırın ve Auth Tipini <strong>Bearer Token</strong> seçin.</p>
                        </div>

                        <div>
                            <label class="block text-xs font-black text-gray-800 mb-1">Gönderen WhatsApp Hattı (from - Opsiyonel)</label>
                            <input class="shadow-sm border border-gray-300 rounded-xl w-full py-2.5 px-3.5 text-gray-900 text-xs font-mono font-bold focus:ring-emerald-600 focus:border-emerald-600 bg-white"
                                   name="netgsm_wp_from" type="text"
                                   value="{{ $settings['netgsm_wp_from'] ?? '' }}"
                                   placeholder="90850XXXXXXX">
                            <p class="text-[10px] text-gray-500 mt-1">Birden fazla onaylı numaranız varsa yazın; tek hatta boş bırakabilirsiniz.</p>
                        </div>

                        <div>
                            <label class="block text-xs font-black text-gray-800 mb-1">Yönetici / Usta Sipariş Bildirim Numarası</label>
                            <input class="shadow-sm border border-gray-300 rounded-xl w-full py-2.5 px-3.5 text-gray-900 text-xs font-mono font-bold focus:ring-emerald-600 focus:border-emerald-600 bg-white"
                                   name="netgsm_wp_admin_phone" type="text"
                                   x-model="testPhone"
                                   value="{{ $settings['netgsm_wp_admin_phone'] ?? ($settings['whatsapp'] ?? '') }}"
                                   placeholder="905XXXXXXXXX">
                            <p class="text-[10px] text-gray-500 mt-1">Yeni sipariş düştüğünde WhatsApp alarmı bu numaraya gider.</p>
                        </div>

                        <div class="lg:col-span-2">
                            <label class="block text-xs font-black text-gray-800 mb-1">Netgsm WhatsApp API Base URL</label>
                            <input class="shadow-sm border border-gray-300 rounded-xl w-full py-2.5 px-3.5 text-gray-700 text-xs font-mono focus:ring-emerald-600 focus:border-emerald-600 bg-white"
                                   name="netgsm_wp_base_url" type="url"
                                   value="{{ $settings['netgsm_wp_base_url'] ?? 'https://whatsappapi.netgsm.com.tr/v1/netgsm/whatsapp' }}"
                                   placeholder="https://whatsappapi.netgsm.com.tr/v1/netgsm/whatsapp">
                        </div>
                    </div>

                    <!-- Otomatik Bildirim Tetikleyicileri & Opsiyonel Meta Şablonları -->
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 pt-2 border-t border-emerald-200/60">
                        <div class="bg-white/90 rounded-2xl p-4 border border-emerald-100 space-y-3">
                            <h4 class="text-xs font-black text-slate-900 uppercase tracking-wider">Otomatik WhatsApp Tetikleyicileri</h4>

                            <label class="flex items-center justify-between gap-3 cursor-pointer p-2 rounded-xl hover:bg-emerald-50/50">
                                <div>
                                    <span class="block text-xs font-bold text-slate-800">1. Yeni Sipariş Yönetici / Usta Bildirimi</span>
                                    <span class="text-[10px] text-slate-500">Sipariş geldiğinde veya PayTR onaylandığında atölye telefonuna düşer</span>
                                </div>
                                <input type="hidden" name="netgsm_wp_notify_admin_order" value="0">
                                <input type="checkbox" name="netgsm_wp_notify_admin_order" value="1"
                                       {{ ($settings['netgsm_wp_notify_admin_order'] ?? '1') == '1' ? 'checked' : '' }}
                                       class="rounded text-emerald-600 focus:ring-emerald-500">
                            </label>

                            <label class="flex items-center justify-between gap-3 cursor-pointer p-2 rounded-xl hover:bg-emerald-50/50">
                                <div>
                                    <span class="block text-xs font-bold text-slate-800">2. Müşteriye Sipariş Alındı &amp; Takip Linki</span>
                                    <span class="text-[10px] text-slate-500">Sipariş sonrası müşteriye sipariş no ve canlı takip linki gider</span>
                                </div>
                                <input type="hidden" name="netgsm_wp_notify_customer_order" value="0">
                                <input type="checkbox" name="netgsm_wp_notify_customer_order" value="1"
                                       {{ ($settings['netgsm_wp_notify_customer_order'] ?? '1') == '1' ? 'checked' : '' }}
                                       class="rounded text-emerald-600 focus:ring-emerald-500">
                            </label>

                            <label class="flex items-center justify-between gap-3 cursor-pointer p-2 rounded-xl hover:bg-emerald-50/50">
                                <div>
                                    <span class="block text-xs font-bold text-slate-800">3. Hazırlık Fotoğrafı Otomatik Gönderimi</span>
                                    <span class="text-[10px] text-slate-500">Usta fotoğraf yüklediği an müşteriye görsel + takip mesajı iletilir</span>
                                </div>
                                <input type="hidden" name="netgsm_wp_notify_customer_photo" value="0">
                                <input type="checkbox" name="netgsm_wp_notify_customer_photo" value="1"
                                       {{ ($settings['netgsm_wp_notify_customer_photo'] ?? '1') == '1' ? 'checked' : '' }}
                                       class="rounded text-emerald-600 focus:ring-emerald-500">
                            </label>

                            <label class="flex items-center justify-between gap-3 cursor-pointer p-2 rounded-xl hover:bg-emerald-50/50">
                                <div>
                                    <span class="block text-xs font-bold text-slate-800">4. Kuryede &amp; Teslim Edildi Bildirimleri</span>
                                    <span class="text-[10px] text-slate-500">Kuryeye çıkınca ve teslim edilince müşteriye durum bilgisi gönderilir</span>
                                </div>
                                <input type="hidden" name="netgsm_wp_notify_customer_status" value="0">
                                <input type="checkbox" name="netgsm_wp_notify_customer_status" value="1"
                                       {{ ($settings['netgsm_wp_notify_customer_status'] ?? '1') == '1' ? 'checked' : '' }}
                                       class="rounded text-emerald-600 focus:ring-emerald-500">
                            </label>
                        </div>

                        <div class="bg-white/90 rounded-2xl p-4 border border-emerald-100 space-y-3">
                            <div>
                                <h4 class="text-xs font-black text-slate-900 uppercase tracking-wider">Onaylı Meta Şablon Adları (Opsiyonel)</h4>
                                <p class="text-[10px] text-slate-500 mt-0.5">
                                    24 saatlik sohbet penceresi dışında müşteriye ilk mesajı göndermek için Meta onaylı şablon adlarınızı buraya girebilirsiniz. Boş bırakılırsa standart metin/görsel gönderilir.
                                </p>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                <div>
                                    <label class="block text-[10px] font-bold text-slate-700 mb-1">Sipariş Alındı Şablonu</label>
                                    <input class="border border-gray-300 rounded-xl w-full py-2 px-3 text-xs font-mono"
                                           name="netgsm_wp_tpl_order" type="text"
                                           value="{{ $settings['netgsm_wp_tpl_order'] ?? '' }}"
                                           placeholder="siparis_alindi_tr">
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold text-slate-700 mb-1">Fotoğraf Hazır Şablonu</label>
                                    <input class="border border-gray-300 rounded-xl w-full py-2 px-3 text-xs font-mono"
                                           name="netgsm_wp_tpl_photo" type="text"
                                           value="{{ $settings['netgsm_wp_tpl_photo'] ?? '' }}"
                                           placeholder="cicek_foto_onay_tr">
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold text-slate-700 mb-1">Kurye Yola Çıktı Şablonu</label>
                                    <input class="border border-gray-300 rounded-xl w-full py-2 px-3 text-xs font-mono"
                                           name="netgsm_wp_tpl_courier" type="text"
                                           value="{{ $settings['netgsm_wp_tpl_courier'] ?? '' }}"
                                           placeholder="kurye_yolda_tr">
                                </div>
                                <div>
                                    <label class="block text-[10px] font-bold text-slate-700 mb-1">Teslim Edildi Şablonu</label>
                                    <input class="border border-gray-300 rounded-xl w-full py-2 px-3 text-xs font-mono"
                                           name="netgsm_wp_tpl_delivered" type="text"
                                           value="{{ $settings['netgsm_wp_tpl_delivered'] ?? '' }}"
                                           placeholder="teslim_edildi_tr">
                                </div>
                            </div>

                            <!-- Canlı Bağlantı Test Kutusu -->
                            <div class="pt-2.5 border-t border-emerald-100 space-y-2">
                                <span class="block text-[10px] font-black text-emerald-900 uppercase">Canlı Test Mesajı Gönder (Önce Ayarları Kaydedin)</span>
                                <div class="flex flex-col sm:flex-row gap-2">
                                    <input type="text" x-model="testPhone"
                                           placeholder="905XXXXXXXXX"
                                           class="flex-1 border border-gray-300 rounded-xl py-2 px-3 text-xs font-mono">
                                    <input type="text" x-model="testTemplate"
                                           placeholder="Şablon adı (opsiyonel)"
                                           class="sm:w-40 border border-gray-300 rounded-xl py-2 px-3 text-xs font-mono">
                                    <button type="button" @click="sendNetgsmTest()" :disabled="testing"
                                            class="px-4 py-2 bg-emerald-700 hover:bg-emerald-800 disabled:opacity-60 text-white rounded-xl text-xs font-black transition cursor-pointer shrink-0 flex items-center justify-center gap-1.5">
                                        <i class="fab fa-whatsapp"></i>
                                        <span x-text="testing ? 'Gönderiliyor...' : 'Test Gönder'"></span>
                                    </button>
                                </div>
                                <div x-show="testResult" x-cloak
                                     :class="testResult?.ok ? 'bg-emerald-100 text-emerald-900 border-emerald-300' : 'bg-rose-100 text-rose-900 border-rose-300'"
                                     class="p-2.5 rounded-xl border text-[11px] font-bold space-y-1">
                                    <div x-text="testResult?.message"></div>
                                    <div x-show="testResult?.debug" class="text-[10px] font-mono opacity-80 break-all" x-text="'Netgsm Yanıtı: ' + testResult?.debug"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- KAYDET BUTONU -->
                <div class="pt-6 flex justify-end">
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-black text-xs px-8 py-3.5 rounded-2xl shadow-lg transition-all transform active:scale-95 flex items-center gap-2">
                        <i class="fas fa-save"></i> Tüm Ayarları Kaydet
                    </button>
                </div>

            </form>

        </div>
    </div>
</x-app-layout>
