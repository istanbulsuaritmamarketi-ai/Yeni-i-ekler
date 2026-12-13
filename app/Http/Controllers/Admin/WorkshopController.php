<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Setting;
use App\Support\MediaUrl;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class WorkshopController extends Controller
{
    /**
     * Sipariş akışında kullanılan kanonik durum grupları (Checkout, PayTR ve Atölye Uyumlu)
     */
    public const STATUS_GROUPS = [
        'pending' => ['Sipariş alındı', 'Ödeme Alındı (Onaylandı)', 'Yeni Sipariş', 'pending'],
        'preparing' => ['Atölyede Hazırlanıyor', 'Hazırlanıyor', 'processing'],
        'photo_review' => ['Fotoğraf Onayında', 'Fotoğraf Onaylandı', 'Onaylandı'],
        'on_delivery' => ['Kuryede / Dağıtımda', 'Yolda', 'Dağıtımda', 'on_delivery', 'Kuryede'],
        'completed' => ['Teslim Edildi', 'Tamamlandı'],
        'payment_pending' => ['Ödeme Bekliyor (PayTR)', 'Ödeme Bekliyor (Havale/EFT)'],
        'cancelled' => ['İptal Edildi', 'İptal edildi', 'Ödeme Başarısız', 'cancelled'],
    ];

    /**
     * Atölye sekme sayaçlarını ortak grup tanımlarıyla hesaplar.
     */
    public static function getStageCounts(): array
    {
        $pending = Order::whereIn('status', self::STATUS_GROUPS['pending'])->count();
        $preparing = Order::whereIn('status', self::STATUS_GROUPS['preparing'])->count();
        $photoReview = Order::whereIn('status', self::STATUS_GROUPS['photo_review'])->count();
        $onDelivery = Order::whereIn('status', self::STATUS_GROUPS['on_delivery'])->count();

        return [
            'active' => $pending + $preparing + $photoReview + $onDelivery,
            'pending' => $pending,
            'preparing' => $preparing,
            'photo_review' => $photoReview,
            'on_delivery' => $onDelivery,
            'payment_pending' => Order::whereIn('status', self::STATUS_GROUPS['payment_pending'])->count(),
            'completed' => Order::whereIn('status', self::STATUS_GROUPS['completed'])->count(),
            'cancelled' => Order::whereIn('status', self::STATUS_GROUPS['cancelled'])->count(),
            'today' => Order::where(function ($q) {
                $q->whereDate('delivery_date', Carbon::today())
                    ->orWhereDate('created_at', Carbon::today());
            })->count(),
            'all' => Order::count(),
        ];
    }

    /**
     * Arama ve sekme filtrelerini verilen Order sorgusuna uygular.
     */
    private function applyWorkshopFilters($query, string $tab, ?string $search): void
    {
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

        if ($tab === 'active') {
            $query->whereIn('status', array_merge(
                self::STATUS_GROUPS['pending'],
                self::STATUS_GROUPS['preparing'],
                self::STATUS_GROUPS['photo_review'],
                self::STATUS_GROUPS['on_delivery'],
            ));
        } elseif (isset(self::STATUS_GROUPS[$tab])) {
            $query->whereIn('status', self::STATUS_GROUPS[$tab]);
        } elseif ($tab === 'today') {
            $query->where(function ($q) {
                $q->whereDate('delivery_date', Carbon::today())
                    ->orWhereDate('created_at', Carbon::today());
            });
        }
    }

    /**
     * Çiçekçi Atölye ve Mobil Kamera Uygulaması
     */
    public function index(Request $request)
    {
        $tab = $request->get('tab', 'active');
        $search = $request->get('search');

        $counts = self::getStageCounts();
        $counts['preparing'] = $counts['pending'] + $counts['preparing'];

        $query = Order::with(['region', 'items.product']);

        if ($tab === 'preparing') {
            $query->whereIn('status', array_merge(
                self::STATUS_GROUPS['pending'],
                self::STATUS_GROUPS['preparing'],
            ));
            $this->applyWorkshopFilters($query, 'preparing_raw', $search);
        } else {
            $this->applyWorkshopFilters($query, $tab, $search);
        }

        // Öncelik Sıralaması: Hızlı Teslimatlar & Yakın Saatler Öne
        $orders = $query->orderByRaw('CASE WHEN delivery_fee > 0 THEN 0 ELSE 1 END')
            ->orderBy('delivery_date', 'asc')
            ->orderBy('id', 'desc')
            ->paginate(30)
            ->withQueryString();

        $settings = Setting::all()->pluck('value', 'key')->toArray();
        $latestOrderId = Order::max('id') ?? 0;

        return view('admin.workshop.index', compact('orders', 'tab', 'search', 'counts', 'settings', 'latestOrderId'));
    }

    /**
     * Atölye Kamerası İle Fotoğraf Yükleme & Durum Güncelleme
     */
    public function uploadPhoto(Request $request, Order $order)
    {
        $request->validate([
            'preparation_photo' => 'required|file|mimes:jpeg,png,jpg,webp|max:15360',
            'status' => 'nullable|string',
        ]);

        if ($request->hasFile('preparation_photo')) {
            // Eski fotoğraf varsa temizle (varsa)
            if ($order->preparation_photo && Storage::disk('public')->exists($order->preparation_photo)) {
                // opsiyonel
            }

            $path = $request->file('preparation_photo')->store('orders/preparation', 'public');
            $newStatus = $request->input('status', 'Fotoğraf Onayında');

            $order->update([
                'preparation_photo' => $path,
                'status' => $newStatus,
            ]);

            if (! in_array($newStatus, self::STATUS_GROUPS['preparing'], true)) {
                try {
                    app(\App\Services\NetgsmWhatsappService::class)->notifyPreparationPhoto($order);
                } catch (\Throwable) {
                }
            }

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => '🌸 Atölye fotoğrafı başarıyla yüklendi ve durum güncellendi!',
                    'photo_url' => \App\Support\MediaUrl::resolve($path),
                    'status' => $order->status,
                ]);
            }

            return redirect()->back()->with('success', '🌸 Atölye fotoğrafı başarıyla yüklendi. Sipariş durumu: '.$newStatus);
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['success' => false, 'message' => 'Fotoğraf dosyası bulunamadı.'], 422);
        }

        return redirect()->back()->with('error', 'Lütfen geçerli bir fotoğraf seçin.');
    }

    /**
     * Hızlı Durum Güncelleme (Tek Dokunuş)
     */
    public function updateStatus(Request $request, Order $order)
    {
        $request->validate([
            'status' => 'required|string',
        ]);

        $previousStatus = $order->status;
        $status = $request->input('status');

        if ($status === 'Fotoğraf Onayında' && $request->boolean('require_photo') && empty($order->preparation_photo)) {
            $errorMsg = 'Hazır / Onay verebilmek için önce ürünün fotoğrafını çekmelisiniz.';
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $errorMsg], 422);
            }

            return redirect()->back()->with('error', $errorMsg);
        }

        $updates = ['status' => $status];
        $isCod = in_array($order->payment_method, ['cash', 'cod', 'cash_on_delivery', 'kapida_odeme'], true);

        if (in_array($status, self::STATUS_GROUPS['payment_pending'], true)) {
            $updates['payment_status'] = 'pending';
            $updates['paid_at'] = null;
        } elseif (in_array($status, ['Ödeme Başarısız', 'payment_failed'], true)) {
            $updates['payment_status'] = 'failed';
            $updates['paid_at'] = null;
        } elseif (
            ! $isCod
            && (in_array($previousStatus, self::STATUS_GROUPS['payment_pending'], true) || $previousStatus === 'Ödeme Başarısız' || $status === 'Ödeme Alındı (Onaylandı)')
            && in_array($status, ['Ödeme Alındı (Onaylandı)', 'Atölyede Hazırlanıyor', 'Fotoğraf Onayında', 'Kuryede / Dağıtımda', 'Teslim Edildi', 'Tamamlandı'], true)
        ) {
            $updates['payment_status'] = 'paid';
            $updates['paid_at'] = $order->paid_at ?: now();
        }

        $order->update($updates);

        if (
            $status === 'Fotoğraf Onayında'
            && in_array($previousStatus, self::STATUS_GROUPS['preparing'], true)
            && ! empty($order->preparation_photo)
        ) {
            try {
                app(\App\Services\NetgsmWhatsappService::class)->notifyPreparationPhoto($order);
            } catch (\Throwable) {
            }
        }

        try {
            app(\App\Services\NetgsmWhatsappService::class)->notifyStatusChanged($order, $previousStatus);
        } catch (\Throwable) {
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => "Sipariş durumu '{$status}' olarak güncellendi.",
                'status' => $status,
            ]);
        }

        return redirect()->back()->with('success', "Sipariş durumu '{$status}' olarak güncellendi.");
    }

    /**
     * 🔔 Canlı Sipariş Kontrolü & Yeni Sipariş Bildirim API'si
     */
    public function checkNewOrders(Request $request)
    {
        $readyStatuses = array_merge(
            self::STATUS_GROUPS['pending'],
            self::STATUS_GROUPS['preparing'],
            self::STATUS_GROUPS['photo_review'],
            self::STATUS_GROUPS['on_delivery'],
        );

        $hasLastId = $request->has('last_id') && $request->input('last_id') !== null && $request->input('last_id') !== '';
        $lastId = (int) $request->get('last_id', 0);
        $latestId = Order::whereIn('status', $readyStatuses)->max('id') ?? 0;
        $counts = self::getStageCounts();

        // Parametre gönderilmediyse sadece mevcut başlangıç durumunu bildir
        if (! $hasLastId) {
            return response()->json([
                'has_new' => false,
                'count' => 0,
                'latest_id' => $latestId,
                'orders' => [],
                'counts' => $counts,
            ]);
        }

        // Son bilinen id'den sonra atölyeye hazır yeni siparişler var mı?
        $newOrders = Order::with(['region', 'items.product'])
            ->where('id', '>', $lastId)
            ->whereIn('status', $readyStatuses)
            ->latest('id')
            ->get();

        return response()->json([
            'has_new' => $newOrders->isNotEmpty(),
            'count' => $newOrders->count(),
            'latest_id' => $latestId,
            'orders' => $newOrders->map(function ($order) {
                $firstItem = $order->items->first();
                $itemNames = $order->items->map(fn($item) => ($item->product->name ?? 'Çiçek') . ' (' . $item->quantity . ' Adet)')->implode(', ');
                $district = $order->recipient_district ?: ($order->region->name ?? 'İstanbul');
                $productName = $firstItem && $firstItem->product ? $firstItem->product->name : 'Özel Çiçek Tasarımı';

                return [
                    'id' => $order->id,
                    'order_number' => $order->order_number,
                    'customer_name' => $order->customer_name,
                    'recipient_name' => $order->recipient_name ?: $order->customer_name,
                    'recipient_district' => $district,
                    'product_name' => $productName,
                    'product_image' => $firstItem && $firstItem->product ? $firstItem->product->image_url : MediaUrl::resolve('images/placeholder-flower.svg?v=2'),
                    'total_amount' => number_format((float) $order->total_amount, 2, ',', '.') . ' TL',
                    'delivery_time_slot' => $order->delivery_time_slot ?: 'Standart Aralık',
                    'is_vip' => $order->delivery_fee > 0,
                    'card_note' => $order->card_note,
                    'sender_name' => $order->is_anonymous ? 'Gizli Gönderici' : ($order->sender_name ?: $order->customer_name),
                    'items_summary' => $itemNames,
                    'recipe_notes' => $order->notes,
                    'status' => $order->status,
                    'created_at_human' => $order->created_at->diffForHumans(),
                    'order_url' => route('admin.orders.show', $order),
                    'workshop_url' => route('admin.workshop.index', ['search' => $order->order_number]),
                    'craftsman_url' => route('admin.workshop.craftsman', ['search' => $order->order_number]),
                    'speech_text' => 'Yeni sipariş düştü. ' . $district . ', ' . $productName,
                ];
            }),
            'counts' => $counts,
        ]);
    }

    /**
     * 👨‍🌾 Usta Sipariş Hazırlama Uygulaması (Deste Çiçekçilik Tarzı Atölye KDS)
     */
    public function craftsman(Request $request)
    {
        $tab = $request->get('tab', 'active');
        $search = $request->get('search');

        $counts = self::getStageCounts();

        $query = Order::with(['region', 'items.product']);
        $this->applyWorkshopFilters($query, $tab, $search);

        // Öncelik Sıralaması: VIP hızlı kurye ilk sırada, sonra teslimat tarihi, sonra en yeni
        $orders = $query->orderByRaw('CASE WHEN delivery_fee > 0 THEN 0 ELSE 1 END')
            ->orderBy('delivery_date', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $settings = Setting::all()->pluck('value', 'key')->toArray();
        $latestOrderId = Order::whereIn('status', array_merge(
            self::STATUS_GROUPS['pending'],
            self::STATUS_GROUPS['preparing'],
            self::STATUS_GROUPS['photo_review'],
            self::STATUS_GROUPS['on_delivery'],
        ))->max('id') ?? 0;

        return view('admin.workshop.craftsman', compact('orders', 'tab', 'search', 'counts', 'settings', 'latestOrderId'));
    }
}
