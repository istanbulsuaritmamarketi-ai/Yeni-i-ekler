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
}
