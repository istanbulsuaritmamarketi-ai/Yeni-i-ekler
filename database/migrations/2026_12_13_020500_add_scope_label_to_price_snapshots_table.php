<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('price_snapshots')) {
            return;
        }

        Schema::table('price_snapshots', function (Blueprint $table) {
            if (! Schema::hasColumn('price_snapshots', 'scope_label')) {
                $table->string('scope_label', 180)->nullable();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('price_snapshots')) {
            return;
        }

        Schema::table('price_snapshots', function (Blueprint $table) {
            if (Schema::hasColumn('price_snapshots', 'scope_label')) {
                $table->dropColumn('scope_label');
            }
        });
    }
};
