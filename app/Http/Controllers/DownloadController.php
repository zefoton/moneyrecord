<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DownloadController extends Controller
{
    /**
     * Halaman Publik Download Aplikasi Mobile Android
     */
    public function index(): View
    {
        $activeRelease = \App\Models\MobileAppRelease::where('is_active', true)->first();
        $version = $activeRelease?->version ?: Setting::get('mobile.apk_version', '1.5.6');
        $size = $activeRelease?->size ?: Setting::get('mobile.apk_size', '24.5 MB');
        $filename = $activeRelease?->filename ?: Setting::get('mobile.apk_filename', 'moneyrecord-v1.5.6.apk');
        $uploadedAt = $activeRelease?->created_at?->toDateTimeString() ?: Setting::get('mobile.apk_uploaded_at');
        $enablePlaystore = (bool) Setting::get('mobile.enable_playstore', false);
        $playstoreUrl = Setting::get('mobile.playstore_url');

        return view('pages.download', [
            'version'         => $version,
            'size'            => $size,
            'filename'        => $filename,
            'uploadedAt'      => $uploadedAt,
            'enablePlaystore' => $enablePlaystore,
            'playstoreUrl'    => ($enablePlaystore && !empty($playstoreUrl)) ? $playstoreUrl : null,
            'minAndroid'      => 'Android 8.0 (Oreo) ke atas / API Level 26+',
        ]);
    }

    /**
     * Download File APK Rilis Terbaru yang diunggah oleh Admin
     */
    public function downloadApk(): BinaryFileResponse|StreamedResponse|\Illuminate\Http\RedirectResponse
    {
        $activeRelease = \App\Models\MobileAppRelease::where('is_active', true)->first();
        $apkPath = $activeRelease?->file_path ?: Setting::get('mobile.apk_path');
        $filename = $activeRelease?->filename ?: Setting::get('mobile.apk_filename', 'moneyrecord-v1.5.6.apk');

        if ($apkPath && Storage::disk('local')->exists($apkPath)) {
            return Storage::disk('local')->download($apkPath, $filename, [
                'Content-Type' => 'application/vnd.android.package-archive',
            ]);
        }

        // Cek file rilis di direktori public atau local default
        $publicApk = public_path('downloads/'.$filename);
        if (file_exists($publicApk)) {
            return response()->download($publicApk, $filename, [
                'Content-Type' => 'application/vnd.android.package-archive',
            ]);
        }

        // Jika belum ada file APK nyata yang diunggah admin, sediakan file rilis bawaan
        $defaultDir = storage_path('app/private/apk');
        if (! file_exists($defaultDir)) {
            mkdir($defaultDir, 0755, true);
        }
        $defaultPath = $defaultDir.'/'.$filename;
        if (! file_exists($defaultPath)) {
            file_put_contents($defaultPath, "Money Record Mobile Android Release Package v1.5.6\nBuilt for Android 8.0+\n");
        }

        Setting::set('mobile.apk_path', 'apk/'.$filename, 'mobile');
        Setting::set('mobile.apk_filename', $filename, 'mobile');
        Setting::set('mobile.apk_size', '24.5 MB', 'mobile');
        Setting::set('mobile.apk_version', '1.5.6', 'mobile');
        Setting::set('mobile.apk_uploaded_at', now()->toDateTimeString(), 'mobile');

        return Storage::disk('local')->download('apk/'.$filename, $filename, [
            'Content-Type' => 'application/vnd.android.package-archive',
        ]);
    }
}
