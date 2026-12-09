<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdSpendLog extends Model
{
    protected $fillable = [
        'spend_date',
        'platform',
        'campaign_name',
        'amount',
        'clicks_reported',
        'notes',
    ];

    protected $casts = [
        'spend_date' => 'date',
        'amount' => 'decimal:2',
        'clicks_reported' => 'integer',
    ];
}
