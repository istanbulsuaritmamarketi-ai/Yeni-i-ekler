<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'customer_id',
        'order_number',
        'customer_name',
        'customer_phone',
        'address',
        'region_id',
        'total_amount',
        'total_cost',
        'status',
        'wants_service',
        'notes',
        'utm_source',
        'utm_medium',
        'utm_campaign',
        'utm_content',
        'gclid',
        'utm_term',
        'landing_channel',
        'customer_ip',
        'customer_user_agent',
        'kvkk_accepted_at',
        'contract_accepted_at',
        'delivery_date',
        'delivery_time_slot',
        'recipient_name',
        'recipient_phone',
        'recipient_district',
        'card_note',
        'card_template_id',
        'sender_name',
        'is_anonymous',
        'preparation_photo',
        'delivery_fee',
        'region_shipping_fee',
        'region_courier_cost',
        'payment_method',
        'payment_status',
        'paid_at',
    ];

    protected $casts = [
        'delivery_date' => 'date',
        'is_anonymous' => 'boolean',
        'delivery_fee' => 'decimal:2',
        'region_shipping_fee' => 'decimal:2',
        'region_courier_cost' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'paid_at' => 'datetime',
    ];

    /**
     * Ödeme durumu ve yöntemini tüm panel, fiş ve müşteri ekranları için tek kaynakta çözümler.
     */
    public function resolvePaymentSummary(): array
    {
        $method = (string) ($this->payment_method ?: 'paytr');
        $rawPaymentStatus = $this->payment_status;
        $orderStatus = (string) ($this->status ?? '');

        $isCod = in_array($method, ['cash', 'cod', 'cash_on_delivery', 'kapida_odeme'], true);
        $isBank = in_array($method, ['bank_transfer', 'havale'], true);

        $methodLabel = match ($method) {
            'paytr', 'credit_card' => 'Kredi Kartı (PayTR)',
            'bank_transfer', 'havale' => 'Havale / EFT',
            'cash', 'cod', 'cash_on_delivery', 'kapida_odeme' => 'Kapıda Ödeme',
            default => strtoupper($method),
        };

        $shortMethod = match ($method) {
            'paytr', 'credit_card' => 'PayTR / Kart',
            'bank_transfer', 'havale' => 'Havale/EFT',
            'cash', 'cod', 'cash_on_delivery', 'kapida_odeme' => 'Kapıda',
            default => strtoupper($method),
        };

        $isFailed = $rawPaymentStatus === 'failed'
            || in_array($orderStatus, ['Ödeme Başarısız', 'payment_failed'], true);

        $isPaidStatusText = in_array($orderStatus, [
            'Ödeme Alındı (Onaylandı)',
            'Atölyede Hazırlanıyor',
            'Hazırlanıyor',
            'processing',
            'Fotoğraf Onayında',
            'Fotoğraf Onaylandı',
            'Onaylandı',
            'Kuryede / Dağıtımda',
            'Yolda',
            'Dağıtımda',
            'on_delivery',
            'Kuryede',
            'Teslim Edildi',
            'Tamamlandı',
        ], true);

        $isPaid = false;
        if (! $isFailed && ! in_array($orderStatus, ['Ödeme Bekliyor (PayTR)', 'Ödeme Bekliyor (Havale/EFT)', 'İptal Edildi', 'İptal edildi', 'cancelled'], true)) {
            if ($rawPaymentStatus === 'paid') {
                $isPaid = true;
            } elseif (! $isCod && $rawPaymentStatus === null && $isPaidStatusText) {
                $isPaid = true;
            }
        }

        if ($isPaid) {
            return [
                'state' => 'paid',
                'is_paid' => true,
                'is_cod' => $isCod,
                'method_label' => $methodLabel,
                'short_method' => $shortMethod,
                'status_label' => "Ödendi ({$shortMethod})",
                'short_label' => 'Ödendi',
                'slip_badge' => 'ÖDENDİ (' . ($isBank ? 'HAVALE' : ($isCod ? 'KAPIDA' : 'PAYTR')) . ')',
            ];
        }

        if ($isFailed) {
            return [
                'state' => 'failed',
                'is_paid' => false,
                'is_cod' => $isCod,
                'method_label' => $methodLabel,
                'short_method' => $shortMethod,
                'status_label' => 'Ödeme Başarısız',
                'short_label' => 'Başarısız',
                'slip_badge' => 'ÖDEME BAŞARISIZ',
            ];
        }

        if ($isCod) {
            return [
                'state' => 'cod',
                'is_paid' => false,
                'is_cod' => true,
                'method_label' => $methodLabel,
                'short_method' => $shortMethod,
                'status_label' => 'Kapıda Tahsilat',
                'short_label' => 'Kapıda Ödeme',
                'slip_badge' => 'KAPIDA TAHSİL: ' . number_format((float) $this->total_amount, 2, ',', '.') . ' ₺',
            ];
        }

        return [
            'state' => 'pending',
            'is_paid' => false,
            'is_cod' => false,
            'method_label' => $methodLabel,
            'short_method' => $shortMethod,
            'status_label' => "Ödeme Bekliyor ({$shortMethod})",
            'short_label' => 'Ödeme Bekliyor',
            'slip_badge' => 'ÖDEME BEKLİYOR (' . ($isBank ? 'HAVALE' : 'PAYTR') . ')',
        ];
    }

    protected static function booted()
    {
        static::updated(function ($order) {
            ActivityLog::create([
                'user_id' => auth()->id(),
                'action' => 'Sipariş Güncellendi',
                'model_type' => 'Order',
                'model_id' => $order->id,
                'details' => 'Sipariş durumu "'.$order->status.'" olarak güncellendi.',
                'ip_address' => request()->ip(),
            ]);
        });
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function region()
    {
        return $this->belongsTo(Region::class);
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }
}
