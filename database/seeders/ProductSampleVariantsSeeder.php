<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSampleVariantsSeeder extends Seeder
{
    public function run(): void
    {
        $presets = [
            'siyah-gold-luks-35-kirmizi-gul-buketi' => [
                [
                    'key' => 'standart-25-gul',
                    'label' => "Standart Boy (25 Gül)",
                    'subtitle' => 'Siyah gold buket kağıdı & saten kurdele',
                    'badge' => '',
                    'price' => 5450,
                    'campaign_price' => 4990,
                    'is_default' => false,
                ],
                [
                    'key' => 'deluxe-35-gul',
                    'label' => "Deluxe Boy (35 Gül)",
                    'subtitle' => 'Görseldeki orijinal ithal Ekvador gülleri',
                    'badge' => 'Çok Tercih Edilen',
                    'price' => 7250,
                    'campaign_price' => 6850,
                    'is_default' => true,
                ],
                [
                    'key' => 'vip-51-gul',
                    'label' => "VIP Buket (51 Gül)",
                    'subtitle' => 'Dev hacimli gösterişli tasarım + kurdele',
                    'badge' => 'VIP',
                    'price' => 9800,
                    'campaign_price' => 8950,
                    'is_default' => false,
                ],
            ],
            'kalp-cam-vazoda-11-pembe-gul-aranjmani' => [
                [
                    'key' => 'standart-11-gul',
                    'label' => "Standart (11 Pembe Gül)",
                    'subtitle' => 'Kalp cam vazo & okaliptüs eşlikçileri',
                    'badge' => '',
                    'price' => 2500,
                    'campaign_price' => 2290,
                    'is_default' => true,
                ],
                [
                    'key' => 'buyuk-21-gul',
                    'label' => "Büyük Boy (21 Pembe Gül)",
                    'subtitle' => 'Yoğun dolgun tasarım & beyaz cipso',
                    'badge' => 'Dolgun',
                    'price' => 3650,
                    'campaign_price' => 3290,
                    'is_default' => false,
                ],
                [
                    'key' => 'hediyeli-set',
                    'label' => "21 Gül + El Yapımı Çikolata",
                    'subtitle' => 'Special pralin kutulu hediye seti',
                    'badge' => 'Hediye Seti',
                    'price' => 4250,
                    'campaign_price' => 3890,
                    'is_default' => false,
                ],
            ],
            'cift-dalli-kraliyet-beyaz-orkide-sargili-sunum' => [
                [
                    'key' => 'tek-dal-beyaz',
                    'label' => 'Tek Dallı Zarif Orkide',
                    'subtitle' => 'Doğal çuval & tül sunum (55-65 cm)',
                    'badge' => '',
                    'price' => 1490,
                    'campaign_price' => null,
                    'is_default' => false,
                ],
                [
                    'key' => 'cift-dal-kraliyet',
                    'label' => 'Çift Dallı Kraliyet Orkide',
                    'subtitle' => 'Dolgun tomurcuklu 2 dal + saten kurdele',
                    'badge' => 'Önerilen',
                    'price' => 1950,
                    'campaign_price' => 1790,
                    'is_default' => true,
                ],
                [
                    'key' => 'cift-dal-seramik',
                    'label' => 'Çift Dallı Gold Seramik Saksılı',
                    'subtitle' => 'El yapımı dekoratif seramik saksı dahil',
                    'badge' => 'Seramik Saksı',
                    'price' => 2650,
                    'campaign_price' => 2390,
                    'is_default' => false,
                ],
            ],
        ];

        foreach ($presets as $slug => $variants) {
            $product = Product::where('slug', $slug)->first();
            if ($product && empty($product->variants)) {
                $product->update([
                    'variants' => $variants,
                    'same_day_delivery' => true,
                ]);
            }
        }
    }
}
