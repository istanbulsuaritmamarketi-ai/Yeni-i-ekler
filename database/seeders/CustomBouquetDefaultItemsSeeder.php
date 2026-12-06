<?php

namespace Database\Seeders;

use App\Models\BouquetPackage;
use App\Models\BouquetRibbon;
use App\Models\BouquetSize;
use App\Models\BouquetStem;
use App\Models\Setting;
use Illuminate\Database\Seeder;

class CustomBouquetDefaultItemsSeeder extends Seeder
{
    public function run(): void
    {
        $stems = [
            ['setting' => 'red_rose', 'name' => 'Ekvador Kırmızı Gül', 'meaning' => 'Tutkulu aşk, asalet ve zarafet', 'price' => 55, 'icon' => '🌹', 'color_hex' => '#e11d48', 'image_path' => 'bouquet_items/stem_red_rose.svg', 'sort_order' => 1],
            ['setting' => 'white_rose', 'name' => 'Krem Beyaz Gül', 'meaning' => 'Masumiyet, sadakat ve temiz başlangıç', 'price' => 50, 'icon' => '🤍', 'color_hex' => '#f8fafc', 'image_path' => 'bouquet_items/stem_white_rose.svg', 'sort_order' => 2],
            ['setting' => 'pink_rose', 'name' => 'Pudra Pembe Gül', 'meaning' => 'Romantizm, şefkat ve teşekkür', 'price' => 50, 'icon' => '🌸', 'color_hex' => '#f472b6', 'image_path' => 'bouquet_items/stem_pink_rose.svg', 'sort_order' => 3],
            ['setting' => 'yellow_rose', 'name' => 'Sarı Gül', 'meaning' => 'Neşe, dostluk ve pozitif enerji', 'price' => 45, 'icon' => '💛', 'color_hex' => '#facc15', 'image_path' => 'bouquet_items/stem_yellow_rose.svg', 'sort_order' => 4],
            ['setting' => 'daisy', 'name' => 'Kır Papatyası', 'meaning' => 'Doğallık, neşe ve saf sevgi', 'price' => 35, 'icon' => '🌼', 'color_hex' => '#fef08a', 'image_path' => 'bouquet_items/stem_daisy.svg', 'sort_order' => 5],
            ['setting' => 'tulip', 'name' => 'İthal Pembe/Mor Lale', 'meaning' => 'Asalet, hayranlık ve ilkbahar zarafeti', 'price' => 45, 'icon' => '🌷', 'color_hex' => '#c084fc', 'image_path' => 'bouquet_items/stem_tulip.svg', 'sort_order' => 6],
            ['setting' => 'lily', 'name' => 'Kokulu Lilyum (Zambak)', 'meaning' => 'Saflık, ihtişam ve kalıcı koku', 'price' => 75, 'icon' => '🪷', 'color_hex' => '#fffbeb', 'image_path' => 'bouquet_items/stem_lily.svg', 'sort_order' => 7],
            ['setting' => 'peony', 'name' => 'İthal Şakayık (Peony)', 'meaning' => 'Şans, bolluk ve eşsiz zarafet', 'price' => 85, 'icon' => '🌺', 'color_hex' => '#fbcfe8', 'image_path' => 'bouquet_items/stem_peony.svg', 'sort_order' => 8],
            ['setting' => 'hydrangea', 'name' => 'İthal Mavi Ortanca', 'meaning' => 'Derin şükran, samimiyet ve hacim', 'price' => 110, 'icon' => '🪻', 'color_hex' => '#60a5fa', 'image_path' => 'bouquet_items/stem_hydrangea.svg', 'sort_order' => 9],
            ['setting' => 'gypsophila', 'name' => 'Beyaz Cipsofilya', 'meaning' => 'Buketlere bulutsu hafiflik ve dolgunluk', 'price' => 30, 'icon' => '✨', 'color_hex' => '#e2e8f0', 'image_path' => 'bouquet_items/stem_gypsophila.svg', 'sort_order' => 10],
            ['setting' => 'eucalyptus', 'name' => 'Gümüşi Okaliptüs', 'meaning' => 'Doğal ferahlık ve botanik dokunuş', 'price' => 30, 'icon' => '🌿', 'color_hex' => '#4d7c65', 'image_path' => 'bouquet_items/stem_eucalyptus.svg', 'sort_order' => 11],
        ];

        foreach ($stems as $item) {
            $savedPrice = Setting::get('custom_bouquet_stem_' . $item['setting']);
            $savedActive = Setting::get('custom_bouquet_active_' . $item['setting']);

            BouquetStem::query()->firstOrCreate(
                ['name' => $item['name']],
                [
                    'meaning' => $item['meaning'],
                    'price' => is_numeric($savedPrice) ? (float) $savedPrice : $item['price'],
                    'icon' => $item['icon'],
                    'color_hex' => $item['color_hex'],
                    'image_path' => $item['image_path'],
                    'sort_order' => $item['sort_order'],
                    'is_active' => $savedActive !== '0',
                ]
            );
        }

        $sizes = [
            ['name' => 'Klasik Buket (Standart)', 'badge' => 'Dengeli', 'description' => 'Zarif el tutuşuna uygun klasik aranjman sarımı', 'price' => 0, 'icon' => 'fas fa-spa', 'sort_order' => 1],
            ['name' => 'Dolgun Boy (Deluxe)', 'badge' => 'En Popüler', 'description' => 'Ekstra dolgun yeşillik ve geniş katmanlı sarım', 'price' => 150, 'icon' => 'fas fa-layer-group', 'sort_order' => 2],
            ['name' => 'Gösterişli Mega (VIP)', 'badge' => 'Gösterişli', 'description' => 'Prestijli büyük hacim ve çift katman lüks ambalaj', 'price' => 300, 'icon' => 'fas fa-crown', 'sort_order' => 3],
        ];

        foreach ($sizes as $size) {
            BouquetSize::query()->firstOrCreate(
                ['name' => $size['name']],
                [
                    'badge' => $size['badge'],
                    'description' => $size['description'],
                    'price' => $size['price'],
                    'icon' => $size['icon'],
                    'sort_order' => $size['sort_order'],
                    'is_active' => true,
                ]
            );
        }

        $packages = [
            ['name' => 'Mat Lüks Siyah Kağıt', 'description' => 'İthal su geçirmez mat siyah tasarım ambalaj', 'price' => 0, 'color_hex' => '#18181b', 'sort_order' => 1],
            ['name' => 'Kraft Doğal Saman Kağıdı', 'description' => 'Rustik ve çevre dostu doğallık temalı sarım', 'price' => 0, 'color_hex' => '#d4b994', 'sort_order' => 2],
            ['name' => 'Pastel Pudra Pembe', 'description' => 'Yumuşak romantik pudra tonlu kore kâğıdı', 'price' => 0, 'color_hex' => '#fbcfe8', 'sort_order' => 3],
            ['name' => 'Bordo Kadife Doku Ambalaj', 'description' => 'Özel günlere layık ağır kadife dokulu ambalaj', 'price' => 50, 'color_hex' => '#7f1d1d', 'sort_order' => 4],
        ];

        foreach ($packages as $pkg) {
            BouquetPackage::query()->firstOrCreate(
                ['name' => $pkg['name']],
                [
                    'description' => $pkg['description'],
                    'price' => $pkg['price'],
                    'color_hex' => $pkg['color_hex'],
                    'sort_order' => $pkg['sort_order'],
                    'is_active' => true,
                ]
            );
        }

        $ribbons = [
            ['name' => 'Bordo Saten Kurdele', 'price' => 0, 'color_hex' => '#7f1d1d', 'sort_order' => 1],
            ['name' => 'Saf Beyaz Saten Kurdele', 'price' => 0, 'color_hex' => '#ffffff', 'sort_order' => 2],
            ['name' => 'Altın Yaldızlı Varak Kurdele', 'price' => 25, 'color_hex' => '#eab308', 'sort_order' => 3],
            ['name' => 'Zümrüt Yeşili Saten', 'price' => 0, 'color_hex' => '#1d553c', 'sort_order' => 4],
        ];

        foreach ($ribbons as $ribbon) {
            BouquetRibbon::query()->firstOrCreate(
                ['name' => $ribbon['name']],
                [
                    'price' => $ribbon['price'],
                    'color_hex' => $ribbon['color_hex'],
                    'sort_order' => $ribbon['sort_order'],
                    'is_active' => true,
                ]
            );
        }

        Setting::query()->firstOrCreate(['key' => 'custom_bouquet_min_stems'], ['value' => '7']);
        Setting::query()->firstOrCreate(['key' => 'custom_bouquet_enabled'], ['value' => '1']);
    }
}
