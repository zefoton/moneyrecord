<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EncryptMobileResponse
{
    /**
     * Shared AES-256 key for mobile E2EE communication (32 bytes).
     */
    public const SECRET_KEY = 'mr_sec_2026_bezn_project_e2ee_32';

    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        // Add CORS headers for API calls
        $response->headers->set('Access-Control-Allow-Origin', '*');
        $response->headers->set('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, OPTIONS, HEAD');
        $response->headers->set('Access-Control-Allow-Headers', 'Authorization, Content-Type, Accept, X-Requested-With, Origin, X-App-Version');

        if ($request->isMethod('OPTIONS')) {
            return response('', 204, [
                'Access-Control-Allow-Origin' => '*',
                'Access-Control-Allow-Methods' => 'GET, POST, PUT, DELETE, OPTIONS, HEAD',
                'Access-Control-Allow-Headers' => 'Authorization, Content-Type, Accept, X-Requested-With, Origin, X-App-Version',
            ]);
        }

        // Keep plaintext during testing environment unless explicitly requested to test encryption
        if (app()->environment('testing') && ! $request->hasHeader('X-Force-Encryption')) {
            return $response;
        }

        // Only encrypt JSON responses
        if ($response instanceof JsonResponse) {
            $data = $response->getData(true);

            // Avoid double encryption if already wrapped
            if (is_array($data) && isset($data['_enc']) && $data['_enc'] === true) {
                return $response;
            }

            $plaintext = json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            $iv = openssl_random_pseudo_bytes(16);
            $encrypted = openssl_encrypt(
                $plaintext,
                'aes-256-cbc',
                self::SECRET_KEY,
                OPENSSL_RAW_DATA,
                $iv
            );

            if ($encrypted !== false) {
                $response->setData([
                    '_enc'    => true,
                    'payload' => base64_encode($encrypted),
                    'iv'      => base64_encode($iv),
                ]);
            }
        }

        return $response;
    }
}
