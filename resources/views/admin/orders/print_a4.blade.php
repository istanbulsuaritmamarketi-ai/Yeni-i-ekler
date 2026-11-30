<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TazeBuketler.com — 4'lü / 8 Bölmeli Fiş &amp; Kart Baskısı</title>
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

        /* Standart A4 & 4'lü / 8 Bölmeli Perforaj Ölçüleri */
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
            height: 74.25mm;
            max-height: 74.25mm;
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
<body class="bg-slate-100 p-2 sm:p-6 text-slate-800 antialiased font-sans"
      x-data="{
          slotChoice: '1',
          showGuides: true,
          isBulk: {{ ($isBulk ?? false) ? 'true' : 'false' }}
      }">

    @php
        $isBulk = $isBulk ?? false;
        $orders = $orders ?? collect([$order]);
        $siteTitle = $settings['site_name'] ?? 'TazeBuketler.com';
    @endphp

    <!-- ============================================================== -->
    <!-- ÜST KONTROL ÇUBUĞU (YALNIZCA EKRANDA GÖRÜNÜR, BASKIDA GİZLENİR) -->
    <!-- ============================================================== -->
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
                        {{ $orders->count() }} Sipariş Toplu Yazdırılıyor
                    </span>
                @endif
            </div>

            <!-- Ayar ve Yazdır Butonları -->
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
                    <span>Sayfayı Yazdır (A4)</span>
                </button>
            </div>
        </div>

        @if(!$isBulk)
            <!-- TEK SİPARİŞ İÇİN: 4'LÜ / 8 BÖLMELİ KAĞITTA GÖZ (SLOT) SEÇİCİSİ -->
            <div class="pt-3 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                <div class="flex items-center gap-2 flex-wrap">
                    <span class="font-black text-slate-700">Kağıtta Hangi Göze Basılsın?</span>
                    <span class="text-[11px] text-slate-400">(Önceden yırtılmış perforajlı kağıtları israf etmeden kullanabilirsiniz)</span>
                </div>

                <div class="flex flex-wrap items-center gap-1.5 font-bold">
                    <button type="button" @click="slotChoice = '1'" 
                            class="px-3 py-1.5 rounded-xl border transition text-xs cursor-pointer"
                            :class="slotChoice === '1' ? 'bg-[#1d553c] text-white border-[#1d553c] font-black shadow-xs' : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100'">1. Göz (Üst)
                    </button>
                    <button type="button" @click="slotChoice = '2'" 
                            class="px-3 py-1.5 rounded-xl border transition text-xs cursor-pointer"
                            :class="slotChoice === '2' ? 'bg-[#1d553c] text-white border-[#1d553c] font-black shadow-xs' : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100'">2. Göz
                    </button>
                    <button type="button" @click="slotChoice = '3'" 
                            class="px-3 py-1.5 rounded-xl border transition text-xs cursor-pointer"
                            :class="slotChoice === '3' ? 'bg-[#1d553c] text-white border-[#1d553c] font-black shadow-xs' : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100'">3. Göz
                    </button>
                    <button type="button" @click="slotChoice = '4'" 
                            class="px-3 py-1.5 rounded-xl border transition text-xs cursor-pointer"
                            :class="slotChoice === '4' ? 'bg-[#1d553c] text-white border-[#1d553c] font-black shadow-xs' : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100'">4. Göz (Alt)
                    </button>
                    <button type="button" @click="slotChoice = 'all'" 
                            class="px-3 py-1.5 rounded-xl border transition text-xs cursor-pointer"
                            :class="slotChoice === 'all' ? 'bg-slate-900 text-white border-slate-900 font-black shadow-xs' : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100'">4 Gözü Doldur (4 Kopya)
                    </button>
                </div>
            </div>
        @endif
    </div>

    <!-- ============================================================== -->
    <!-- A4 YAZDIRMA SAYFALARI (HER SAYFADA 4 SIRA X 2 = 8 BÖLME YER ALIR) -->
    <!-- ============================================================== -->
    @php
        $pages = $isBulk ? $orders->chunk(4) : collect([collect([$order])]);
    @endphp

    @foreach($pages as $pageIndex => $pageOrders)
        <div class="a4-sheet shadow-lg rounded-2xl mb-8 border border-slate-300"
             :class="showGuides ? 'divide-y divide-dashed divide-slate-300' : ''">

            @for($slotIndex = 0; $slotIndex < 4; $slotIndex++)
                @php
                    $currentOrder = null;
                    if ($isBulk) {
                        $currentOrder = $pageOrders->values()->get($slotIndex);
                    } else {
                        $currentOrder = $order;
                    }

                    if ($currentOrder) {
                        $firstItem = $currentOrder->items->first();
                        $productImg = $firstItem?->product?->image_url ?: asset('images/placeholder-flower.svg');
                        $productName = $firstItem?->product?->name ?? ($firstItem?->product_name ?? 'Çiçek Tasarımı');
                        $deliveryDateStr = $currentOrder->delivery_date ? \Carbon\Carbon::parse($currentOrder->delivery_date)->format('d.m.Y') : 'Bugün';
                        $trackingUrl = route('order.track', ['order' => $currentOrder->order_number]);
                        $qrCodeUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=100x100&data=' . urlencode($trackingUrl);
                        $paymentMethodLabel = match($currentOrder->payment_method) {
                            'paytr', 'credit_card' => 'Kredi Kartı (PayTR)',
                            'bank_transfer', 'havale' => 'Havale / EFT',
                            'cash_on_delivery', 'kapida_odeme' => 'Kapıda Ödeme',
                            default => strtoupper((string) ($currentOrder->payment_method ?: 'Online')),
                        };
                        $isPaidOnline = in_array($currentOrder->payment_method, ['paytr', 'credit_card'], true)
                            || ($currentOrder->payment_status ?? null) === 'paid';
                    }
                @endphp

                <!-- SIRA / GÖZ: 74.25mm YÜKSEKLİK -->
                <div class="slip-slot"
                     @if(!$isBulk)
                         x-show="slotChoice === 'all' || slotChoice === '{{ $slotIndex + 1 }}'"
                     @endif
                     :class="showGuides ? 'border-b border-dashed border-slate-300' : ''">

                    @if($currentOrder)
                        <!-- ====================================================== -->
                        <!-- SOL BÖLME: SADE MÜŞTERİ KART NOTU (85mm x 74.25mm)     -->
                        <!-- ====================================================== -->
                        <div class="slip-left relative flex flex-col items-center justify-center p-5 bg-white text-center"
                             :class="showGuides ? 'border-r border-dashed border-slate-300' : ''">
                            @if($currentOrder->card_note)
                                <div class="space-y-2.5 max-w-full">
                                    <p class="font-serif text-slate-900 text-[11.5px] leading-relaxed whitespace-pre-line">
                                        {{ $currentOrder->card_note }}
                                    </p>
                                    @if(!$currentOrder->is_anonymous && ($currentOrder->sender_name || $currentOrder->customer_name))
                                        <p class="font-serif text-[#ab1c52] text-[10.5px] font-semibold pt-1">
                                            — {{ $currentOrder->sender_name ?: $currentOrder->customer_name }}
                                        </p>
                                    @endif
                                </div>
                            @else
                                <p class="no-print text-slate-400 text-[10px] italic">
                                    (Müşteri kart notu eklemedi)
                                </p>
                            @endif
                        </div>

                        <!-- ====================================================== -->
                        <!-- SAĞ BÖLME: KURYE & ATÖLYE FİŞİ (125mm x 74.25mm)       -->
                        <!-- ====================================================== -->
                        <div class="slip-right relative flex flex-col justify-between p-3 bg-white">
                            
                            <!-- Üst Satır: Sipariş No, Tarih/Saat, Thumbnail ve QR -->
                            <div class="flex items-start justify-between gap-1.5 pb-1 border-b border-slate-100">
                                <div>
                                    <div class="flex items-center gap-1.5">
                                        <span class="font-mono font-black text-[11px] text-slate-900">#{{ $currentOrder->order_number }}</span>
                                        <span class="bg-[#1d553c] text-white text-[7.5px] font-black px-1.5 py-0.5 rounded font-sans uppercase">TAZEBUKETLER AYNI GÜN
                                        </span>
                                    </div>
                                    <div class="text-[9px] font-black text-slate-700 mt-0.5 flex items-center gap-1">
                                        <i class="fas fa-clock text-[#ab1c52] text-[8px]"></i>
                                        <span>{{ $deliveryDateStr }}</span>
                                        <span class="text-slate-300">|</span>
                                        <span>{{ $currentOrder->delivery_time_slot ?: 'Standart Aralık' }}</span>
                                    </div>
                                </div>

                                <!-- Sağ Köşe: Küçük Görsel ve Canlı Takip QR Kodu -->
                                <div class="flex items-center gap-1.5 shrink-0">
                                    <div class="w-9 h-9 rounded-lg border border-slate-200 overflow-hidden bg-slate-50 shrink-0">
                                        <img src="{{ $productImg }}" alt="Çiçek" class="w-full h-full object-cover">
                                    </div>
                                    <img src="{{ $qrCodeUrl }}" alt="QR" class="w-9 h-9 border border-slate-200 rounded-lg p-0.5 bg-white shrink-0" title="Canlı Sipariş Takip QR">
                                </div>
                            </div>

                            <!-- Orta Satır: Alıcı Bilgileri & Açık Adres -->
                            <div class="py-1 space-y-0.5 text-[9px] leading-tight">
                                <div class="flex items-center justify-between gap-1">
                                    <div class="font-black text-slate-900 text-[10px] truncate">
                                        {{ $currentOrder->recipient_name ?: $currentOrder->customer_name }}
                                        <span class="font-mono font-bold text-slate-500 ml-1 text-[9px]">
                                            {{ $currentOrder->recipient_phone ?: $currentOrder->customer_phone }}
                                        </span>
                                    </div>
                                    <span class="font-black text-[8.5px] text-[#1d553c] bg-[#f2f7f4] px-1.5 py-0.5 rounded border border-[#c3dbcd] shrink-0">
                                        {{ $currentOrder->region->name ?? ($currentOrder->recipient_district ?: 'Merkez') }}
                                    </span>
                                </div>
                                <div class="text-slate-600 truncate font-medium text-[8.5px]">
                                    <strong class="text-slate-800">Adres:</strong> {{ \Illuminate\Support\Str::limit(($currentOrder->address ?: 'Adres belirtilmedi') . ($currentOrder->notes ? ' (Not: ' . $currentOrder->notes . ')' : ''), 75) }}
                                </div>
                            </div>

                            <!-- Alt Satır: Kalemler Özeti & Tahsilat -->
                            <div class="pt-1 border-t border-slate-100 flex items-center justify-between text-[8px]">
                                <div class="text-slate-600 truncate max-w-[65%] font-medium">
                                    <span class="truncate">• {{ \Illuminate\Support\Str::limit($productName, 32) }} (x{{ $firstItem?->quantity ?? 1 }})</span>
                                    @if($currentOrder->items->count() > 1)
                                        <span class="text-[#ab1c52] font-black">(+{{ $currentOrder->items->count() - 1 }} ekstra)</span>
                                    @endif
                                </div>

                                <div>
                                    @if($isPaidOnline)
                                        <span class="font-black text-[#1d553c] bg-[#f2f7f4] px-1.5 py-0.5 rounded border border-[#c3dbcd]">ÖDENDİ ({{ $paymentMethodLabel }})
                                        </span>
                                    @else
                                        <span class="font-black text-amber-900 bg-amber-100 px-1.5 py-0.5 rounded border border-amber-300">TAHSİLAT: {{ number_format((float) $currentOrder->total_amount, 2, ',', '.') }} ₺
                                        </span>
                                    @endif
                                </div>
                            </div>

                        </div>
                    @else
                        <!-- BOŞ / YIRTILMIŞ GÖZ (KAĞIT İSRAF ETMEZ) -->
                        <div class="w-full h-full flex items-center justify-center text-slate-300 text-[10px] font-mono italic">
                            (Boş Slot / Yazdırılmadı)
                        </div>
                    @endif

                </div>

                @if(!$isBulk)
                    <!-- Eğer kullanıcı tek bir göz seçtiyse diğer gözleri baskıda boş bırak -->
                    <div class="slip-slot"
                         x-show="slotChoice !== 'all' && slotChoice !== '{{ $slotIndex + 1 }}'"
                         :class="showGuides ? 'border-b border-dashed border-slate-200' : ''">
                        <div class="w-full h-full flex items-center justify-center text-slate-200 text-[10px] font-mono select-none">
                            <span class="no-print">[{{ $slotIndex + 1 }}. Göz Boş Bırakıldı]</span>
                        </div>
                    </div>
                @endif

            @endfor

        </div>
    @endforeach

</body>
</html>
