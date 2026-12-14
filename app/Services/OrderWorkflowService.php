<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class OrderWorkflowService
{
    /**
     * Kanonik sipariş aşamaları ve durum metni eşlemeleri (KDS, Atölye, Sipariş Detay ve Takip ortak kaynağı).
     */
    public const STATUS_GROUPS = [
        'payment_pending' => ['Ödeme Bekliyor (PayTR)', 'Ödeme Bekliyor (Havale/EFT)'],
        'pending' => ['Sipariş alındı', 'Ödeme Alındı (Onaylandı)', 'Yeni Sipariş', 'pending'],
        'preparing' => ['Atölyede Hazırlanıyor', 'Hazırlanıyor', 'processing'],
        'photo_review' => ['Fotoğraf Onayında', 'Fotoğraf Onaylandı', 'Onaylandı'],
        'on_delivery' => ['Kuryede / Dağıtımda', 'Yolda', 'Dağıtımda', 'on_delivery', 'Kuryede'],
        'completed' => ['Teslim Edildi', 'Tamamlandı'],
        'cancelled' => ['İptal Edildi', 'İptal edildi', 'Ödeme Başarısız', 'cancelled'],
    ];

    public function __construct(
        private readonly NetgsmWhatsappService $whatsapp
    ) {
    }

    /**
     * Verilen ham durum metnini kanonik aşama anahtarına dönüştürür.
     */
    public static function resolveStage(?string $status): string
    {
        $normalized = mb_strtolower(trim((string) $status), 'UTF-8');
        if ($normalized === '') {
            return 'pending';
        }

        foreach (self::STATUS_GROUPS as $stage => $aliases) {
            foreach ($aliases as $alias) {
                if (mb_strtolower($alias, 'UTF-8') === $normalized) {
                    return $stage;
                }
            }
        }

        return match (true) {
            str_contains($normalized, 'ödeme bekliyor') => 'payment_pending',
            str_contains($normalized, 'hazırlan') || str_contains($normalized, 'processing') => 'preparing',
            str_contains($normalized, 'fotoğraf') || $normalized === 'onaylandı' => 'photo_review',
            str_contains($normalized, 'kurye') || str_contains($normalized, 'yolda') || str_contains($normalized, 'dağıtım') => 'on_delivery',
            str_contains($normalized, 'teslim') || str_contains($normalized, 'tamamland') => 'completed',
            str_contains($normalized, 'iptal') || str_contains($normalized, 'başarısız') => 'cancelled',
            default => 'pending',
        };
    }

    /**
     * Sipariş Detay (1-4 Adımlı Sihirbaz) ile Usta KDS arasındaki adım numarasını eşitler.
     */
    public static function wizardStepForOrder(Order $order): int
    {
        return match (self::resolveStage($order->status)) {
            'preparing' => 2,
            'photo_review' => 3,
            'on_delivery', 'completed' => 4,
            default => 1,
        };
    }

    /**
     * Verilen aşama için standart kullanıcı dostu durum adını döndürür.
     */
    public static function labelForStage(string $stage): string
    {
        return match ($stage) {
            'payment_pending' => 'Ödeme Bekliyor',
            'pending' => 'Sipariş Onaylı (Atölyeye Hazır)',
            'preparing' => 'Atölyede Hazırlanıyor',
            'photo_review' => 'Fotoğraf Onayında',
            'on_delivery' => 'Kuryede / Dağıtımda',
            'completed' => 'Teslim Edildi',
            'cancelled' => 'İptal / Başarısız',
            default => 'Sipariş Alındı',
        };
    }

    /**
     * KDS ve Web Sipariş Detay ekranından gelen tüm durum/alan güncellemelerini ortak yönetir.
     *
     * @param  array<string, mixed>  $extraData
     * @return array{ok: bool, status_code: int, message: string, order: Order, stage: string, kds_tab: string, wizard_step: int}
     */
    public function transitionStatus(
        Order $order,
        string $newStatus,
        array $extraData = [],
        bool $requirePhotoForReview = false
    ): array {
        $previousStatus = (string) $order->status;
        $previousPhoto = $order->preparation_photo ? (string) $order->preparation_photo : null;
        $targetStage = self::resolveStage($newStatus);

        if ($targetStage === 'photo_review' && $requirePhotoForReview && empty($order->preparation_photo)) {
            return [
                'ok' => false,
                'status_code' => 422,
                'message' => 'Hazır / Onay verebilmek için önce ürünün fotoğrafını çekmelisiniz.',
                'order' => $order,
                'stage' => self::resolveStage($previousStatus),
                'kds_tab' => self::resolveStage($previousStatus),
                'wizard_step' => self::wizardStepForOrder($order),
            ];
        }

        $data = array_merge($extraData, ['status' => $newStatus]);
        $data = $this->syncPaymentFields($order, $previousStatus, $newStatus, $data);

        $order->update($data);
        $freshOrder = $order->fresh();

        try {
            $this->whatsapp->dispatchTransition($freshOrder, $previousStatus, $previousPhoto, false);
        } catch (\Throwable) {
        }

        return [
            'ok' => true,
            'status_code' => 200,
            'message' => "Sipariş durumu '{$newStatus}' olarak güncellendi.",
            'order' => $freshOrder,
            'stage' => $targetStage,
            'kds_tab' => $this->nextKdsTabForStage($targetStage),
            'wizard_step' => self::wizardStepForOrder($freshOrder),
        ];
    }

    /**
     * KDS ve Web Sipariş Detay ekranından gelen hazırlık fotoğrafı yüklemelerini ortak yönetir.
     *
     * @return array{ok: bool, status_code: int, message: string, order: Order, photo_url: string, stage: string, kds_tab: string, wizard_step: int}
     */
    public function storePreparationPhoto(Order $order, UploadedFile $file, string $targetStatus = 'Fotoğraf Onayında'): array
    {
        $previousStatus = (string) $order->status;
        $previousPhoto = $order->preparation_photo ? (string) $order->preparation_photo : null;

        $path = $file->store('orders/preparation', 'public');

        $data = [
            'preparation_photo' => $path,
            'status' => $targetStatus,
        ];
        $data = $this->syncPaymentFields($order, $previousStatus, $targetStatus, $data);

        $order->update($data);
        $freshOrder = $order->fresh();
        $targetStage = self::resolveStage($targetStatus);

        try {
            $this->whatsapp->dispatchTransition($freshOrder, $previousStatus, $previousPhoto, true);
        } catch (\Throwable) {
        }

        return [
            'ok' => true,
            'status_code' => 200,
            'message' => '🌸 Atölye fotoğrafı başarıyla yüklendi ve durum güncellendi!',
            'order' => $freshOrder,
            'photo_url' => \App\Support\MediaUrl::resolve($path),
            'stage' => $targetStage,
            'kds_tab' => $this->nextKdsTabForStage($targetStage),
            'wizard_step' => self::wizardStepForOrder($freshOrder),
        ];
    }

    /**
     * Ödeme durumu ve zaman damgasını sipariş durumuyla tutarlı senkronize eder.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function syncPaymentFields(Order $order, string $previousStatus, string $newStatus, array $data): array
    {
        $isCod = in_array($order->payment_method, ['cash', 'cod', 'cash_on_delivery', 'kapida_odeme'], true);

        if (array_key_exists('payment_status', $data) && $data['payment_status'] !== null && $data['payment_status'] !== '') {
            if ($data['payment_status'] === 'paid') {
                $data['paid_at'] = $order->paid_at ?: now();
            } else {
                $data['paid_at'] = null;
            }

            return $data;
        }

        unset($data['payment_status']);

        if (in_array($newStatus, self::STATUS_GROUPS['payment_pending'], true)) {
            $data['payment_status'] = 'pending';
            $data['paid_at'] = null;
        } elseif (in_array($newStatus, ['Ödeme Başarısız', 'payment_failed'], true)) {
            $data['payment_status'] = 'failed';
            $data['paid_at'] = null;
        } elseif (
            ! $isCod
            && in_array($newStatus, [
                'Ödeme Alındı (Onaylandı)',
                'Atölyede Hazırlanıyor',
                'Fotoğraf Onayında',
                'Kuryede / Dağıtımda',
                'Teslim Edildi',
                'Tamamlandı',
            ], true)
            && (
                in_array($previousStatus, self::STATUS_GROUPS['payment_pending'], true)
                || $previousStatus === 'Ödeme Başarısız'
                || $newStatus === 'Ödeme Alındı (Onaylandı)'
            )
            && in_array($order->payment_status, ['pending', 'failed', null], true)
        ) {
            $data['payment_status'] = 'paid';
            $data['paid_at'] = $order->paid_at ?: now();
        }

        return $data;
    }

    private function nextKdsTabForStage(string $stage): string
    {
        return match ($stage) {
            'payment_pending' => 'payment_pending',
            'pending' => 'pending',
            'preparing' => 'preparing',
            'photo_review' => 'photo_review',
            'on_delivery' => 'on_delivery',
            'completed' => 'active',
            default => 'active',
        };
    }
}
