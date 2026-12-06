<?php

use App\Models\FeatureFlag;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('feature_flags')) {
            return;
        }

        FeatureFlag::updateOrCreate(
            ['key' => 'online_sales'],
            [
                'name' => 'Online Satış & Sipariş Alımı',
                'description' => 'Kapatıldığında sitede sepete ekleme ve ödeme adımları durdurulur, ön hazırlık duyurusu gösterilir.',
                'is_enabled' => true,
                'sort_order' => 0,
            ]
        );

        FeatureFlag::clearCache();
    }

    public function down(): void
    {
        if (! Schema::hasTable('feature_flags')) {
            return;
        }

        FeatureFlag::where('key', 'online_sales')->update(['is_enabled' => false]);
        FeatureFlag::clearCache();
    }
};
