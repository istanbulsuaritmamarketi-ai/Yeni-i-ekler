<?php

use App\Models\ProductImage;
use Database\Seeders\StudioLifestyleImagesSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        app(StudioLifestyleImagesSeeder::class)->run();
    }

    public function down(): void
    {
        ProductImage::where('image_path', 'like', 'studio-lifestyle/%')->delete();
    }
};
