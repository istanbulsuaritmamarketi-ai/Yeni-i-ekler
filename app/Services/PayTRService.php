<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PayTRService
{
    protected array $settings;

    protected string $merchantId;

    protected string $merchantKey;

    protected string $merchantSalt;

    protected bool $isTest;

    public function __construct()
    {
        $dbSettings = Setting::all()->pluck('value', 'key')->toArray();
        $this->settings = $dbSettings;

        $this->merchantId = trim((string) ($dbSettings['paytr_merchant_id'] ?? '')) ?: (string) config('services.paytr.merchant_id', '');
        $this->merchantKey = trim((string) ($dbSettings['paytr_merchant_key'] ?? '')) ?: (string) config('services.paytr.merchant_key', '');
        $this->merchantSalt = trim((string) ($dbSettings['paytr_merchant_salt'] ?? '')) ?: (string) config('services.paytr.merchant_salt', '');

        $testSetting = array_key_exists('paytr_test_mode', $dbSettings)
            ? $dbSettings['paytr_test_mode']
            : config('services.paytr.test_mode', '1');
        $this->isTest = (string) $testSetting === '1';
    }

    /**
     * PayTR aktif mi kontrol et
     */
    public function isEnabled(): bool
    {
        $active = ($this->settings['paytr_active'] ?? '0') == '1' || ! empty(config('services.paytr.merchant_id'));

        return $active && ! empty($this->merchantId) && ! empty($this->merchantKey) && ! empty($this->merchantSalt);
    }

    /**
     * PayTR Güvenli Ödeme Token'ı ve Yönlendirme URL'si Oluştur
     */
    public function createPaymentUrl(Order $order, array $cart, string $userIp): array
    {
        if (empty($this->merchantId) || empty($this->merchantKey) || empty($this->merchantSalt)) {
            return [
                'status' => 'failed',
                'reason' => 'PayTR entegrasyon anahtarları (Merchant ID, Key veya Salt) henüz tanımlanmamış.',
            ];
        }

        $appHost = parse_url(config('app.url', 'https://tazebuketler.com'), PHP_URL_HOST) ?: 'tazebuketler.com';
        if (str_ends_with($appHost, '.test') || $appHost === 'localhost' || $appHost === '127.0.0.1') {
            $appHost = 'tazebuketler.com';
        }
        $customerEmail = trim((string) ($order->customer->email ?? ''));
        $email = filter_var($customerEmail, FILTER_VALIDATE_EMAIL)
            ? $customerEmail
            : ('musteri'.$order->id.'@'.$appHost);

        $paymentAmount = (int) round($order->total_amount * 100); // Kuruş cinsinden (örn: 9500 TL -> 950000)
        $userName = $order->customer_name ?: 'Değerli Müşteri';
        $userAddress = $order->address ?: 'İstanbul';
        $userPhone = preg_replace('/[^0-9]/', '', (string) $order->customer_phone) ?: '05555555555';
        $merchantOid = preg_replace('/[^a-zA-Z0-9]/', '', (string) $order->order_number);

        // Sepet İçeriğini PayTR formatında hazırla
        $basketItems = [];
        $basketSum = 0.0;
        foreach ($cart as $item) {
            $unit = round((float) $item['price'], 2);
            $qty = max(1, (int) $item['quantity']);
            $basketItems[] = [
                $item['name'],
                number_format($unit, 2, '.', ''),
                $qty,
            ];
            $basketSum += $unit * $qty;
        }
        if ((float) ($order->region_shipping_fee ?? 0) > 0) {
            $rFee = round((float) $order->region_shipping_fee, 2);
            $basketItems[] = [
                'Bölge Gönderim Ücreti (' . ($order->recipient_district ?: 'İstanbul') . ')',
                number_format($rFee, 2, '.', ''),
                1,
            ];
            $basketSum += $rFee;
        }
        if ($order->delivery_fee > 0) {
            $fee = round((float) $order->delivery_fee, 2);
            $basketItems[] = [
                'Hızlı Kurye / Teslimat Hizmeti',
                number_format($fee, 2, '.', ''),
                1,
            ];
            $basketSum += $fee;
        }
        if (empty($basketItems) || abs($basketSum - (float) $order->total_amount) > 0.05) {
            $basketItems = [[(config('app.name', 'TazeBuketler.com')).' Siparişi ('.$merchantOid.')', number_format((float) $order->total_amount, 2, '.', ''), 1]];
        }
        $userBasket = base64_encode(json_encode($basketItems));

        $merchantOkUrl = route('cart.success', $order->order_number);
        $merchantFailUrl = route('paytr.fail', $order->order_number);

        $configuredMax = trim((string) ($this->settings['paytr_max_installment'] ?? '12'));
        $noInstallment = $configuredMax === '0' ? 1 : 0; // 0: Taksit aktif, 1: Sadece tek çekim
        $maxInstallment = $configuredMax === '0' ? 0 : (int) $configuredMax;
        $currency = 'TL';
        $testMode = $this->isTest ? '1' : '0';

        // HMAC-SHA256 Token İmzası
        $hashStr = $this->merchantId.$userIp.$merchantOid.$email.$paymentAmount.$userBasket.$noInstallment.$maxInstallment.$currency.$testMode;
        $paytrToken = base64_encode(hash_hmac('sha256', $hashStr.$this->merchantSalt, $this->merchantKey, true));

        $postData = [
            'merchant_id' => $this->merchantId,
            'user_ip' => $userIp,
            'merchant_oid' => $merchantOid,
            'email' => $email,
            'payment_amount' => $paymentAmount,
            'paytr_token' => $paytrToken,
            'user_basket' => $userBasket,
            'debug_on' => $this->isTest ? 1 : 0,
            'no_installment' => $noInstallment,
            'max_installment' => $maxInstallment,
            'user_name' => $userName,
            'user_address' => $userAddress,
            'user_phone' => $userPhone,
            'merchant_ok_url' => $merchantOkUrl,
            'merchant_fail_url' => $merchantFailUrl,
            'timeout_limit' => 30, // 30 dakika
            'currency' => $currency,
            'test_mode' => $testMode,
        ];

        try {
            $response = Http::asForm()->timeout(20)->post('https://www.paytr.com/odeme/api/get-token', $postData);
            $result = $response->json();

            if (isset($result['status']) && $result['status'] === 'success') {
                return [
                    'status' => 'success',
                    'token' => $result['token'],
                    'payment_url' => 'https://www.paytr.com/odeme/guvenli/'.$result['token'],
                ];
            }

            Log::error('PayTR Token Alınamadı: '.($result['reason'] ?? 'Bilinmeyen Hata'), ['response' => $result, 'order_id' => $order->id]);

            return [
                'status' => 'failed',
                'reason' => $result['reason'] ?? 'PayTR token oluşturulamadı.',
            ];
        } catch (\Exception $e) {
            Log::error('PayTR İstek Hatası: '.$e->getMessage());

            return [
                'status' => 'failed',
                'reason' => 'PayTR sunucusuna bağlanırken hata oluştu: '.$e->getMessage(),
            ];
        }
    }

    /**
     * Webhook Bildiriminin (Callback) HMAC-SHA256 İmzasını Doğrula
     */
    public function verifyCallbackHash(string $merchantOid, string $status, string $totalAmount, string $receivedHash): bool
    {
        $expectedHash = base64_encode(hash_hmac('sha256', $merchantOid.$this->merchantSalt.$status.$totalAmount, $this->merchantKey, true));

        return hash_equals($expectedHash, $receivedHash);
    }
}
