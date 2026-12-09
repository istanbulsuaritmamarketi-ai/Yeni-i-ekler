<?php

use App\Models\BouquetStem;
use Database\Seeders\CustomBouquetDefaultItemsSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        // Örnek başlangıç buket verileri artık otomatik yüklenmez; malzemeler yönetim panelinden eklenir.
    }

    public function down(): void
    {
        // Kalıcı kullanıcı verisi korunur
    }
};
