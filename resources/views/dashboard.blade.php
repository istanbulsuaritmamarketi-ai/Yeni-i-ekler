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

    <div class="py-6 sm:py-8 space-y-6 sm:space-y-8">
        <div class="max-w-[1536px] mx-auto px-4 sm:px-6 lg:px-8 space-y-6 sm:space-y-8">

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
                       class="h-11 px-4.5 rounded-2xl bg-white/10 hover:bg-white/20 text-white font-bold text-xs transition inline-flex items-center gap-2 border border-white/15">
                        <i class="fas fa-external-link-alt text-xs"></i>
                        <span>Canlı Vitrin</span>
                    </a>
                </div>
            </div>

            {{-- 2. 4 TEMEL FLORİST KPI KARTI --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                
                {{-- KPI 1: Bugünkü Ciro & Sipariş --}}
                <div class="bg-white rounded-3xl border border-slate-200/80 p-6 shadow-xs flex items-center justify-between gap-4">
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
                <a href="{{ route('admin.orders.index', ['tab' => 'preparing']) }}" class="bg-white hover:bg-amber-50/30 rounded-3xl border border-slate-200/80 p-6 shadow-xs flex items-center justify-between gap-4 transition group">
                    <div class="space-y-1 min-w-0">
                        <span class="text-xs font-bold text-slate-500 uppercase tracking-wider block">Atölyede Hazırlanan</span>
                        <p class="text-2xl font-black text-slate-900">
                            {{ ($flowerStats['preparing_orders'] ?? 0) + ($flowerStats['photo_review'] ?? 0) }}
                        </p>
                        <p class="text-xs font-bold flex items-center gap-1.5 text-amber-700">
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
                <a href="{{ route('admin.orders.index', ['tab' => 'on_delivery']) }}" class="bg-white hover:bg-sky-50/30 rounded-3xl border border-slate-200/80 p-6 shadow-xs flex items-center justify-between gap-4 transition group">
                    <div class="space-y-1 min-w-0">
                        <span class="text-xs font-bold text-slate-500 uppercase tracking-wider block">Dağıtımdaki Kuryeler</span>
                        <p class="text-2xl font-black text-slate-900">
                            {{ $flowerStats['on_delivery'] ?? 0 }}
                        </p>
                        <p class="text-xs text-sky-700 font-extrabold flex items-center gap-1.5">
                            <span>Yolda / Dağıtımda</span>
                        </p>
                    </div>
                    <div class="w-12 h-12 rounded-2xl bg-sky-50 text-sky-600 flex items-center justify-center text-xl shrink-0 group-hover:scale-105 transition-transform">
                        <i class="fas fa-shipping-fast"></i>
                    </div>
                </a>

                {{-- KPI 4: Teslim Edilenler --}}
                <a href="{{ route('admin.orders.index', ['tab' => 'completed']) }}" class="bg-white hover:bg-emerald-50/30 rounded-3xl border border-slate-200/80 p-6 shadow-xs flex items-center justify-between gap-4 transition group">
                    <div class="space-y-1 min-w-0">
                        <span class="text-xs font-bold text-slate-500 uppercase tracking-wider block">Tamamlanan Teslimat</span>
                        <p class="text-2xl font-black text-slate-900">
                            {{ $flowerStats['completed_orders'] ?? 0 }}
                        </p>
                        <p class="text-xs text-emerald-700 font-extrabold flex items-center gap-1.5">
                            <span>Fotoğraflı Teslim Edildi</span>
                        </p>
                    </div>
                    <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl shrink-0 group-hover:scale-105 transition-transform">
                        <i class="fas fa-check-double"></i>
                    </div>
                </a>

            </div>

            {{-- 3. HIZLI OPERASYON KISAYOLLARI (Deste Çiçekçilik Tarzı) --}}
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

            {{-- 4. CANLI SİPARİŞ AKIŞI TABLOSU (Florist Son Siparişler) --}}
            <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xs overflow-hidden">
                <div class="p-6 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h3 class="text-base font-black text-slate-900">Canlı Sipariş Akışı &amp; Atölye Kuyruğu</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Sipariş durumunu değiştirin, hazırlık fotoğrafı yükleyin veya A4 fişini tek tıkla yazdırın.</p>
                    </div>

                    <a href="{{ route('admin.orders.index') }}" class="text-xs font-bold text-rose-600 hover:text-rose-700 flex items-center gap-1.5 transition">
                        <span>Tüm Siparişleri Gör ({{ $flowerStats['today_orders'] ?? 0 }})</span>
                        <i class="fas fa-arrow-right text-[10px]"></i>
                    </a>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-slate-50 text-xs font-bold text-slate-500 uppercase tracking-wider border-b border-slate-100">
                            <tr>
                                <th class="py-4 px-6">Sipariş No</th>
                                <th class="py-4 px-6">Alıcı / Gönderici</th>
                                <th class="py-4 px-6">Teslimat Yeri &amp; Saati</th>
                                <th class="py-4 px-6">Çiçek &amp; Ürün</th>
                                <th class="py-4 px-6 text-right">Tutar</th>
                                <th class="py-4 px-6 text-center">Durum</th>
                                <th class="py-4 px-6 text-right">Hızlı İşlemler</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 font-medium">
                            @forelse($recentOrders as $order)
                                <tr class="hover:bg-slate-50/60 transition">
                                    <td class="py-4 px-6 font-bold text-slate-900">
                                        <a href="{{ route('admin.orders.show', $order) }}" class="hover:text-rose-600 transition">
                                            #{{ $order->order_number }}
                                        </a>
                                        <div class="text-[10px] text-slate-400 font-normal">
                                            {{ $order->created_at->format('d.m.Y H:i') }}
                                        </div>
                                    </td>

                                    <td class="py-4 px-6">
                                        <div class="font-bold text-slate-800 text-xs">
                                            {{ $order->recipient_name ?? $order->customer_name }}
                                        </div>
                                        <div class="text-[11px] text-slate-400">
                                            {{ $order->recipient_phone ?? $order->customer_phone }}
                                        </div>
                                    </td>

                                    <td class="py-4 px-6 text-xs">
                                        <div class="font-bold text-forest-700 flex items-center gap-1">
                                            <i class="fas fa-map-pin text-[10px]"></i>
                                            <span>{{ $order->recipient_district ?? ($order->region->name ?? 'Merkez') }}</span>
                                        </div>
                                        <div class="text-[11px] text-slate-500 mt-0.5">
                                            {{ $order->delivery_time_slot ?? '09:00 - 18:00' }}
                                        </div>
                                    </td>

                                    <td class="py-4 px-6 text-xs max-w-xs truncate">
                                        @foreach($order->items->take(2) as $item)
                                            <span class="inline-block px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 font-semibold text-[11px] mr-1 mb-1">
                                                {{ $item->product->name ?? 'Çiçek' }} (x{{ $item->quantity }})
                                            </span>
                                        @endforeach
                                        @if($order->items->count() > 2)
                                            <span class="text-[10px] text-slate-400">+{{ $order->items->count() - 2 }} ürün</span>
                                        @endif
                                    </td>

                                    <td class="py-4 px-6 text-right font-black text-slate-900">
                                        {{ number_format($order->total_amount, 2, ',', '.') }} ₺
                                    </td>

                                    <td class="py-4 px-6 text-center">
                                        @if($order->status === 'Yeni Sipariş' || $order->status === 'pending')
                                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                                Yeni Sipariş
                                            </span>
                                        @elseif($order->status === 'Atölyede Hazırlanıyor' || $order->status === 'Hazırlanıyor')
                                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-blue-50 text-blue-700 border border-blue-200">
                                                <span class="w-1.5 h-1.5 rounded-full bg-blue-500"></span>
                                                Hazırlanıyor
                                            </span>
                                        @elseif($order->status === 'Fotoğraf Onayında')
                                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-extrabold bg-rose-50 text-rose-700 border border-rose-200 animate-pulse">
                                                Foto Onayında
                                            </span>
                                        @elseif($order->status === 'Kuryede / Dağıtımda' || $order->status === 'Yolda')
                                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-sky-50 text-sky-700 border border-sky-200">
                                                Yolda
                                            </span>
                                        @elseif($order->status === 'Teslim Edildi' || $order->status === 'Tamamlandı')
                                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                Teslim Edildi
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-600">
                                                {{ $order->status }}
                                            </span>
                                        @endif
                                    </td>

                                    <td class="py-4 px-6 text-right">
                                        <div class="inline-flex items-center gap-1.5">
                                            <a href="{{ route('admin.orders.printA4', $order) }}" 
                                               target="_blank"
                                               class="p-2 rounded-xl bg-slate-100 hover:bg-forest-50 hover:text-forest-700 text-slate-700 transition" 
                                               title="A4 Fiş & Kart Notu Yazdır">
                                                <i class="fas fa-print"></i>
                                            </a>
                                            <a href="{{ route('admin.orders.show', $order) }}" 
                                               class="p-2 rounded-xl bg-slate-100 hover:bg-rose-50 hover:text-rose-600 text-slate-700 transition" 
                                               title="Detay & Fotoğraf">
                                                <i class="fas fa-chevron-right"></i>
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

        </div>
    </div>
</x-app-layout>
