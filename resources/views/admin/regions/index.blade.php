<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row justify-between sm:items-center gap-3">
            <div>
                <h2 class="font-bold text-2xl text-gray-800 leading-tight">İstanbul Teslimat Yönetimi &amp; Gönderim Tarifeleri</h2>
                <p class="text-xs text-gray-500 mt-1">
                    Esenyurt Meydan merkezli İstanbul içi teslimat bölgelerini, ücretsiz gönderim sınırlarını, müşteri kurye ücretlerini ve iç kurye maliyetlerini buradan yönetebilirsiniz.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2 self-start sm:self-auto">
                @if($showAllCities)
                    <a href="{{ route('admin.regions.index') }}"
                       class="inline-flex items-center gap-1.5 bg-slate-100 hover:bg-slate-200 text-slate-800 font-bold py-2.5 px-3.5 rounded-xl text-xs border border-slate-200 transition-colors">
                        <i class="fas fa-compress-alt"></i> Sadece İstanbul'u Göster
                    </a>
                @else
                    <a href="{{ route('admin.regions.index', ['show_all_cities' => 1, 'city' => 'all']) }}"
                       class="inline-flex items-center gap-1.5 bg-slate-100 hover:bg-slate-200 text-slate-600 font-bold py-2.5 px-3.5 rounded-xl text-xs border border-slate-200 transition-colors">
                        <i class="fas fa-globe"></i> İstanbul Dışı İlleri Göster ({{ $outsideIstanbulCount }})
                    </a>
                @endif

                <button type="button"
                        onclick="document.getElementById('addDistrictModal').classList.remove('hidden')"
                        class="inline-flex items-center gap-2 bg-forest-700 hover:bg-forest-800 text-white font-bold py-2.5 px-4 rounded-xl shadow-xs transition-colors text-sm">
                    <i class="fas fa-plus"></i> Yeni Bölge / Semt Ekle
                </button>
            </div>
        </div>
    </x-slot>

    <div class="py-8" x-data="regionManager()">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

            @if(session('success'))
                <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-bold flex items-center justify-between shadow-2xs">
                    <div class="flex items-center gap-2">
                        <i class="fas fa-check-circle text-emerald-600"></i>
                        <span>{{ session('success') }}</span>
                    </div>
                    <button type="button" onclick="this.parentElement.remove()" class="text-emerald-600 hover:text-emerald-900 text-xs">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            @endif

            @if($errors->any())
                <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-bold space-y-1">
                    @foreach($errors->all() as $err)
                        <div>{{ $err }}</div>
                    @endforeach
                </div>
            @endif

            <!-- 1. İSTANBUL TESLİMAT İSTATİSTİK KARTLARI -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200 shadow-2xs flex items-center gap-4">
                    <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl shrink-0">
                        <i class="fas fa-truck"></i>
                    </div>
                    <div>
                        <span class="text-xs font-bold text-slate-400 block uppercase tracking-wider">Açık İstanbul</span>
                        <span class="text-xl sm:text-2xl font-black text-emerald-600">{{ $istanbulActive }} / {{ $istanbulTotal }}</span>
                    </div>
                </div>

                <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200 shadow-2xs flex items-center gap-4">
                    <div class="w-12 h-12 rounded-xl bg-forest-50 text-forest-700 flex items-center justify-center text-xl shrink-0">
                        <i class="fas fa-home"></i>
                    </div>
                    <div>
                        <span class="text-xs font-bold text-slate-400 block uppercase tracking-wider">Ücretsiz Merkez</span>
                        <span class="text-xl sm:text-2xl font-black text-slate-800">{{ $istanbulFreeCount }} Bölge</span>
                    </div>
                </div>

                <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200 shadow-2xs flex items-center gap-4">
                    <div class="w-12 h-12 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-xl shrink-0">
                        <i class="fas fa-coins"></i>
                    </div>
                    <div>
                        <span class="text-xs font-bold text-slate-400 block uppercase tracking-wider">Ücretli (Limitli)</span>
                        <span class="text-xl sm:text-2xl font-black text-amber-700">{{ $istanbulPaidCount }} Bölge</span>
                    </div>
                </div>

                <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200 shadow-2xs flex items-center gap-4">
                    <div class="w-12 h-12 rounded-xl bg-slate-100 text-slate-600 flex items-center justify-center text-xl shrink-0">
                        <i class="fas fa-ban"></i>
                    </div>
                    <div>
                        <span class="text-xs font-bold text-slate-400 block uppercase tracking-wider">İstanbul Dışı</span>
                        <span class="text-sm sm:text-base font-black {{ $outsideIstanbulActive > 0 ? 'text-rose-600' : 'text-slate-700' }}">
                            {{ $outsideIstanbulActive === 0 ? 'Tamamı Kapalı' : $outsideIstanbulActive . ' Açık' }}
                        </span>
                        <span class="text-[10px] text-slate-400 block">{{ $outsideIstanbulCount }} kayıt arşivde gizli</span>
                    </div>
                </div>
            </div>

            <!-- 2. BÖLGE GÖNDERİM SLOGAN & AÇIKLAMA AYARLARI + HIZLI İŞLEM -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                <div class="lg:col-span-7 bg-white rounded-3xl p-5 sm:p-6 border border-rose-200/80 shadow-xs">
                    <form action="{{ route('admin.regions.saveShippingSlogan') }}" method="POST" class="space-y-3">
                        @csrf
                        <div class="flex items-center gap-3 pb-2 border-b border-rose-100">
                            <div class="w-9 h-9 rounded-xl bg-rose-600 text-white flex items-center justify-center text-sm shrink-0">
                                <i class="fas fa-store-alt"></i>
                            </div>
                            <div>
                                <h3 class="text-sm font-black text-slate-900">Ödeme Sayfası Gönderim Ücreti Sloganı</h3>
                                <p class="text-[11px] text-slate-500">Yalnızca ödeme sayfasında bölge kurye ücreti oluşan müşterilere gösterilir.</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-start">
                            <div class="sm:col-span-4">
                                <label class="block text-xs font-black text-slate-700 mb-1">Slogan *</label>
                                <input type="text" name="region_shipping_slogan" required
                                       value="{{ $shippingSlogan }}"
                                       class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-xs font-bold text-slate-800 focus:bg-white focus:border-rose-500">
                            </div>
                            <div class="sm:col-span-6">
                                <label class="block text-xs font-black text-slate-700 mb-1">Açıklama *</label>
                                <textarea name="region_shipping_description" rows="2" required
                                          class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-xs font-medium text-slate-800 focus:bg-white focus:border-rose-500">{{ $shippingDescription }}</textarea>
                            </div>
                            <div class="sm:col-span-2 sm:self-end">
                                <button type="submit" class="w-full bg-rose-600 hover:bg-rose-700 text-white font-black px-3 py-2.5 rounded-xl text-xs transition-colors shadow-xs">
                                    Kaydet
                                </button>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- HIZLI KURYE / VIP TESLİMAT AYARLARI -->
                <div class="lg:col-span-5 bg-gradient-to-r from-amber-500/10 via-blue-500/5 to-transparent p-5 sm:p-6 rounded-3xl border border-amber-200/80 shadow-xs bg-white">
                    <form action="{{ route('admin.regions.saveExpressSettings') }}" method="POST" class="space-y-3">
                        @csrf
                        <div class="flex items-center justify-between gap-2 pb-2 border-b border-amber-200/60">
                            <div class="flex items-center gap-2.5">
                                <div class="w-9 h-9 rounded-xl bg-amber-500 text-white flex items-center justify-center text-sm shrink-0">
                                    <i class="fas fa-bolt"></i>
                                </div>
                                <div>
                                    <h3 class="text-sm font-black text-slate-900">VIP Hızlı Kurye Ek Ücreti</h3>
                                    <p class="text-[11px] text-slate-500">Bölge gönderim ücretinin üzerine eklenir.</p>
                                </div>
                            </div>

                            <label class="relative inline-flex items-center cursor-pointer select-none shrink-0">
                                <input type="checkbox" name="express_courier_active" value="1" {{ \App\Models\Setting::get('express_courier_active', '1') == '1' ? 'checked' : '' }} class="sr-only peer">
                                <div class="w-10 h-5 bg-slate-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-amber-500"></div>
                            </label>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 items-end">
                            <div class="sm:col-span-4">
                                <label class="block text-[11px] font-black text-slate-700 mb-1">Ek Ücret (₺)</label>
                                <input type="number" step="1" min="0" name="express_courier_fee" required
                                       value="{{ \App\Models\Setting::get('express_courier_fee', '150') }}"
                                       class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-xs font-black text-slate-800">
                            </div>
                            <div class="sm:col-span-5">
                                <label class="block text-[11px] font-black text-slate-700 mb-1">Hizmet Başlığı</label>
                                <input type="text" name="express_courier_title" required
                                       value="{{ \App\Models\Setting::get('express_courier_title', 'VIP Hızlı Kurye (60-90 Dk)') }}"
                                       class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-xs font-bold text-slate-800">
                                <input type="hidden" name="express_courier_subtitle"
                                       value="{{ \App\Models\Setting::get('express_courier_subtitle', 'Öncelikli atölye hazırlığı & ekspres motorlu kurye') }}">
                            </div>
                            <div class="sm:col-span-3">
                                <button type="submit" class="w-full bg-amber-500 hover:bg-amber-600 text-white font-black px-3 py-2 rounded-xl text-xs transition-colors shadow-xs">
                                    Kaydet
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- 3. HIZLI FİLTRELEME VE TOPLU İŞLEMLER -->
            <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200 shadow-2xs space-y-4">
                <form action="{{ route('admin.regions.index') }}" method="GET" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                    @if($showAllCities)
                        <input type="hidden" name="show_all_cities" value="1">
                        <div class="md:col-span-4">
                            <label class="block text-xs font-black text-slate-700 mb-1.5">İl Seçin (81 İl Listesi)</label>
                            <select name="city" onchange="this.form.submit()" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2.5 text-xs sm:text-sm font-bold text-slate-800">
                                <option value="all" {{ $selectedCity === 'all' ? 'selected' : '' }}>-- Tüm İller --</option>
                                @foreach($cityStats as $cityName => $stat)
                                    <option value="{{ $cityName }}" {{ $selectedCity === $cityName ? 'selected' : '' }}>
                                        {{ $cityName }} ({{ $stat->active_count }}/{{ $stat->total_count }} Açık)
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @else
                        <input type="hidden" name="city" value="İstanbul">
                    @endif

                    <div class="{{ $showAllCities ? 'md:col-span-4' : 'md:col-span-6' }}">
                        <label class="block text-xs font-black text-slate-700 mb-1.5">İstanbul Bölge / Semt Ara</label>
                        <div class="relative">
                            <input type="text"
                                   name="q"
                                   value="{{ $search }}"
                                   placeholder="Örn: Kadıköy, Sefaköy, Mimaroba, Bahçeşehir..."
                                   class="w-full bg-slate-50 border border-slate-200 rounded-xl pl-9 pr-3.5 py-2.5 text-xs sm:text-sm font-semibold text-slate-800 focus:bg-white focus:border-blue-500">
                            <i class="fas fa-search absolute left-3 top-3.5 text-slate-400 text-xs"></i>
                        </div>
                    </div>

                    <div class="{{ $showAllCities ? 'md:col-span-2' : 'md:col-span-4' }}">
                        <label class="block text-xs font-black text-slate-700 mb-1.5">Durum</label>
                        <select name="status" onchange="this.form.submit()" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2.5 text-xs font-bold text-slate-800">
                            <option value="all" {{ $statusFilter === 'all' ? 'selected' : '' }}>Tümü</option>
                            <option value="active" {{ $statusFilter === 'active' ? 'selected' : '' }}>Sadece Açık</option>
                            <option value="inactive" {{ $statusFilter === 'inactive' ? 'selected' : '' }}>Sadece Kapalı</option>
                        </select>
                    </div>

                    <div class="md:col-span-2">
                        <button type="submit" class="w-full bg-slate-800 hover:bg-slate-900 text-white font-bold py-2.5 px-3 rounded-xl text-xs transition-colors">
                            Filtrele
                        </button>
                    </div>
                </form>

                <!-- Hızlı İstanbul Sekmeleri & Toplu İstanbul Sıfırlama -->
                <div class="pt-3 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2">
                    <div class="flex flex-wrap items-center gap-1.5">
                        @php
                            $tabs = [
                                'all' => 'Tümü (' . $istanbulTotal . ')',
                                'free' => 'Ücretsiz Merkez (' . $istanbulFreeCount . ')',
                                'paid' => 'Ücretli & Limitli (' . $istanbulPaidCount . ')',
                                'basaksehir' => 'Başakşehir (6)',
                                'kucukcekmece' => 'Küçükçekmece (2)',
                                'buyukcekmece' => 'Büyükçekmece (4)',
                                'inactive' => 'Kapalılar',
                            ];
                        @endphp
                        @foreach($tabs as $tKey => $tLabel)
                            <a href="{{ route('admin.regions.index', array_filter(['city' => 'İstanbul', 'quick_filter' => $tKey === 'all' ? null : $tKey, 'show_all_cities' => $showAllCities ? 1 : null])) }}"
                               class="px-3 py-1.5 rounded-lg text-[11px] font-extrabold border transition-colors {{ $quickFilter === $tKey ? 'bg-slate-900 text-white border-slate-900' : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100' }}">
                                {{ $tLabel }}
                            </a>
                        @endforeach
                    </div>

                    <form action="{{ route('admin.regions.toggleAll') }}" method="POST" onsubmit="return confirm('İstanbul dışındaki tüm iller kapalı tutulacak. Devam edilsin mi?')">
                        @csrf
                        <input type="hidden" name="action" value="only_istanbul">
                        <button type="submit" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-[11px] font-extrabold rounded-lg transition-colors">
                            <i class="fas fa-map-pin text-[10px]"></i> Sadece İstanbul'u Aç
                        </button>
                    </form>
                </div>
            </div>

            <!-- 4. İLÇE / SEMT LİSTESİ & FİYATLANDIRMA TABLOSU -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-2xs overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2 bg-slate-50/50">
                    <div class="flex items-center gap-2">
                        <h3 class="font-black text-slate-800 text-sm">Bölgeler &amp; Teslimat Ücret Tarifesi</h3>
                        <span class="text-xs bg-slate-200 text-slate-700 font-bold px-2 py-0.5 rounded-full">
                            {{ $regions->count() }} Kayıt
                        </span>
                    </div>
                    <span class="text-[11px] text-slate-500 font-medium">
                        <i class="fas fa-info-circle text-blue-500"></i> Ücretsiz Limit `0` yazılırsa o bölge her sepet tutarında ücretsiz olur.
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100 text-sm">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-4 py-3.5 text-left text-[11px] font-black text-slate-500 uppercase tracking-wider">Bölge / İlçe</th>
                                <th class="px-3 py-3.5 text-left text-[11px] font-black text-slate-500 uppercase tracking-wider">Ücretsiz Limit (₺)</th>
                                <th class="px-3 py-3.5 text-left text-[11px] font-black text-slate-500 uppercase tracking-wider">Müşteri Gönderim (₺)</th>
                                <th class="px-3 py-3.5 text-left text-[11px] font-black text-slate-500 uppercase tracking-wider">Uygulama Maliyeti (₺)</th>
                                <th class="px-3 py-3.5 text-center text-[11px] font-black text-slate-500 uppercase tracking-wider">Durum</th>
                                <th class="px-4 py-3.5 text-right text-[11px] font-black text-slate-500 uppercase tracking-wider">İşlem</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @php
                                $subRegionHints = [
                                    'Başakşehir (Merkez / Etaplar)' => 'Başak Mah., Başakşehir Mah., 1.-5. Etaplar, Metrokent, Onurkent, Oyakkent, Çam ve Sakura',
                                    'Başakşehir - Altınşehir / Güvercintepe / Şahintepe' => 'Altınşehir Mah., Güvercintepe Mah., Şahintepe Mah., Yarımburgaz',
                                    'Başakşehir - Bahçeşehir (1. & 2. Kısım / Gölet)' => 'Bahçeşehir 1. & 2. Kısım Mah., Gölet, Eston Şehir, Vaditepe, Pazartürk',
                                    'Başakşehir - Boğazköy' => 'Boğazköy İstiklal Mah., Boğazköy Caddesi, Kuzey Bahçeşehir villaları',
                                    'Başakşehir - İkitelli OSB / Mall of İstanbul' => 'İkitelli OSB, Ziya Gökalp Mah., Mall of İstanbul AVM, Masko, Deposite',
                                    'Başakşehir - Kayaşehir / Kayabaşı & Şamlar' => 'Kayabaşı Mah., Kayaşehir Merkez, Fenertepe, İbn Haldun Ünv., Şamlar',
                                    'Küçükçekmece (Merkez)' => 'Cennet Mah., Halkalı Merkez, Atakent, İstasyon, Kanarya Mah.',
                                    'Küçükçekmece - Sefaköy' => 'Kartaltepe, Kemalpaşa, Tevfikbey, İnönü, Feyzullah, Beşyol, ArmoniPark çevresi',
                                    'Büyükçekmece (Merkez)' => 'Dizdariye, Fatih, Atatürk, Mimarsinan, Güzelce, Tepecik, Alkent 2000',
                                    'Büyükçekmece - Mimaroba' => 'Mimaroba Mah., Ekinoba Mah. ve batı sahil siteleri',
                                    'Büyükçekmece - Sinanoba' => 'Sinanoba Mah. ve sahil çevresi',
                                    'Büyükçekmece - Kumburgaz' => 'Kumburgaz, Celaliye ve Kamiloba mahalleleri',
                                ];
                            @endphp
                            @forelse($regions as $region)
                                @php
                                    $regionHint = $subRegionHints[$region->name] ?? null;
                                    $rThreshold = (float) ($region->free_shipping_threshold ?? 0);
                                    $rFee = (float) ($region->delivery_fee ?? 0);
                                    $rCost = (float) ($region->courier_cost ?? 0);
                                @endphp
                                <tr id="region-row-{{ $region->id }}" class="hover:bg-slate-50/70 transition-colors">
                                    <td class="px-4 py-3.5">
                                        <div class="flex items-center gap-2">
                                            @if($showAllCities)
                                                <span class="font-bold text-slate-600 text-[10px] bg-slate-100 px-2 py-0.5 rounded">{{ $region->city ?: 'İstanbul' }}</span>
                                            @endif
                                            <span class="font-black text-slate-900 text-xs sm:text-sm">{{ $region->name }}</span>
                                            @if($region->is_active && $rFee <= 0)
                                                <span class="text-[10px] font-black bg-emerald-100 text-emerald-800 px-2 py-0.5 rounded-full">Merkez Ücretsiz</span>
                                            @endif
                                        </div>
                                        @if($regionHint)
                                            <div class="text-[11px] font-medium text-slate-500 mt-0.5 max-w-md">
                                                {{ $regionHint }}
                                            </div>
                                        @endif
                                    </td>

                                    <td class="px-3 py-3.5 whitespace-nowrap">
                                        <input type="number" step="1" min="0" id="threshold-{{ $region->id }}"
                                               value="{{ (int) round($rThreshold) }}"
                                               class="w-24 bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs font-black text-slate-800 focus:bg-white focus:border-blue-500">
                                    </td>

                                    <td class="px-3 py-3.5 whitespace-nowrap">
                                        <input type="number" step="1" min="0" id="fee-{{ $region->id }}"
                                               value="{{ (int) round($rFee) }}"
                                               class="w-24 bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs font-black text-rose-700 focus:bg-white focus:border-rose-500">
                                    </td>

                                    <td class="px-3 py-3.5 whitespace-nowrap">
                                        <input type="number" step="1" min="0" id="cost-{{ $region->id }}"
                                               value="{{ (int) round($rCost) }}"
                                               class="w-24 bg-amber-50/70 border border-amber-200 rounded-lg px-2.5 py-1.5 text-xs font-black text-amber-900 focus:bg-white focus:border-amber-500">
                                    </td>

                                    <td class="px-3 py-3.5 whitespace-nowrap text-center">
                                        <div class="inline-flex items-center gap-2">
                                            <label class="relative inline-flex items-center cursor-pointer select-none">
                                                <input type="checkbox"
                                                       id="toggle-{{ $region->id }}"
                                                       {{ $region->is_active ? 'checked' : '' }}
                                                       @change="toggleRegion({{ $region->id }})"
                                                       class="sr-only peer">
                                                <div class="w-10 h-5 bg-slate-300 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-emerald-600"></div>
                                            </label>
                                            <span id="badge-{{ $region->id }}"
                                                  class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-extrabold {{ $region->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">
                                                <span class="status-text">{{ $region->is_active ? 'Açık' : 'Kapalı' }}</span>
                                            </span>
                                        </div>
                                    </td>

                                    <td class="px-4 py-3.5 whitespace-nowrap text-right">
                                        <div class="inline-flex items-center gap-1.5">
                                            <button type="button"
                                                    @click="savePricing({{ $region->id }})"
                                                    class="px-2.5 py-1.5 bg-blue-600 hover:bg-blue-700 text-white text-[11px] font-black rounded-lg transition-colors cursor-pointer">
                                                Kaydet
                                            </button>
                                            <form action="{{ route('admin.regions.destroy', $region) }}" method="POST" class="inline-block" onsubmit="return confirm('{{ $region->name }} bölgesini tamamen silmek istediğinize emin misiniz?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-xs text-red-500 hover:text-red-700 p-1.5 font-bold cursor-pointer">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-12 text-center text-slate-400">
                                        <i class="fas fa-map-marker-alt text-3xl mb-2 block text-slate-300"></i>Aradığınız kriterlere uygun bölge bulunamadı.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

        </div>

        <!-- 5. YENİ BÖLGE / SEMT EKLE MODALI -->
        <div id="addDistrictModal" class="hidden fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-xs flex items-center justify-center p-4">
            <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-slate-200">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-base font-black text-slate-900">Yeni İstanbul Bölgesi / Semti Ekle</h3>
                    <button type="button" onclick="document.getElementById('addDistrictModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-600">
                        <i class="fas fa-times"></i>
                    </button>
                </div>

                <form action="{{ route('admin.regions.store') }}" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-black text-slate-700 mb-1">İl Adı *</label>
                        <input type="text" name="city" value="İstanbul" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs font-bold text-slate-800">
                    </div>

                    <div>
                        <label class="block text-xs font-black text-slate-700 mb-1">İlçe / Alt Semt Adı *</label>
                        <input type="text" name="name" required placeholder="Örn: Başakşehir - Ispartakule" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-xs font-bold text-slate-800">
                    </div>

                    <div class="grid grid-cols-3 gap-2">
                        <div>
                            <label class="block text-[11px] font-black text-slate-700 mb-1">Ücretsiz Limit (₺)</label>
                            <input type="number" step="1" min="0" name="free_shipping_threshold" value="1500" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-2.5 py-2 text-xs font-bold">
                        </div>
                        <div>
                            <label class="block text-[11px] font-black text-slate-700 mb-1">Gönderim (₺)</label>
                            <input type="number" step="1" min="0" name="delivery_fee" value="0" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-2.5 py-2 text-xs font-bold">
                        </div>
                        <div>
                            <label class="block text-[11px] font-black text-slate-700 mb-1">Maliyet (₺)</label>
                            <input type="number" step="1" min="0" name="courier_cost" value="0" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-2.5 py-2 text-xs font-bold">
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
                        <button type="button" onclick="document.getElementById('addDistrictModal').classList.add('hidden')" class="px-4 py-2 text-xs font-bold text-slate-500 hover:text-slate-700">
                            Vazgeç
                        </button>
                        <button type="submit" class="px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-xl text-xs shadow-xs">
                            Kaydet
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Bildirim Tostu (Toast) -->
        <div id="toastNotification" class="fixed bottom-6 right-6 z-50 transform translate-y-20 opacity-0 transition-all duration-300 pointer-events-none">
            <div class="bg-slate-900 text-white px-4 py-2.5 rounded-xl shadow-xl text-xs font-bold flex items-center gap-2">
                <i class="fas fa-check-circle text-emerald-400"></i>
                <span id="toastMessage">Durum güncellendi.</span>
            </div>
        </div>
    </div>

    <script>
        function regionManager() {
            return {
                async toggleRegion(id) {
                    const checkbox = document.getElementById('toggle-' + id);
                    const badge = document.getElementById('badge-' + id);
                    const isChecked = checkbox.checked;

                    try {
                        const response = await fetch(`/admin/regions/${id}/toggle`, {
                            method: 'PATCH',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                                'Accept': 'application/json'
                            },
                            body: JSON.stringify({ status: isChecked })
                        });

                        const data = await response.json();

                        if (data.success) {
                            if (data.is_active) {
                                badge.className = 'inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-100 text-emerald-800';
                                badge.innerHTML = '<span class="status-text">Açık</span>';
                            } else {
                                badge.className = 'inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-slate-100 text-slate-600';
                                badge.innerHTML = '<span class="status-text">Kapalı</span>';
                            }

                            showToast(data.message);
                        } else {
                            checkbox.checked = !isChecked;
                            showToast('Güncelleme yapılamadı!', true);
                        }
                    } catch (error) {
                        checkbox.checked = !isChecked;
                        showToast('Bir bağlantı hatası oluştu!', true);
                    }
                },
                async savePricing(id) {
                    const threshold = document.getElementById('threshold-' + id)?.value ?? 0;
                    const fee = document.getElementById('fee-' + id)?.value ?? 0;
                    const cost = document.getElementById('cost-' + id)?.value ?? 0;

                    try {
                        const response = await fetch(`/admin/regions/${id}/pricing`, {
                            method: 'PATCH',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                                'Accept': 'application/json'
                            },
                            body: JSON.stringify({
                                free_shipping_threshold: threshold,
                                delivery_fee: fee,
                                courier_cost: cost
                            })
                        });

                        const data = await response.json();
                        if (response.ok && data.success) {
                            showToast(data.message);
                        } else {
                            showToast('Tarife kaydedilemedi!', true);
                        }
                    } catch (e) {
                        showToast('Bağlantı hatası!', true);
                    }
                }
            }
        }

        function showToast(msg, isError = false) {
            const toast = document.getElementById('toastNotification');
            const toastMsg = document.getElementById('toastMessage');
            toastMsg.innerText = msg;

            const icon = toast.querySelector('i');
            if (isError) {
                icon.className = 'fas fa-exclamation-circle text-red-400';
            } else {
                icon.className = 'fas fa-check-circle text-emerald-400';
            }

            toast.classList.remove('translate-y-20', 'opacity-0');
            toast.classList.add('translate-y-0', 'opacity-100');

            setTimeout(() => {
                toast.classList.remove('translate-y-0', 'opacity-100');
                toast.classList.add('translate-y-20', 'opacity-0');
            }, 2500);
        }
    </script>
</x-app-layout>
