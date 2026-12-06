<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('categories')) {
            return;
        }

        Schema::table('categories', function (Blueprint $table) {
            if (! Schema::hasColumn('categories', 'show_in_header')) {
                $table->boolean('show_in_header')->default(true)->after('is_active');
            }
            if (! Schema::hasColumn('categories', 'show_in_quick_bar')) {
                $table->boolean('show_in_quick_bar')->default(true)->after('show_in_header');
            }
            if (! Schema::hasColumn('categories', 'auto_keywords')) {
                $table->text('auto_keywords')->nullable()->after('description');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('categories')) {
            return;
        }

        Schema::table('categories', function (Blueprint $table) {
            $cols = array_filter(['show_in_header', 'show_in_quick_bar', 'auto_keywords'], fn ($c) => Schema::hasColumn('categories', $c));
            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
