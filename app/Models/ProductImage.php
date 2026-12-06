<?php

namespace App\Models;

use App\Support\MediaUrl;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductImage extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'image_path',
        'sort_order',
    ];

    public function getImageUrlAttribute(): ?string
    {
        return MediaUrl::resolve($this->image_path);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
