<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'category_id',
        'brand_id',
        'name',
        'slug',
        'short_description',
        'description',
        'price',
        'campaign_price',
        'variants',
        'cost_price',
        'image_path',
        'is_active',
        'in_stock',
        'same_day_delivery',
        'has_free_installation',
        'warranty_period',
        'has_cash_on_delivery',
        'custom_badge',
        'has_gift',
        'gift_note',
        'technical_features',
        'seo_title',
        'seo_description',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'campaign_price' => 'decimal:2',
        'variants' => 'array',
        'cost_price' => 'decimal:2',
        'is_active' => 'boolean',
        'in_stock' => 'boolean',
        'same_day_delivery' => 'boolean',
        'has_free_installation' => 'boolean',
        'has_cash_on_delivery' => 'boolean',
        'has_gift' => 'boolean',
    ];

    public function getDiscountPercentAttribute(): ?int
    {
        if ($this->campaign_price && $this->campaign_price < $this->price && $this->price > 0) {
            return (int) round((($this->price - $this->campaign_price) / $this->price) * 100);
        }

        return null;
    }

    public function getEffectivePriceAttribute(): float
    {
        return ($this->campaign_price && $this->campaign_price < $this->price) ? (float) $this->campaign_price : (float) $this->price;
    }

    public function getImageUrlAttribute(): string
    {
        if (! $this->image_path) {
            return asset('images/placeholder-flower.svg?v=2');
        }
        if (str_starts_with($this->image_path, 'http://') || str_starts_with($this->image_path, 'https://')) {
            return $this->image_path;
        }
        if (file_exists(public_path('storage/' . $this->image_path))) {
            return asset('storage/' . $this->image_path);
        }
        if (file_exists(public_path('images/' . $this->image_path))) {
            return asset('images/' . $this->image_path);
        }
        if (file_exists(public_path($this->image_path))) {
            return asset($this->image_path);
        }

        return asset('images/placeholder-flower.svg?v=2');
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function brand()
    {
        return $this->belongsTo(Brand::class);
    }

    public function brands()
    {
        return $this->belongsToMany(Brand::class, 'brand_product');
    }

    public function gifts()
    {
        return $this->belongsToMany(Gift::class);
    }

    public function images()
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
    }

    public function reviews()
    {
        return $this->hasMany(Review::class)->latest();
    }

    public function approvedReviews()
    {
        return $this->hasMany(Review::class)->where('is_approved', true)->latest();
    }

    public function getAverageRatingAttribute(): float
    {
        return round((float) ($this->approvedReviews()->avg('rating') ?: 5.0), 1);
    }

    public function getReviewCountAttribute(): int
    {
        return (int) $this->approvedReviews()->count();
    }

    /**
     * Normalize product size/stem variants into a consistent server-validated list.
     */
    public function getVariantOptionsAttribute(): array
    {
        $raw = is_array($this->variants) ? $this->variants : [];
        if (empty($raw)) {
            return [];
        }

        $options = [];
        $hasDefault = false;

        foreach ($raw as $index => $item) {
            if (! is_array($item)) {
                continue;
            }

            $label = trim((string) ($item['label'] ?? ''));
            $price = round((float) ($item['price'] ?? 0), 2);
            if ($label === '' || $price <= 0) {
                continue;
            }

            $key = trim((string) ($item['key'] ?? ''));
            if ($key === '') {
                $key = Str::slug($label) ?: 'secenek-'.($index + 1);
            }

            $campaign = isset($item['campaign_price']) && $item['campaign_price'] !== '' && $item['campaign_price'] !== null
                ? round((float) $item['campaign_price'], 2)
                : null;
            if ($campaign !== null && ($campaign <= 0 || $campaign >= $price)) {
                $campaign = null;
            }

            $effective = $campaign ?? $price;
            $discountPercent = $campaign ? (int) round((($price - $campaign) / $price) * 100) : null;
            $isDefault = ! empty($item['is_default']) && ! $hasDefault;
            if ($isDefault) {
                $hasDefault = true;
            }

            $options[] = [
                'key' => $key,
                'label' => $label,
                'subtitle' => trim((string) ($item['subtitle'] ?? '')),
                'badge' => trim((string) ($item['badge'] ?? '')),
                'price' => $price,
                'campaign_price' => $campaign,
                'effective_price' => $effective,
                'discount_percent' => $discountPercent,
                'is_default' => $isDefault,
            ];
        }

        if (! empty($options) && ! $hasDefault) {
            $options[0]['is_default'] = true;
        }

        return $options;
    }

    /**
     * Resolve a requested variant key safely from the product's own variants.
     */
    public function resolveVariant(?string $variantKey = null): ?array
    {
        $options = $this->variant_options;
        if (empty($options)) {
            return null;
        }

        $key = trim((string) $variantKey);
        if ($key !== '') {
            foreach ($options as $option) {
                if ($option['key'] === $key) {
                    return $option;
                }
            }
        }

        foreach ($options as $option) {
            if (! empty($option['is_default'])) {
                return $option;
            }
        }

        return $options[0];
    }
}
