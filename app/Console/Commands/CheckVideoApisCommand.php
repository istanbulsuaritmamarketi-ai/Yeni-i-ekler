<?php

namespace App\Console\Commands;

use App\Models\Setting;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class CheckVideoApisCommand extends Command
{
    protected $signature = 'media:check-apis';

    protected $description = '2D Pixel Art ve video üretimi için Gemini Video API, Nano Banana, Google GenAI SDK ve FFmpeg hazırlığını denetler.';

    public function handle(): int
    {
        $this->info('=== TazeBuketler Video & 2D Pixel Art API Denetimi ===');

        $dbKey = trim((string) Setting::get('gemini_api_key', ''));
        $envKey = trim((string) config('services.gemini.key', ''));
        $apiKey = $dbKey !== '' ? $dbKey : $envKey;
        $source = $dbKey !== '' ? 'Veritabanı (/admin/settings)' : ($envKey !== '' ? '.env (GEMINI_API_KEY)' : 'Tanımlı değil');

        $this->line('• Gemini API Anahtarı: ' . ($apiKey !== '' ? "HAZIR ({$source})" : 'EKSİK (Admin Ayarları veya .env içine girilmeli)'));

        $sdkOut = $this->runProbe(['python', '-c', 'import google.genai as g; print(g.__version__)']);
        $this->line('• Python google-genai SDK: ' . ($sdkOut !== '' ? "v{$sdkOut} ✓" : 'Kurulu değil'));

        $ffmpegOut = $this->runProbe(['ffmpeg', '-version']);
        $firstFfmpeg = $ffmpegOut !== '' ? strtok($ffmpegOut, "\r\n") : '';
        $this->line('• FFmpeg / FFprobe: ' . ($firstFfmpeg !== '' ? "{$firstFfmpeg} ✓" : 'Sistem PATH içinde bulunamadı'));

        if ($apiKey === '') {
            $this->warn('Sonraki adım: Google AI Studio anahtarını /admin/settings#ai-api-section veya .env dosyasına (GEMINI_API_KEY=...) ekleyin.');

            return self::SUCCESS;
        }

        try {
            $res = Http::withHeaders([
                'x-goog-api-key' => $apiKey,
                'Accept' => 'application/json',
            ])->timeout(12)->get('https://generativelanguage.googleapis.com/v1beta/models', ['pageSize' => 200]);

            if (! $res->successful()) {
                $this->error('Gemini API Anahtarı Doğrulama Hatası: HTTP ' . $res->status());

                return self::FAILURE;
            }

            $names = collect(data_get($res->json(), 'models', []))
                ->pluck('name')
                ->map(fn ($n) => str_replace('models/', '', (string) $n));

            $omni = $names->contains(fn ($m) => str_contains($m, 'gemini-omni') || str_contains($m, 'veo'));
            $banana = $names->contains(fn ($m) => str_contains($m, 'nano-banana'));
            $lyria = $names->contains(fn ($m) => str_contains($m, 'lyria'));
            $tts = $names->contains(fn ($m) => str_contains($m, 'tts'));

            $this->info('• Canlı Gemini Model Erişimi (' . $names->count() . ' model):');
            $this->line('  - Omni Video (gemini-omni-1.2-flash): ' . ($omni ? 'AÇIK ✓' : 'Kısıtlı (Paid Tier gerekir)'));
            $this->line('  - Nano Banana (2D Pixel Sprite/Görsel): ' . ($banana ? 'AÇIK ✓' : 'Kısıtlı (Paid Tier gerekir)'));
            $this->line('  - Lyria Müzik & Flash TTS: ' . (($lyria || $tts) ? 'AÇIK ✓' : 'Kısıtlı'));
        } catch (\Throwable $e) {
            $this->error('Gemini API bağlantı hatası: ' . $e->getMessage());

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    private function runProbe(array $cmd): string
    {
        try {
            $proc = new \Symfony\Component\Process\Process($cmd);
            $proc->setTimeout(5);
            $proc->run();

            return $proc->isSuccessful() ? trim($proc->getOutput()) : '';
        } catch (\Throwable) {
            return '';
        }
    }
}
