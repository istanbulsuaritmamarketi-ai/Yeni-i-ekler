<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class DeliveryTimeSlot extends Model
{
    protected $fillable = [
        'title',
        'start_time',
        'end_time',
        'extra_fee',
        'is_vip',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'extra_fee' => 'decimal:2',
            'is_vip' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order')->orderBy('start_time');
    }
}
