<?php

use App\Models\Region;
use App\Services\RegionShippingService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('regions') || ! Region::where('city', 'İstanbul')->exists()) {
            return;
        }

        RegionShippingService::syncIstanbulTariffs();
    }

    public function down(): void
    {
        RegionShippingService::clearCaches();
    }
};
