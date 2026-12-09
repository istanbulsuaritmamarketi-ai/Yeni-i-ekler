<?php

use App\Models\BouquetPackage;
use App\Models\BouquetRibbon;
use App\Models\BouquetSize;
use App\Models\BouquetStem;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        BouquetStem::query()
            ->whereIn('name', [
                'Ekvador Kırmızı Gül',
                'Krem Beyaz Gül',
                'Pudra Pembe Gül',
                'Sarı Gül',
                'Kır Papatyası',
                'İthal Pembe/Mor Lale',
                'Kokulu Lilyum (Zambak)',
                'İthal Şakayık (Peony)',
                'İthal Mavi Ortanca',
                'Beyaz Cipsofilya',
                'Gümüşi Okaliptüs',
            ])
            ->orWhere('image_path', 'like', 'bouquet_items/stem_%')
            ->delete();

        BouquetSize::query()
            ->whereIn('name', [
                'Klasik Buket (Standart)',
                'Dolgun Boy (Deluxe)',
                'Gösterişli Mega (VIP)',
            ])
            ->delete();

        BouquetPackage::query()
            ->whereIn('name', [
                'Mat Lüks Siyah Kağıt',
                'Kraft Doğal Saman Kağıdı',
                'Pastel Pudra Pembe',
                'Bordo Kadife Doku Ambalaj',
            ])
            ->delete();

        BouquetRibbon::query()
            ->whereIn('name', [
                'Bordo Saten Kurdele',
                'Saf Beyaz Saten Kurdele',
                'Altın Yaldızlı Varak Kurdele',
                'Zümrüt Yeşili Saten',
            ])
            ->delete();
    }

    public function down(): void
    {
        // Örnek veriler bilinçli olarak temizlendi.
    }
};
