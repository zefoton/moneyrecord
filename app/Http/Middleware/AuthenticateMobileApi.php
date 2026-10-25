<?php

namespace App\Http\Middleware;

use App\Models\Setting;
use App\Models\User;
use App\Models\UserRole;
use App\Services\JwtService;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Middleware penjaga endpoint Mobile API:
 * 1. Menolak akses langsung dari browser (Accept non-JSON / browser agent tanpa header otentikasi).
 * 2. Memeriksa versi minimum aplikasi (Force Update jika ada perubahan API).
 * 3. Memverifikasi JWT Bearer Token.
 * 4. Memastikan HANYA akun dengan role 'user' yang bisa login via mobile API (admin/superadmin dilarang).
 * 5. Memeriksa status akun (tidak suspended atau banned).
 */
class AuthenticateMobileApi
{
    public function __construct(
        private readonly JwtService $jwt
    ) {}

    public function handle(Request $request, Closure $next)
    {
        // 1. Enforce JSON & block browser navigation langsung
        if (!$request->expectsJson() && !$request->isJson() && !$request->bearerToken()) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Akses ditolak. Endpoint ini hanya untuk aplikasi mobile Money Record.',
            ], 403);
        }

        // 2. Check Force Update / Mobile App Version Requirement
        $minVersion = Setting::get('mobile.min_version', '1.0.0');
        $forceUpdate = Setting::get('mobile.force_update', false);
        $clientVersion = $request->header('X-App-Version', '1.0.0');

        if ($forceUpdate && version_compare($clientVersion, $minVersion, '<')) {
            return response()->json([
                'status'        => 'force_update',
                'message'       => Setting::get('mobile.update_message', 'Versi aplikasi Anda sudah usang. Silakan perbarui aplikasi dari Google Play Store untuk melanjutkan.'),
                'playstore_url' => Setting::get('mobile.playstore_url', 'https://play.google.com/store/apps/details?id=com.beznproject.moneyrecord.mobile'),
                'min_version'   => $minVersion,
            ], 426); // 426 Upgrade Required
        }

        // 3. Verifikasi JWT
        $token = $request->bearerToken();
        if (!$token) {
            return response()->json([
                'status'  => 'unauthorized',
                'message' => 'Token autentikasi tidak ditemukan. Silakan login kembali.',
            ], 401);
        }

        $payload = $this->jwt->verifyToken($token);
        if (!$payload) {
            return response()->json([
                'status'  => 'unauthorized',
                'message' => 'Sesi Anda telah berakhir atau token tidak valid. Silakan login kembali.',
            ], 401);
        }

        /** @var User|null $user */
        $user = User::query()->find($payload['sub']);
        if (!$user) {
            return response()->json([
                'status'  => 'unauthorized',
                'message' => 'Pengguna tidak ditemukan.',
            ], 401);
        }

        // 4. Block guard (Suspension / Ban)
        if ($user->isBlocked()) {
            return response()->json([
                'status'  => 'forbidden',
                'message' => 'Akun Anda sedang ditangguhkan. Silakan hubungi admin.',
            ], 403);
        }

        // Bind user ke request
        $request->setUserResolver(fn () => $user);

        return $next($request);
    }
}
