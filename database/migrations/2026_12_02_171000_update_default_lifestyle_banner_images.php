<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('banners')) {
            return;
        }

        $defaults = [
            'grid_1' => 'banners/hero-side-1.webp',
            'grid_2' => 'banners/hero-side-2.webp',
            'grid_3' => 'banners/col-orkideler.webp',
            'grid_4' => 'banners/col-buketler.webp',
            'grid_5' => 'banners/col-vazoda.webp',
            'grid_6' => 'banners/promo-dogumgunu.webp',
            'grid_7' => 'banners/hero-main.webp',
        ];

        foreach ($defaults as $position => $newPath) {
            $banner = DB::table('banners')->where('position', $position)->first();
            if (! $banner) {
                continue;
            }

            $currentPath = (string) ($banner->image_path ?? '');
            $isLegacyStudio = $currentPath === ''
                || str_starts_with($currentPath, 'studio-products/')
                || str_starts_with($currentPath, 'images/studio-products/');

            if ($isLegacyStudio) {
                $updates = ['image_path' => $newPath];
                if ($position === 'grid_5' && str_contains((string) $banner->title, 'Ayıcıklı')) {
                    $updates['title'] = 'Vazoda & Kutuda';
                    $updates['subtitle'] = 'Kalp Cam Vazo & Özel Hediye Setleri';
                    $updates['link_url'] = '/kategori/vazoda-ve-kutuda-cicekler';
                }
                DB::table('banners')->where('id', $banner->id)->update($updates);
            }
        }
    }

    public function down(): void
    {
        // Veri guncellemesi geri alinmaz
    }
};
