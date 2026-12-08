<?php

use App\Models\Page;
use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $officialCompany = 'Yunus Uzar — TazeBuketler.com';
        $officialAddress = 'Sultaniye Mah. Doğan Araslı Blv. No: 152 A, Esenyurt / İstanbul';
        $officialPhone = '+90 850 302 06 51';
        $officialWhatsapp = '908503020651';
        $officialEmail = 'tazebuketler@gmail.com';

        if (Schema::hasTable('settings')) {
            $dummyCompanies = ['', 'TazeBuketler.com', 'Taze Çiçekler Çiçekçilik A.Ş.', 'İstanbul Su Arıtma Marketi'];
            $company = trim((string) Setting::get('company_name', ''));
            if (in_array($company, $dummyCompanies, true) || str_contains($company, 'Su Arıtma')) {
                Setting::set('company_name', $officialCompany);
            }

            $address = trim((string) Setting::get('address', ''));
            if (
                $address === ''
                || str_contains($address, 'Bağdat Caddesi')
                || str_contains($address, 'Acıbadem Mah')
                || str_contains($address, 'Atatürk Cad')
            ) {
                Setting::set('address', $officialAddress);
            }

            Setting::set('phone', $officialPhone);
            Setting::set('whatsapp', $officialWhatsapp);
            Setting::set('whatsapp_number', $officialPhone);
            Setting::set('email', $officialEmail);
            Setting::set('contact_email', $officialEmail);
        }

        if (Schema::hasTable('pages')) {
            $officialBlock = "<h2>Satıcı ve Veri Sorumlusu Bilgileri</h2>\n"
                . '<p><strong>Unvan / Veri Sorumlusu:</strong> Yunus Uzar (TazeBuketler.com)<br>'
                . '<strong>Adres:</strong> ' . $officialAddress . '<br>'
                . '<strong>Telefon &amp; WhatsApp:</strong> ' . $officialPhone . '<br>'
                . '<strong>E-Posta:</strong> ' . $officialEmail . '</p>';

            foreach (['mesafeli-satis-sozlesmesi', 'teslimat-ve-iade-sartlari', 'kvkk-aydinlatma-metni', 'gizlilik-ve-cerez-politikasi'] as $slug) {
                $page = Page::where('slug', $slug)->first();
                if (! $page) {
                    continue;
                }

                $content = (string) $page->content;
                $cleaned = preg_replace('/<h2>Satıcı[^<]*<\/h2>\s*<p>.*?<\/p>/su', '', $content) ?? $content;
                $cleaned = rtrim($cleaned) . "\n" . $officialBlock;
                $page->update(['content' => $cleaned]);
            }
        }
    }

    public function down(): void
    {
        // Resmi işletme ve veri sorumlusu bilgileri geri alınmaz.
    }
};
