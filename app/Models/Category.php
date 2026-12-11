<?php

namespace App\Models;

use App\Support\MediaUrl;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'auto_keywords',
        'image_path',
        'is_active',
        'show_in_header',
        'show_in_quick_bar',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'show_in_header' => 'boolean',
            'show_in_quick_bar' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function products()
    {
        return $this->hasMany(Product::class);
    }

    public function getImageUrlAttribute(): string
    {
        return MediaUrl::resolve($this->image_path, 'images/placeholder-category.svg');
    }

    public function getThumbUrlAttribute(): string
    {
        return MediaUrl::bestVariant($this->image_path, [96, 160], 'images/placeholder-category.svg');
    }

    /**
     * Virgülle ayrılmış otomatik ürün eşleştirme kelimelerini döner.
     *
     * @return array<int, string>
     */
    public function parsedAutoKeywords(): array
    {
        $raw = trim((string) ($this->auto_keywords ?? ''));
        if ($raw === '') {
            return [];
        }

        $parts = preg_split('/[,;\r\n]+/', $raw) ?: [];

        return array_values(array_unique(array_filter(array_map('trim', $parts), fn ($w) => $w !== '')));
    }

    /**
     * Kategoriye doğrudan bağlı ürünleri VEYA otomatik arama kelimeleriyle eşleşen ürünleri filtreler.
     */
    public function scopeMatchingProductsQuery(Builder $query): Builder
    {
        $keywords = $this->parsedAutoKeywords();

        return $query->where(function (Builder $q) use ($keywords) {
            $q->where('category_id', $this->id);

            foreach ($keywords as $kw) {
                $q->orWhere('name', 'like', "%{$kw}%")
                    ->orWhere('short_description', 'like', "%{$kw}%")
                    ->orWhere('custom_badge', 'like', "%{$kw}%");
            }
        });
    }
}
