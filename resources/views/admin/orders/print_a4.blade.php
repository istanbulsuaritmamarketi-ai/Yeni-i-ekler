<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>A4 Çiçekçi Fişi &amp; Kart Notu #{{ $order->order_number }} — Taze Buketler</title>
    <style>
        /* A4 Sayfa Yapısı */
        @page {
            size: A4 portrait;
            margin: 8mm 10mm;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            color: #111827;
            background: #f3f4f6;
            line-height: 1.35;
            font-size: 11px;
        }

        .screen-bar {
            background: #0a2217;
            color: #ffffff;
            padding: 12px 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: sticky;
            top: 0;
            z-index: 50;
            box-shadow: 0 2px 10px rgba(0,0,0,0.2);
        }

        .screen-bar button {
            background: #ab1c52;
            color: white;
            border: none;
            padding: 9px 20px;
            border-radius: 8px;
            font-weight: 700;
            cursor: pointer;
            font-size: 13px;
            transition: all 0.15s ease;
        }

        .screen-bar button:hover {
            background: #8e1442;
        }

        .screen-bar a {
            color: #d1d5db;
            text-decoration: none;
            font-size: 13px;
            margin-right: 15px;
            font-weight: 600;
        }

        .screen-bar a:hover {
            color: #ffffff;
        }

        .a4-page {
            width: 210mm;
            min-height: 297mm;
            max-height: 297mm;
            margin: 15px auto;
            background: #ffffff;
            box-shadow: 0 4px 16px rgba(0,0,0,0.08);
            padding: 8mm 10mm;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            overflow: hidden;
        }

        /* Üst Bölüm: Atölye Hazırlık & Kurye Dağıtım Fişi */
        .section-workshop {
            flex: 0 0 138mm;
            max-height: 138mm;
            overflow: hidden;
            border-bottom: 2px dashed #9ca3af;
            padding-bottom: 6mm;
            position: relative;
        }

        /* Kesim / Katlama Çizgisi */
        .cut-line {
            text-align: center;
            margin: 3mm 0;
            color: #6b7280;
            font-size: 10px;
            font-weight: 600;
            letter-spacing: 1px;
            position: relative;
        }

        .cut-line span {
            background: #fff;
            padding: 0 10px;
            position: relative;
            z-index: 1;
        }

        /* Alt Bölüm: Katlanabilir Çiçek Kart Notu */
        .section-card {
            flex: 0 0 132mm;
            max-height: 132mm;
            border: 2px solid #1d553c;
            border-radius: 12px;
            padding: 8mm 12mm;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            background: #fdfcf9;
            position: relative;
            box-shadow: inset 0 0 0 4px #f4eee2;
        }

        .header-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 6px;
        }

        .header-table td {
            vertical-align: middle;
        }

        .brand-title {
            font-size: 18px;
            font-weight: 900;
            color: #1d553c;
            letter-spacing: -0.5px;
        }

        .brand-title span {
            color: #ab1c52;
            font-style: italic;
        }

        .order-badge {
            display: inline-block;
            background: #f3f4f6;
            border: 1px solid #d1d5db;
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: 800;
        }

        .delivery-highlight {
            background: #ecfdf5;
            border: 1px solid #a7f3d0;
            color: #065f46;
            padding: 4px 8px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 800;
            display: inline-block;
        }

        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
            margin-bottom: 6px;
        }

        .info-box {
            border: 1px solid #e5e7eb;
            border-radius: 6px;
            padding: 6px 9px;
            background: #fafafa;
        }

        .info-box-title {
            font-size: 9px;
            text-transform: uppercase;
            font-weight: 800;
            color: #6b7280;
            margin-bottom: 2px;
            border-bottom: 1px solid #e5e7eb;
            padding-bottom: 2px;
        }

        .info-box-text {
            font-size: 11px;
            color: #111827;
        }

        .info-box-text strong {
            font-size: 12px;
        }

        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 6px;
            font-size: 10.5px;
        }

        .items-table th {
            background: #f3f4f6;
            border: 1px solid #d1d5db;
            padding: 4px 6px;
            text-align: left;
            font-size: 9px;
            text-transform: uppercase;
            font-weight: 800;
        }

        .items-table td {
            border: 1px solid #e5e7eb;
            padding: 4px 6px;
            vertical-align: middle;
        }

        .totals-table {
            width: 45%;
            margin-left: auto;
            border-collapse: collapse;
            font-size: 10.5px;
        }

        .totals-table td {
            padding: 2px 4px;
        }

        .totals-table tr.total-row td {
            font-size: 12px;
            font-weight: 900;
            color: #ab1c52;
            border-top: 1px solid #111827;
            padding-top: 3px;
        }

        .checklist {
            display: flex;
            gap: 12px;
            margin-top: 4px;
            padding-top: 4px;
            border-top: 1px dotted #d1d5db;
            font-size: 9.5px;
            font-weight: 600;
            color: #4b5563;
        }

        .check-item {
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .check-box {
            width: 10px;
            height: 10px;
            border: 1px solid #6b7280;
            border-radius: 2px;
            display: inline-block;
        }

        /* Kart Notu İç Tasarımı */
        .card-header {
            text-align: center;
            border-bottom: 1px solid #e2d9c8;
            padding-bottom: 4mm;
        }

        .card-brand {
            font-size: 14px;
            letter-spacing: 2px;
            text-transform: uppercase;
            color: #1d553c;
            font-weight: 800;
        }

        .card-body {
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            padding: 5mm 8mm;
            text-align: center;
        }

        .card-note-text {
            font-size: 13.5px;
            font-family: Georgia, "Times New Roman", serif;
            font-style: italic;
            line-height: 1.6;
            color: #1f2937;
            white-space: pre-wrap;
            max-width: 90%;
        }

        .card-footer {
            border-top: 1px solid #e2d9c8;
            padding-top: 3mm;
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            font-size: 10px;
            color: #6b7280;
        }

        .card-sender {
            font-weight: 700;
            color: #111827;
            font-size: 11px;
        }

        @media print {
            .screen-bar {
                display: none !important;
            }
            body {
                background: #fff;
            }
            .a4-page {
                box-shadow: none;
                margin: 0;
                width: 100%;
                min-height: auto;
                max-height: none;
                padding: 0;
            }
        }
    </style>
</head>
<body>

    <div class="screen-bar">
        <div>
            <a href="{{ route('admin.orders.show', $order) }}">&larr; Sipariş Detayına Dön</a>
            <span style="font-weight: 700;">#{{ $order->order_number }} A4 Çiçekçi Fişi &amp; Kart Notu</span>
        </div>
        <div style="display: flex; gap: 10px;">
            <button onclick="window.print()">
                &#128438; Sayfayı Yazdır (Ctrl + P)
            </button>
        </div>
    </div>

    <div class="a4-page">

        {{-- ÜST BÖLÜM: ATÖLYE HAZIRLIK VE DAĞITIM FİŞİ --}}
        <div class="section-workshop">
            <table class="header-table">
                <tr>
                    <td style="width: 45%;">
                        <div class="brand-title">Taze<span>Buketler</span>.com</div>
                        <div style="font-size: 9.5px; color: #6b7280; font-weight: 600;">Atölye Hazırlık &amp; Kurye Dağıtım Fişi</div>
                    </td>
                    <td style="width: 30%; text-align: center;">
                        <div class="delivery-highlight">
                            &#128197; {{ $order->delivery_date ? \Carbon\Carbon::parse($order->delivery_date)->format('d.m.Y') : 'Aynı Gün' }}
                            <br>
                            &#9200; {{ $order->delivery_time_slot ?? '09:00 - 18:00' }}
                        </div>
                    </td>
                    <td style="width: 25%; text-align: right;">
                        <div class="order-badge">#{{ $order->order_number }}</div>
                        <div style="font-size: 9px; color: #6b7280; margin-top: 2px;">
                            {{ $order->created_at->format('d.m.Y H:i') }}
                        </div>
                    </td>
                </tr>
            </table>

            <div class="info-grid">
                <div class="info-box">
                    <div class="info-box-title">&#128100; Alıcı Bilgileri (Teslim Edilecek Kişi)</div>
                    <div class="info-box-text">
                        <strong>{{ $order->recipient_name ?? $order->customer_name }}</strong> &bull; {{ $order->recipient_phone ?? $order->customer_phone }}
                        <div style="margin-top: 2px; font-weight: 600; color: #1f2937;">
                            &#128205; {{ $order->address }}
                        </div>
                        <div style="font-size: 10px; color: #4b5563; margin-top: 1px;">
                            İlçe / Bölge: <strong>{{ $order->recipient_district ?? ($order->region->name ?? 'Merkez') }}</strong>
                        </div>
                    </div>
                </div>

                <div class="info-box">
                    <div class="info-box-title">&#128179; Gönderici &amp; Ödeme Özeti</div>
                    <div class="info-box-text">
                        <strong>{{ $order->customer_name }}</strong> &bull; {{ $order->customer_phone }}
                        <div style="margin-top: 2px; font-size: 10px;">
                            Ödeme: <strong>{{ $order->payment_method ?? 'Kredi Kartı' }}</strong> 
                            ({{ $order->payment_status === 'paid' ? 'ÖDENDİ' : 'Ödeme Bekliyor' }})
                        </div>
                        @if($order->notes)
                            <div style="margin-top: 2px; font-size: 10px; color: #b45309; font-weight: 700;">
                                &#9888; Müşteri Sipariş Notu: {{ $order->notes }}
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Çiçek / Ürün Kalemleri --}}
            <table class="items-table">
                <thead>
                    <tr>
                        <th style="width: 55%;">Hazırlanacak Çiçek &amp; Ürün</th>
                        <th style="width: 15%; text-align: center;">Adet</th>
                        <th style="width: 15%; text-align: right;">Birim Fiyat</th>
                        <th style="width: 15%; text-align: right;">Tutar</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($order->items as $item)
                        <tr>
                            <td>
                                <strong>{{ $item->product->name ?? 'Çiçek Ürünü' }}</strong>
                                @if(!empty($item->options['size']))
                                    <span style="font-size: 9px; color: #6b7280;">({{ $item->options['size'] }})</span>
                                @endif
                            </td>
                            <td style="text-align: center; font-weight: 700;">{{ $item->quantity }}</td>
                            <td style="text-align: right;">{{ number_format($item->unit_price, 2, ',', '.') }} ₺</td>
                            <td style="text-align: right; font-weight: 700;">{{ number_format($item->total_price ?? ($item->unit_price * $item->quantity), 2, ',', '.') }} ₺</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            {{-- Toplamlar & Kontrol Listesi --}}
            <div style="display: flex; justify-content: space-between; align-items: flex-end;">
                <div class="checklist">
                    <div class="check-item"><span class="check-box"></span> Taze Çiçek Seçildi</div>
                    <div class="check-item"><span class="check-box"></span> Kart Notu Yazıldı</div>
                    <div class="check-item"><span class="check-box"></span> Buket Bağlandı</div>
                    <div class="check-item"><span class="check-box"></span> Fotoğrafı Çekildi</div>
                    <div class="check-item"><span class="check-box"></span> Kuryeye Verildi</div>
                </div>

                <table class="totals-table">
                    <tr>
                        <td>Ara Toplam:</td>
                        <td style="text-align: right;">{{ number_format($order->subtotal ?? ($order->total_amount - ($order->delivery_fee ?? 0)), 2, ',', '.') }} ₺</td>
                    </tr>
                    @if(($order->delivery_fee ?? 0) > 0)
                        <tr>
                            <td>Kurye Teslimat Ücreti:</td>
                            <td style="text-align: right;">+{{ number_format($order->delivery_fee, 2, ',', '.') }} ₺</td>
                        </tr>
                    @endif
                    <tr class="total-row">
                        <td>Genel Toplam:</td>
                        <td style="text-align: right;">{{ number_format($order->total_amount, 2, ',', '.') }} ₺</td>
                    </tr>
                </table>
            </div>

            {{-- Kurye Teslimat İmzası --}}
            <div style="margin-top: 5px; font-size: 9px; color: #4b5563; display: flex; justify-content: space-between; border-top: 1px solid #f3f4f6; padding-top: 3px;">
                <div>Teslim Alan Adı-Soyadı: ................................................................</div>
                <div>İmza / Tarih-Saat: ........................................</div>
            </div>
        </div>

        {{-- KESİM ÇİZGİSİ --}}
        <div class="cut-line">
            <span>&#9986; BURADAN KESİNİZ &bull; KATLAYIP ZARF İÇİNE YERLEŞTİRİNİZ &#9986;</span>
        </div>

        {{-- ALT BÖLÜM: KATLANABİLİR ZARF İÇİ ÇİÇEK KART NOTU --}}
        <div class="section-card">
            <div class="card-header">
                <div class="card-brand">Taze Buketler</div>
                <div style="font-size: 9px; color: #9ca3af; letter-spacing: 1px; margin-top: 2px;">ÖZEL ÇİÇEK KART NOTU</div>
            </div>

            <div class="card-body">
                @if($order->card_note)
                    <div class="card-note-text">"{{ $order->card_note }}"</div>
                @else
                    <div class="card-note-text" style="color: #9ca3af; font-style: normal;">
                        (Müşteri kart notu belirtmedi)
                    </div>
                @endif
            </div>

            <div class="card-footer">
                <div>
                    @if(!empty($order->card_sender))
                        <div class="card-sender">{{ $order->card_sender }}</div>
                    @elseif($order->is_sender_hidden ?? false)
                        <div class="card-sender" style="color: #9ca3af; font-style: italic;">Bir Dost</div>
                    @else
                        <div class="card-sender">{{ $order->customer_name }}</div>
                    @endif
                    <div style="font-size: 9px; color: #9ca3af; margin-top: 1px;">Sevgiyle iletildi &bull; {{ $order->delivery_date ? \Carbon\Carbon::parse($order->delivery_date)->format('d.m.Y') : date('d.m.Y') }}</div>
                </div>

                <div style="text-align: right;">
                    <div style="font-size: 9px; font-weight: 700; color: #1d553c;">www.tazebuketler.com</div>
                    <div style="font-size: 8px; color: #9ca3af;">#{{ $order->order_number }}</div>
                </div>
            </div>
        </div>

    </div>

</body>
</html>
