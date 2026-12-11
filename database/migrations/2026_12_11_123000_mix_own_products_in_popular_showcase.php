<?php

use App\Http\Middleware\GuestPageCache;
use App\Models\Setting;
use App\Services\PopularShowcaseService;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $selected = PopularShowcaseService::pickBalancedOwnAndPart3Showcase(20, 12);
        if ($selected->isEmpty()) {
            return;
        }

        $orderedIds = $selected->pluck('id')->map(fn ($id) => (int) $id)->values()->all();
        $orderedSlugs = $selected->pluck('slug')->map(fn ($s) => (string) $s)->values()->all();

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
            ['value' => (string) PopularShowcaseService::sanitizeCount(count($orderedIds))]
        );
        Setting::updateOrCreate(
            ['key' => PopularShowcaseService::SETTING_IDS],
            ['value' => json_encode($orderedIds)]
        );
        Setting::updateOrCreate(
            ['key' => PopularShowcaseService::SETTING_SLUGS],
            ['value' => json_encode($orderedSlugs)]
        );

        GuestPageCache::flushAll();
    }

    public function down(): void
    {
        // Preserves mixed own-and-curated homepage showcase selection.
    }
};
