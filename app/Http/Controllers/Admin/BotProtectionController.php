<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\AdminAudit;
use App\Services\TurnstileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
            'is_production'          => $turnstile->isProduction(),
            'site_key'               => $siteKey,
            'effective_site_key'     => $turnstile->getSiteKey(),
            'secret_key'             => $rawSecret,
            'previous_secret_key'    => $rawPrevSecret,
            'has_secret'             => $rawSecret !== '',
            'has_previous_secret'    => $rawPrevSecret !== '',
            'last_tested_at'         => Setting::get('turnstile.last_tested_at'),
            'last_test_status'       => Setting::get('turnstile.last_test_status'),
            'last_test_message'      => Setting::get('turnstile.last_test_message'),
        ];

        return view('admin.bot-protection', [
            'config' => $config,
        ]);
    }

    public function update(Request $request, TurnstileService $turnstile): RedirectResponse
    {
        $request->validate([
            'enabled'                => ['nullable', 'boolean'],
            'is_production'          => ['nullable', 'boolean'],
            'mode'                   => ['nullable', 'in:develop,production'],
            'site_key'               => ['nullable', 'string', 'max:255'],
            'secret_key'             => ['nullable', 'string', 'max:255'],
            'previous_secret_key'    => ['nullable', 'string', 'max:255'],
        ]);

        $enabled = $request->boolean('enabled');
        
        // Mode ditentukan via toggle is_production atau input mode
        if ($request->has('is_production')) {
            $mode = $request->boolean('is_production') ? 'production' : 'develop';
        } else {
            $mode = $request->input('mode', 'develop');
        }

        $siteKey = trim($request->input('site_key', ''));
        $newSecret = trim($request->input('secret_key', ''));
        $newPrevSecret = trim($request->input('previous_secret_key', ''));

        $currentSecret = (string) Setting::get('turnstile.secret_key', config('services.turnstile.secret_key', ''));

        if ($enabled && $mode === 'production') {
            $effectiveSecret = $newSecret !== '' ? $newSecret : $currentSecret;
            if ($effectiveSecret === '') {
                return redirect()->back()
                    ->withInput()
                    ->with('error', 'Mode Production mewajibkan Secret Key terisi agar autentikasi tidak terkunci.');
            }
        }

        $oldValues = [
            'enabled'             => (bool) Setting::get('turnstile.enabled'),
            'mode'                => Setting::get('turnstile.mode'),
            'site_key'            => Setting::get('turnstile.site_key'),
            'secret_key'          => Setting::get('turnstile.secret_key'),
            'previous_secret_key' => Setting::get('turnstile.previous_secret_key'),
        ];

        Setting::set('turnstile.enabled', $enabled, 'security');
        Setting::set('turnstile.mode', $mode, 'security');
        Setting::set('turnstile.site_key', $siteKey, 'security');

        if ($request->filled('secret_key')) {
            Setting::set('turnstile.secret_key', $newSecret, 'security');
        }

        if ($request->boolean('clear_previous_secret')) {
            Setting::set('turnstile.previous_secret_key', '', 'security');
        } elseif ($request->has('previous_secret_key')) {
            Setting::set('turnstile.previous_secret_key', $newPrevSecret, 'security');
        }

        $this->audit->record($request->user(), 'system.turnstile.updated', null, $oldValues, [
            'enabled'             => $enabled,
            'mode'                => $mode,
            'site_key'            => $siteKey,
            'secret_key'          => $newSecret,
            'previous_secret_key' => $newPrevSecret,
        ], 'Memperbarui konfigurasi Bot Protection Cloudflare Turnstile.');

        return redirect()->back()->with('status', 'Pengaturan Bot Protection berhasil disimpan.');
    }

    public function test(Request $request, TurnstileService $turnstile): JsonResponse
    {
        $inputSecret = trim((string) $request->input('secret_key', ''));
        $inputPrevSecret = trim((string) $request->input('previous_secret_key', ''));
        $token = trim((string) $request->input('token', ''));

        $savedSecret = (string) Setting::get('turnstile.secret_key', config('services.turnstile.secret_key', ''));
        $savedPrevSecret = (string) Setting::get('turnstile.previous_secret_key', config('services.turnstile.previous_secret_key', ''));

        $effectiveSecret = $inputSecret !== '' ? $inputSecret : $savedSecret;
        $effectivePrevSecret = $inputPrevSecret !== '' ? $inputPrevSecret : $savedPrevSecret;

        if ($effectiveSecret === '') {
            return response()->json([
                'success' => false,
                'message' => 'Secret Key belum diisi atau dikonfigurasi.',
            ], 422);
        }

        // 1. Jika ada token live widget
        if ($token !== '') {
            $result = $turnstile->queryCloudflare($effectiveSecret, $token, $request->ip());

            if ($result['success']) {
                $statusMsg = 'Verifikasi Token Sukses! Secret Key valid & lolos pemeriksaan Cloudflare.';
                Setting::set('turnstile.last_tested_at', now()->toIso8601String(), 'security');
                Setting::set('turnstile.last_test_status', 'success', 'security');
                Setting::set('turnstile.last_test_message', $statusMsg, 'security');

                return response()->json([
                    'success' => true,
                    'message' => $statusMsg,
                    'hostname' => $result['hostname'] ?? 'moneyrecord.local',
                ]);
            }

            if (! empty($effectivePrevSecret)) {
                $prevResult = $turnstile->queryCloudflare($effectivePrevSecret, $token, $request->ip());
                if ($prevResult['success']) {
                    $statusMsg = 'Verifikasi Token Sukses via Previous Secret Key (rotasi kunci berfungsi).';
                    Setting::set('turnstile.last_tested_at', now()->toIso8601String(), 'security');
                    Setting::set('turnstile.last_test_status', 'success', 'security');
                    Setting::set('turnstile.last_test_message', $statusMsg, 'security');

                    return response()->json([
                        'success' => true,
                        'message' => $statusMsg,
                    ]);
                }
            }

            $codes = $result['codes'] ?? [];
            return response()->json([
                'success' => false,
                'message' => 'Token Turnstile ditolak: ' . (empty($codes) ? 'Token tidak valid' : implode(', ', $codes)),
            ]);
        }

        // 2. Handshake Secret Key ke Cloudflare API
        $probe = $turnstile->queryCloudflare($effectiveSecret, 'cf-handshake-probe-ping', $request->ip());
        $codes = $probe['codes'] ?? [];

        if (in_array('invalid-input-secret', $codes, true)) {
            Setting::set('turnstile.last_tested_at', now()->toIso8601String(), 'security');
            Setting::set('turnstile.last_test_status', 'failed', 'security');
            Setting::set('turnstile.last_test_message', 'Secret Key ditolak oleh Cloudflare (invalid-input-secret)', 'security');

            return response()->json([
                'success' => false,
                'type' => 'api_ping',
                'message' => 'Cloudflare MENOLAK Secret Key ini (invalid-input-secret). Kunci salah atau tidak ditemukan.',
            ]);
        }

        if (in_array('invalid-input-response', $codes, true) || $probe['success']) {
            $msg = 'Koneksi ke API Cloudflare BERHASIL! Secret Key terverifikasi VALID oleh Cloudflare.';
            Setting::set('turnstile.last_tested_at', now()->toIso8601String(), 'security');
            Setting::set('turnstile.last_test_status', 'success', 'security');
            Setting::set('turnstile.last_test_message', $msg, 'security');

            return response()->json([
                'success' => true,
                'type' => 'api_ping',
                'message' => $msg,
            ]);
        }

        return response()->json([
            'success' => false,
            'type' => 'api_ping',
            'message' => 'Respon Cloudflare: ' . implode(', ', $codes),
        ]);
    }
}
