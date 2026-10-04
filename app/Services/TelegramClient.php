<?php

namespace App\Services;

use App\Models\TelegramSetting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Telegram Bot API wrapper.
 *
 * Every failure is returned as a plain-language explanation plus a stored
 * status, never a raw API error, so the settings screen can tell a beginner
 * exactly what to fix.
 */
class TelegramClient
{
    private function baseUrl(): string
    {
        return rtrim((string) config('services.telegram.api_base'), '/');
    }

    private function timeout(): int
    {
        return (int) config('services.telegram.timeout', 10);
    }

    /**
     * Verify the token and deliver a test message.
     *
     * @return array{ok: bool, status: string, message: string, username: string|null}
     */
    public function sendTest(TelegramSetting $setting): array
    {
        $token = $setting->bot_token;

        if (blank($token)) {
            return ['ok' => false, 'status' => 'missing_token',
                'message' => 'Bot token belum diisi.', 'username' => null];
        }

        // getMe validates the token without sending anything.
        $me = $this->call($token, 'getMe');

        if (! $me['ok']) {
            return $me + ['username' => null];
        }

        $username = $me['username'] ?? null;

        if (blank($setting->chat_id)) {
            return [
                'ok' => false,
                'status' => 'chat_not_found',
                'message' => 'Token bot valid (@'.($username ?: 'bot').'), tapi Chat ID masih kosong. '
                    .'Kirim satu pesan ke bot kamu, lalu masukkan chat ID di bawah.',
                'username' => $username,
            ];
        }

        $sent = $this->call($token, 'sendMessage', [
            'chat_id'    => $setting->chat_id,
            'text'       => "✅ *Money Record* tersambung!\n\nNotifikasi pengingat hutang piutang akan dikirim ke sini.",
            'parse_mode' => 'Markdown',
        ]);

        if (! $sent['ok']) {
            return $sent + ['username' => $username];
        }

        return [
            'ok' => true,
            'status' => 'ok',
            'message' => 'Berhasil! Pesan tes sudah dikirim ke Telegram kamu.',
            'username' => $username,
        ];
    }

    /**
     * Send an arbitrary notification. Returns quietly on failure — reminders
     * must never break the scheduler.
     */
    public function notify(TelegramSetting $setting, string $text): bool
    {
        if (! $setting->isReady()) {
            return false;
        }

        $result = $this->call((string) $setting->bot_token, 'sendMessage', [
            'chat_id'    => $setting->chat_id,
            'text'       => $text,
            'parse_mode' => 'Markdown',
        ]);

        if (! $result['ok']) {
            Log::info('Pengiriman Telegram gagal.', [
                'user_id' => $setting->user_id,
                'status'  => $result['status'],
            ]);
        }

        return $result['ok'];
    }

    /**
     * One API call, normalised into our status vocabulary.
     *
     * @param  array<string, mixed>  $payload
     * @return array{ok: bool, status: string, message: string}
     */
    private function call(string $token, string $method, array $payload = []): array
    {
        try {
            $response = Http::timeout($this->timeout())
                ->asJson()
                ->post($this->baseUrl().'/bot'.$token.'/'.$method, $payload);
        } catch (ConnectionException) {
            return ['ok' => false, 'status' => 'network_error',
                'message' => 'Tidak bisa menghubungi server Telegram. Cek koneksi internet kamu.'];
        }

        if ($response->successful()) {
            return ['ok' => true, 'status' => 'ok', 'message' => 'Berhasil.'] + $response->json();
        }

        $description = mb_strtolower((string) $response->json('description', ''));

        return [
            'ok' => false,
            'status' => match (true) {
                str_contains($description, 'unauthorized') => 'invalid_token',
                str_contains($description, 'chat not found') => 'chat_not_found',
                default => 'network_error',
            },
            'message' => match (true) {
                str_contains($description, 'unauthorized')
                    => 'Bot token tidak valid. Pastikan kamu menyalin token lengkap dari @BotFather '
                        .'(tanpa spasi atau teks tambahan).',
                str_contains($description, 'chat not found')
                    => 'Chat ID tidak ditemukan. Kirim satu pesan dulu ke bot kamu, lalu salin Chat ID '
                        .'dari URL browser.',
                default => 'Telegram menolak permintaan. Periksa token dan Chat ID kamu.',
            },
        ];
    }
}
