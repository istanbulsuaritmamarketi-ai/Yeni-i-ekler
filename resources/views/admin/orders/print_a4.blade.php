<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TazeBuketler.com — 3'lü / 6 Bölmeli A4 Fiş &amp; Kart Baskısı</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        @media print {
            body {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
                background: #ffffff !important;
                margin: 0 !important;
                padding: 0 !important;
            }
            .no-print { display: none !important; }
            .a4-sheet {
                box-shadow: none !important;
                margin: 0 !important;
                padding: 0 !important;
                width: 210mm !important;
                height: 297mm !important;
                max-height: 297mm !important;
                page-break-after: always !important;
                page-break-inside: avoid !important;
                overflow: hidden !important;
                border: none !important;
                border-radius: 0 !important;
            }
            @page {
                size: A4 portrait;
                margin: 0;
            }
        }

        /* Standart A4 — 3'lü Sıra x 2 = 6 Bölmeli Büyük Puntolu Perforaj Ölçüleri */
        .a4-sheet {
            width: 210mm;
            height: 297mm;
            max-height: 297mm;
            overflow: hidden;
            box-sizing: border-box;
            background: #ffffff;
            margin: 0 auto;
            position: relative;
        }

        .slip-slot {
            height: 99mm;
            max-height: 99mm;
            box-sizing: border-box;
            overflow: hidden;
            display: flex;
        }

        .slip-left {
            width: 85mm;
            max-width: 85mm;
            height: 100%;
            box-sizing: border-box;
            overflow: hidden;
        }

        .slip-right {
            width: 125mm;
            max-width: 125mm;
            height: 100%;
            box-sizing: border-box;
            overflow: hidden;
        }
    </style>
</head>
<body class="bg-slate-100 p-2 sm:p-6 text-slate-900 antialiased font-sans"
      x-data="{
          slotChoice: '1',
          showGuides: true,
          isBulk: {{ ($isBulk ?? false) ? 'true' : 'false' }}
      }">

    @php
        $isBulk = $isBulk ?? false;
        $orders = $orders ?? collect([$order]);
        $siteTitle = $settings['site_title'] ?? ($settings['site_name'] ?? 'TazeBuketler.com');
    @endphp

    <!-- ÜST KONTROL ÇUBUĞU (YALNIZCA EKRANDA GÖRÜNÜR, BASKIDA GİZLENİR) -->
    <div class="max-w-[210mm] mx-auto mb-4 no-print bg-white p-4 rounded-3xl shadow-sm border border-slate-200 space-y-3">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-2 flex-wrap">
                @if(!$isBulk && $order && $order->id)
                    <a href="{{ route('admin.orders.show', $order) }}" class="text-xs font-bold text-slate-600 hover:text-slate-900 bg-slate-100 hover:bg-slate-200 px-3.5 py-2 rounded-xl transition flex items-center gap-1.5">
                        <i class="fas fa-arrow-left"></i> Sipariş Detayına Dön
                    </a>
                    <span class="text-xs font-black text-[#1d553c] bg-[#f2f7f4] px-2.5 py-1 rounded-xl border border-[#c3dbcd] font-mono">
                        #{{ $order->order_number }}
                    </span>
                @else
                    <a href="{{ route('admin.orders.index') }}" class="text-xs font-bold text-slate-600 hover:text-slate-900 bg-slate-100 hover:bg-slate-200 px-3.5 py-2 rounded-xl transition flex items-center gap-1.5">
                        <i class="fas fa-arrow-left"></i> Sipariş Listesine Dön
                    </a>
                    <span class="text-xs font-black text-[#ab1c52] bg-[#fdf2f6] px-2.5 py-1 rounded-xl border border-[#f9c8dc]">
                        {{ $orders->count() }} Sipariş Toplu Yazdırılıyor (Sayfa Başı 3 Sipariş / 6 Bölme)
                    </span>
                @endif
            </div>

            <div class="flex items-center gap-2">
                <button type="button" @click="showGuides = !showGuides"
                        class="text-xs font-bold px-3 py-2 rounded-xl border transition flex items-center gap-1.5 cursor-pointer"
                        :class="showGuides ? 'bg-slate-100 text-slate-700 border-slate-300' : 'bg-white text-slate-400 border-slate-200'">
                    <i class="fas" :class="showGuides ? 'fa-border-all text-slate-600' : 'fa-square'"></i>
                    <span x-text="showGuides ? 'Kesim Çizgileri Açık' : 'Kesim Çizgileri Gizli (Delikli Kağıt)'"></span>
                </button>

                <button type="button" onclick="window.print()"
                        class="bg-[#ab1c52] hover:bg-[#8e1442] text-white font-black px-6 py-2.5 rounded-2xl text-xs flex items-center gap-2 shadow-md shadow-[#ab1c52]/20 transition cursor-pointer">
                    <i class="fas fa-print"></i>
                    <span>Yazdır (A4 — 3'lü / 6 Bölme)</span>
                </button>
            </div>
        </div>

        @if(!$isBulk)
            <!-- TEK SİPARİŞ İÇİN: 3'LÜ / 6 BÖLMELİ KAĞITTA GÖZ (SLOT) SEÇİCİSİ -->
            <div class="pt-3 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="font-black text-slate-700">Kağıtta Hangi Göze Basılsın?</span>
                    <span class="text-[11px] text-slate-400">(3'lü / 6 bölmeli A4 kağıdını israf etmeden kullanabilirsiniz)</span>
                </div>

                <div class="flex flex-wrap items-center gap-1.5 font-bold">
                    <button type="button" @click="slotChoice = '1'"
                            class="px-3 py-1.5 rounded-xl border transition text-xs cursor-pointer"
                            :class="slotChoice === '1' ? 'bg-[#1d553c] text-white border-[#1d553c] font-black shadow-xs' : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100'">
                        1. Göz (Üst)
                    </button>
                    <button type="button" @click="slotChoice = '2'"
                            class="px-3 py-1.5 rounded-xl border transition text-xs cursor-pointer"
                            :class="slotChoice === '2' ? 'bg-[#1d553c] text-white border-[#1d553c] font-black shadow-xs' : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100'">
                        2. Göz (Orta)
                    </button>
                    <button type="button" @click="slotChoice = '3'"
                            class="px-3 py-1.5 rounded-xl border transition text-xs cursor-pointer"
                            :class="slotChoice === '3' ? 'bg-[#1d553c] text-white border-[#1d553c] font-black shadow-xs' : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100'">
                        3. Göz (Alt)
                    </button>
                    <button type="button" @click="slotChoice = 'all'"
                            class="px-3 py-1.5 rounded-xl border transition text-xs cursor-pointer"
                            :class="slotChoice === 'all' ? 'bg-slate-900 text-white border-slate-900 font-black shadow-xs' : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100'">
                        3 Gözü Doldur (3 Kopya)
                    </button>
                </div>
            </div>
        @endif
    </div>

    <!-- A4 YAZDIRMA SAYFALARI (HER SAYFADA 3 SIRA X 2 = 6 BÖLME YER ALIR) -->
    @php
        $pages = $isBulk ? $orders->chunk(3) : collect([collect([$order])]);
    @endphp

    @foreach($pages as $pageIndex => $pageOrders)
        <div class="a4-sheet shadow-lg rounded-2xl mb-8 border border-slate-300"
             :class="showGuides ? 'divide-y divide-dashed divide-slate-300' : ''">

            @for($slotIndex = 0; $slotIndex < 3; $slotIndex++)
                @php
                    $currentOrder = $isBulk ? $pageOrders->values()->get($slotIndex) : $order;

                    if ($currentOrder) {
                        $firstItem = $currentOrder->items->first();
                        $productImg = $firstItem?->product?->image_url ?: asset('images/placeholder-flower.svg');
                        $productName = $firstItem?->product?->name ?? ($firstItem?->product_name ?? 'Çiçek Tasarımı');
                        $customItem = $currentOrder->items->first(fn ($it) => ($it->item_type === 'custom_bouquet' || ! empty($it->options['custom_bouquet'])));
                        $deliveryDateStr = $currentOrder->delivery_date ? \Carbon\Carbon::parse($currentOrder->delivery_date)->format('d.m.Y') : 'Bugün';
                        $trackingUrl = route('order.track', ['order_number' => $currentOrder->order_number, 'phone' => $currentOrder->customer_phone]);
                        $qrCodeUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=120x120&data=' . urlencode($trackingUrl);
                        $paySummary = $currentOrder->resolvePaymentSummary();
                    }
                @endphp

                <!-- SIRA / GÖZ: 99mm YÜKSEKLİK (3'LÜ / 6 BÖLMELİ BÜYÜK PUNTO) -->
                <div class="slip-slot"
                     @if(!$isBulk)
                         x-show="slotChoice === 'all' || slotChoice === '{{ $slotIndex + 1 }}'"
                     @endif
                     :class="showGuides ? 'border-b border-dashed border-slate-300' : ''">

                    @if($currentOrder)
                        <!-- ====================================================== -->
                        <!-- SOL BÖLME: BÜYÜK PUNTOLU KART NOTU (85mm x 99mm)      -->
                        <!-- ====================================================== -->
                        <div class="slip-left relative flex flex-col justify-between px-5 py-4 bg-white"
                             :class="showGuides ? 'border-r border-dashed border-slate-300' : ''">

                            <!-- Üst Marka Başlığı -->
                            <div class="flex items-center justify-between pb-1.5 border-b border-slate-200">
                                <span class="font-black text-[12px] uppercase tracking-tight text-slate-900">
                                    {{ $siteTitle }}
                                </span>
                                <span class="text-[10.5px] font-mono font-bold text-slate-500">#{{ $currentOrder->order_number }}</span>
                            </div>

                            <!-- Kart Notu İçeriği (Geniş ve Rahat Okunur Punto) -->
                            <div class="my-auto py-2 text-center">
                                @if($currentOrder->card_note)
                                    <p class="font-serif text-slate-900 text-[15px] font-semibold leading-relaxed whitespace-pre-line break-words">
                                        “{{ $currentOrder->card_note }}”
                                    </p>
                                @else
                                    <p class="no-print text-slate-400 text-xs italic">
                                        (Müşteri kart notu eklemedi)
                                    </p>
                                @endif
                            </div>

                            <!-- Kart Alt İmza / Zarf Notu İbaresi -->
                            <div class="pt-1.5 border-t border-slate-200 flex items-center justify-between gap-2">
                                <span class="text-slate-500 font-sans uppercase tracking-wider text-[10px] font-bold">Zarf İçi Kart</span>
                                <span class="font-serif font-black text-[#ab1c52] text-[13.5px] truncate">
                                    — {{ $currentOrder->is_anonymous ? 'Gizli Bir Hayran' : ($currentOrder->sender_name ?: $currentOrder->customer_name) }}
                                </span>
                            </div>
                        </div>

                        <!-- ====================================================== -->
                        <!-- SAĞ BÖLME: BÜYÜK PUNTOLU KURYE & ATÖLYE FİŞİ (125mm x 99mm) -->
                        <!-- ====================================================== -->
                        <div class="slip-right relative flex flex-col justify-between px-4 py-3.5 bg-white">

                            <!-- Üst Satır: Sipariş No, Tarih/Saat, VIP Rozet, Görsel ve QR -->
                            <div class="flex items-start justify-between gap-2 pb-2 border-b border-slate-200">
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <span class="font-mono font-black text-[15.5px] text-slate-950 leading-none">#{{ $currentOrder->order_number }}</span>
                                        @if($currentOrder->delivery_fee > 0)
                                            <span class="bg-blue-700 text-white text-[10px] font-black px-2 py-0.5 rounded font-sans uppercase">
                                                VIP HIZLI
                                            </span>
                                        @else
                                            <span class="bg-[#1d553c] text-white text-[10px] font-black px-2 py-0.5 rounded font-sans uppercase">
                                                AYNI GÜN
                                            </span>
                                        @endif
                                    </div>
                                    <div class="text-[12.5px] font-black text-slate-800 mt-1 flex items-center gap-1.5">
                                        <i class="fas fa-clock text-[#ab1c52] text-[11px]"></i>
                                        <span>{{ $deliveryDateStr }}</span>
                                        <span class="text-slate-300">|</span>
                                        <span>{{ $currentOrder->delivery_time_slot ?: 'Standart Aralık' }}</span>
                                    </div>
                                </div>

                                <div class="flex items-center gap-1.5 shrink-0">
                                    <div class="w-12 h-12 rounded-xl border border-slate-200 overflow-hidden bg-slate-50 shrink-0">
                                        <img src="{{ $productImg }}" alt="Çiçek" class="w-full h-full object-cover">
                                    </div>
                                    <img src="{{ $qrCodeUrl }}" alt="QR" class="w-12 h-12 border border-slate-200 rounded-xl p-0.5 bg-white shrink-0" title="Canlı Sipariş Takip QR">
                                </div>
                            </div>

                            <!-- Orta Alan: Alıcı, Gönderici & Tam Açık Adres -->
                            <div class="py-1.5 space-y-1 leading-snug">
                                <div class="flex items-center justify-between gap-2">
                                    <div class="font-black text-slate-950 text-[14.5px] truncate">
                                        Alıcı: {{ $currentOrder->recipient_name ?: $currentOrder->customer_name }}
                                        <span class="font-mono font-bold text-slate-700 ml-1.5 text-[13px]">
                                            {{ $currentOrder->recipient_phone ?: $currentOrder->customer_phone }}
                                        </span>
                                    </div>
                                    <span class="font-black text-[11.5px] text-[#1d553c] bg-[#f2f7f4] px-2 py-0.5 rounded-lg border border-[#c3dbcd] shrink-0">
                                        {{ $currentOrder->region->name ?? ($currentOrder->recipient_district ?: 'Merkez') }}
                                    </span>
                                </div>

                                <div class="text-[12px] font-bold text-indigo-900 truncate">
                                    <strong>Gönderici:</strong> {{ $currentOrder->customer_name }}
                                    @if($currentOrder->customer_phone)
                                        <span class="font-mono text-slate-700 ml-1">({{ $currentOrder->customer_phone }})</span>
                                    @endif
                                    @if($currentOrder->is_anonymous)
                                        <span class="ml-1 text-[10.5px] text-purple-800 font-black">[Kartta Gizli]</span>
                                    @endif
                                </div>

                                <div class="text-slate-800 font-semibold text-[12px] leading-snug line-clamp-2">
                                    <strong class="text-slate-950 font-black">Adres:</strong> {{ \Illuminate\Support\Str::limit(($currentOrder->address ?: 'Adres belirtilmedi') . ($currentOrder->notes ? ' | Not: ' . $currentOrder->notes : ''), 155) }}
                                </div>
                            </div>

                            <!-- Alt Satır: Ürün Kalemleri / Birim Detayı & Ödeme / Tahsilat -->
                            <div class="pt-1.5 border-t border-slate-200 flex items-center justify-between gap-2">
                                <div class="text-slate-900 font-black text-[12.5px] truncate max-w-[60%]">
                                    @if($customItem && !empty($customItem->options['summary']))
                                        <span class="text-blue-800 truncate block">
                                            🌸 Özel Buket: {{ \Illuminate\Support\Str::limit($customItem->options['summary'], 58) }}
                                        </span>
                                    @else
                                        <span class="truncate block">
                                            {{ $firstItem?->quantity ?? 1 }}x {{ \Illuminate\Support\Str::limit($productName, 36) }}
                                            @if($currentOrder->items->count() > 1)
                                                <span class="text-[#ab1c52]">(+{{ $currentOrder->items->count() - 1 }} ek ürün)</span>
                                            @endif
                                        </span>
                                    @endif
                                </div>

                                <div class="shrink-0">
                                    @if($paySummary['state'] === 'paid')
                                        <span class="font-black text-[11.5px] text-[#1d553c] bg-[#f2f7f4] px-2.5 py-1 rounded-lg border border-[#c3dbcd]">
                                            {{ $paySummary['slip_badge'] }}
                                        </span>
                                    @elseif($paySummary['state'] === 'failed')
                                        <span class="font-black text-[11.5px] text-red-900 bg-red-100 px-2.5 py-1 rounded-lg border border-red-300">
                                            {{ $paySummary['slip_badge'] }}
                                        </span>
                                    @else
                                        <span class="font-black text-[11.5px] text-amber-950 bg-amber-100 px-2.5 py-1 rounded-lg border border-amber-300">
                                            {{ $paySummary['slip_badge'] }}
                                        </span>
                                    @endif
                                </div>
                            </div>

                        </div>
                    @else
                        <!-- BOŞ / YIRTILMIŞ GÖZ (KAĞIT İSRAF ETMEZ) -->
                        <div class="w-full h-full flex items-center justify-center text-slate-300 text-xs font-mono italic">
                            (Boş Slot / Yazdırılmadı)
                        </div>
                    @endif

                </div>

                @if(!$isBulk)
                    <!-- Eğer kullanıcı tek bir göz seçtiyse diğer gözleri baskıda boş bırak -->
                    <div class="slip-slot"
                         x-show="slotChoice !== 'all' && slotChoice !== '{{ $slotIndex + 1 }}'"
                         :class="showGuides ? 'border-b border-dashed border-slate-200' : ''">
                        <div class="w-full h-full flex items-center justify-center text-slate-300 text-xs font-mono select-none">
                            <span class="no-print">[{{ $slotIndex + 1 }}. Göz Boş Bırakıldı]</span>
                        </div>
                    </div>
                @endif

            @endfor

        </div>
    @endforeach

</body>
</html>
