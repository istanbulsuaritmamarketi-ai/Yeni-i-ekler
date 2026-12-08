<?php

use App\Models\Page;
use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('settings')) {
            $dummyPhones = ['', '0501 379 82 36', '0850 300 34 34', '0850 555 55 55', '0555 555 55 55'];
            $phone = trim((string) Setting::get('phone', ''));
            if (in_array($phone, $dummyPhones, true)) {
                Setting::set('phone', '+90 850 302 06 51');
            }

            $whatsapp = preg_replace('/\D+/', '', (string) Setting::get('whatsapp', ''));
            if ($whatsapp === '' || $whatsapp === '905555555555' || $whatsapp === '905013798236') {
                Setting::set('whatsapp', '908503020651');
            }

            $dummyEmails = ['', 'info@yigitdijital.com', 'destek@tazebuketler.com', 'destek@tazecicekler.com'];
            $email = trim((string) Setting::get('email', ''));
            if (in_array($email, $dummyEmails, true)) {
                Setting::set('email', 'tazebuketler@gmail.com');
            }

            $contactEmail = trim((string) Setting::get('contact_email', ''));
            if (in_array($contactEmail, $dummyEmails, true)) {
                Setting::set('contact_email', 'tazebuketler@gmail.com');
            }

            $whatsappNumber = trim((string) Setting::get('whatsapp_number', ''));
            if (in_array($whatsappNumber, $dummyPhones, true)) {
                Setting::set('whatsapp_number', '+90 850 302 06 51');
            }
        }

        if (Schema::hasTable('pages')) {
            $sellerFooter = '<h2>Satıcı &amp; İletişim Bilgileri</h2>'
                . '<p><strong>Unvan / Marka:</strong> TazeBuketler.com<br>'
                . '<strong>Telefon &amp; WhatsApp:</strong> +90 850 302 06 51<br>'
                . '<strong>E-Posta:</strong> tazebuketler@gmail.com</p>';

            foreach (['mesafeli-satis-sozlesmesi', 'teslimat-ve-iade-sartlari', 'kvkk-aydinlatma-metni'] as $slug) {
                $page = Page::where('slug', $slug)->first();
                if ($page && ! str_contains((string) $page->content, 'tazebuketler@gmail.com')) {
                    $page->update([
                        'content' => rtrim((string) $page->content) . "\n" . $sellerFooter,
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        // Kalıcı iletişim bilgileri geri alınmaz.
    }
};
