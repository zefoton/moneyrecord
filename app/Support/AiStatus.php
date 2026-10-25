<?php

namespace App\Support;

use App\Models\AiSetting;
use App\Models\AiProvider;

/**
 * Turns the AI provider's raw failure into something a non-technical person can
 * act on. Every state carries a `title` (what went wrong) and a `message`
 * (what to do next), so the UI never has to invent copy.
 */
final class AiStatus
{
    /**
     * @return array{enabled: bool, ready: bool, status: string, title: string, message: string, model_label: string}
     */
    public static function evaluate(?AiSetting $setting): array
    {
        if ($setting === null || ! $setting->enabled) {
            return self::disabled();
        }

        $provider = AiProvider::tryFrom((string) $setting->provider) ?? AiProvider::OpenAI;

        if ($provider->requiresApiKey() && blank($setting->api_key)) {
            return self::state(
                'missing_key',
                'API key belum diisi',
                'Buka Pengaturan AI lalu masukkan API key dari provider yang kamu pakai. '
                . 'Tanpa key, Money Record tidak bisa menghubungi model AI.',
            );
        }

        if (blank($setting->model)) {
            return self::state(
                'model_unavailable',
                'Model belum dipilih',
                'API key sudah tersimpan. Sekarang pilih model yang tersedia, '
                . 'lalu klik "Muat Daftar Model" untuk melihat model yang kompatibel.',
            );
        }

        // A stored failure is surfaced until the next successful check.
        if ($setting->status !== 'unknown' && $setting->status !== 'ok') {
            return self::fromStoredStatus($setting);
        }

        return self::state(
            'ok',
            'Siap digunakan',
            '',
            $setting->model,
            ready: true,
        );
    }

    public static function isUsable(?AiSetting $setting): bool
    {
        if ($setting === null || ! $setting->enabled || blank($setting->model)) {
            return false;
        }

        $provider = AiProvider::tryFrom((string) $setting->provider) ?? AiProvider::OpenAI;

        return ! $provider->requiresApiKey() || filled($setting->api_key);
    }

    public static function disabled(): array
    {
        return [
            'enabled'     => false,
            'ready'       => false,
            'status'      => 'disabled',
            'title'       => 'Asisten AI nonaktif',
            'message'     => 'Kamu bisa mengaktifkannya kapan saja di Pengaturan AI.',
            'model_label' => 'Nonaktif',
        ];
    }

    /** @return array{enabled: bool, ready: bool, status: string, title: string, message: string, model_label: string} */
    private static function fromStoredStatus(AiSetting $setting): array
    {
        [$title, $message] = match ($setting->status) {
            'expired' => [
                'API key kamu sudah kedaluwarsa',
                'Key ini sudah tidak berlaku — biasanya karena masa aktif atau saldo di provider habis. '
                . 'Buat key baru di dashboard provider, lalu tempel di Pengaturan AI.',
            ],
            'invalid_key' => [
                'API key tidak valid',
                'Money Record ditolak oleh provider. Periksa kembali key-nya — '
                . 'pastikan tidak ada spasi atau karakter tambahan saat menyalin.',
            ],
            'rate_limited' => [
                'Batas penggunaan tercapai',
                'Provider sedang membatasi jumlah permintaan. Tunggu sekitar satu menit, lalu coba lagi. '
                . 'Kalau sering terjadi, pertimbangkan paket berbayar.',
            ],
            'network_error' => [
                'Tidak bisa menghubungi provider',
                'Koneksi ke server provider gagal. Cek koneksi internet kamu, lalu coba lagi. '
                . 'Kalau kamu memakai model lokal (Ollama), pastikan servernya menyala.',
            ],
            'model_unavailable' => [
                'Model tidak tersedia',
                'Model yang kamu pilih tidak ada atau tidak bisa dipakai dengan key ini. '
                . 'Klik "Muat Daftar Model" untuk melihat model yang kompatibel.',
            ],
            default => [
                'AI belum siap digunakan',
                'Ada yang perlu diperbaiki di pengaturan AI. Buka Pengaturan AI untuk detailnya.',
            ],
        };

        return self::state(
            $setting->status,
            $title,
            $message,
            $setting->model,
        );
    }

    /**
     * @return array{enabled: bool, ready: bool, status: string, title: string, message: string, model_label: string}
     */
    private static function state(
        string $status,
        string $title,
        string $message,
        ?string $model = null,
        bool $ready = false,
    ): array {
        return [
            'enabled'     => true,
            'ready'       => $ready,
            'status'      => $status,
            'title'       => $title,
            'message'     => $message,
            'model_label' => $model !== null
                ? AiProvider::labelFor($model)
                : 'Belum diatur',
        ];
    }
}
