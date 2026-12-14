<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Region extends Model
{
    use HasFactory;

    protected $fillable = [
        'city',
        'name',
        'is_active',
        'free_shipping_threshold',
        'delivery_fee',
        'courier_cost',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'free_shipping_threshold' => 'decimal:2',
        'delivery_fee' => 'decimal:2',
        'courier_cost' => 'decimal:2',
    ];

    protected static array $sessionRegionMemo = [];

    public function getFullNameAttribute(): string
    {
        return ($this->city ? $this->city . ' / ' : '') . $this->name;
    }

    public function calculateShippingFee(float $cartSubtotal): float
    {
        $fee = max(0.0, (float) ($this->delivery_fee ?? 0));
        if ($fee <= 0.0) {
            return 0.0;
        }

        $threshold = max(0.0, (float) ($this->free_shipping_threshold ?? 0));
        if ($threshold > 0.0 && $cartSubtotal >= $threshold) {
            return 0.0;
        }

        return round($fee, 2);
    }

    public function isFreeForAmount(float $cartSubtotal): bool
    {
        return $this->calculateShippingFee($cartSubtotal) <= 0.0;
    }

    public static function resolveSelectedFromSession(): ?self
    {
        try {
            $regionId = session('flower_delivery.region_id');
            if (! $regionId || ! is_numeric($regionId)) {
                return null;
            }
            $id = (int) $regionId;
            if (! array_key_exists($id, self::$sessionRegionMemo)) {
                self::$sessionRegionMemo[$id] = self::where('is_active', true)->find($id);
            }

            return self::$sessionRegionMemo[$id];
        } catch (\Throwable) {
            return null;
        }
    }

    public static function flushSessionRegionMemo(): void
    {
        self::$sessionRegionMemo = [];
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function serviceRequests()
    {
        return $this->hasMany(ServiceRequest::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }
}
