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
            if (! Schema::hasColumn('price_snapshots', 'direction')) {
                $table->string('direction', 20)->default('increase');
            }

            if (! Schema::hasColumn('price_snapshots', 'show_discount')) {
                $table->boolean('show_discount')->default(false);
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('price_snapshots')) {
            return;
        }

        Schema::table('price_snapshots', function (Blueprint $table) {
            $columns = [];
            if (Schema::hasColumn('price_snapshots', 'direction')) {
                $columns[] = 'direction';
            }
            if (Schema::hasColumn('price_snapshots', 'show_discount')) {
                $columns[] = 'show_discount';
            }
            if (! empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};
