<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\AdminAudit;
use App\Services\TurnstileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Superadmin-only Bot Protection (Cloudflare Turnstile) Controller.
 */
class BotProtectionController extends Controller
{
    public function __construct(
        private readonly AdminAudit $audit,
    ) {}

    public function index(TurnstileService $turnstile): View
    {
        $rawSecret = (string) Setting::get('turnstile.secret_key', config('services.turnstile.secret_key', ''));
        $rawPrevSecret = (string) Setting::get('turnstile.previous_secret_key', config('services.turnstile.previous_secret_key', ''));
        $siteKey = (string) Setting::get('turnstile.site_key', config('services.turnstile.site_key', ''));

        $config = [
            'enabled'                => $turnstile->isEnabled(),
            'mode'                   => $turnstile->getMode(),
            'site_key'               => $siteKey,
            'effective_site_key'     => $turnstile->getSiteKey(),
            'has_secret'             => $rawSecret !== '',
            'has_previous_secret'    => $rawPrevSecret !== '',
            'secret_preview'         => $this->maskKey($rawSecret),
            'previous_secret_preview' => $this->maskKey($rawPrevSecret),
            'last_tested_at'         => Setting::get('turnstile.last_tested_at'),
            'last_test_status'       => Setting::get('turnstile.last_test_status'),
            'last_test_message'      => Setting::get('turnstile.last_test_message'),
            'last_test_mode'         => Setting::get('turnstile.last_test_mode'),
        ];

        return view('admin.bot-protection', [
            'config' => $config,
        ]);
    }

    public function update(Request $request, TurnstileService $turnstile): RedirectResponse
    {
        $validated = $request->validate([
            'enabled'                => ['nullable', 'boolean'],
            'mode'                   => ['required', 'in:develop,production'],
            'site_key'               => ['nullable', 'string', 'max:255'],
            'secret_key'             => ['nullable', 'string', 'max:255'],
            'previous_secret_key'    => ['nullable', 'string', 'max:255'],
            'clear_previous_secret'  => ['nullable', 'boolean'],
        ]);

        $enabled = $request->boolean('enabled');
        $mode = $validated['mode'];
        $siteKey = trim($validated['site_key'] ?? '');
        $newSecret = trim($validated['secret_key'] ?? '');
        $newPrevSecret = trim($validated['previous_secret_key'] ?? '');
        $clearPrev = $request->boolean('clear_previous_secret');

        $currentSecret = (string) Setting::get('turnstile.secret_key', config('services.turnstile.secret_key', ''));

        // Jika mode production dan diaktifkan, pastikan key tersedia agar login tidak terkunci
        if ($enabled && $mode === 'production') {
            $effectiveSecret = $newSecret !== '' ? $newSecret : $currentSecret;
            if ($siteKey === '' || $effectiveSecret === '') {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Mode Production mewajibkan Site Key dan Secret Key terisi agar autentikasi tidak terkunci.');
            }
        }

        $oldValues = [
            'enabled'             => (bool) Setting::get('turnstile.enabled'),
            'mode'                => Setting::get('turnstile.mode'),
            'site_key'            => Setting::get('turnstile.site_key'),
            'has_secret'          => ! empty(Setting::get('turnstile.secret_key')),
            'has_previous_secret' => ! empty(Setting::get('turnstile.previous_secret_key')),
        ];

        Setting::set('turnstile.enabled', $enabled, 'security');
        Setting::set('turnstile.mode', $mode, 'security');
        Setting::set('turnstile.site_key', $siteKey, 'security');

        if ($newSecret !== '') {
            Setting::set('turnstile.secret_key', $newSecret, 'security');
        }

        if ($clearPrev) {
            Setting::set('turnstile.previous_secret_key', '', 'security');
        } elseif ($newPrevSecret !== '') {
            Setting::set('turnstile.previous_secret_key', $newPrevSecret, 'security');
        }

        $this->audit->record($request->user(), 'system.turnstile.updated', null, $oldValues, [
            'enabled'             => $enabled,
            'mode'                => $mode,
            'site_key'            => $siteKey,
            'has_secret'          => $newSecret !== '' || $currentSecret !== '',
            'has_previous_secret' => ! $clearPrev && ($newPrevSecret !== '' || ! empty(Setting::get('turnstile.previous_secret_key'))),
        ], 'Memperbarui konfigurasi Bot Protection Cloudflare Turnstile.');

        return redirect()->back()->with('status', 'Konfigurasi Bot Protection Cloudflare Turnstile berhasil disimpan.');
    }

    public function test(Request $request, TurnstileService $turnstile): JsonResponse
    {
        $inputSecret = trim((string) $request->input('secret_key', ''));
        $inputPrevSecret = trim((string) $request->input('previous_secret_key', ''));
        $token = trim((string) $request->input('token', ''));
        $testTarget = $request->input('test_target', 'primary'); // 'primary' or 'previous'

        $savedSecret = (string) Setting::get('turnstile.secret_key', config('services.turnstile.secret_key', ''));
        $savedPrevSecret = (string) Setting::get('turnstile.previous_secret_key', config('services.turnstile.previous_secret_key', ''));

        $effectiveSecret = $inputSecret !== '' ? $inputSecret : $savedSecret;
        $effectivePrevSecret = $inputPrevSecret !== '' ? $inputPrevSecret : $savedPrevSecret;

        // Tentukan secret yang akan dites
        $secretToTest = $testTarget === 'previous' ? $effectivePrevSecret : $effectiveSecret;

        if ($secretToTest === '') {
            return response()->json([
                'success' => false,
                'message' => ($testTarget === 'previous' ? 'Previous Secret Key' : 'Secret Key') . ' belum diisi atau dikonfigurasi.',
            ], 422);
        }

        // KASUS 1: Uji verifikasi langsung dengan live challenge token dari widget
        if ($token !== '') {
            $result = $turnstile->queryCloudflare($secretToTest, $token, $request->ip());

            if ($result['success']) {
                $statusMsg = 'Verifikasi tantangan (Live Token) BERHASIL! ' .
                    ($testTarget === 'previous' ? 'Menggunakan Previous Secret Key.' : 'Menggunakan Secret Key Utama.');

                Setting::set('turnstile.last_tested_at', now()->toIso8601String(), 'security');
                Setting::set('turnstile.last_test_status', 'success', 'security');
                Setting::set('turnstile.last_test_message', $statusMsg, 'security');
                Setting::set('turnstile.last_test_mode', $request->input('mode', $turnstile->getMode()), 'security');

                return response()->json([
                    'success'      => true,
                    'type'         => 'live_token',
                    'key_target'   => $testTarget,
                    'message'      => $statusMsg,
                    'hostname'     => $result['hostname'] ?? 'N/A',
                    'challenge_ts' => $result['challenge_ts'] ?? now()->toIso8601String(),
                    'raw'          => $result['raw'] ?? [],
                ]);
            }

            // Jika uji primary gagal dan ada previous key, beri saran atau coba jika relevan
            $codes = $result['codes'] ?? [];
            $failMsg = 'Tantangan ditolak oleh Cloudflare (' . (empty($codes) ? 'Gagal' : implode(', ', $codes)) . ').';

            Setting::set('turnstile.last_tested_at', now()->toIso8601String(), 'security');
            Setting::set('turnstile.last_test_status', 'failed', 'security');
            Setting::set('turnstile.last_test_message', $failMsg, 'security');
            Setting::set('turnstile.last_test_mode', $request->input('mode', $turnstile->getMode()), 'security');

            return response()->json([
                'success'    => false,
                'type'       => 'live_token',
                'key_target' => $testTarget,
                'message'    => $failMsg,
                'codes'      => $codes,
                'friendly'   => $turnstile->friendlyError($codes),
                'raw'        => $result['raw'] ?? [],
            ]);
        }

        // KASUS 2: Uji API connectivity & validitas Secret Key ke Cloudflare API (tanpa token)
        $probe = $turnstile->queryCloudflare($secretToTest, 'cf-probe-handshake-ping', $request->ip());
        $codes = $probe['codes'] ?? [];

        if (in_array('invalid-input-secret', $codes, true)) {
            return response()->json([
                'success'    => false,
                'type'       => 'api_ping',
                'key_target' => $testTarget,
                'message'    => 'Cloudflare MENOLAK ' . ($testTarget === 'previous' ? 'Previous Secret Key' : 'Secret Key') . ' ini (kode: invalid-input-secret). Kunci salah atau tidak ditemukan.',
                'codes'      => $codes,
            ]);
        }

        if (in_array('invalid-input-response', $codes, true) || $probe['success']) {
            $msg = 'Koneksi ke API Cloudflare BERHASIL! ' . ($testTarget === 'previous' ? 'Previous Secret Key' : 'Secret Key') . ' dikenali dan terverifikasi valid oleh Cloudflare.';

            Setting::set('turnstile.last_tested_at', now()->toIso8601String(), 'security');
            Setting::set('turnstile.last_test_status', 'success', 'security');
            Setting::set('turnstile.last_test_message', $msg, 'security');
            Setting::set('turnstile.last_test_mode', $request->input('mode', $turnstile->getMode()), 'security');

            return response()->json([
                'success'    => true,
                'type'       => 'api_ping',
                'key_target' => $testTarget,
                'message'    => $msg,
                'note'       => 'Secret key terverifikasi. Anda juga bisa menguji tantangan interaktif dengan mencentang widget di bawah.',
                'codes'      => $codes,
            ]);
        }

        return response()->json([
            'success'    => false,
            'type'       => 'api_ping',
            'key_target' => $testTarget,
            'message'    => 'Respon Cloudflare API: ' . implode(', ', $codes),
            'codes'      => $codes,
            'raw'        => $probe['raw'] ?? [],
        ]);
    }

    private function maskKey(string $key): string
    {
        if ($key === '') {
            return '';
        }

        $len = strlen($key);
        if ($len <= 8) {
            return str_repeat('•', $len);
        }

        return substr($key, 0, 4) . str_repeat('•', max(8, $len - 8)) . substr($key, -4);
    }
}

