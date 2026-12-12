<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="font-black text-2xl text-gray-800 leading-tight flex items-center gap-2.5">
                    <i class="fas fa-search-dollar text-emerald-600"></i> Google SEO, Meta &amp; Takip Kodları
                </h2>
                <p class="text-xs text-gray-500 mt-1">Google aramalarında üst sıralara çıkmak için meta başlıkları, kelime bulutu ve analitik kodlarını yönetin</p>
            </div>
            <span class="inline-flex items-center gap-1.5 bg-emerald-100 text-emerald-800 text-xs font-black px-3.5 py-1.5 rounded-full border border-emerald-200 shadow-sm">
                <i class="fas fa-shield-alt"></i> SEO 100% Uyumlu
            </span>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if(session('success'))
                <div class="bg-emerald-50 border-l-4 border-emerald-500 p-4 text-emerald-800 rounded-r-2xl shadow-sm text-sm font-bold flex items-center gap-2">
                    <i class="fas fa-check-circle text-emerald-600 text-lg"></i>
                    {{ session('success') }}
                </div>
            @endif

            <form method="POST" action="{{ route('admin.marketing.store') }}" enctype="multipart/form-data">
                @csrf

                @php
                    $defaultSeoTitle = trim((string) ($settings['seo_title'] ?? '')) ?: 'TazeBuketler.com — Taze Çiçekler & En Uygun Buketler';
                    $defaultSeoDesc = trim((string) ($settings['seo_description'] ?? '')) ?: 'Taze buket, en uygun çiçekler ve en uygun buketler TazeBuketler.com\'da! Gül, orkide ve papatyalar aynı gün ücretsiz teslimat ve foto onayıyla kapıda.';
                    $defaultFooterTags = trim((string) ($settings['seo_footer_tags'] ?? ''));
                    if ($defaultFooterTags === '' || preg_match('/su arıtma|membran|filtre|cihaz/i', $defaultFooterTags)) {
                        $defaultFooterTags = 'taze buket, taze çiçekler, en uygun çiçekler, en uygun buketler, aynı gün çiçek siparişi, istanbul çiçekçi, kırmızı gül buketi, orkide siparişi, vazoda çiçekler, kutuda güller, papatya buketi, sevgiliye çiçek, doğum günü çiçeği, açılış çelengi, fotoğraflı çiçek onayı, esenyurt çiçekçi, kadıköy çiçek siparişi, beşiktaş çiçek gönder, üsküdar çiçekçi, bakırköy çiçek siparişi, ataşehir çiçek, beyoğlu çiçekçi, şişli çiçek gönder';
                    }
                @endphp

                <!-- 1. GOOGLE SERP META BİLGİLERİ -->
                <div class="bg-white rounded-3xl p-6 sm:p-8 border border-gray-200/80 shadow-sm space-y-6"
                     x-data="{
                        title: @js($defaultSeoTitle),
                        desc: @js($defaultSeoDesc)
                     }">
                    
                    <div class="border-b border-gray-100 pb-4">
                        <h3 class="text-base font-black text-gray-900 flex items-center gap-2">
                            <i class="fab fa-google text-blue-600"></i> Google Arama Sonucu Meta Bilgileri
                        </h3>
                        <p class="text-xs text-gray-500 mt-1">Google arama sonuçlarında kullanıcıların göreceği başlık ve tanıtım yazısı.</p>
                    </div>

                    <!-- Canlı SERP Önizlemesi -->
                    <div class="p-5 bg-gray-50 rounded-2xl border border-gray-200">
                        <span class="text-[11px] font-bold text-gray-400 uppercase tracking-wider block mb-2">
                            <i class="fab fa-google text-blue-500 mr-1"></i> Google Arama Sonucu Canlı Önizlemesi:
                        </span>
                        <div class="font-sans max-w-2xl">
                            <div class="flex items-center gap-2 text-xs text-gray-700 mb-1">
                                <span class="w-4 h-4 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center text-[10px] font-bold"><i class="fas fa-globe"></i></span>
                                <span class="text-gray-800 font-medium truncate">{{ url('/') }}</span>
                            </div>
                            <h4 class="text-blue-800 hover:underline text-lg sm:text-xl font-medium leading-snug cursor-pointer mb-1 line-clamp-1" x-text="title || 'Site Başlığı Buraya Gelecek'"></h4>
                            <p class="text-gray-600 text-xs sm:text-sm leading-relaxed line-clamp-2" x-text="desc || 'Site açıklaması burada görünecek.'"></p>
                        </div>
                    </div>

                    <!-- Title & Description -->
                    <div class="space-y-4">
                        <div>
                            <div class="flex justify-between items-center mb-1">
                                <label class="block text-xs font-bold text-gray-800">Site Meta Başlığı (SEO Title)</label>
                                <span class="text-xs font-bold text-gray-400">
                                    <span x-text="title.length"></span> / 60 Karakter
                                </span>
                            </div>
                            <input type="text" name="seo_title" x-model="title"
                                   class="shadow-sm border border-gray-300 rounded-2xl w-full py-2.5 px-3.5 text-gray-900 text-xs font-medium focus:ring-blue-500 focus:border-blue-500">
                        </div>

                        <div>
                            <div class="flex justify-between items-center mb-1">
                                <label class="block text-xs font-bold text-gray-800">Site Meta Açıklaması (Meta Description)</label>
                                <span class="text-xs font-bold text-gray-400">
                                    <span x-text="desc.length"></span> / 160 Karakter
                                </span>
                            </div>
                            <textarea name="seo_description" rows="3" x-model="desc"
                                      class="shadow-sm border border-gray-300 rounded-2xl w-full py-2.5 px-3.5 text-gray-900 text-xs font-medium focus:ring-blue-500 focus:border-blue-500"></textarea>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-gray-800 mb-1">Anahtar Kelimeler (Meta Keywords)</label>
                                <input type="text" name="seo_keywords" value="{{ $settings['seo_keywords'] ?? '' }}"
                                       placeholder="çiçek siparişi, taze buket, istanbul çiçekçi, aynı gün teslimat, gül buketi, orkide"
                                       class="shadow-sm border border-gray-300 rounded-2xl w-full py-2 px-3 text-gray-900 text-xs focus:ring-blue-500 focus:border-blue-500">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-gray-800 mb-1">Robots Arama İzni</label>
                                <select name="seo_robots" class="shadow-sm border border-gray-300 rounded-2xl w-full py-2 px-3 text-gray-900 text-xs font-bold focus:ring-blue-500 focus:border-blue-500 bg-white">
                                    <option value="index, follow" {{ ($settings['seo_robots'] ?? 'index, follow') == 'index, follow' ? 'selected' : '' }}>index, follow (Açık - Önerilen)</option>
                                    <option value="noindex, nofollow" {{ ($settings['seo_robots'] ?? '') == 'noindex, nofollow' ? 'selected' : '' }}>noindex, nofollow (Gizle)</option>
                                </select>
                            </div>
                        </div>
                    </div>

                </div>

                <!-- 2. ANAHTAR KELİME BULUTU -->
                <div class="bg-white rounded-3xl p-6 sm:p-8 border border-gray-200/80 shadow-sm space-y-4 mt-6"
                     x-data="{
                        tagsText: @js($defaultFooterTags),
                        newTag: '',
                        get tags() {
                            return this.tagsText.split(',').map(t => t.trim()).filter(t => t.length > 0);
                        },
                        addTag() {
                            let tag = this.newTag.trim();
                            if (tag && !this.tags.includes(tag)) {
                                this.tagsText = this.tagsText ? this.tagsText + ', ' + tag : tag;
                                this.newTag = '';
                            }
                        },
                        removeTag(tagToRemove) {
                            this.tagsText = this.tags.filter(t => t !== tagToRemove).join(', ');
                        },
                        addPreset(words) {
                            let current = this.tags;
                            let newWords = words.filter(w => !current.includes(w));
                            if (newWords.length > 0) {
                                this.tagsText = (this.tagsText ? this.tagsText + ', ' : '') + newWords.join(', ');
                            }
                        }
                     }">

                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 pb-3">
                        <div>
                            <h4 class="text-sm font-black text-gray-900 flex items-center gap-2">
                                <i class="fas fa-tags text-blue-600"></i> Çiçek &amp; Bölge Anahtar Kelime Bulutu (SEO Etiketleri)
                            </h4>
                            <p class="text-xs text-gray-500">Arama motorlarına mağazanızın çiçek çeşitlerini ve teslimat ilçelerini tanıtan etiket listesi.</p>
                        </div>
                        <span class="text-xs font-bold bg-blue-50 text-blue-700 px-3 py-1 rounded-xl">
                            Toplam <strong x-text="tags.length"></strong> Kelime
                        </span>
                    </div>

                    <div class="flex flex-wrap gap-2 p-4 bg-gray-50 rounded-2xl border border-gray-200/70 min-h-[60px]">
                        <template x-for="(tag, index) in tags" :key="index">
                            <span class="inline-flex items-center gap-1.5 bg-white text-gray-800 text-xs font-semibold px-3 py-1.5 rounded-xl border border-gray-200 shadow-sm">
                                <span x-text="tag"></span>
                                <button type="button" @click="removeTag(tag)" class="text-gray-400 hover:text-red-600 text-sm ml-1 cursor-pointer">&times;</button>
                            </span>
                        </template>
                    </div>

                    <div class="space-y-3">
                        <div class="flex gap-2">
                            <input type="text" x-model="newTag" @keydown.enter.prevent="addTag()" 
                                   placeholder="Yeni kelime yazıp ekleyin (Örn: Beşiktaş Çiçek Siparişi)..." 
                                   class="shadow-sm border border-gray-300 rounded-2xl flex-1 py-2 px-3 text-xs">
                            <button type="button" @click="addTag()" 
                                    class="bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs px-4 py-2 rounded-2xl shadow-sm transition-colors flex items-center gap-1.5 cursor-pointer">
                                <i class="fas fa-plus"></i> Ekle
                            </button>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            <span class="font-bold text-gray-500">Hızlı Çiçekçi Paketleri:</span>
                            <button type="button" @click="addPreset(['Kırmızı Gül Buketi', 'Çift Dallı Beyaz Orkide', 'Vazoda Papatya Buketi', 'Kutuda Güller', 'Kokina Buketi', 'Açılış Çelengi'])" 
                                    class="px-2.5 py-1 bg-rose-50 hover:bg-rose-100 text-rose-700 font-semibold rounded-lg border border-rose-200 cursor-pointer">
                                + Çiçek &amp; Buketler
                            </button>
                            <button type="button" @click="addPreset(['Kadıköy Çiçek Siparişi', 'Beşiktaş Çiçek Gönder', 'Esenyurt Çiçekçi', 'Bakırköy Çiçekçi', 'Ataşehir Çiçek Siparişi', 'Şişli Çiçek Gönder'])" 
                                    class="px-2.5 py-1 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 font-semibold rounded-lg border border-emerald-200 cursor-pointer">
                                + İstanbul İlçeleri
                            </button>
                            <button type="button" @click="addPreset(['Aynı Gün Hızlı Teslimat', 'Fotoğraflı Buket Onayı', 'Doğum Günü Çiçekleri', 'Sevgiliye Güller', 'Geçmiş Olsun Buketi'])" 
                                    class="px-2.5 py-1 bg-purple-50 hover:bg-purple-100 text-purple-700 font-semibold rounded-lg border border-purple-200 cursor-pointer">
                                + Özel Gün &amp; Hizmet
                            </button>
                        </div>

                        <input type="hidden" name="seo_footer_tags" :value="tagsText">
                    </div>

                </div>

                <!-- 3. GOOGLE MERCHANT CENTER (GOOGLE ALIŞVERİŞ) XML FEED -->
                <div class="bg-gradient-to-br from-amber-500/10 via-orange-500/5 to-white rounded-3xl p-6 sm:p-8 border border-amber-200/80 shadow-sm space-y-4 mt-6"
                     x-data="{ copiedFeed: false, feedUrl: '{{ url('/google-shopping.xml') }}' }">
                    
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-amber-200/60 pb-4">
                        <div class="flex items-center gap-3">
                            <span class="w-10 h-10 rounded-2xl bg-amber-500 text-white flex items-center justify-center text-lg shadow-md">
                                <i class="fas fa-shopping-bag"></i>
                            </span>
                            <div>
                                <h3 class="text-base font-black text-amber-950">
                                    Google Merchant Center (Google Alışveriş) XML Ürün Feed'i
                                </h3>
                                <p class="text-xs text-amber-800/80 mt-0.5">Ürünlerinizin Google Alışveriş sekmesinde ve Google reklamlarında çıkması için gereken canlı XML akışı.</p>
                            </div>
                        </div>
                        <a href="{{ url('/google-shopping.xml') }}" target="_blank" class="bg-amber-100 hover:bg-amber-200 text-amber-900 text-xs font-black px-3.5 py-1.5 rounded-full transition-colors flex items-center gap-1.5">
                            <i class="fas fa-external-link-alt"></i> Canlı XML'i İncele
                        </a>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-800 mb-1.5">Google Merchant Center Feed URL'niz:</label>
                        <div class="flex gap-2">
                            <input type="text" readonly :value="feedUrl"
                                   class="shadow-sm border border-amber-300 rounded-2xl flex-1 py-2.5 px-3.5 text-xs font-mono font-bold bg-white text-gray-900 select-all">
                            <button type="button" @click="navigator.clipboard.writeText(feedUrl); copiedFeed = true; setTimeout(() => copiedFeed = false, 2500);"
                                    class="bg-amber-600 hover:bg-amber-700 text-white font-black text-xs px-5 py-2.5 rounded-2xl shadow-sm transition-all flex items-center gap-1.5 flex-shrink-0">
                                <i class="fas fa-copy" x-show="!copiedFeed"></i>
                                <i class="fas fa-check" x-show="copiedFeed"></i>
                                <span x-text="copiedFeed ? 'Kopyalandı!' : 'Linki Kopyala'"></span>
                            </button>
                        </div>
                    </div>

                    <div class="p-4 bg-white/80 rounded-2xl border border-amber-100 text-xs text-gray-600 space-y-2">
                        <span class="font-black text-gray-900 block flex items-center gap-1.5"><i class="fas fa-info-circle text-amber-600"></i> Google Merchant Center'a Nasıl Eklenir?</span>
                        <ol class="list-decimal list-inside space-y-1 text-[11px] leading-relaxed">
                            <li><a href="https://merchants.google.com" target="_blank" class="text-blue-600 font-bold underline">merchants.google.com</a> adresine giderek oturum açın.</li>
                            <li>Sol menüden <strong>Ürünler &gt; Feed'ler &gt; Birincil Feed Ekle</strong> butonuna basın (Hedef Ülke: Türkiye, Dil: Türkçe).</li>
                            <li>Giriş yöntemi olarak <strong>Zamanlanmış Çekim (Scheduled Fetch)</strong> seçin ve yukarıdaki linki yapıştırın.</li>
                            <li>Google her 24 saatte bir ürünlerinizi, güncel fiyatlarınızı, stoklarınızı ve fotoğraflarınızı otomatik olarak çekecek ve Google Alışveriş'te yayınlayacaktır.</li>
                        </ol>
                    </div>

                </div>

                <!-- 4. GOOGLE TAG (ADS / GA4 / GTM), DÖNÜŞÜM ETİKETLERİ & DOĞRULAMA -->
                <div class="bg-white rounded-3xl p-6 sm:p-8 border border-gray-200/80 shadow-sm space-y-6 mt-6">

                    <div class="border-b border-gray-100 pb-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                        <div>
                            <h3 class="text-base font-black text-gray-900 flex items-center gap-2">
                                <i class="fas fa-tags text-purple-600"></i> Google Tag, Dönüşüm Etiketleri &amp; Doğrulama
                            </h3>
                            <p class="text-xs text-gray-500 mt-1">Google Ads (`AW-...`), Google Analytics (`G-...`), GTM, Meta Pixel ve arama motoru doğrulama kodları otomatik vitrine bağlanır.</p>
                        </div>
                        <a href="https://tagassistant.google.com/" target="_blank"
                           class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-blue-50 text-blue-700 hover:bg-blue-100 text-xs font-bold shrink-0">
                            <i class="fab fa-google"></i> Tag Assistant ile Test Et <i class="fas fa-external-link-alt text-[10px]"></i>
                        </a>
                    </div>

                    <div class="p-4 rounded-2xl bg-indigo-50/70 border border-indigo-200 text-xs text-indigo-950 space-y-1.5">
                        <div class="font-black flex items-center gap-2">
                            <i class="fas fa-info-circle text-indigo-600"></i> Google Tag Etiketi Nasıl Çalışır?
                        </div>
                        <p class="leading-relaxed">
                            Buraya <strong>Google Ads ID</strong> (ör. <code class="px-1 py-0.5 bg-white rounded">AW-XXXXXXXXXX</code>) veya <strong>GA4 ID</strong> (<code class="px-1 py-0.5 bg-white rounded">G-...</code>) girdiğinizde, tüm sayfalara hız dostu (<code class="px-1 py-0.5 bg-white rounded">async</code>) Google etiketi yerleşir.
                            Ürün görüntüleme (<code class="px-1 py-0.5 bg-white rounded">view_item</code>), sepete ekleme (<code class="px-1 py-0.5 bg-white rounded">add_to_cart</code>), ödeme (<code class="px-1 py-0.5 bg-white rounded">begin_checkout</code>), sipariş tamamlama (<code class="px-1 py-0.5 bg-white rounded">purchase</code>) ve WhatsApp/telefon tıklamaları otomatik gönderilir.
                        </p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-gray-800 mb-1">Google Ads Tag ID</label>
                            <input type="text" name="google_ads_id" value="{{ $settings['google_ads_id'] ?? '' }}"
                                   class="shadow-sm border border-gray-300 rounded-2xl w-full py-2 px-3 text-gray-900 text-xs font-mono" placeholder="AW-XXXXXXXXXX">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-800 mb-1">Google Analytics ID (GA4)</label>
                            <input type="text" name="google_analytics_id" value="{{ $settings['google_analytics_id'] ?? '' }}"
                                   class="shadow-sm border border-gray-300 rounded-2xl w-full py-2 px-3 text-gray-900 text-xs font-mono" placeholder="G-XXXXXXXXXX">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-800 mb-1">Google Tag Manager (Opsiyonel)</label>
                            <input type="text" name="gtm_id" value="{{ $settings['gtm_id'] ?? '' }}"
                                   class="shadow-sm border border-gray-300 rounded-2xl w-full py-2 px-3 text-gray-900 text-xs font-mono" placeholder="GTM-XXXXXXX">
                            <span class="text-[10px] text-gray-400">Doluysa `gtag.js` yerine GTM yüklenir.</span>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-800 mb-1">Meta Pixel ID (Facebook Ads)</label>
                            <input type="text" name="meta_pixel_id" value="{{ $settings['meta_pixel_id'] ?? '' }}"
                                   class="shadow-sm border border-gray-300 rounded-2xl w-full py-2 px-3 text-gray-900 text-xs font-mono" placeholder="123456789012345">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-800 mb-1 flex items-center justify-between gap-1">
                                <span>Microsoft Clarity ID</span>
                                <a href="https://clarity.microsoft.com/" target="_blank" rel="noopener" class="text-[10px] text-blue-600 hover:underline font-bold">Panel ↗</a>
                            </label>
                            <input type="text" name="clarity_id" value="{{ $settings['clarity_id'] ?? '' }}"
                                   class="shadow-sm border border-gray-300 rounded-2xl w-full py-2 px-3 text-gray-900 text-xs font-mono" placeholder="Örn: p9xyz12ab">
                            <span class="text-[10px] text-gray-400">Isı haritası &amp; ekran kaydı (hız dostu).</span>
                        </div>
                    </div>

                    <!-- Google Ads Conversion Labels -->
                    <div class="p-5 bg-emerald-50/60 border border-emerald-200 rounded-2xl space-y-4">
                        <div>
                            <h4 class="text-xs font-black text-emerald-950 flex items-center gap-1.5">
                                <i class="fas fa-bullseye text-emerald-600"></i> Google Ads Dönüşüm Etiketleri (Conversion Labels)
                            </h4>
                            <p class="text-[11px] text-emerald-800 mt-0.5">
                                Google Ads Panel &gt; Hedefler &gt; Dönüşümler altında oluşturduğunuz etiketlerin sadece <code class="bg-white px-1 rounded">/</code> sonrası kısmını (veya tam <code class="bg-white px-1 rounded">AW-.../Etiket</code> kodunu) yapıştırın.
                            </p>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-gray-800 mb-1">Satın Alma Etiketi (Purchase — EN ÖNEMLİ)</label>
                                <input type="text" name="google_ads_purchase_label" value="{{ $settings['google_ads_purchase_label'] ?? '' }}"
                                       class="shadow-sm border border-emerald-300 bg-white rounded-2xl w-full py-2 px-3 text-gray-900 text-xs font-mono" placeholder="Örn: xYz1AbCdEfGhIjK">
                                <span class="text-[10px] text-gray-500">Sipariş tamamlanınca tutar (TRY) ile birlikte gönderilir.</span>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-gray-800 mb-1">WhatsApp Tıklama Etiketi</label>
                                <input type="text" name="google_ads_whatsapp_label" value="{{ $settings['google_ads_whatsapp_label'] ?? '' }}"
                                       class="shadow-sm border border-gray-300 bg-white rounded-2xl w-full py-2 px-3 text-gray-900 text-xs font-mono" placeholder="Örn: wP987ZyXwVu">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-gray-800 mb-1">Telefon Arama (tel:) Etiketi</label>
                                <input type="text" name="google_ads_phone_label" value="{{ $settings['google_ads_phone_label'] ?? '' }}"
                                       class="shadow-sm border border-gray-300 bg-white rounded-2xl w-full py-2 px-3 text-gray-900 text-xs font-mono" placeholder="Örn: tL456PoIuYt">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-gray-800 mb-1">Sepete Ekleme Etiketi (İsteğe Bağlı)</label>
                                <input type="text" name="google_ads_add_to_cart_label" value="{{ $settings['google_ads_add_to_cart_label'] ?? '' }}"
                                       class="shadow-sm border border-gray-300 bg-white rounded-2xl w-full py-2 px-3 text-gray-900 text-xs font-mono" placeholder="Örn: aTc123QrSt">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-gray-800 mb-1">Ödemeye Geçiş Etiketi (İsteğe Bağlı)</label>
                                <input type="text" name="google_ads_begin_checkout_label" value="{{ $settings['google_ads_begin_checkout_label'] ?? '' }}"
                                       class="shadow-sm border border-gray-300 bg-white rounded-2xl w-full py-2 px-3 text-gray-900 text-xs font-mono" placeholder="Örn: bChk999Xy">
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 pt-2 border-t border-gray-100">
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Google Search Console Doğrulama Kodu</label>
                            <input type="text" name="google_verification" value="{{ $settings['google_verification'] ?? '' }}"
                                   class="shadow-sm border border-gray-300 rounded-2xl w-full py-2 px-3 text-gray-900 text-xs font-mono" placeholder="Meta content değeri veya tam tag">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Yandex Webmaster Kodu</label>
                            <input type="text" name="yandex_verification" value="{{ $settings['yandex_verification'] ?? '' }}"
                                   class="shadow-sm border border-gray-300 rounded-2xl w-full py-2 px-3 text-gray-900 text-xs font-mono" placeholder="yandex-verification">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1">Bing / Microsoft Kodu</label>
                            <input type="text" name="bing_verification" value="{{ $settings['bing_verification'] ?? '' }}"
                                   class="shadow-sm border border-gray-300 rounded-2xl w-full py-2 px-3 text-gray-900 text-xs font-mono" placeholder="msvalidate.01">
                        </div>
                    </div>

                    @php
                        $savedCustomScripts = \App\Services\TrackingService::parseCustomScripts($settings ?? []);
                    @endphp
                    <div class="pt-4 border-t border-gray-100 space-y-4"
                         x-data="{
                            scripts: @js($savedCustomScripts),
                            addScript() {
                                const nextNum = this.scripts.length + 1;
                                this.scripts.push({
                                    uid: 'scr_' + Date.now() + '_' + nextNum,
                                    name: 'Script ' + nextNum,
                                    placement: 'head',
                                    enabled: true,
                                    code: ''
                                });
                            },
                            removeScript(idx) {
                                this.scripts.splice(idx, 1);
                            }
                         }">
                        <input type="hidden" name="custom_scripts_submitted" value="1">

                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div>
                                <h4 class="text-sm font-black text-gray-900 flex items-center gap-2">
                                    <i class="fas fa-code text-indigo-600"></i> Çoklu Özel Script &amp; Takip Kodları (Script 1, Script 2, ...)
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-indigo-50 text-indigo-700"
                                          x-text="scripts.length + ' Adet'"></span>
                                </h4>
                                <p class="text-[11px] text-gray-500 mt-0.5">
                                    Eklediğiniz her kod ayrı kart olarak kalır. Mevcut kodları bozmadan <strong>+ Yeni Script Ekle</strong> ile istediğiniz kadar yeni kod ekleyebilirsiniz.
                                </p>
                            </div>
                            <button type="button" @click="addScript()"
                                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-2xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-black shadow-xs transition cursor-pointer shrink-0">
                                <i class="fas fa-plus"></i> Yeni Script Ekle
                            </button>
                        </div>

                        <div x-show="scripts.length === 0" class="p-6 bg-gray-50 rounded-2xl border border-dashed border-gray-300 text-center space-y-2">
                            <div class="text-xs font-bold text-gray-600">Henüz eklenmiş özel script yok.</div>
                            <p class="text-[11px] text-gray-500">Google Etiketi, Clarity, Meta Pixel snippet veya canlı destek gibi ek kodları ayrı ayrı ekleyip yönetebilirsiniz.</p>
                            <button type="button" @click="addScript()"
                                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-white border border-gray-300 hover:border-indigo-400 text-gray-800 text-xs font-black cursor-pointer">
                                <i class="fas fa-plus text-indigo-600"></i> Script 1 Oluştur
                            </button>
                        </div>

                        <div class="space-y-4">
                            <template x-for="(item, idx) in scripts" :key="item.uid">
                                <div class="p-4 sm:p-5 rounded-2xl border transition space-y-3"
                                     :class="item.enabled ? 'bg-slate-50/80 border-slate-200' : 'bg-gray-100/70 border-gray-200 opacity-75'">
                                    <input type="hidden" :name="'custom_scripts[' + idx + '][uid]'" :value="item.uid">
                                    <input type="hidden" :name="'custom_scripts[' + idx + '][enabled]'" :value="item.enabled ? '1' : '0'">

                                    <div class="flex flex-wrap items-center justify-between gap-3">
                                        <div class="flex flex-wrap items-center gap-2.5 flex-1 min-w-[240px]">
                                            <span class="px-2.5 py-1 rounded-xl bg-indigo-600 text-white text-[11px] font-black shrink-0"
                                                  x-text="'Script ' + (idx + 1)"></span>
                                            <input type="text"
                                                   :name="'custom_scripts[' + idx + '][name]'"
                                                   x-model="item.name"
                                                   placeholder="Örn: Google Ads Etiketi / Clarity / Canlı Chat"
                                                   class="border border-gray-300 bg-white rounded-xl py-1.5 px-3 text-xs font-bold text-gray-900 flex-1 min-w-[180px]">
                                        </div>

                                        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                                            <select :name="'custom_scripts[' + idx + '][placement]'"
                                                    x-model="item.placement"
                                                    class="border border-gray-300 bg-white rounded-xl py-1.5 px-3 text-xs font-bold text-gray-800">
                                                <option value="head">&lt;head&gt; İçine (Önerilen)</option>
                                                <option value="body_start">&lt;body&gt; Hemen Başına</option>
                                                <option value="body_end">&lt;/body&gt; Sayfa Sonuna</option>
                                            </select>

                                            <label class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white border border-gray-300 text-xs font-bold cursor-pointer">
                                                <input type="checkbox" x-model="item.enabled" class="rounded text-emerald-600">
                                                <span x-text="item.enabled ? 'Aktif' : 'Pasif'"></span>
                                            </label>

                                            <button type="button" @click="removeScript(idx)"
                                                    class="px-3 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-bold cursor-pointer">
                                                <i class="fas fa-trash-alt mr-1"></i> Sil
                                            </button>
                                        </div>
                                    </div>

                                    <textarea :name="'custom_scripts[' + idx + '][code]'"
                                              x-model="item.code"
                                              rows="3"
                                              placeholder="<!-- HTML, <script> veya <meta> kodunuzu buraya yapıştırın -->"
                                              class="shadow-sm border border-gray-300 bg-white rounded-2xl w-full py-2 px-3 text-gray-900 text-xs font-mono"></textarea>
                                </div>
                            </template>
                        </div>

                        <div x-show="scripts.length > 0" class="flex justify-start">
                            <button type="button" @click="addScript()"
                                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-2xl bg-indigo-50 hover:bg-indigo-100 text-indigo-800 border border-indigo-200 text-xs font-black cursor-pointer">
                                <i class="fas fa-plus"></i> Bir Script Daha Ekle (<span x-text="'Script ' + (scripts.length + 1)"></span>)
                            </button>
                        </div>
                    </div>

                </div>

                <div class="pt-6 flex justify-end">
                    <button type="submit" class="bg-emerald-600 hover:bg-emerald-700 text-white font-black text-xs px-6 py-3 rounded-2xl shadow-lg transition-all transform active:scale-95 flex items-center gap-2">
                        <i class="fas fa-save"></i> SEO &amp; Takip Ayarlarını Kaydet
                    </button>
                </div>

            </form>

        </div>
    </div>
</x-app-layout>
