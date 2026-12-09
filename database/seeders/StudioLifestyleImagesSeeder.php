<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class StudioLifestyleImagesSeeder extends Seeder
{
    /**
     * Attach matching studio lifestyle photos (`images/studio-lifestyle/lXXX.webp`)
     * for every product whose white cutout main image matches `sXXX.webp`.
     */
    public function run(): void
    {
        DB::transaction(function (): void {
            // Remove any duplicate (product_id, image_path) rows created by concurrent seed runs.
            $duplicateIds = ProductImage::select('id', 'product_id', 'image_path')
                ->orderBy('id')
                ->get()
                ->groupBy(fn (ProductImage $row) => $row->product_id.'|'.$row->image_path)
                ->flatMap(fn ($group) => $group->skip(1)->pluck('id'))
                ->all();

            if (! empty($duplicateIds)) {
                ProductImage::whereIn('id', $duplicateIds)->delete();
            }

            $products = Product::where('is_active', true)
                ->whereNotNull('image_path')
                ->get(['id', 'image_path']);

            foreach ($products as $product) {
                if (! preg_match('/(?:^|\/)s(\d+)\.webp$/i', (string) $product->image_path, $matches)) {
                    continue;
                }

                $lifestylePath = 'studio-lifestyle/l'.$matches[1].'.webp';
                if (! file_exists(public_path('images/'.$lifestylePath))) {
                    continue;
                }

                $alreadyExists = ProductImage::where('product_id', $product->id)
                    ->where('image_path', $lifestylePath)
                    ->exists();
                if ($alreadyExists) {
                    continue;
                }

                $nextOrder = ($product->images()->max('sort_order') ?? 0) + 1;
                ProductImage::create([
                    'product_id' => $product->id,
                    'image_path' => $lifestylePath,
                    'sort_order' => $nextOrder,
                ]);
            }
        });

        Cache::forget('flash_deal_widget_products');
        Cache::forget('search_preview_popular');
    }
}
