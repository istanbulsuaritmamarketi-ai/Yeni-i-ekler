<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'payment_status')) {
                $table->string('payment_status', 32)->default('pending')->after('payment_method');
            }
            if (! Schema::hasColumn('orders', 'paid_at')) {
                $table->timestamp('paid_at')->nullable()->after('payment_status');
            }
        });

        // Mevcut geçmiş siparişlerin ödeme durumunu kanonik sipariş statüsüne göre senkronize et
        $orders = DB::table('orders')
            ->select(['id', 'status', 'payment_method', 'created_at'])
            ->get();

        foreach ($orders as $order) {
            $status = (string) ($order->status ?? '');
            $method = (string) ($order->payment_method ?? 'paytr');

            if (in_array($status, ['Ödeme Başarısız', 'payment_failed'], true)) {
                DB::table('orders')->where('id', $order->id)->update([
                    'payment_status' => 'failed',
                    'paid_at' => null,
                ]);
                continue;
            }

            if (
                in_array($status, ['Ödeme Bekliyor (PayTR)', 'Ödeme Bekliyor (Havale/EFT)', 'İptal Edildi', 'İptal edildi', 'cancelled'], true)
                || in_array($method, ['cash', 'cod', 'cash_on_delivery', 'kapida_odeme'], true)
            ) {
                DB::table('orders')->where('id', $order->id)->update([
                    'payment_status' => 'pending',
                    'paid_at' => null,
                ]);
                continue;
            }

            DB::table('orders')->where('id', $order->id)->update([
                'payment_status' => 'paid',
                'paid_at' => $order->created_at,
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (Schema::hasColumn('orders', 'paid_at')) {
                $table->dropColumn('paid_at');
            }
            if (Schema::hasColumn('orders', 'payment_status')) {
                $table->dropColumn('payment_status');
            }
        });
    }
};
