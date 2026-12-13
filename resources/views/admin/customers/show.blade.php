<x-app-layout>
    @php
        $cleanPhone = preg_replace('/[^0-9]/', '', (string) $customer->phone);
        if (str_starts_with($cleanPhone, '0')) {
            $cleanPhone = '90' . substr($cleanPhone, 1);
        } elseif ($cleanPhone !== '' && ! str_starts_with($cleanPhone, '90')) {
            $cleanPhone = '90' . $cleanPhone;
        }
    @endphp

    <x-slot name="header">
        <div class="flex flex-wrap justify-between items-center gap-3">
            <div>
                <h2 class="font-black text-xl sm:text-2xl text-slate-900 leading-tight flex items-center gap-2">
                    <span>Müşteri Detayı:</span>
                    <span class="text-rose-600">{{ $customer->name }}</span>
                </h2>
                <p class="text-xs text-slate-500 mt-0.5">Müşteri iletişim bilgileri, seçtiği çiçek tasarımları ve atölye buket fotoğrafları</p>
            </div>
            <a href="{{ route('admin.customers.index') }}"
               class="bg-white hover:bg-slate-100 text-slate-700 font-bold text-xs border border-slate-200 px-4 py-2.5 rounded-xl transition">
                ← Müşteri Rehberine Dön
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <!-- Müşteri Özet Bilgileri -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                <div class="lg:col-span-8 bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs">
                    <h3 class="text-sm font-black text-slate-900 mb-4 pb-3 border-b border-slate-100 flex items-center gap-2">
                        <i class="fas fa-user-circle text-rose-600"></i> Müşteri İletişim Bilgileri
                    </h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                        <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-100">
                            <span class="text-[10px] font-black uppercase text-slate-400 block mb-1">Ad Soyad</span>
                            <span class="text-sm font-black text-slate-900">{{ $customer->name }}</span>
                        </div>
                        <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-100">
                            <span class="text-[10px] font-black uppercase text-slate-400 block mb-1">Telefon</span>
                            <div class="flex items-center gap-2">
                                <a href="tel:{{ $customer->phone }}" class="text-sm font-mono font-black text-blue-600 hover:underline">{{ $customer->phone }}</a>
                                @if($cleanPhone)
                                    <a href="https://wa.me/{{ $cleanPhone }}" target="_blank" rel="noopener"
                                       class="px-2 py-0.5 rounded-lg bg-emerald-100 text-emerald-700 hover:bg-emerald-600 hover:text-white font-bold text-[11px] transition inline-flex items-center gap-1">
                                        <i class="fab fa-whatsapp"></i> WhatsApp
                                    </a>
                                @endif
                            </div>
                        </div>
                        <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-100">
                            <span class="text-[10px] font-black uppercase text-slate-400 block mb-1">E-posta &amp; Kayıt Tarihi</span>
                            <span class="font-bold text-slate-800 block">{{ $customer->email ?: 'Belirtilmedi' }}</span>
                            <span class="text-[11px] text-slate-500">Kayıt: {{ $customer->created_at->format('d.m.Y H:i') }}</span>
                        </div>
                        <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-100">
                            <span class="text-[10px] font-black uppercase text-slate-400 block mb-1">Son Bilinen İlçe &amp; Adres</span>
                            <span class="font-black text-slate-900 block">{{ $customer->region->name ?? 'Belirtilmedi' }}</span>
                            @if($customer->address)
                                <span class="text-[11px] text-slate-600 block mt-0.5">{{ $customer->address }}</span>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Özet İstatistikler -->
                <div class="lg:col-span-4 bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs flex flex-col justify-between gap-3">
                    <div class="p-4 rounded-2xl bg-rose-50/70 border border-rose-100 flex items-center justify-between">
                        <div>
                            <span class="text-[10px] font-black uppercase text-rose-700 block">Toplam Sipariş</span>
                            <span class="text-2xl font-black text-slate-900">{{ $orders->count() }}</span>
                        </div>
                        <div class="w-10 h-10 rounded-xl bg-rose-600 text-white flex items-center justify-center">
                            <i class="fas fa-shopping-bag"></i>
                        </div>
                    </div>
                    <div class="p-4 rounded-2xl bg-emerald-50/70 border border-emerald-100 flex items-center justify-between">
                        <div>
                            <span class="text-[10px] font-black uppercase text-emerald-700 block">Toplam Harcama</span>
                            <span class="text-2xl font-black text-emerald-900">₺{{ number_format($totalSpent, 2, ',', '.') }}</span>
                        </div>
                        <div class="w-10 h-10 rounded-xl bg-emerald-600 text-white flex items-center justify-center">
                            <i class="fas fa-lira-sign"></i>
                        </div>
                    </div>
                    <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-100 text-xs flex items-center justify-between">
                        <span class="text-slate-500 font-bold">Son Sipariş:</span>
                        <span class="font-black text-slate-900">
                            {{ $orders->first() ? $orders->first()->created_at->format('d.m.Y H:i') : 'Yok' }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- Çiçek & Sipariş Geçmişi (Ürün Görselleri + Atölyede Hazırlanan Buket Resmi) -->
            <div class="bg-white overflow-hidden shadow-xs rounded-3xl border border-slate-200/80">
                <div class="p-6">
                    <div class="flex flex-wrap items-center justify-between gap-2 pb-4 mb-5 border-b border-slate-100">
                        <div>
                            <h3 class="text-base font-black text-slate-900 flex items-center gap-2">
                                <i class="fas fa-spa text-rose-600"></i>
                                <span>Sipariş Geçmişi &amp; Buket / Ürün Görselleri</span>
                            </h3>
                            <p class="text-xs text-slate-500 mt-0.5">Müşterinin sipariş ettiği çiçek tasarımları ve atölyede çekilen buket fotoğrafları</p>
                        </div>
                        <span class="px-3 py-1 rounded-full bg-slate-100 text-slate-700 text-xs font-black">
                            {{ $orders->count() }} Sipariş
                        </span>
                    </div>

                    @forelse($orders as $order)
                        @php
                            $paySummary = $order->resolvePaymentSummary();
                            $prepPhotoUrl = $order->preparation_photo ? \App\Support\MediaUrl::resolve($order->preparation_photo) : null;
                        @endphp
                        <div class="mb-5 last:mb-0 rounded-2xl border border-slate-200 overflow-hidden bg-slate-50/40">
                            <!-- Sipariş Üst Şeridi -->
                            <div class="px-5 py-3.5 bg-white border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
                                <div class="flex flex-wrap items-center gap-2.5">
                                    <a href="{{ route('admin.orders.show', $order) }}" class="font-mono font-black text-sm text-rose-600 hover:underline">
                                        #{{ $order->order_number }}
                                    </a>
                                    <span class="text-xs text-slate-400">•</span>
                                    <span class="text-xs font-bold text-slate-600">{{ $order->created_at->format('d.m.Y H:i') }}</span>
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-black bg-slate-100 text-slate-800 border border-slate-200">
                                        {{ $order->status }}
                                    </span>
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-black {{ $paySummary['state'] === 'paid' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : ($paySummary['state'] === 'failed' ? 'bg-red-50 text-red-700 border border-red-200' : 'bg-amber-50 text-amber-800 border border-amber-200') }}">
                                        {{ $paySummary['status_label'] }}
                                    </span>
                                </div>

                                <div class="flex items-center gap-2.5">
                                    <span class="text-base font-black text-slate-900">
                                        ₺{{ number_format($order->total_amount, 2, ',', '.') }}
                                    </span>
                                    <a href="{{ route('admin.orders.printA4', $order) }}" target="_blank"
                                       class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition">
                                        <i class="fas fa-print mr-1"></i> A4 Fiş
                                    </a>
                                    <a href="{{ route('admin.orders.show', $order) }}"
                                       class="px-3.5 py-1.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-black transition">
                                        Sipariş Detayı →
                                    </a>
                                </div>
                            </div>

                            <!-- Ürün Resimleri & Hazırlanan Buket Resmi -->
                            <div class="p-5 grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
                                <!-- Sipariş Edilen Ürünler & Resimleri -->
                                <div class="lg:col-span-8 space-y-3">
                                    <div class="text-[11px] font-black uppercase tracking-wider text-slate-500">
                                        Sipariş Edilen Ürünler ({{ $order->items->count() }} Kalem)
                                    </div>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        @forelse($order->items as $item)
                                            @php
                                                $prodImg = $item->product?->image_url ?: asset('images/placeholder-flower.svg');
                                                $isCustom = ($item->item_type === 'custom_bouquet' || ! empty($item->options['custom_bouquet']));
                                            @endphp
                                            <div class="p-3 rounded-2xl bg-white border border-slate-200 flex items-center gap-3">
                                                <a href="{{ $prodImg }}" target="_blank" rel="noopener"
                                                   class="w-20 h-20 rounded-xl bg-slate-50 border border-slate-100 overflow-hidden shrink-0 block">
                                                    <img src="{{ $prodImg }}"
                                                         alt="{{ $item->product->name ?? 'Çiçek Ürünü' }}"
                                                         class="w-full h-full object-cover">
                                                </a>
                                                <div class="min-w-0 flex-1 space-y-1">
                                                    <div class="font-black text-xs text-slate-900 line-clamp-2">
                                                        {{ $item->product->name ?? 'Özel Çiçek Tasarımı' }}
                                                    </div>
                                                    <div class="text-[11px] text-slate-600 font-bold">
                                                        {{ $item->quantity }} Adet × ₺{{ number_format((float) $item->unit_price, 0, ',', '.') }}
                                                    </div>
                                                    @if(!empty($item->options['variant_label']))
                                                        <span class="inline-block text-[10px] font-bold bg-slate-100 text-slate-700 px-2 py-0.5 rounded">
                                                            {{ $item->options['variant_label'] }}
                                                        </span>
                                                    @elseif($isCustom && !empty($item->options['summary']))
                                                        <div class="text-[10px] text-blue-700 font-semibold line-clamp-2">
                                                            {{ $item->options['summary'] }}
                                                        </div>
                                                    @endif
                                                </div>
                                            </div>
                                        @empty
                                            <div class="p-3 rounded-2xl bg-white border border-slate-200 text-xs text-slate-400 italic">
                                                Bu siparişe ait ürün kalemi bulunamadı.
                                            </div>
                                        @endforelse
                                    </div>
                                </div>

                                <!-- Atölyede Hazırlanan Buketin Resmi -->
                                <div class="lg:col-span-4 space-y-2">
                                    <div class="text-[11px] font-black uppercase tracking-wider text-purple-800 flex items-center gap-1.5">
                                        <i class="fas fa-camera"></i>
                                        <span>Hazırlanan Buketin Resmi</span>
                                    </div>
                                    @if($prepPhotoUrl)
                                        <a href="{{ $prepPhotoUrl }}" target="_blank" rel="noopener"
                                           class="block rounded-2xl overflow-hidden border border-purple-200 bg-white shadow-2xs group relative">
                                            <img src="{{ $prepPhotoUrl }}"
                                                 alt="Hazırlanan Buket Fotoğrafı (#{{ $order->order_number }})"
                                                 class="w-full h-44 object-contain bg-slate-50">
                                            <span class="absolute bottom-2 right-2 px-2.5 py-1 rounded-lg bg-slate-900/80 text-white text-[10px] font-bold">
                                                Tam Boyut Aç ↗
                                            </span>
                                        </a>
                                    @else
                                        <div class="h-32 rounded-2xl border-2 border-dashed border-slate-200 bg-white flex flex-col items-center justify-center text-center p-4">
                                            <i class="fas fa-camera text-slate-300 text-lg mb-1"></i>
                                            <span class="text-[11px] font-bold text-slate-400">Atölye buket fotoğrafı henüz yüklenmedi</span>
                                        </div>
                                    @endif
                                </div>
                            </div>

                            <!-- Alt Bilgi Satırı: Alıcı, Adres, Teslimat & Kart Notu -->
                            <div class="px-5 py-3 bg-white border-t border-slate-200 grid grid-cols-1 md:grid-cols-3 gap-3 text-xs">
                                <div>
                                    <span class="text-slate-400 font-bold">Alıcı &amp; Teslimat Bölgesi:</span>
                                    <span class="font-black text-slate-800 block">
                                        {{ $order->recipient_name ?: $order->customer_name }}
                                        ({{ $order->recipient_phone ?: $order->customer_phone }})
                                        — {{ $order->recipient_district ?: ($order->region->name ?? 'İstanbul') }}
                                    </span>
                                </div>
                                <div>
                                    <span class="text-slate-400 font-bold">Teslimat Adresi &amp; Zamanı:</span>
                                    <span class="text-slate-700 font-medium block">
                                        {{ $order->address }}
                                        @if($order->delivery_date || $order->delivery_time_slot)
                                            <span class="text-rose-700 font-bold">
                                                ({{ $order->delivery_date ? \Carbon\Carbon::parse($order->delivery_date)->format('d.m.Y') : 'Bugün' }} / {{ $order->delivery_time_slot ?: 'Standart' }})
                                            </span>
                                        @endif
                                    </span>
                                </div>
                                <div>
                                    <span class="text-slate-400 font-bold">Kart Notu:</span>
                                    @if($order->card_note)
                                        <span class="italic font-serif text-slate-800 block">“{{ $order->card_note }}”</span>
                                    @else
                                        <span class="text-slate-400 italic block">Not eklenmedi</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="text-center py-10 text-slate-400 text-sm">
                            Bu müşteriye ait çiçek siparişi bulunmuyor.
                        </div>
                    @endforelse
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
