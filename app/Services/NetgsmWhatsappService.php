<?php

namespace App\Services;

use App\Http\Controllers\Admin\WorkshopController;
use App\Models\Order;
use App\Models\Setting;
use App\Support\MediaUrl;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class NetgsmWhatsappService
{
    private ?array $settingsCache = null;

    /**
     * Veritabanı ayarlarını .env fallback'i ile okur.
     */
    private function setting(string $key, mixed $default = null): mixed
    {
        if ($this->settingsCache === null) {
            try {
                $this->settingsCache = Setting::all()->pluck('value', 'key')->toArray();
            } catch (\Throwable) {
                $this->settingsCache = [];
            }
        }

        if (array_key_exists($key, $this->settingsCache) && $this->settingsCache[$key] !== null && $this->settingsCache[$key] !== '') {
            return $this->settingsCache[$key];
        }

        return $default;
    }

    public function isEnabled(): bool
    {
        $val = $this->setting('netgsm_wp_enabled');
        if ($val === null) {
            return (bool) config('services.netgsm_whatsapp.enabled', false);
        }

        return in_array((string) $val, ['1', 'true', 'on', 'yes'], true);
    }

    public function isConfigured(): bool
    {
        $authType = $this->authType();
        $username = trim((string) $this->setting('netgsm_wp_username', config('services.netgsm_whatsapp.username', '')));
        $password = (string) $this->setting('netgsm_wp_password', config('services.netgsm_whatsapp.password', ''));
        $token = trim((string) $this->setting('netgsm_wp_token', config('services.netgsm_whatsapp.token', '')));

        if ($authType === 'bearer') {
            return $token !== '';
        }

        return ($username !== '' && $password !== '') || $token !== '';
    }

    public function authType(): string
    {
        $type = strtolower(trim((string) $this->setting('netgsm_wp_auth_type', config('services.netgsm_whatsapp.auth_type', 'basic'))));

        return in_array($type, ['basic', 'bearer', 'auth_v3'], true) ? $type : 'basic';
    }

    public function baseUrl(): string
    {
        $url = trim((string) $this->setting('netgsm_wp_base_url', config('services.netgsm_whatsapp.base_url', 'https://whatsappapi.netgsm.com.tr/v1/netgsm/whatsapp')));

        return rtrim($url ?: 'https://whatsappapi.netgsm.com.tr/v1/netgsm/whatsapp', '/');
    }

    public function senderNumber(): ?string
    {
        $raw = (string) $this->setting('netgsm_wp_from', config('services.netgsm_whatsapp.from', ''));

        return $this->formatPhone($raw);
    }

    public function adminNotifyPhone(): ?string
    {
        $raw = (string) $this->setting('netgsm_wp_admin_phone', config('services.netgsm_whatsapp.admin_phone', ''));

        return $this->formatPhone($raw);
    }

    /**
     * Telefon numarasını Netgsm WhatsApp formatına (905XXXXXXXXX) çevirir.
     */
    public function formatPhone(?string $raw): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $raw);
        if (! $digits) {
            return null;
        }

        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }

        if (strlen($digits) === 10 && str_starts_with($digits, '5')) {
            $digits = '90' . $digits;
        } elseif (strlen($digits) === 11 && str_starts_with($digits, '0')) {
            $digits = '9' . $digits;
        }

        return strlen($digits) >= 11 ? $digits : null;
    }

    /**
     * Netgsm kimlik doğrulama başlıklarını oluşturur (Basic / Bearer / Auth v3).
     */
    private function resolveAuthHeaders(): ?array
    {
        $authType = $this->authType();
        $username = trim((string) $this->setting('netgsm_wp_username', config('services.netgsm_whatsapp.username', '')));
        $password = (string) $this->setting('netgsm_wp_password', config('services.netgsm_whatsapp.password', ''));
        $token = trim((string) $this->setting('netgsm_wp_token', config('services.netgsm_whatsapp.token', '')));

        if ($authType === 'bearer' && $token !== '') {
            return ['Authorization' => 'Bearer ' . $token];
        }

        if ($authType === 'auth_v3' && $username !== '' && $password !== '') {
            $bearer = $this->fetchAuthV3Token($username, $password);
            if ($bearer) {
                return ['Authorization' => 'Bearer ' . $bearer];
            }
        }

        if ($username !== '' && $password !== '') {
            return ['Authorization' => 'Basic ' . base64_encode($username . ':' . $password)];
        }

        if ($token !== '') {
            return ['Authorization' => 'Bearer ' . $token];
        }

        return null;
    }

    private function fetchAuthV3Token(string $username, string $password): ?string
    {
        $cacheKey = 'netgsm.auth_v3.' . md5($username);

        return Cache::remember($cacheKey, now()->addMinutes(50), function () use ($username, $password) {
            try {
                $resp = Http::timeout(10)
                    ->acceptJson()
                    ->post('https://ext-api.netgsm.com.tr/auth/v3/token', [
                        'username' => $username,
                        'password' => $password,
                    ]);

                if ($resp->successful()) {
                    return $resp->json('access_token') ?: $resp->json('token');
                }
            } catch (\Throwable $e) {
                Log::warning('Netgsm Auth v3 token alınamadı: ' . $e->getMessage());
            }

            return null;
        });
    }

    /**
     * Netgsm WhatsApp API üzerinden düz metin mesajı gönderir.
     */
    public function sendText(string $rawPhone, string $text): array
    {
        $to = $this->formatPhone($rawPhone);
        if (! $to) {
            return ['ok' => false, 'status' => null, 'error' => 'Geçersiz alıcı telefon numarası.'];
        }

        $headers = $this->resolveAuthHeaders();
        if (! $headers) {
            return ['ok' => false, 'status' => null, 'error' => 'Netgsm kullanıcı adı/şifre veya API token tanımlı değil.'];
        }

        $payload = [
            'to' => $to,
            'text' => $text,
        ];
        if ($from = $this->senderNumber()) {
            $payload['from'] = $from;
        }

        try {
            $resp = Http::timeout(12)
                ->withHeaders($headers)
                ->acceptJson()
                ->post($this->baseUrl() . '/messages/text', $payload);

            return $this->parseApiResponse($resp, 'Netgsm WhatsApp metin gönderimi', ['to' => $to]);
        } catch (\Throwable $e) {
            Log::warning('Netgsm WhatsApp bağlantı hatası: ' . $e->getMessage());

            return ['ok' => false, 'status' => null, 'error' => $e->getMessage()];
        }
    }

    /**
     * Meta onaylı Netgsm WhatsApp şablon mesajı gönderir (/messages/template).
     *
     * @param  array<int, string>  $parameters
     */
    public function sendTemplate(string $rawPhone, string $templateName, array $parameters = [], string $language = 'tr'): array
    {
        $to = $this->formatPhone($rawPhone);
        $templateName = trim($templateName);
        if (! $to || $templateName === '') {
            return ['ok' => false, 'status' => null, 'error' => 'Telefon veya şablon adı eksik.'];
        }

        $headers = $this->resolveAuthHeaders();
        if (! $headers) {
            return ['ok' => false, 'status' => null, 'error' => 'Netgsm kimlik bilgileri eksik.'];
        }

        $bodyParams = array_map(fn ($value) => [
            'type' => 'text',
            'text' => (string) $value,
        ], array_values($parameters));

        $payload = [
            'to' => $to,
            'template' => $templateName,
            'language' => $language,
        ];

        if (! empty($bodyParams)) {
            $payload['components'] = [
                [
                    'type' => 'body',
                    'parameters' => $bodyParams,
                ],
            ];
        }

        if ($from = $this->senderNumber()) {
            $payload['from'] = $from;
        }

        try {
            $resp = Http::timeout(12)
                ->withHeaders($headers)
                ->acceptJson()
                ->post($this->baseUrl() . '/messages/template', $payload);

            return $this->parseApiResponse($resp, 'Netgsm WhatsApp şablon gönderimi', [
                'to' => $to,
                'template' => $templateName,
            ]);
        } catch (\Throwable $e) {
            Log::warning('Netgsm WhatsApp şablon bağlantı hatası: ' . $e->getMessage());

            return ['ok' => false, 'status' => null, 'error' => $e->getMessage()];
        }
    }

    /**
     * Netgsm WhatsApp API üzerinden görsel mesajı gönderir (/messages/image).
     */
    public function sendImage(string $rawPhone, string $storageOrRelativePath, string $caption = ''): array
    {
        $to = $this->formatPhone($rawPhone);
        if (! $to) {
            return ['ok' => false, 'status' => null, 'error' => 'Geçersiz alıcı telefon numarası.'];
        }

        $headers = $this->resolveAuthHeaders();
        if (! $headers) {
            return ['ok' => false, 'status' => null, 'error' => 'Netgsm kimlik bilgileri eksik.'];
        }

        $from = $this->senderNumber();
        $cleanPath = ltrim(str_replace('\\', '/', $storageOrRelativePath), '/');

        try {
            if ($cleanPath !== '' && Storage::disk('public')->exists($cleanPath)) {
                $req = Http::timeout(15)->withHeaders($headers)->asMultipart();
                $fields = [
                    'to' => $to,
                    'caption' => $caption,
                ];
                if ($from) {
                    $fields['from'] = $from;
                }

                $resp = $req->attach(
                    'file',
                    Storage::disk('public')->get($cleanPath),
                    basename($cleanPath)
                )->post($this->baseUrl() . '/messages/image', $fields);
            } else {
                $payload = [
                    'to' => $to,
                    'image' => [
                        'link' => MediaUrl::resolve($storageOrRelativePath),
                        'caption' => $caption,
                    ],
                ];
                if ($from) {
                    $payload['from'] = $from;
                }
                $resp = Http::timeout(12)
                    ->withHeaders($headers)
                    ->acceptJson()
                    ->post($this->baseUrl() . '/messages/image', $payload);
            }

            return $this->parseApiResponse($resp, 'Netgsm WhatsApp görsel gönderimi', ['to' => $to]);
        } catch (\Throwable $e) {
            Log::warning('Netgsm WhatsApp görsel gönderimi hatası: ' . $e->getMessage());

            return ['ok' => false, 'status' => null, 'error' => $e->getMessage()];
        }
    }

    /**
     * Netgsm API HTTP ve JSON gövde yanıtını tek merkezden çözümler.
     *
     * @param  array<string, mixed>  $logContext
     * @return array<string, mixed>
     */
    private function parseApiResponse(Response $resp, string $context, array $logContext = []): array
    {
        $json = $resp->json();
        $rawBody = trim((string) $resp->body());
        $logicalError = is_array($json) && (
            ($json['status'] ?? null) === false
            || ($json['ok'] ?? null) === false
            || ($json['success'] ?? null) === false
        );

        $ok = $resp->successful() && ! $logicalError;

        $detailMsg = null;
        if (is_array($json)) {
            $rawMsg = $json['messages'] ?? $json['message'] ?? $json['error'] ?? $json['detail'] ?? ($json['data']['message'] ?? null);
            if (is_scalar($rawMsg) && trim((string) $rawMsg) !== '') {
                $detailMsg = trim((string) $rawMsg);
            } elseif (is_array($rawMsg) && ! empty($rawMsg)) {
                $detailMsg = json_encode($rawMsg, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            }
        } elseif ($rawBody !== '' && ! $ok) {
            $detailMsg = mb_substr($rawBody, 0, 220);
        }

        $messageId = is_array($json)
            ? ($json['data']['id'] ?? $json['id'] ?? $json['messageId'] ?? null)
            : null;

        if (! $ok) {
            Log::warning($context . ' başarısız', array_merge($logContext, [
                'status' => $resp->status(),
                'body' => $rawBody,
            ]));
        }

        return [
            'ok' => $ok,
            'status' => $resp->status(),
            'id' => is_scalar($messageId) ? (string) $messageId : null,
            'body' => is_array($json) ? $json : $rawBody,
            'error' => $ok ? null : ('HTTP ' . $resp->status() . ($detailMsg ? (' — ' . $detailMsg) : '')),
        ];
    }

    /**
     * Yeni sipariş düştüğünde Yönetici/Atölyeye ve/veya Müşteriye bildirim gönderir (sipariş başına en fazla 1 kez).
     */
    public function notifyOrderCreated(Order $order): void
    {
        if (! $this->isEnabled() || ! $this->isConfigured()) {
            return;
        }

        if (! $this->claimOnce($order, 'created')) {
            return;
        }

        $trackUrl = route('order.track', ['order_number' => $order->order_number]);
        $district = $order->recipient_district ?: ($order->region->name ?? 'İstanbul');
        $amount = number_format((float) $order->total_amount, 0, ',', '.');
        $recipient = $order->recipient_name ?: $order->customer_name;
        $brandName = $this->setting('site_name', config('app.name', 'TazeBuketler.com'));

        if ($this->shouldNotify('netgsm_wp_notify_admin_order', true)) {
            $adminPhone = $this->adminNotifyPhone();
            if ($adminPhone) {
                $adminMsg = "🌸 *Yeni Çiçek Siparişi Geldi!*\n"
                    . "• Sipariş No: *#{$order->order_number}*\n"
                    . "• Alıcı: {$recipient} ({$district})\n"
                    . "• Teslimat: " . ($order->delivery_date ?: 'Bugün') . ' • ' . ($order->delivery_time_slot ?: 'Standart') . "\n"
                    . "• Tutar: ₺{$amount} ({$order->status})\n"
                    . "• Usta KDS: " . route('admin.workshop.craftsman', ['search' => $order->order_number]);
                $this->sendText($adminPhone, $adminMsg);
            }
        }

        if ($this->shouldNotify('netgsm_wp_notify_customer_order', true) && $order->customer_phone) {
            $template = trim((string) $this->setting('netgsm_wp_tpl_order', ''));
            if ($template !== '') {
                $this->sendTemplate($order->customer_phone, $template, [
                    $order->customer_name,
                    $order->order_number,
                    $district,
                    $trackUrl,
                ]);
            } else {
                $custMsg = "Merhaba {$order->customer_name}, *{$brandName}* siparişiniz (*#{$order->order_number}*) alınmıştır. 🌸\n"
                    . "Çiçeğiniz atölyemizde hazırlanıp kuryeye verilmeden önce fotoğrafı eklenecektir.\n"
                    . "Canlı takip linkiniz: {$trackUrl}";
                $this->sendText($order->customer_phone, $custMsg);
            }
        }
    }

    /**
     * Atölye fotoğrafı yüklendiğinde/onaylandığında müşteriye canlı fotoğraf / takip bildirimi gönderir.
     * Aynı sipariş ve aynı fotoğraf dosyası için mükerrer gönderimi engeller.
     */
    public function notifyPreparationPhoto(Order $order): void
    {
        if (! $this->isEnabled() || ! $this->isConfigured() || ! $order->customer_phone) {
            return;
        }

        if (! $this->shouldNotify('netgsm_wp_notify_customer_photo', true)) {
            return;
        }

        $photoKey = 'photo:' . ($order->preparation_photo ? md5((string) $order->preparation_photo) : 'none');
        if (! $this->claimOnce($order, $photoKey)) {
            return;
        }

        $trackUrl = route('order.track', ['order_number' => $order->order_number]);
        $brandName = $this->setting('site_name', config('app.name', 'TazeBuketler.com'));
        $template = trim((string) $this->setting('netgsm_wp_tpl_photo', ''));

        if ($template !== '') {
            $this->sendTemplate($order->customer_phone, $template, [
                $order->customer_name,
                $order->order_number,
                $trackUrl,
            ]);

            return;
        }

        $caption = "🌸 Merhaba {$order->customer_name}, *#{$order->order_number}* numaralı siparişiniz *{$brandName}* atölyesinde hazırlandı!\n"
            . "Fotoğrafı incelemek ve teslimatı takip etmek için: {$trackUrl}";

        if ($order->preparation_photo) {
            $imgRes = $this->sendImage($order->customer_phone, $order->preparation_photo, $caption);
            if ($imgRes['ok']) {
                return;
            }
        }

        $this->sendText($order->customer_phone, $caption);
    }

    /**
     * KDS ve Web Sipariş Detay üzerinden yapılan tüm geçişlerde Netgsm bildirimlerini tek merkezden ve tekrarsız yürütür.
     */
    public function dispatchTransition(
        Order $order,
        ?string $previousStatus = null,
        ?string $previousPhoto = null,
        bool $photoJustUploaded = false
    ): void {
        if (! $this->isEnabled() || ! $this->isConfigured()) {
            return;
        }

        $currStage = OrderWorkflowService::resolveStage((string) $order->status);

        if ($photoJustUploaded && ! in_array($currStage, ['preparing', 'payment_pending', 'pending', 'cancelled'], true)) {
            $this->notifyPreparationPhoto($order);
        }

        $this->notifyStatusChanged($order, $previousStatus);
    }

    /**
     * Sipariş durumu Kurye / Teslim / Onay aşamasına geçtiğinde bildirim gönderir.
     * Kanonik aşama aynıysa veya aynı aşama daha önce bildirildiyse döngüye girmez.
     */
    public function notifyStatusChanged(Order $order, ?string $previousStatus = null): void
    {
        if (! $this->isEnabled() || ! $this->isConfigured()) {
            return;
        }

        $current = (string) $order->status;
        if ($previousStatus !== null && $previousStatus === $current) {
            return;
        }

        $prevStage = $previousStatus !== null ? OrderWorkflowService::resolveStage($previousStatus) : null;
        $currStage = OrderWorkflowService::resolveStage($current);

        if ($prevStage !== null && $prevStage === $currStage) {
            return;
        }

        if ($prevStage === 'payment_pending' && $currStage === 'pending') {
            $this->notifyOrderCreated($order);

            return;
        }

        if ($currStage === 'photo_review' && $prevStage === 'preparing' && ! empty($order->preparation_photo)) {
            $this->notifyPreparationPhoto($order);

            return;
        }

        if (! $this->shouldNotify('netgsm_wp_notify_customer_status', true) || ! $order->customer_phone) {
            return;
        }

        $trackUrl = route('order.track', ['order_number' => $order->order_number]);
        $brandName = $this->setting('site_name', config('app.name', 'TazeBuketler.com'));

        if ($currStage === 'on_delivery') {
            if (! $this->claimOnce($order, 'stage:on_delivery')) {
                return;
            }

            $template = trim((string) $this->setting('netgsm_wp_tpl_courier', ''));
            if ($template !== '') {
                $this->sendTemplate($order->customer_phone, $template, [
                    $order->customer_name,
                    $order->order_number,
                    $order->recipient_name ?: $order->customer_name,
                    $trackUrl,
                ]);
            } else {
                $this->sendText(
                    $order->customer_phone,
                    "🛵 Merhaba {$order->customer_name}, *#{$order->order_number}* numaralı çiçeğiniz *kuryemize teslim edildi* ve yola çıktı! Takip: {$trackUrl}"
                );
            }
        } elseif ($currStage === 'completed') {
            if (! $this->claimOnce($order, 'stage:completed')) {
                return;
            }

            $template = trim((string) $this->setting('netgsm_wp_tpl_delivered', ''));
            if ($template !== '') {
                $this->sendTemplate($order->customer_phone, $template, [
                    $order->customer_name,
                    $order->order_number,
                    $order->recipient_name ?: $order->customer_name,
                ]);
            } else {
                $this->sendText(
                    $order->customer_phone,
                    "✅ Merhaba {$order->customer_name}, *#{$order->order_number}* numaralı çiçek siparişiniz alıcısına teslim edilmiştir. Bizi tercih ettiğiniz için teşekkür ederiz! — {$brandName}"
                );
            }
        }
    }

    /**
     * Bir sipariş için belirli bir Netgsm olayının yalnızca 1 kez gönderilmesini atomik olarak garanti eder.
     */
    private function claimOnce(Order $order, string $eventKey): bool
    {
        $key = 'netgsm:once:' . $order->id . ':' . $order->order_number . ':' . $eventKey;

        return Cache::add($key, true, now()->addDays(14));
    }

    private function shouldNotify(string $key, bool $default = true): bool
    {
        $val = $this->setting($key);
        if ($val === null) {
            return $default;
        }

        return in_array((string) $val, ['1', 'true', 'on', 'yes'], true);
    }
}
