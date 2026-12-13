<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Setting;
use App\Services\ImageOptimizerService;
use App\Services\NetgsmWhatsappService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class SettingController extends Controller
{
    public function index()
    {
        $settings = Setting::all()->pluck('value', 'key')->toArray();
        $categories = Category::where('is_active', true)->orderBy('name')->get();
        $coupons = Coupon::orderBy('code')->get();

        return view('admin.settings.index', compact('settings', 'categories', 'coupons'));
    }

    public function store(Request $request)
    {
        $data = $request->except('_token');

        // Handle File Uploads (Logo, Favicon, OG Image - Otomatik Optimize Edilir)
        $fileKeys = ['logo', 'favicon', 'og_image'];
        foreach ($fileKeys as $fileKey) {
            if ($request->hasFile($fileKey)) {
                $maxWidth = ($fileKey === 'favicon') ? 256 : 1200;
                $maxHeight = ($fileKey === 'favicon') ? 256 : 1200;
                $path = ImageOptimizerService::optimizeAndStore($request->file($fileKey), 'settings', $maxWidth, $maxHeight, 90);
                Setting::updateOrCreate(['key' => $fileKey], ['value' => $path]);
                unset($data[$fileKey]);
            }
        }

        foreach ($data as $key => $value) {
            if (! in_array($key, $fileKeys)) {
                Setting::updateOrCreate(
                    ['key' => $key],
                    ['value' => is_string($value) ? trim($value) : $value]
                );
            }
        }

        if (! empty($data['netgsm_wp_username'])) {
            Cache::forget('netgsm.auth_v3.' . md5(trim((string) $data['netgsm_wp_username'])));
        }

        return redirect()->back()->with('success', 'Ayarlar ve SEO yapılandırması başarıyla güncellendi.');
    }

    /**
     * Netgsm WhatsApp API ayarlarını canlı test mesajı ile doğrular.
     */
    public function testNetgsmWhatsapp(Request $request, NetgsmWhatsappService $whatsapp)
    {
        $request->validate([
            'phone' => 'nullable|string|max:30',
            'template' => 'nullable|string|max:120',
        ]);

        $targetPhone = $request->input('phone')
            ?: ($whatsapp->adminNotifyPhone() ?: Setting::get('whatsapp'));

        if (! $targetPhone) {
            return response()->json([
                'ok' => false,
                'message' => 'Test için geçerli bir alıcı numarası girin veya Yönetici / WhatsApp Hattı numarasını kaydedin.',
            ], 422);
        }

        $brandName = Setting::get('site_name', config('app.name', 'TazeBuketler.com'));
        $template = trim((string) $request->input('template', ''));

        if ($template !== '') {
            $trackUrl = route('order.track', ['order_number' => 'TEST-1042']);
            $params = match ($template) {
                trim((string) Setting::get('netgsm_wp_tpl_order', '')) => ['Test Müşteri', 'TEST-1042', 'Kadıköy', $trackUrl],
                trim((string) Setting::get('netgsm_wp_tpl_courier', '')) => ['Test Müşteri', 'TEST-1042', 'Test Alıcı', $trackUrl],
                trim((string) Setting::get('netgsm_wp_tpl_photo', '')) => ['Test Müşteri', 'TEST-1042', $trackUrl],
                trim((string) Setting::get('netgsm_wp_tpl_delivered', '')) => ['Test Müşteri', 'TEST-1042', 'Test Alıcı'],
                default => [$brandName, 'TEST-123'],
            };
            $result = $whatsapp->sendTemplate($targetPhone, $template, $params);
        } else {
            $result = $whatsapp->sendText(
                $targetPhone,
                "🌸 {$brandName} Netgsm WhatsApp API test mesajı başarıyla ulaştı! (" . now()->format('d.m.Y H:i') . ')'
            );
        }

        $debugJson = isset($result['body'])
            ? (is_string($result['body']) ? $result['body'] : json_encode($result['body'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES))
            : null;

        if ($result['ok']) {
            $idNote = ! empty($result['id']) ? " (Netgsm Mesaj ID: {$result['id']})" : '';

            return response()->json([
                'ok' => true,
                'message' => 'Test mesajı Netgsm tarafından kabul edildi' . $idNote . '!',
                'debug' => $debugJson,
                'details' => $result,
            ]);
        }

        return response()->json([
            'ok' => false,
            'message' => 'Netgsm API yanıtı başarısız: ' . ($result['error'] ?? 'Bilinmeyen hata'),
            'debug' => $debugJson,
            'details' => $result,
        ], 422);
    }

    /**
     * Google Gemini Video (Omni 1.2 Flash), 2D Sprite (Nano Banana) ve Ses/Müzik API bağlantısını doğrular.
     */
    public function testGeminiMediaApi(Request $request)
    {
        $request->validate([
            'gemini_api_key' => 'nullable|string|max:255',
        ]);

        $apiKey = trim((string) (
            $request->input('gemini_api_key')
            ?: Setting::get('gemini_api_key')
            ?: config('services.gemini.key', '')
        ));

        if ($apiKey === '') {
            return response()->json([
                'ok' => false,
                'message' => 'Henüz Google Gemini API Anahtarı girilmemiş. Google AI Studio\'dan aldığınız anahtarı kutuya yapıştırıp tekrar test edin.',
            ], 422);
        }

        try {
            $response = Http::withHeaders([
                'x-goog-api-key' => $apiKey,
                'Accept' => 'application/json',
            ])->timeout(15)->get('https://generativelanguage.googleapis.com/v1beta/models', [
                'pageSize' => 200,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'message' => 'Google Gemini API sunucusuna bağlanılamadı: ' . $e->getMessage(),
            ], 422);
        }

        if (! $response->successful()) {
            $errMsg = trim((string) data_get($response->json(), 'error.message', ''));
            if ($errMsg === '') {
                $errMsg = 'HTTP ' . $response->status();
            }
            $errMsg = str_replace($apiKey, '[REDACTED]', $errMsg);

            return response()->json([
                'ok' => false,
                'message' => 'Gemini API anahtarı doğrulanamadı: ' . $errMsg,
            ], 422);
        }

        $modelIds = collect(data_get($response->json(), 'models', []))
            ->pluck('name')
            ->filter()
            ->map(fn ($name) => str_replace('models/', '', (string) $name))
            ->values();

        $hasOmniVideo = $modelIds->contains(fn ($m) => str_contains($m, 'gemini-omni') || str_contains($m, 'veo'));
        $hasNanoBanana = $modelIds->contains(fn ($m) => str_contains($m, 'nano-banana') || str_contains($m, 'pro-image') || str_contains($m, 'flash-image'));
        $hasLyria = $modelIds->contains(fn ($m) => str_contains($m, 'lyria'));
        $hasTts = $modelIds->contains(fn ($m) => str_contains($m, 'tts'));
        $hasGemini4 = $modelIds->contains(fn ($m) => str_contains($m, 'gemini-4'));

        $note = $hasOmniVideo
            ? '2D Pixel & Omni Video üretimi için tüm medya modelleri hazır!'
            : 'API anahtarı geçerli! Not: Video (Omni 1.2 Flash) & Nano Banana 3 için Google AI Studio hesabınızda faturalandırmanın (Paid Tier) açık olması gerekir.';

        return response()->json([
            'ok' => true,
            'message' => 'Google Gemini API bağlantısı doğrulandı (' . $modelIds->count() . ' model görüldü). ' . $note,
            'models_count' => $modelIds->count(),
            'capabilities' => [
                'video_omni' => $hasOmniVideo,
                'image_nano_banana' => $hasNanoBanana,
                'music_lyria' => $hasLyria,
                'tts' => $hasTts,
                'text_gemini4' => $hasGemini4,
            ],
        ]);
    }
}
