<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('products')) {
            Schema::table('products', function (Blueprint $table): void {
                if (! Schema::hasColumn('products', 'show_in_merchant')) {
                    $table->boolean('show_in_merchant')->default(true)->after('is_active');
                }
                if (! Schema::hasColumn('products', 'merchant_title')) {
                    $table->string('merchant_title', 150)->nullable()->after('seo_description');
                }
                if (! Schema::hasColumn('products', 'merchant_category')) {
                    $table->string('merchant_category', 255)->nullable()->after('merchant_title');
                }
                if (! Schema::hasColumn('products', 'merchant_custom_label')) {
                    $table->string('merchant_custom_label', 100)->nullable()->after('merchant_category');
                }
            });
        }

        if (Schema::hasTable('orders')) {
            Schema::table('orders', function (Blueprint $table): void {
                if (! Schema::hasColumn('orders', 'gclid')) {
                    $table->string('gclid', 255)->nullable()->after('utm_content');
                }
                if (! Schema::hasColumn('orders', 'utm_term')) {
                    $table->string('utm_term', 255)->nullable()->after('gclid');
                }
                if (! Schema::hasColumn('orders', 'landing_channel')) {
                    $table->string('landing_channel', 40)->nullable()->after('utm_term');
                }
            });
        }

        if (! Schema::hasTable('site_analytics_events')) {
            Schema::create('site_analytics_events', function (Blueprint $table): void {
                $table->id();
                $table->string('visitor_id', 64)->index();
                $table->string('session_key', 64)->index();
                $table->string('event_type', 32)->index();
                $table->string('channel', 32)->default('direct')->index();
                $table->string('path', 255)->index();
                $table->string('page_title', 255)->nullable();
                $table->string('referrer_host', 191)->nullable();
                $table->string('utm_source', 120)->nullable();
                $table->string('utm_medium', 120)->nullable();
                $table->string('utm_campaign', 160)->nullable();
                $table->string('utm_content', 160)->nullable();
                $table->string('utm_term', 160)->nullable();
                $table->string('gclid', 191)->nullable()->index();
                $table->unsignedBigInteger('product_id')->nullable()->index();
                $table->string('order_number', 64)->nullable()->index();
                $table->decimal('value', 10, 2)->nullable();
                $table->string('device_type', 20)->default('desktop');
                $table->string('ip_hash', 64)->nullable()->index();
                $table->string('user_agent', 255)->nullable();
                $table->boolean('is_bot')->default(false);
                $table->timestamp('created_at')->useCurrent()->index();
            });
        }

        if (! Schema::hasTable('ad_spend_logs')) {
            Schema::create('ad_spend_logs', function (Blueprint $table): void {
                $table->id();
                $table->date('spend_date')->index();
                $table->string('platform', 40)->default('google_ads');
                $table->string('campaign_name', 160)->nullable();
                $table->decimal('amount', 10, 2)->default(0);
                $table->unsignedInteger('clicks_reported')->nullable();
                $table->string('notes', 255)->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ad_spend_logs');
        Schema::dropIfExists('site_analytics_events');

        if (Schema::hasTable('orders')) {
            Schema::table('orders', function (Blueprint $table): void {
                foreach (['gclid', 'utm_term', 'landing_channel'] as $col) {
                    if (Schema::hasColumn('orders', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('products')) {
            Schema::table('products', function (Blueprint $table): void {
                foreach (['show_in_merchant', 'merchant_title', 'merchant_category', 'merchant_custom_label'] as $col) {
                    if (Schema::hasColumn('products', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
