<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-3">
            <span class="w-9 h-9 rounded-2xl bg-forest-600/15 text-forest-700 flex items-center justify-center text-sm shadow-xs shrink-0">
                <i class="fas fa-spa"></i>
            </span>
            <div class="min-w-0">
                <h2 class="font-black text-base sm:text-lg text-slate-900 leading-tight truncate">
                    Taze Buketler &bull; Atölye Operasyon Merkezi
                </h2>
                <p class="text-xs text-slate-500 mt-0.5 truncate">Bugünün çiçek teslimatları, atölye hazırlık fotoğrafları ve ilçe kurye ağı</p>
            </div>
        </div>
    </x-slot>

    <div class="max-w-[1536px] mx-auto space-y-6">

        {{-- 1. ÜST HOŞ GELDİNİZ & CANLI ATÖLYE BANNERI --}}
        <div class="bg-gradient-to-r from-[#0a2217] via-[#103223] to-[#0a2217] rounded-3xl p-6 sm:p-8 text-white shadow-md border border-[#16422f] flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div class="space-y-2">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-400 animate-pulse"></span>
                    <span class="text-xs font-black uppercase tracking-wider text-emerald-300">Taze Buketler Canlı Atölye Sistemi</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-black tracking-tight">
                    Hoş Geldiniz, {{ auth()->user()->name ?? 'Atölye Ustası' }}
                </h1>
                <p class="text-xs sm:text-sm text-emerald-100/80 max-w-2xl leading-relaxed">
                    Taze Buketler operasyon merkezindesiniz. Sipariş akışını, atölye hazırlık fotoğraflarını, kurye dağıtımlarını ve mezat dal stoklarını buradan anlık olarak yönetebilirsiniz.
                </p>
            </div>

            <div class="flex items-center gap-3 shrink-0 flex-wrap sm:flex-nowrap">
                <a href="{{ route('admin.workshop.craftsman') }}"
                   target="_blank"
                   class="h-11 px-5 rounded-2xl bg-rose-600 hover:bg-rose-700 text-white font-extrabold text-xs transition inline-flex items-center gap-2 shadow-sm active:scale-95">
                    <i class="fas fa-hammer text-sm"></i>
                    <span>Usta KDS Ekranı</span>
                </a>

                <a href="{{ route('home') }}"
                   target="_blank"
                   class="h-11 px-4 rounded-2xl bg-white/10 hover:bg-white/20 text-white font-bold text-xs transition inline-flex items-center gap-2 border border-white/15">
                    <i class="fas fa-external-link-alt text-xs"></i>
                    <span>Canlı Vitrin</span>
                </a>
            </div>
        </div>

        {{-- 2. 4 TEMEL FLORİST KPI KARTI (Deste Çiçekçilik Standardı) --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5">

            {{-- KPI 1: Bugünkü Ciro & Sipariş --}}
            <div class="bg-white rounded-3xl border border-slate-200/80 p-5 sm:p-6 shadow-xs flex items-center justify-between gap-4">
                <div class="space-y-1 min-w-0">
                    <span class="text-xs font-bold text-slate-500 uppercase tracking-wider block">Bugünkü Ciro</span>
                    <p class="text-2xl font-black text-slate-900 truncate">
                        {{ number_format($flowerStats['today_revenue'] ?? 0, 2, ',', '.') }} ₺
                    </p>
                    <p class="text-xs text-forest-700 font-extrabold flex items-center gap-1.5">
                        <span>{{ $flowerStats['today_orders'] ?? 0 }}</span>
                        <span class="font-medium text-slate-400">sipariş bugün</span>
                    </p>
                </div>
                <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl shrink-0">
                    <i class="fas fa-wallet"></i>
                </div>
            </div>

            {{-- KPI 2: Atölyede Hazırlanan & Foto Onayı --}}
            <a href="{{ route('admin.orders.index', ['tab' => 'preparing']) }}" class="bg-white hover:bg-amber-50/30 rounded-3xl border border-slate-200/80 p-5 sm:p-6 shadow-xs flex items-center justify-between gap-4 transition group">
                <div class="space-y-1 min-w-0">
                    <span class="text-xs font-bold text-slate-500 uppercase tracking-wider block">Atölyede Hazırlanan</span>
                    <p class="text-2xl font-black text-slate-900">
                        {{ ($flowerStats['preparing_orders'] ?? 0) + ($flowerStats['photo_review'] ?? 0) }}
                    </p>
                    <p class="text-xs font-bold flex items-center gap-1.5 text-amber-700 flex-wrap">
                        <span>{{ $flowerStats['preparing_orders'] ?? 0 }} Hazırlıkta</span>
                        <span>•</span>
                        <span class="{{ ($flowerStats['photo_review'] ?? 0) > 0 ? 'text-rose-600 font-black animate-pulse' : '' }}">
                            {{ $flowerStats['photo_review'] ?? 0 }} Foto Onayında
                        </span>
                    </p>
                </div>
                <div class="w-12 h-12 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center text-xl shrink-0 group-hover:scale-105 transition-transform">
                    <i class="fas fa-camera"></i>
                </div>
            </a>

            {{-- KPI 3: Dağıtımdaki Kuryeler --}}
            <a href="{{ route('admin.orders.index', ['tab' => 'on_delivery']) }}" class="bg-white hover:bg-sky-50/30 rounded-3xl border border-slate-200/80 p-5 sm:p-6 shadow-xs flex items-center justify-between gap-4 transition group">
                <div class="space-y-1 min-w-0">
                    <span class="text-xs font-bold text-slate-500 uppercase tracking-wider block">Kuryede Dağıtımda</span>
                    <p class="text-2xl font-black text-slate-900">
                        {{ $flowerStats['on_delivery'] ?? 0 }}
                    </p>
                    <p class="text-xs text-slate-500 font-medium flex items-center gap-1">
                        <span class="font-extrabold text-emerald-700">{{ $flowerStats['delivered_today'] ?? 0 }}</span>
                        <span>sipariş bugün teslim</span>
                    </p>
                </div>
                <div class="w-12 h-12 rounded-2xl bg-sky-50 text-sky-600 flex items-center justify-center text-xl shrink-0 group-hover:scale-105 transition-transform">
                    <i class="fas fa-shipping-fast"></i>
                </div>
            </a>

            {{-- KPI 4: Bu Ayki Toplam Ciro --}}
            <a href="{{ route('admin.orders.index') }}" class="bg-white hover:bg-rose-50/30 rounded-3xl border border-slate-200/80 p-5 sm:p-6 shadow-xs flex items-center justify-between gap-4 transition group">
                <div class="space-y-1 min-w-0">
                    <span class="text-xs font-bold text-slate-500 uppercase tracking-wider block">
                        Bu Ayki Ciro ({{ \Illuminate\Support\Carbon::now()->locale('tr')->translatedFormat('F') }})
                    </span>
                    <p class="text-2xl font-black text-slate-900 truncate">
                        {{ number_format($flowerStats['month_revenue'] ?? 0, 2, ',', '.') }} ₺
                    </p>
                    <p class="text-xs text-slate-500 font-medium flex items-center gap-1">
                        <span class="font-extrabold text-slate-800">{{ $flowerStats['month_orders'] ?? 0 }}</span>
                        <span>sipariş (Toplam: {{ $flowerStats['total_orders'] ?? 0 }})</span>
                    </p>
                </div>
                <div class="w-12 h-12 rounded-2xl bg-rose-50 text-rose-600 flex items-center justify-center text-xl shrink-0 group-hover:scale-105 transition-transform">
                    <i class="fas fa-chart-bar"></i>
                </div>
            </a>

        </div>

        {{-- KRİTİK OPERASYONEL BİLDİRİMLER (Fotoğraf Onayı / Havale Bekleyenler) --}}
        @if(($urgentPhotoReviews ?? collect())->isNotEmpty() || ($unpaidBankTransfers ?? 0) > 0)
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @if(($urgentPhotoReviews ?? collect())->isNotEmpty())
                    <div class="bg-amber-50/70 border border-amber-200 rounded-2xl p-4 flex items-start gap-3.5">
                        <span class="w-8 h-8 rounded-xl bg-amber-500 text-white flex items-center justify-center font-bold text-sm shrink-0 mt-0.5">
                            <i class="fas fa-camera"></i>
                        </span>
                        <div class="space-y-1 min-w-0 flex-1">
                            <h4 class="text-xs font-bold text-amber-950 uppercase tracking-wider">
                                Fotoğrafı Paylaşılan &amp; Kuryeye Hazır Siparişler ({{ $urgentPhotoReviews->count() }})
                            </h4>
                            <p class="text-xs text-amber-900 leading-relaxed">
                                Atölyede çiçeği hazırlanıp fotoğrafı göndericiye açılan ve kuryeye verilebilecek siparişler:
                            </p>
                            <div class="flex items-center gap-2 pt-1 flex-wrap">
                                @foreach($urgentPhotoReviews as $ur)
                                    <a href="{{ route('admin.orders.show', $ur) }}"
                                       class="px-2.5 py-1 rounded-lg bg-white border border-amber-300 text-xs font-bold text-amber-950 hover:bg-amber-100 transition inline-flex items-center gap-1">
                                        <span>#{{ $ur->order_number }}</span>
                                        <span class="text-slate-500 font-normal">({{ $ur->recipient_name ?? $ur->customer_name }})</span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endif

                @if(($unpaidBankTransfers ?? 0) > 0)
                    <div class="bg-rose-50/70 border border-rose-200 rounded-2xl p-4 flex items-start gap-3.5">
                        <span class="w-8 h-8 rounded-xl bg-rose-600 text-white flex items-center justify-center font-bold text-sm shrink-0 mt-0.5">
                            <i class="fas fa-university"></i>
                        </span>
                        <div class="space-y-1 min-w-0 flex-1">
                            <h4 class="text-xs font-bold text-rose-950 uppercase tracking-wider">
                                Havale / EFT Onayı Bekleyenler ({{ $unpaidBankTransfers }})
                            </h4>
                            <p class="text-xs text-rose-900 leading-relaxed">
                                Banka hesabınıza gelen EFT/Havale kontrol edilip sipariş onaylanmalıdır.
                            </p>
                            <a href="{{ route('admin.orders.index', ['tab' => 'preparing']) }}"
                               class="inline-flex items-center gap-1.5 text-xs font-bold text-rose-700 hover:text-rose-900 hover:underline pt-1">
                                <span>Siparişleri İncele &rarr;</span>
                            </a>
                        </div>
                    </div>
                @endif
            </div>
        @endif

        {{-- 3. HIZLI OPERASYON KISAYOLLARI --}}
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
            <a href="{{ route('admin.prices.index') }}" class="p-4 rounded-2xl bg-white border border-slate-200/80 hover:border-rose-300 hover:shadow-xs transition flex items-center gap-3 group">
                <div class="w-10 h-10 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center text-base shrink-0 group-hover:scale-110 transition-transform">
                    <i class="fas fa-bolt"></i>
                </div>
                <div class="min-w-0">
                    <span class="text-xs font-black text-slate-800 block truncate">Özel Gün Fiyatları</span>
                    <span class="text-[10px] text-slate-400 block truncate">Toplu % zam / geri alma</span>
                </div>
            </a>

            <a href="{{ route('admin.slots.index') }}" class="p-4 rounded-2xl bg-white border border-slate-200/80 hover:border-forest-300 hover:shadow-xs transition flex items-center gap-3 group">
                <div class="w-10 h-10 rounded-xl bg-forest-50 text-forest-700 flex items-center justify-center text-base shrink-0 group-hover:scale-110 transition-transform">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="min-w-0">
                    <span class="text-xs font-black text-slate-800 block truncate">Saat Dilimleri</span>
                    <span class="text-[10px] text-slate-400 block truncate">09:00 - 18:00 &amp; VIP</span>
                </div>
            </a>

            <a href="{{ route('admin.bouquet-items.index') }}" class="p-4 rounded-2xl bg-white border border-slate-200/80 hover:border-amber-300 hover:shadow-xs transition flex items-center gap-3 group">
                <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-base shrink-0 group-hover:scale-110 transition-transform">
                    <i class="fas fa-magic"></i>
                </div>
                <div class="min-w-0">
                    <span class="text-xs font-black text-slate-800 block truncate">Mezat &amp; Dal Stoğu</span>
                    <span class="text-[10px] text-slate-400 block truncate">Kendi buketini tasarla</span>
                </div>
            </a>

            <a href="{{ route('admin.regions.index') }}" class="p-4 rounded-2xl bg-white border border-slate-200/80 hover:border-sky-300 hover:shadow-xs transition flex items-center gap-3 group">
                <div class="w-10 h-10 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center text-base shrink-0 group-hover:scale-110 transition-transform">
                    <i class="fas fa-map-marked-alt"></i>
                </div>
                <div class="min-w-0">
                    <span class="text-xs font-black text-slate-800 block truncate">Teslimat Bölgeleri</span>
                    <span class="text-[10px] text-slate-400 block truncate">Semt kurye ücretleri</span>
                </div>
            </a>
        </div>

        {{-- 4. CANLI SİPARİŞ AKIŞI TABLOSU (Deste Çiçekçilik Kompakt & Taşmasız Düzen) --}}
        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
            <div class="p-5 sm:p-6 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h3 class="text-base font-black text-slate-900">Canlı Sipariş Akışı &amp; Atölye Kuyruğu</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Sipariş durumunu değiştirin, hazırlık fotoğrafı yükleyin veya A4 fişini tek tıkla yazdırın.</p>
                </div>

                <a href="{{ route('admin.orders.index') }}" class="px-4 py-2 rounded-xl border border-slate-200 hover:bg-slate-50 text-xs font-bold text-rose-600 hover:text-rose-700 inline-flex items-center gap-1.5 transition self-start sm:self-auto whitespace-nowrap">
                    <span>Tüm Siparişleri Gör ({{ $flowerStats['total_orders'] ?? 0 }})</span>
                    <i class="fas fa-arrow-right text-[10px]"></i>
                </a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50/80 text-[11px] font-bold text-slate-500 uppercase tracking-wider border-b border-slate-100">
                        <tr>
                            <th class="py-3.5 px-4 whitespace-nowrap">Sipariş No &amp; Tarih</th>
                            <th class="py-3.5 px-4 whitespace-nowrap">Alıcı / Gönderici</th>
                            <th class="py-3.5 px-4 whitespace-nowrap">Teslimat Yeri &amp; Saati</th>
                            <th class="py-3.5 px-4">Çiçek &amp; Ürün</th>
                            <th class="py-3.5 px-4 text-right whitespace-nowrap">Tutar</th>
                            <th class="py-3.5 px-4 text-center whitespace-nowrap">Durum</th>
                            <th class="py-3.5 px-4 text-right whitespace-nowrap">İşlemler</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-medium">
                        @forelse($recentOrders as $order)
                            <tr class="hover:bg-slate-50/60 transition">
                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <a href="{{ route('admin.orders.show', $order) }}" class="font-extrabold text-slate-900 hover:text-rose-600 transition block">
                                        #{{ $order->order_number }}
                                    </a>
                                    <span class="text-[11px] text-slate-400 font-normal">
                                        {{ $order->created_at->format('d.m.Y H:i') }}
                                    </span>
                                </td>

                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <div class="font-bold text-slate-800 text-xs">
                                        {{ $order->recipient_name ?? $order->customer_name }}
                                    </div>
                                    <div class="text-[11px] text-indigo-700 font-semibold">
                                        Gönderici: {{ $order->customer_name }}
                                    </div>
                                    <div class="text-[11px] text-slate-400">
                                        Alıcı Tel: {{ $order->recipient_phone ?? $order->customer_phone }}
                                    </div>
                                </td>

                                <td class="py-3.5 px-4 whitespace-nowrap">
                                    <div class="font-bold text-forest-700 flex items-center gap-1">
                                        <i class="fas fa-map-pin text-[10px]"></i>
                                        <span>{{ $order->recipient_district ?? ($order->region->name ?? 'Merkez') }}</span>
                                    </div>
                                    <div class="text-[11px] text-slate-500 mt-0.5">
                                        {{ $order->delivery_time_slot ?? '09:00 - 18:00' }}
                                    </div>
                                </td>

                                <td class="py-3.5 px-4 max-w-[220px]">
                                    <div class="flex flex-wrap gap-1">
                                        @foreach($order->items->take(2) as $item)
                                            <span class="inline-block px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 font-semibold text-[11px] truncate max-w-[200px]" title="{{ $item->product->name ?? 'Çiçek' }}">
                                                {{ $item->product->name ?? 'Çiçek' }} (x{{ $item->quantity }})
                                            </span>
                                        @endforeach
                                        @if($order->items->count() > 2)
                                            <span class="text-[10px] text-slate-400">+{{ $order->items->count() - 2 }} ürün</span>
                                        @endif
                                    </div>
                                </td>

                                @php $dashPay = $order->resolvePaymentSummary(); @endphp
                                <td class="py-3.5 px-4 text-right font-black text-slate-900 whitespace-nowrap">
                                    <div>{{ number_format($order->total_amount, 2, ',', '.') }} ₺</div>
                                    <span class="inline-block text-[10px] font-bold mt-0.5 {{ $dashPay['state'] === 'paid' ? 'text-emerald-700' : ($dashPay['state'] === 'failed' ? 'text-red-700' : 'text-amber-700') }}">
                                        {{ $dashPay['status_label'] }}
                                    </span>
                                </td>

                                <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                    @if($order->status === 'Yeni Sipariş' || $order->status === 'pending' || $order->status === 'Sipariş alındı')
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200 whitespace-nowrap">
                                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                            {{ $order->status === 'pending' ? 'Yeni Sipariş' : $order->status }}
                                        </span>
                                    @elseif($order->status === 'Atölyede Hazırlanıyor' || $order->status === 'Hazırlanıyor')
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-sky-50 text-sky-700 border border-sky-200 whitespace-nowrap">
                                            <span class="w-1.5 h-1.5 rounded-full bg-sky-500"></span>
                                            Hazırlanıyor
                                        </span>
                                    @elseif($order->status === 'Fotoğraf Onayında')
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-extrabold bg-rose-50 text-rose-700 border border-rose-200 animate-pulse whitespace-nowrap">
                                            Foto Onayında
                                        </span>
                                    @elseif($order->status === 'Kuryede / Dağıtımda' || $order->status === 'Yolda')
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-purple-50 text-purple-700 border border-purple-200 whitespace-nowrap">
                                            Yolda
                                        </span>
                                    @elseif($order->status === 'Teslim Edildi' || $order->status === 'Tamamlandı')
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 whitespace-nowrap">
                                            Teslim Edildi
                                        </span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-semibold bg-slate-100 text-slate-600 whitespace-nowrap">
                                            {{ $order->status }}
                                        </span>
                                    @endif
                                </td>

                                <td class="py-3.5 px-4 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        <a href="{{ route('admin.orders.show', $order) }}"
                                           class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-rose-50 border border-slate-200/80 hover:border-rose-200 text-xs font-bold text-slate-800 hover:text-rose-700 transition">
                                            İncele
                                        </a>
                                        <a href="{{ route('admin.orders.printA4', $order) }}"
                                           target="_blank"
                                           class="p-1.5 rounded-lg bg-slate-100 hover:bg-forest-50 border border-slate-200/80 hover:border-forest-200 text-slate-600 hover:text-forest-700 transition"
                                           title="A4 Fiş &amp; Kart Notu Yazdır">
                                            <i class="fas fa-print"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-12 text-center text-sm text-slate-400">
                                    <div class="space-y-1">
                                        <i class="fas fa-box-open text-2xl text-slate-300"></i>
                                        <p>Henüz kayıtlı bir sipariş bulunmamaktadır.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- 5. ALT İKİ KOLON: ATÖLYE & MEZAT DURUMU + HIZLI OPERASYON KISAYOLLARI (Deste Çiçekçilik Standardı) --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

            {{-- Sol Kolon: Atölye & Mezat Durumu (7 Kolon) --}}
            <div class="lg:col-span-7 bg-white rounded-3xl border border-slate-200/80 p-5 sm:p-6 shadow-xs space-y-5">
                <h3 class="text-sm font-black text-slate-900 uppercase tracking-wider border-b border-slate-100 pb-3 flex items-center justify-between">
                    <span>Atölye &amp; Mezat Durumu</span>
                    <span class="text-xs font-bold text-forest-700">Taze Buketler Mezat</span>
                </h3>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    {{-- Kendi Buketini Tasarla Mezat Stoğu --}}
                    <div class="p-4 rounded-2xl bg-slate-50/70 border border-slate-200/70 space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-slate-800">Buket Mezat Stoğu</span>
                            <span class="w-7 h-7 rounded-lg bg-rose-100 text-rose-700 text-xs font-bold flex items-center justify-center">
                                <i class="fas fa-cut"></i>
                            </span>
                        </div>
                        <p class="text-xl font-black text-slate-900">{{ $flowerStats['bouquet_items'] ?? 0 }} Malzeme</p>
                        <p class="text-[11px] text-slate-500">
                            Çiçekler, dolgular, kurdeleler. Min. dal şartı: <strong class="text-rose-700">{{ $flowerStats['min_bouquet_stems'] ?? 5 }} dal</strong>.
                        </p>
                        <a href="{{ route('admin.bouquet-items.index') }}" class="text-xs font-bold text-rose-600 hover:underline inline-block pt-1">
                            Mezat Malzemelerini Yönet &rarr;
                        </a>
                    </div>

                    {{-- Hazır Çiçek & Ürün Kataloğu --}}
                    <div class="p-4 rounded-2xl bg-slate-50/70 border border-slate-200/70 space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-slate-800">Vitrin Ürün Kataloğu</span>
                            <span class="w-7 h-7 rounded-lg bg-emerald-100 text-emerald-700 text-xs font-bold flex items-center justify-center">
                                <i class="fas fa-spa"></i>
                            </span>
                        </div>
                        <p class="text-xl font-black text-slate-900">{{ $flowerStats['total_flowers'] ?? 0 }} Ürün</p>
                        <p class="text-[11px] text-slate-500">
                            Buket, vazo, kutu, orkide ve isteme çiçekleri vitrinde yayında.
                        </p>
                        <a href="{{ route('admin.products.index') }}" class="text-xs font-bold text-forest-700 hover:underline inline-block pt-1">
                            Ürünleri ve Fiyatları Yönet &rarr;
                        </a>
                    </div>

                    {{-- Müşteri Yorumları & Google Puanı --}}
                    <div class="p-4 rounded-2xl bg-slate-50/70 border border-slate-200/70 space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-slate-800">Müşteri Yorumları</span>
                            <span class="w-7 h-7 rounded-lg bg-amber-100 text-amber-700 text-xs font-bold flex items-center justify-center">
                                <i class="fas fa-star"></i>
                            </span>
                        </div>
                        <p class="text-xl font-black text-slate-900">{{ $flowerStats['total_reviews'] ?? 0 }} Yorum</p>
                        <p class="text-[11px] text-slate-500">
                            @if(($flowerStats['pending_reviews'] ?? 0) > 0)
                                <span class="text-rose-600 font-bold">{{ $flowerStats['pending_reviews'] }} yeni yorum onay bekliyor!</span>
                            @else
                                Google &amp; site içi tüm yorumlar onaylı ve vitrinde yayında.
                            @endif
                        </p>
                        <a href="{{ route('admin.reviews.index') }}" class="text-xs font-bold text-rose-600 hover:underline inline-block pt-1">
                            Yorumları ve Google Senkronunu Aç &rarr;
                        </a>
                    </div>

                    {{-- Kayıtlı Müşteri Portalı --}}
                    <div class="p-4 rounded-2xl bg-slate-50/70 border border-slate-200/70 space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-slate-800">Kayıtlı Müşteriler</span>
                            <span class="w-7 h-7 rounded-lg bg-sky-100 text-sky-700 text-xs font-bold flex items-center justify-center">
                                <i class="fas fa-users"></i>
                            </span>
                        </div>
                        <p class="text-xl font-black text-slate-900">{{ $flowerStats['total_customers'] ?? 0 }} Müşteri</p>
                        <p class="text-[11px] text-slate-500">
                            Sipariş veren ve mağazanıza kayıtlı müşteri hesapları.
                        </p>
                        <a href="{{ route('admin.customers.index') }}" class="text-xs font-bold text-forest-700 hover:underline inline-block pt-1">
                            Müşteri Listesini Görüntüle &rarr;
                        </a>
                    </div>
                </div>
            </div>

            {{-- Sağ Kolon: Hızlı Operasyonel Kısayollar (5 Kolon) --}}
            <div class="lg:col-span-5 bg-white rounded-3xl border border-slate-200/80 p-5 sm:p-6 shadow-xs space-y-4">
                <h3 class="text-sm font-black text-slate-900 uppercase tracking-wider border-b border-slate-100 pb-3">
                    Hızlı Operasyon Kısayolları
                </h3>

                <div class="space-y-2.5">
                    <a href="{{ route('admin.workshop.craftsman') }}" target="_blank"
                       class="p-3.5 rounded-2xl border border-slate-200/80 hover:border-rose-300 hover:bg-rose-50/30 transition flex items-center justify-between group">
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="w-9 h-9 rounded-xl bg-rose-100 text-rose-700 flex items-center justify-center font-bold text-sm shrink-0">
                                <i class="fas fa-hammer"></i>
                            </span>
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-slate-900 group-hover:text-rose-700 transition truncate">Usta KDS Ekranı (Atölye)</p>
                                <p class="text-[11px] text-slate-500 truncate">Çiçek hazırlama, fotoğraf yükleme ve kurye çıkışı</p>
                            </div>
                        </div>
                        <i class="fas fa-chevron-right text-xs text-slate-400 group-hover:text-rose-600 transition shrink-0"></i>
                    </a>

                    <a href="{{ route('admin.prices.index') }}"
                       class="p-3.5 rounded-2xl border border-slate-200/80 hover:border-emerald-300 hover:bg-emerald-50/30 transition flex items-center justify-between group">
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="w-9 h-9 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center font-bold text-sm shrink-0">
                                <i class="fas fa-chart-line"></i>
                            </span>
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-slate-900 group-hover:text-emerald-700 transition truncate">Özel Gün Toplu Fiyatlandırma</p>
                                <p class="text-[11px] text-slate-500 truncate">Sevgililer Günü, Anneler Günü tek tıkla % artış ve geri alma</p>
                            </div>
                        </div>
                        <i class="fas fa-chevron-right text-xs text-slate-400 group-hover:text-emerald-600 transition shrink-0"></i>
                    </a>

                    <a href="{{ route('admin.feature-flags.index') }}"
                       class="p-3.5 rounded-2xl border border-slate-200/80 hover:border-amber-300 hover:bg-amber-50/30 transition flex items-center justify-between group">
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="w-9 h-9 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center font-bold text-sm shrink-0">
                                <i class="fas fa-toggle-on"></i>
                            </span>
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-slate-900 group-hover:text-amber-700 transition truncate">Modül Aç / Kapa (Feature Flags)</p>
                                <p class="text-[11px] text-slate-500 truncate">Yoğun günlerde fotoğraf onayı veya buket tasarımını aç/kapa</p>
                            </div>
                        </div>
                        <i class="fas fa-chevron-right text-xs text-slate-400 group-hover:text-amber-600 transition shrink-0"></i>
                    </a>

                    <a href="{{ route('admin.settings.index') }}"
                       class="p-3.5 rounded-2xl border border-slate-200/80 hover:border-slate-300 hover:bg-slate-50 transition flex items-center justify-between group">
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="w-9 h-9 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center font-bold text-sm shrink-0">
                                <i class="fas fa-cog"></i>
                            </span>
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-slate-900 transition truncate">Mağaza &amp; İletişim Ayarları</p>
                                <p class="text-[11px] text-slate-500 truncate">WhatsApp numarası, IBAN bilgisi, vergi ve sosyal medya</p>
                            </div>
                        </div>
                        <i class="fas fa-chevron-right text-xs text-slate-400 transition shrink-0"></i>
                    </a>
                </div>
            </div>

        </div>

    </div>
</x-app-layout>
