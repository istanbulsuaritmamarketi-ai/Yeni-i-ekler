<x-app-layout>
    <x-slot name="header">
        <div>
            <h2 class="font-black text-xl text-gray-800 leading-tight flex items-center gap-2">
                <i class="fas fa-shopping-bag text-blue-600"></i> Google Merchant Center
            </h2>
            <p class="text-xs text-gray-500 mt-0.5 truncate">Alışveriş sekmesi XML feed yönetimi ve ürün önizleme</p>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <!-- Üst Aksiyon Çubuğu -->
            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="text-xs text-gray-600 font-medium">
                    Hangi çiçeklerinizin Google Alışveriş sekmesinde ve Shopping reklamlarında görüneceğini yönetin.
                </p>
                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <a href="{{ route('feed.googleMerchant') }}" target="_blank"
                       class="px-4 py-2 rounded-2xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-black flex items-center gap-2 shadow-sm whitespace-nowrap">
                        <i class="fas fa-code"></i> Canlı XML Feed Aç <i class="fas fa-external-link-alt text-[10px]"></i>
                    </a>
                    <a href="https://merchants.google.com" target="_blank"
                       class="px-4 py-2 rounded-2xl bg-white border border-gray-200 hover:bg-gray-50 text-gray-800 text-xs font-bold flex items-center gap-1.5 whitespace-nowrap">
                        <i class="fab fa-google text-blue-600"></i> Merchant Paneli
                    </a>
                </div>
            </div>

            @if(session('success'))
                <div class="bg-emerald-50 border-l-4 border-emerald-500 p-4 text-emerald-800 rounded-r-2xl shadow-xs text-sm font-bold flex items-center gap-2">
                    <i class="fas fa-check-circle text-emerald-600"></i>
                    {{ session('success') }}
                </div>
            @endif

            <!-- 1. ÖZET DURUM KARTLARI -->
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <div class="bg-white p-5 rounded-3xl border border-emerald-200 shadow-xs">
                    <div class="text-[11px] font-bold text-emerald-600 uppercase">Alışveriş Feed'inde Aktif</div>
                    <div class="text-3xl font-black text-emerald-800 mt-1">{{ $stats['included'] }}</div>
                    <div class="text-[11px] text-gray-500 mt-1">{{ $stats['total_active'] }} aktif üründen yayında olanlar</div>
                </div>
                <div class="bg-white p-5 rounded-3xl border border-blue-200 shadow-xs">
                    <div class="text-[11px] font-bold text-blue-600 uppercase">Stüdyo Yaşam Tarzı Görselli</div>
                    <div class="text-3xl font-black text-blue-900 mt-1">{{ $stats['with_lifestyle'] }}</div>
                    <div class="text-[11px] text-gray-500 mt-1">`lifestyle_image_link` etiketi dolu</div>
                </div>
                <div class="bg-white p-5 rounded-3xl border border-gray-200 shadow-xs">
                    <div class="text-[11px] font-bold text-gray-500 uppercase">Feed'den Gizli / Pasif</div>
                    <div class="text-3xl font-black text-gray-900 mt-1">{{ $stats['excluded'] }}</div>
                    <div class="text-[11px] text-gray-500 mt-1">Alışveriş sekmesine gönderilmeyenler</div>
                </div>
                <div class="bg-white p-5 rounded-3xl border {{ ($stats['missing_image'] + $stats['low_desc']) > 0 ? 'border-amber-300 bg-amber-50/40' : 'border-gray-200' }} shadow-xs">
                    <div class="text-[11px] font-bold text-amber-700 uppercase">İyileştirme / Eksik Uyarısı</div>
                    <div class="text-3xl font-black text-amber-800 mt-1">{{ $stats['missing_image'] + $stats['low_desc'] }}</div>
                    <div class="text-[11px] text-gray-600 mt-1">{{ $stats['missing_image'] }} görselsiz • {{ $stats['low_desc'] }} kısa açıklama</div>
                </div>
            </div>

            <!-- 2. FEED LİNKLERİ VE KURULUM REHBERİ -->
            <div class="bg-blue-50/60 border border-blue-200 rounded-3xl p-6 space-y-4"
                 x-data="{ copiedUrl: false, feedUrl: @js(route('feed.googleMerchant')) }">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div>
                        <h3 class="text-base font-black text-gray-900 flex items-center gap-2">
                            <i class="fas fa-rss text-amber-600"></i> Google Merchant Center Otomatik Ürün Bağlantısı
                        </h3>
                        <p class="text-xs text-gray-600 mt-0.5">Yeni eklediğiniz tüm çiçekler (fiyat, stok, beyaz zemin görseli ve stüdyo görseli dahil) bu URL üzerinden Google'a otomatik akar.</p>
                    </div>
                    <div class="flex items-center gap-2 bg-white border border-blue-200 rounded-2xl p-1.5 pl-3">
                        <span class="text-xs font-mono font-bold text-blue-800 truncate max-w-xs sm:max-w-md" x-text="feedUrl"></span>
                        <button type="button"
                                @click="navigator.clipboard?.writeText(feedUrl); copiedUrl = true; setTimeout(() => copiedUrl = false, 2000)"
                                class="px-3 py-1.5 rounded-xl bg-blue-600 text-white text-[11px] font-black cursor-pointer shrink-0">
                            <span x-text="copiedUrl ? 'Kopyalandı ✓' : 'URL Kopyala'"></span>
                        </button>
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-[11px] text-gray-700">
                    <div class="bg-white rounded-2xl p-3.5 border border-blue-100">
                        <strong class="text-gray-900 block mb-0.5">1. Ücretsiz Listeleme + Shopping</strong>
                        Merchant Center &gt; Ürünler &gt; Veri Kaynakları &gt; <strong>Dosyadan Ürün Ekle (URL ile Planlı Getirme)</strong> seçin ve linki yapıştırın.
                    </div>
                    <div class="bg-white rounded-2xl p-3.5 border border-blue-100">
                        <strong class="text-gray-900 block mb-0.5">2. Çift Görsel Avantajı</strong>
                        Google Alışveriş vitrini için ana görsel (<code class="bg-gray-100 px-1 rounded">g:image_link</code>) ve stüdyo yaşam görseli (<code class="bg-gray-100 px-1 rounded">g:lifestyle_image_link</code>) ayrı ayrı gönderilir.
                    </div>
                    <div class="bg-white rounded-2xl p-3.5 border border-blue-100">
                        <strong class="text-gray-900 block mb-0.5">3. Ürün Bazlı İnce Ayar</strong>
                        Aşağıdaki tablodan dilediğiniz ürünü 1 tıkla Alışveriş'te gizleyebilir veya Düzenle'den Google Alışveriş başlığı/etiketi yazabilirsiniz.
                    </div>
                </div>
            </div>

            <!-- 3. ÜRÜN LİSTESİ & TEK TIKLA ALIŞVERİŞTE GÖSTER/GİZLE -->
            <div class="bg-white rounded-3xl p-6 border border-gray-200/80 shadow-xs space-y-4">
                <form method="GET" action="{{ route('admin.marketing.merchant') }}" class="flex flex-col sm:flex-row gap-3 items-stretch sm:items-center justify-between">
                    <div class="flex flex-wrap items-center gap-2">
                        @foreach(['all' => 'Tümü', 'included' => 'Feed\'de Aktif', 'excluded' => 'Gizli / Pasif', 'issues' => 'Sorunlu Olanlar'] as $fKey => $fLabel)
                            <a href="{{ route('admin.marketing.merchant', ['filter' => $fKey, 'q' => $search]) }}"
                               class="px-3 py-1.5 rounded-xl text-xs font-black border {{ $filter === $fKey ? 'bg-blue-600 text-white border-blue-600' : 'bg-gray-50 text-gray-700 border-gray-200' }}">
                                {{ $fLabel }}
                            </a>
                        @endforeach
                    </div>
                    <div class="flex items-center gap-2">
                        <input type="text" name="q" value="{{ $search }}" placeholder="Ürün adı ara..."
                               class="rounded-2xl border-gray-300 text-xs py-2 px-3 w-full sm:w-56">
                        <input type="hidden" name="filter" value="{{ $filter }}">
                        <button type="submit" class="px-4 py-2 rounded-2xl bg-gray-900 text-white text-xs font-black cursor-pointer">Ara</button>
                    </div>
                </form>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="border-b border-gray-100 text-[11px] font-black text-gray-400 uppercase">
                                <th class="py-2 pr-3">Ürün &amp; Google Alışveriş Başlığı</th>
                                <th class="py-2 px-2">Görseller</th>
                                <th class="py-2 px-2">Fiyat</th>
                                <th class="py-2 px-2">Durum</th>
                                <th class="py-2 pl-2 text-right">Alışveriş Feed İşlemi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse($products as $product)
                                @php
                                    $isShown = $product->is_active && ($product->show_in_merchant ?? true);
                                    $hasLifestyle = (bool) $product->lifestyle_image_url;
                                @endphp
                                <tr>
                                    <td class="py-3 pr-3">
                                        <div class="font-bold text-gray-900">{{ $product->name }}</div>
                                        @if($product->merchant_title)
                                            <div class="text-[11px] text-blue-700 font-semibold">Shopping Başlık: {{ $product->merchant_title }}</div>
                                        @endif
                                        <div class="text-[10px] text-gray-400">
                                            Kategori: {{ $product->category->name ?? 'Genel' }}
                                            @if($product->merchant_custom_label)
                                                • Etiket: <strong>{{ $product->merchant_custom_label }}</strong>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="py-3 px-2">
                                        <div class="flex items-center gap-1.5">
                                            <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="w-10 h-10 rounded-lg object-contain border border-gray-200 bg-white">
                                            @if($hasLifestyle)
                                                <img src="{{ $product->lifestyle_image_url }}" alt="Stüdyo" class="w-10 h-10 rounded-lg object-cover border border-emerald-300" title="Stüdyo Yaşam Tarzı Görseli">
                                            @endif
                                        </div>
                                    </td>
                                    <td class="py-3 px-2 whitespace-nowrap">
                                        @if($product->campaign_price && $product->campaign_price < $product->price)
                                            <span class="font-black text-emerald-700">₺{{ number_format((float) $product->campaign_price, 0, ',', '.') }}</span>
                                            <span class="text-[10px] line-through text-gray-400 block">₺{{ number_format((float) $product->price, 0, ',', '.') }}</span>
                                        @else
                                            <span class="font-black text-gray-900">₺{{ number_format((float) $product->price, 0, ',', '.') }}</span>
                                        @endif
                                    </td>
                                    <td class="py-3 px-2">
                                        @if(! $product->is_active)
                                            <span class="px-2 py-1 rounded-full bg-gray-100 text-gray-600 text-[10px] font-bold">Ürün Pasif</span>
                                        @elseif(! $product->image_path)
                                            <span class="px-2 py-1 rounded-full bg-rose-100 text-rose-700 text-[10px] font-black">Görsel Eksik</span>
                                        @elseif($isShown)
                                            <span class="px-2 py-1 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-black">Yayında ✓</span>
                                        @else
                                            <span class="px-2 py-1 rounded-full bg-amber-100 text-amber-800 text-[10px] font-black">Feed'den Gizli</span>
                                        @endif
                                    </td>
                                    <td class="py-3 pl-2 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-2">
                                            <form method="POST" action="{{ route('admin.marketing.merchant.toggle', $product) }}">
                                                @csrf
                                                <button type="submit"
                                                        class="px-3 py-1.5 rounded-xl text-[11px] font-black border cursor-pointer transition {{ ($product->show_in_merchant ?? true) ? 'bg-amber-50 hover:bg-amber-100 text-amber-900 border-amber-200' : 'bg-emerald-600 hover:bg-emerald-700 text-white border-emerald-600' }}">
                                                    {{ ($product->show_in_merchant ?? true) ? 'Feed\'den Gizle' : 'Alışveriş\'e Aç' }}
                                                </button>
                                            </form>
                                            <a href="{{ route('admin.products.edit', $product) }}" class="px-3 py-1.5 rounded-xl bg-gray-100 hover:bg-gray-200 text-gray-800 text-[11px] font-bold">
                                                Düzenle
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-6 text-center text-gray-400">Eşleşen ürün bulunamadı.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="pt-3">
                    {{ $products->links() }}
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
