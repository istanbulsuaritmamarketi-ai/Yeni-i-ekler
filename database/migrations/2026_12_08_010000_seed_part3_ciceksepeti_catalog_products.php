<?php

use Database\Seeders\Part3CiceksepetiCatalogSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        app(Part3CiceksepetiCatalogSeeder::class)->run();
    }

    public function down(): void
    {
        // Idempotent catalog seeding preserves live orders and manually curated edits on rollback.
    }
};
