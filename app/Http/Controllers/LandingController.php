<?php

namespace App\Http\Controllers;

use App\Models\Changelog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\View\View;

class LandingController extends Controller
{
    public function __invoke(): View
    {
        return view('landing');
    }

    public function terms(): View
    {
        return view('legal.terms');
    }

    public function privacy(): View
    {
        return view('legal.privacy');
    }

    public function contact(): View
    {
        return view('legal.contact');
    }

    public function changelog(): View
    {
        $changelogs = Changelog::query()
            ->where('is_published', true)
            ->orderBy('display_order')
            ->orderByDesc('release_date')
            ->get();

        return view('pages.changelog', ['changelogs' => $changelogs]);
    }

    /**
     * PWA manifest, served from PHP so icon paths and shortcuts stay in one
     * place with the rest of the app config.
     */
    public function manifest(): JsonResponse
    {
        return response()->json([
            'name'             => 'Money Record',
            'short_name'       => 'MoneyRecord',
            'description'      => 'Catat keuangan pribadi: transaksi, aset, hutang piutang, dan asisten AI.',
            'id'               => '/',
            'start_url'        => '/dashboard',
            'scope'            => '/',
            'display'          => 'standalone',
            'display_override' => ['standalone', 'minimal-ui'],
            'orientation'      => 'portrait-primary',
            'background_color' => '#f6f7f9',
            'theme_color'      => '#2563eb',
            'lang'             => 'id',
            'dir'              => 'ltr',
            'categories'       => ['finance', 'productivity', 'utilities'],
            'icons' => [
                ['src' => '/logo/logo-192.png', 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => '/logo/logo-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
                ['src' => '/logo/logo-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
            ],
            'shortcuts' => [
                [
                    'name' => 'Tambah Transaksi',
                    'short_name' => 'Transaksi',
                    'url' => '/transaksi/tambah',
                    'icons' => [['src' => '/logo/logo-192.png', 'sizes' => '192x192']],
                ],
                [
                    'name' => 'Hutang Piutang',
                    'short_name' => 'Hutang',
                    'url' => '/hutang-piutang',
                    'icons' => [['src' => '/logo/logo-192.png', 'sizes' => '192x192']],
                ],
            ],
        ], 200, ['Cache-Control' => 'public, max-age=3600']);
    }

    /**
     * Service worker must be served from the origin root so its scope covers
     * the whole app.
     */
    public function serviceWorker(): Response
    {
        $path = public_path('sw.js');

        if (! is_file($path)) {
            return response('', 204);
        }

        return response(file_get_contents($path), 200, [
            'Content-Type' => 'application/javascript; charset=utf-8',
            'Service-Worker-Allowed' => '/',
            'Cache-Control' => 'no-cache, max-age=0',
        ]);
    }
}
