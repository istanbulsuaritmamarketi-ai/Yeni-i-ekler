<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PriceSnapshot extends Model
{
    protected $fillable = [
        'title',
        'special_occasion',
        'action_type',
        'direction',
        'show_discount',
        'action_value',
        'category_id',
        'scope_label',
        'snapshot_data',
        'status',
        'user_id',
        'applied_at',
        'rolled_back_at',
    ];

    protected function casts(): array
    {
        return [
            'action_value' => 'decimal:2',
            'show_discount' => 'boolean',
            'snapshot_data' => 'array',
            'applied_at' => 'datetime',
            'rolled_back_at' => 'datetime',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isRolledBack(): bool
    {
        return $this->status === 'rolled_back';
    }

    public function isDecrease(): bool
    {
        return ($this->direction ?? 'increase') === 'decrease';
    }

    public function displayScope(): string
    {
        $scope = trim((string) ($this->scope_label ?? ''));
        if ($scope !== '') {
            return $scope;
        }

        return $this->category?->name ?? 'Tüm Çiçek Kataloğu';
    }

    public function formattedChangeLabel(): string
    {
        $sign = $this->isDecrease() ? '-' : '+';

        if ($this->action_type === 'percentage') {
            $val = (float) $this->action_value;
            $formatted = fmod($val, 1.0) === 0.0
                ? number_format($val, 0, ',', '.')
                : number_format($val, 2, ',', '.');

            return $sign . '%' . $formatted;
        }

        return $sign . number_format((float) $this->action_value, 2, ',', '.') . ' ₺';
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }
}
