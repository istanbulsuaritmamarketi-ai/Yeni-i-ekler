<?php

use App\Models\Page;
use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        Setting::updateOrCreate(
            ['key' => 'havale_active'],
            ['value' => '0']
        );

        $contractPage = Page::where('slug', 'mesafeli-satis-sozlesmesi')->first();
        if ($contractPage) {
            $updated = str_replace(
                'ile kredi/banka kartı veya Havale/EFT seçenekleriyle gerçekleştirilir.',
                'üzerinden 3D Secure korumalı kredi veya banka kartı seçenekleriyle gerçekleştirilir.',
                (string) $contractPage->content
            );
            $updated = str_ireplace(
                ' veya Havale/EFT',
                '',
                $updated
            );
            if ($updated !== (string) $contractPage->content) {
                $contractPage->update(['content' => $updated]);
            }
        }
    }

    public function down(): void
    {
        // Preserves PayTR-only payment state cleanly.
    }
};
