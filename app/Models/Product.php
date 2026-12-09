<?php

namespace App\Models;

use App\Support\MediaUrl;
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
        'show_in_merchant',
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
        'merchant_title',
        'merchant_category',
        'merchant_custom_label',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'campaign_price' => 'decimal:2',
        'variants' => 'array',
        'cost_price' => 'decimal:2',
        'is_active' => 'boolean',
        'show_in_merchant' => 'boolean',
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
        return MediaUrl::resolve($this->image_path, 'images/placeholder-flower.svg?v=2');
    }

    /**
     * Return the studio lifestyle image URL when attached to product gallery.
     */
    public function getLifestyleImageUrlAttribute(): ?string
    {
        $images = $this->relationLoaded('images') ? $this->images : $this->images()->get();
        $lifestyle = $images->first(
            fn (ProductImage $img) => str_starts_with(ltrim((string) $img->image_path, '/'), 'studio-lifestyle/')
        );

        return $lifestyle?->image_url;
    }

    /**
     * Storefront primary display photo: studio lifestyle first if ready, otherwise white cutout.
     */
    public function getFeaturedImageUrlAttribute(): string
    {
        return $this->lifestyle_image_url ?: $this->image_url;
    }

    /**
     * Storefront hover/secondary photo: white cutout when lifestyle leads, else first gallery photo.
     */
    public function getSecondaryImageUrlAttribute(): ?string
    {
        if ($this->lifestyle_image_url) {
            return $this->image_url;
        }

        $images = $this->relationLoaded('images') ? $this->images : $this->images()->get();

        return $images->first()?->image_url;
    }

    /**
     * Crisp 160w WebP thumbnail URL for icons, search previews, and mini widgets.
     */
    public function getFeaturedThumbUrlAttribute(): string
    {
        return MediaUrl::variant($this->featured_image_url, 160, 'images/placeholder-flower.svg?v=2')
            ?: $this->featured_image_url;
    }

    /**
     * Responsive 320w default src and srcset ([320, 480]) for sharp mobile & desktop product cards.
     */
    public function getFeaturedCardSrcAttribute(): string
    {
        return MediaUrl::variant($this->featured_image_url, 320, 'images/placeholder-flower.svg?v=2')
            ?: $this->featured_image_url;
    }

    public function getFeaturedCardSrcsetAttribute(): string
    {
        return MediaUrl::srcset($this->featured_image_url, [320, 480], 1000);
    }

    public function getSecondaryCardSrcAttribute(): ?string
    {
        $sec = $this->secondary_image_url;

        return $sec ? MediaUrl::variant($sec, 320) : null;
    }

    /**
     * Ordered unique gallery image URLs for product detail page (lifestyle first, white second).
     *
     * @return array<int, string>
     */
    public function getGalleryImageUrlsAttribute(): array
    {
        $urls = collect();
        if ($this->lifestyle_image_url) {
            $urls->push($this->lifestyle_image_url);
        }
        if (! empty($this->image_url)) {
            $urls->push($this->image_url);
        }

        $images = $this->relationLoaded('images') ? $this->images : $this->images()->get();
        foreach ($images as $gal) {
            $galUrl = $gal->image_url;
            if (! empty($galUrl) && ! $urls->contains($galUrl)) {
                $urls->push($galUrl);
            }
        }

        if ($urls->isEmpty()) {
            $urls->push(asset('images/placeholder-flower.svg'));
        }

        return $urls->unique()->values()->all();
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
