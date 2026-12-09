<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiteAnalyticsEvent extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'visitor_id',
        'session_key',
        'event_type',
        'channel',
        'path',
        'page_title',
        'referrer_host',
        'utm_source',
        'utm_medium',
        'utm_campaign',
        'utm_content',
        'utm_term',
        'gclid',
        'product_id',
        'order_number',
        'value',
        'device_type',
        'ip_hash',
        'user_agent',
        'is_bot',
        'created_at',
    ];

    protected $casts = [
        'value' => 'decimal:2',
        'is_bot' => 'boolean',
        'created_at' => 'datetime',
    ];
}
