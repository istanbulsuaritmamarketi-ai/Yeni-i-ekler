<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $tab = $request->get('tab', 'all');
        $search = $request->get('search');

        $counts = WorkshopController::getStageCounts();
        $preparingStatuses = array_merge(
            WorkshopController::STATUS_GROUPS['pending'],
            WorkshopController::STATUS_GROUPS['preparing'],
        );
        $counts['preparing'] = count($preparingStatuses) > 0
            ? ($counts['pending'] + $counts['preparing'])
            : 0;

        $query = Order::with(['region', 'items.product'])->latest();

        // Arama Filtresi
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                  ->orWhere('customer_name', 'like', "%{$search}%")
                  ->orWhere('recipient_name', 'like', "%{$search}%")
                  ->orWhere('customer_phone', 'like', "%{$search}%")
                  ->orWhere('recipient_phone', 'like', "%{$search}%")
                  ->orWhere('recipient_district', 'like', "%{$search}%");
            });
        }

        // Sekme Filtreleri
        if ($tab === 'today') {
            $query->where(function ($q) {
                $q->whereDate('delivery_date', Carbon::today())
                  ->orWhereDate('created_at', Carbon::today());
            });
        } elseif ($tab === 'preparing') {
            $query->whereIn('status', $preparingStatuses);
        } elseif ($tab === 'photo_review') {
            $query->whereIn('status', WorkshopController::STATUS_GROUPS['photo_review']);
        } elseif ($tab === 'on_delivery') {
            $query->whereIn('status', WorkshopController::STATUS_GROUPS['on_delivery']);
        } elseif ($tab === 'completed') {
            $query->whereIn('status', WorkshopController::STATUS_GROUPS['completed']);
        } elseif ($tab === 'cancelled') {
            $query->whereIn('status', WorkshopController::STATUS_GROUPS['cancelled']);
        } elseif ($tab === 'active') {
            $query->whereNotIn('status', array_merge(
                WorkshopController::STATUS_GROUPS['completed'],
                WorkshopController::STATUS_GROUPS['cancelled'],
            ));
        }

        $orders = $query->paginate(20)->withQueryString();

        return view('admin.orders.index', compact('orders', 'tab', 'counts', 'search'));
    }

    public function show(Order $order)
    {
        $order->load(['items.product', 'region', 'customer']);
        $settings = Setting::all()->pluck('value', 'key')->toArray();

        return view('admin.orders.show', compact('order', 'settings'));
    }

    public function update(Request $request, Order $order)
    {
        $request->validate([
            'status' => 'required|string',
            'delivery_date' => 'nullable|date',
            'delivery_time_slot' => 'nullable|string',
            'notes' => 'nullable|string',
            'card_note' => 'nullable|string',
            'recipient_name' => 'nullable|string',
            'recipient_phone' => 'nullable|string',
            'recipient_district' => 'nullable|string',
            'payment_status' => 'nullable|string|in:pending,paid,failed,refunded',
        ]);

        $previousStatus = $order->status;
        $data = $request->only([
            'status',
            'delivery_date',
            'delivery_time_slot',
            'notes',
            'card_note',
            'recipient_name',
            'recipient_phone',
            'recipient_district',
            'payment_status',
        ]);

        $newStatus = (string) $data['status'];
        if (! $request->filled('payment_status')) {
            if (in_array($newStatus, ['Ödeme Bekliyor (PayTR)', 'Ödeme Bekliyor (Havale/EFT)'], true)) {
                $data['payment_status'] = 'pending';
                $data['paid_at'] = null;
            } elseif (in_array($newStatus, ['Ödeme Başarısız', 'payment_failed'], true)) {
                $data['payment_status'] = 'failed';
                $data['paid_at'] = null;
            } elseif (
                in_array($newStatus, ['Ödeme Alındı (Onaylandı)', 'Atölyede Hazırlanıyor', 'Fotoğraf Onayında', 'Kuryede / Dağıtımda', 'Teslim Edildi', 'Tamamlandı'], true)
                && ! in_array($order->payment_method, ['cash', 'cod', 'cash_on_delivery', 'kapida_odeme'], true)
                && ($order->payment_status === 'pending' || $order->payment_status === 'failed' || $order->payment_status === null)
                && (
                    in_array($previousStatus, WorkshopController::STATUS_GROUPS['payment_pending'], true)
                    || $previousStatus === 'Ödeme Başarısız'
                    || $newStatus === 'Ödeme Alındı (Onaylandı)'
                )
            ) {
                $data['payment_status'] = 'paid';
                $data['paid_at'] = $order->paid_at ?: now();
            }
        } else {
            if ($data['payment_status'] === 'paid') {
                $data['paid_at'] = $order->paid_at ?: now();
            } else {
                $data['paid_at'] = null;
            }
        }

        $order->update($data);

        try {
            app(\App\Services\NetgsmWhatsappService::class)->notifyStatusChanged($order, $previousStatus);
        } catch (\Throwable) {
        }

        return redirect()->route('admin.orders.show', $order)
            ->with('success', 'Sipariş detayları ve teslimat durumu başarıyla güncellendi.');
    }

    /**
     * 🌸 Çiçekçilik Özel: Atölye Hazırlık Fotoğrafı Yükleme
     */
    public function uploadPhoto(Request $request, Order $order)
    {
        $request->validate([
            'preparation_photo' => 'required|file|mimes:jpeg,png,jpg,webp|max:15360',
        ]);

        if ($request->hasFile('preparation_photo')) {
            $path = $request->file('preparation_photo')->store('orders/preparation', 'public');
            $newStatus = $request->input('status', 'Fotoğraf Onayında');
            $order->update([
                'preparation_photo' => $path,
                'status' => $newStatus,
            ]);

            try {
                app(\App\Services\NetgsmWhatsappService::class)->notifyPreparationPhoto($order);
            } catch (\Throwable) {
            }
        }

        return redirect()->route('admin.orders.show', $order)
            ->with('success', '🌸 Atölye hazırlık fotoğrafı yüklendi ve gönderici takip sayfasına yansıtıldı.');
    }

    public function print(Request $request, Order $order)
    {
        $order->load(['items.product', 'region', 'customer']);
        $settings = Setting::all()->pluck('value', 'key')->toArray();

        return view('admin.orders.print', [
            'orders' => collect([$order]),
            'order' => $order,
            'settings' => $settings,
            'isBulk' => false,
        ]);
    }

    /**
     * 🌸 Çiçekçilik Özel: 3'lü / 6 Bölmeli Perforajlı A4 İrsaliye, Kurye Fişi & Kart Notu Baskısı
     */
    public function printA4(Order $order)
    {
        $order->load(['items.product', 'region', 'customer']);
        $orders = collect([$order]);
        $isBulk = false;
        $settings = Setting::all()->pluck('value', 'key')->toArray();

        return view('admin.orders.print_a4', compact('order', 'orders', 'isBulk', 'settings'));
    }

    /**
     * Seçilen Siparişleri 3'lü / 6 Bölmeli Perforajlı A4 Kağıdına Toplu Yazdır
     */
    public function bulkPrint(Request $request)
    {
        $ids = $request->input('order_ids', $request->input('ids', []));
        if (is_string($ids)) {
            $ids = array_filter(explode(',', $ids));
        }

        $orders = Order::with(['items.product', 'region', 'customer'])->whereIn('id', $ids)->latest()->get();
        if ($orders->isEmpty()) {
            return redirect()->route('admin.orders.index')->with('error', 'Lütfen yazdırılacak en az bir sipariş seçiniz.');
        }

        $settings = Setting::all()->pluck('value', 'key')->toArray();

        return view('admin.orders.print_a4', [
            'orders' => $orders,
            'order' => $orders->first(),
            'settings' => $settings,
            'isBulk' => true,
        ]);
    }

    /**
     * Siparişleri Excel (CSV) Formatında Dışa Aktar
     */
    public function exportExcel(Request $request)
    {
        $orders = Order::with(['region', 'items.product', 'customer'])->latest()->get();
        $fileName = 'Tazecicekler_Siparisler_'.date('Y-m-d_His').'.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"$fileName\"",
        ];

        return response()->stream(function () use ($orders) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF));

            fputcsv($handle, [
                'Sipariş No',
                'Müşteri / Gönderici',
                'Gönderici Telefonu',
                'Alıcı Adı',
                'Alıcı Telefonu',
                'Teslimat İlçesi',
                'Teslimat Tarihi',
                'Teslimat Saat Aralığı',
                'Adres',
                'Kart Notu',
                'Toplam Tutar (TL)',
                'Ödeme Yöntemi',
                'Ödeme Durumu',
                'Sipariş Durumu',
                'Hazırlık Fotoğrafı',
                'Çiçek & Ürünler',
                'Sipariş Tarihi',
            ], ';');

            foreach ($orders as $order) {
                $itemNames = $order->items->map(fn ($item) => ($item->product->name ?? 'Ürün')." ({$item->quantity} Adet)")->implode(', ');
                $paySummary = $order->resolvePaymentSummary();
                fputcsv($handle, [
                    $order->order_number,
                    $order->customer_name,
                    $order->customer_phone,
                    $order->recipient_name ?? $order->customer_name,
                    $order->recipient_phone ?? $order->customer_phone,
                    $order->recipient_district ?? ($order->region->name ?? '-'),
                    $order->delivery_date ? Carbon::parse($order->delivery_date)->format('d.m.Y') : '-',
                    $order->delivery_time_slot ?? 'Standart',
                    $order->address,
                    $order->card_note ?? '-',
                    number_format($order->total_amount, 2, ',', ''),
                    $paySummary['method_label'],
                    $paySummary['status_label'],
                    $order->status,
                    $order->preparation_photo ? 'Yüklendi' : 'Yok',
                    $itemNames,
                    $order->created_at->format('d.m.Y H:i:s'),
                ], ';');
            }
            fclose($handle);
        }, 200, $headers);
    }

    /**
     * Siparişi Sistemden Kalıcı Olarak Sil
     */
    public function destroy(Order $order)
    {
        $orderNumber = $order->order_number;
        $order->delete();

        return redirect()->route('admin.orders.index')
            ->with('success', "#{$orderNumber} numaralı sipariş başarıyla silindi.");
    }
}
