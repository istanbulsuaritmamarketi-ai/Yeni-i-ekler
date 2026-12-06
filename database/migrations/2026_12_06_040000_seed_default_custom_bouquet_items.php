<?php

use App\Models\BouquetStem;
use Database\Seeders\CustomBouquetDefaultItemsSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        if (BouquetStem::query()->count() === 0) {
            (new CustomBouquetDefaultItemsSeeder())->run();
        }
    }

    public function down(): void
    {
        // Kalıcı kullanıcı verisi korunur
    }
};
