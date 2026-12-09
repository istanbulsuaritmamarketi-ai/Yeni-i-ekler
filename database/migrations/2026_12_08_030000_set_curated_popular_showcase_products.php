<?php

use App\Models\Product;
use App\Models\Setting;
use App\Services\PopularShowcaseService;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $curatedSlugs = [
            // Fotoğraf 1-2: Gül Buketleri
            '7-kirmizi-gul-buketi',
            '13-lu-kirmizi-gul-buketi-ve-kuru-cicekler',
            'romantik-lila-gul-buketi',
            // Fotoğraf 3: 11'li Kırmızı Gül Seçkileri
            '11-li-kirmizi-gul-buketi-ve-pelus-ayicik',
            '11-kirmizi-gul-buketi',
            // Fotoğraf 4: Orkide
            'mor-kurdeleli-ozel-sargili-cift-dalli-fusya-orkide',
            // Fotoğraf 5: Papatya & Mevsim Buketleri
            '5-adet-pembe-gerbera-demeti',
            'yesil-fiyonklu-renkli-husnuyusuf-buketi',
            'happy-pink-lilyum-bitkisi',
            'mor-ambalajli-pembe-husnuyusuf-ve-beyaz-papatyalar',
            'sedef-ambalajli-fusya-husnuyusuf-buketi',
            // Fotoğraf 6: Yeni Yıl
            'ataturk-cicegi',
            'yilbasi-cicegi-sansli-kokinalar',
            'saksida-ponsetya-cicegi',
            // Fotoğraf 7: Cam Vazo & Orkide Favorileri
            'kalp-cam-vazoda-11-pembe-gul-aranjmani',
            'kalp-cam-vazoda-11-beyaz-gul-aranjmani',
            'cam-vazoda-3-kirmizi-gullu-beyaz-papatya-aranjmani',
            'cift-dalli-kraliyet-beyaz-orkide-sargili-sunum',
            'pelus-ayicikli-cift-dalli-beyaz-orkide',
        ];

        $idsBySlug = Product::where('is_active', true)
            ->whereIn('slug', $curatedSlugs)
            ->pluck('id', 'slug');

        $orderedIds = [];
        foreach ($curatedSlugs as $slug) {
            if ($idsBySlug->has($slug)) {
                $orderedIds[] = (int) $idsBySlug->get($slug);
            }
        }

        if (empty($orderedIds)) {
            return;
        }

        Setting::updateOrCreate(
            ['key' => PopularShowcaseService::SETTING_ACTIVE],
            ['value' => '1']
        );
        Setting::updateOrCreate(
            ['key' => PopularShowcaseService::SETTING_EYEBROW],
            ['value' => 'Öne Çıkanlar']
        );
        Setting::updateOrCreate(
            ['key' => PopularShowcaseService::SETTING_TITLE],
            ['value' => 'Popüler Çiçek Tasarımları']
        );
        Setting::updateOrCreate(
            ['key' => PopularShowcaseService::SETTING_COUNT],
            ['value' => (string) PopularShowcaseService::sanitizeCount(count($curatedSlugs))]
        );
        Setting::updateOrCreate(
            ['key' => PopularShowcaseService::SETTING_IDS],
            ['value' => json_encode(array_values(array_unique($orderedIds)))]
        );
        Setting::updateOrCreate(
            ['key' => PopularShowcaseService::SETTING_SLUGS],
            ['value' => json_encode(array_values(array_unique($curatedSlugs)))]
        );
    }

    public function down(): void
    {
        // Preserves curated homepage showcase selection.
    }
};
