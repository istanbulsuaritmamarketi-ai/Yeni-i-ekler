<?php

use Database\Seeders\RemainingDesktopCatalogSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        if (class_exists(RemainingDesktopCatalogSeeder::class)) {
            app(RemainingDesktopCatalogSeeder::class)->run();
        }
    }

    public function down(): void
    {
        // Veri migration'ı geri almıyoruz
    }
};
