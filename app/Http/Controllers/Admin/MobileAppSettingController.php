<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MobileAppRelease;
use App\Models\Setting;
use App\Services\AdminAudit;
use App\Services\SecurityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class MobileAppSettingController extends Controller
{
    public function __construct(
        private readonly AdminAudit $audit,
        private readonly SecurityLogger $security,
    ) {}

    public function index(): View
    {
        $settings = [
            'api_version'      => Setting::get('mobile.api_version', 'v1'),
            'api_path'         => Setting::get('mobile.api_path', '/api/mobile/v1'),
            'min_version'      => Setting::get('mobile.min_version', '1.3.0'),
            'force_update'     => (bool) Setting::get('mobile.force_update', false),
            'update_message'   => Setting::get('mobile.update_message', 'Tersedia pembaruan penting. Silakan perbarui aplikasi Anda.'),
            'enable_playstore' => (bool) Setting::get('mobile.enable_playstore', false),
            'playstore_url'    => Setting::get('mobile.playstore_url', ''),
            'maintenance_mode' => (bool) Setting::get('mobile.maintenance_mode', false),
            'apk_path'         => Setting::get('mobile.apk_path'),
            'apk_filename'     => Setting::get('mobile.apk_filename', 'moneyrecord-v1.5.6.apk'),
            'apk_size'         => Setting::get('mobile.apk_size', '24.5 MB'),
            'apk_version'      => Setting::get('mobile.apk_version', '1.5.6'),
            'apk_uploaded_at'  => Setting::get('mobile.apk_uploaded_at'),
        ];

        $releases = MobileAppRelease::latest('created_at')->get();

        return view('admin.mobile-settings', [
            'config'   => $settings,
            'releases' => $releases,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'api_version'      => ['required', 'string', 'max:10', 'regex:/^[a-zA-Z0-9_-]+$/'],
            'api_path'         => ['required', 'string'],
            'min_version'      => ['required', 'string', 'regex:/^\d+\.\d+\.\d+$/'],
            'apk_version'      => ['required', 'string'],
            'apk_size'         => ['required', 'string', 'max:50'],
            'force_update'     => ['nullable', 'boolean'],
            'update_message'   => ['required', 'string', 'max:500'],
            'enable_playstore' => ['nullable', 'boolean'],
            'playstore_url'    => ['nullable', 'required_if:enable_playstore,1', 'url'],
            'maintenance_mode' => ['nullable', 'boolean'],
        ]);

        $oldValues = [
            'api_version'      => Setting::get('mobile.api_version'),
            'api_path'         => Setting::get('mobile.api_path'),
            'min_version'      => Setting::get('mobile.min_version'),
            'apk_version'      => Setting::get('mobile.apk_version'),
            'apk_size'         => Setting::get('mobile.apk_size'),
            'force_update'     => Setting::get('mobile.force_update'),
            'update_message'   => Setting::get('mobile.update_message'),
            'enable_playstore' => Setting::get('mobile.enable_playstore'),
            'playstore_url'    => Setting::get('mobile.playstore_url'),
            'maintenance_mode' => Setting::get('mobile.maintenance_mode'),
        ];

        Setting::set('mobile.api_version', $validated['api_version'], 'mobile');
        Setting::set('mobile.api_path', $validated['api_path'], 'mobile');
        Setting::set('mobile.min_version', $validated['min_version'], 'mobile');
        Setting::set('mobile.apk_version', $validated['apk_version'], 'mobile');
        Setting::set('mobile.apk_size', $validated['apk_size'], 'mobile');
        Setting::set('mobile.force_update', $request->boolean('force_update'), 'mobile');
        Setting::set('mobile.update_message', $validated['update_message'], 'mobile');
        Setting::set('mobile.enable_playstore', $request->boolean('enable_playstore'), 'mobile');
        Setting::set('mobile.playstore_url', $request->boolean('enable_playstore') ? ($validated['playstore_url'] ?? '') : '', 'mobile');
        Setting::set('mobile.maintenance_mode', $request->boolean('maintenance_mode'), 'mobile');

        $this->audit->record($request->user(), 'system.mobile_settings_updated', null, [
            'old' => $oldValues,
            'new' => $validated,
        ]);

        return redirect()->route('admin.mobile.index')
            ->with('status', 'Pengaturan Aplikasi Mobile Android berhasil disimpan.');
    }

    public function uploadApk(Request $request): RedirectResponse|JsonResponse
    {
        $contentLength = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
        if ($contentLength > 0 && empty($_POST) && empty($_FILES)) {
            $postLimit = ini_get('post_max_size');
            $msg = "Ukuran berkas melampaui batas PHP post_max_size ({$postLimit}). Harap periksa limit server atau gunakan tombol Pindai Berkas APK di Server.";
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['status' => 'error', 'message' => $msg], 422);
            }
            return back()->with('error', $msg)->withInput();
        }

        if ($request->hasFile('apk_file')) {
            $uploaded = $request->file('apk_file');
            if (!$uploaded->isValid()) {
                $errCode = $uploaded->getError();
                $uploadLimit = ini_get('upload_max_filesize');
                $reason = match ($errCode) {
                    UPLOAD_ERR_INI_SIZE   => "Ukuran berkas melebihi batas upload_max_filesize ({$uploadLimit}) di server PHP.",
                    UPLOAD_ERR_FORM_SIZE  => "Ukuran berkas melebihi batas maksimum form.",
                    UPLOAD_ERR_PARTIAL    => "Berkas hanya terunggah sebagian (koneksi terputus saat transfer).",
                    UPLOAD_ERR_NO_FILE    => "Tidak ada berkas yang dipilih.",
                    UPLOAD_ERR_NO_TMP_DIR => "Folder temporary (/tmp) server tidak ditemukan.",
                    UPLOAD_ERR_CANT_WRITE => "Gagal menulis berkas ke disk server (periksa permission atau sisa kuota disk).",
                    default               => "Berkas APK gagal diproses oleh server (kode error PHP: {$errCode}).",
                };
                if ($request->wantsJson() || $request->ajax()) {
                    return response()->json(['status' => 'error', 'message' => "Gagal mengunggah berkas APK: {$reason}"], 422);
                }
                return back()->with('error', "Gagal mengunggah berkas APK: {$reason}")->withInput();
            }
        }

        $request->validate([
            'apk_file'        => ['required', 'file', 'max:256000'],
            'release_version' => ['nullable', 'string', 'max:50'],
            'release_size'    => ['nullable', 'string', 'max:50'],
        ], [
            'apk_file.required' => 'Silakan pilih berkas APK terlebih dahulu.',
            'apk_file.file'     => 'Berkas harus berupa file biner APK yang valid.',
            'apk_file.max'      => 'Ukuran berkas APK maksimal adalah 250MB.',
            'apk_file.uploaded' => 'Berkas APK gagal diunggah ke server. Pastikan batas unggahan server (Nginx client_max_body_size dan PHP upload_max_filesize) minimal 250MB.',
        ]);

        $file = $request->file('apk_file');
        $originalName = $file->getClientOriginalName();
        $ext = strtolower($file->getClientOriginalExtension() ?: 'apk');

        $version = trim((string) $request->input('release_version'));
        if (empty($version)) {
            if (preg_match('/(\d+\.\d+\.\d+)/', $originalName, $m)) {
                $version = $m[1];
            } else {
                $version = Setting::get('mobile.apk_version', '1.3.0');
            }
        }

        $sizeFormatted = trim((string) $request->input('release_size'));
        if (empty($sizeFormatted)) {
            $sizeFormatted = $this->formatBytes($file->getSize());
        }

        $cleanFilename = 'moneyrecord_v' . str_replace('.', '_', $version) . '_' . date('d.m.y') . '.' . $ext;

        // Simpan ke private disk (storage/app/apk)
        $path = $file->storeAs('apk', $cleanFilename, 'local');

        // Salin ke direktori public/downloads agar langsung bisa diunduh publik
        try {
            $publicDir = public_path('downloads');
            if (!file_exists($publicDir)) {
                @mkdir($publicDir, 0755, true);
            }
            @copy($file->getRealPath(), $publicDir . DIRECTORY_SEPARATOR . $cleanFilename);
            @copy($file->getRealPath(), $publicDir . DIRECTORY_SEPARATOR . 'moneyrecord-latest.apk');
        } catch (\Throwable) {}

        // Nonaktifkan rilis lain, jadikan rilis baru ini aktif
        MobileAppRelease::query()->update(['is_active' => false]);

        MobileAppRelease::create([
            'version'       => $version,
            'filename'      => $cleanFilename,
            'original_name' => $originalName,
            'size'          => $sizeFormatted,
            'size_bytes'    => $file->getSize(),
            'file_path'     => $path,
            'is_active'     => true,
        ]);

        // Perbarui settings rilis aktif
        Setting::set('mobile.apk_path', $path, 'mobile');
        Setting::set('mobile.apk_filename', $cleanFilename, 'mobile');
        Setting::set('mobile.apk_size', $sizeFormatted, 'mobile');
        Setting::set('mobile.apk_version', $version, 'mobile');
        Setting::set('mobile.apk_uploaded_at', now()->toDateTimeString(), 'mobile');

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status'   => 'success',
                'message'  => "Berkas APK {$cleanFilename} (v{$version}) berhasil diunggah dan diaktifkan.",
                'redirect' => route('admin.mobile.index'),
            ]);
        }

        return redirect()->route('admin.mobile.index')
            ->with('status', "Berkas APK {$cleanFilename} (v{$version}) berhasil diunggah dan diaktifkan.");
    }

    public function activateRelease(MobileAppRelease $release): RedirectResponse
    {
        MobileAppRelease::query()->update(['is_active' => false]);
        $release->update(['is_active' => true]);

        Setting::set('mobile.apk_path', $release->file_path, 'mobile');
        Setting::set('mobile.apk_filename', $release->filename, 'mobile');
        Setting::set('mobile.apk_size', $release->size, 'mobile');
        Setting::set('mobile.apk_version', $release->version, 'mobile');
        Setting::set('mobile.apk_uploaded_at', $release->created_at->toDateTimeString(), 'mobile');

        try {
            $publicDir = public_path('downloads');
            $fullPath = storage_path('app/' . $release->file_path);
            if (file_exists($fullPath)) {
                @copy($fullPath, $publicDir . DIRECTORY_SEPARATOR . $release->filename);
                @copy($fullPath, $publicDir . DIRECTORY_SEPARATOR . 'moneyrecord-latest.apk');
            }
        } catch (\Throwable) {}

        return redirect()->route('admin.mobile.index')
            ->with('status', "Versi APK v{$release->version} ({$release->filename}) berhasil diaktifkan.");
    }

    public function downloadRelease(MobileAppRelease $release): BinaryFileResponse
    {
        $fullPath = storage_path('app/' . $release->file_path);
        if (!file_exists($fullPath)) {
            $fullPath = public_path('downloads/' . $release->filename);
        }
        abort_unless(file_exists($fullPath), 404, 'Berkas APK tidak ditemukan.');

        return response()->download($fullPath, $release->filename, [
            'Content-Type' => 'application/vnd.android.package-archive',
        ]);
    }

    public function destroyRelease(MobileAppRelease $release): RedirectResponse
    {
        if ($release->is_active) {
            return redirect()->route('admin.mobile.index')
                ->with('error', 'Tidak dapat menghapus berkas APK yang sedang aktif digunakan.');
        }

        try {
            Storage::disk('local')->delete($release->file_path);
            $pub = public_path('downloads/' . $release->filename);
            if (file_exists($pub)) {
                @unlink($pub);
            }
        } catch (\Throwable) {}

        $release->delete();

        return redirect()->route('admin.mobile.index')
            ->with('status', 'Berkas APK rilis berhasil dihapus dari daftar.');
    }

    public function scanLocalApks(): RedirectResponse
    {
        $scanDirs = [
            public_path('downloads'),
            storage_path('app/apk'),
        ];

        $found = 0;
        foreach ($scanDirs as $dir) {
            if (!is_dir($dir)) continue;
            $files = glob($dir . '/*.apk') ?: [];
            foreach ($files as $filePath) {
                $filename = basename($filePath);
                if ($filename === 'moneyrecord-latest.apk') continue;

                $exists = MobileAppRelease::where('filename', $filename)->exists();
                if (!$exists) {
                    $sizeBytes = @filesize($filePath) ?: 0;
                    $sizeFormatted = $this->formatBytes($sizeBytes);
                    $version = '1.4.0';
                    if (preg_match('/(\d+[\._]\d+[\._]\d+)/', $filename, $m)) {
                        $version = str_replace('_', '.', $m[1]);
                    }

                    $storagePath = 'apk/' . $filename;
                    $fullStoragePath = storage_path('app/' . $storagePath);
                    if (!file_exists($fullStoragePath)) {
                        @mkdir(dirname($fullStoragePath), 0755, true);
                        @copy($filePath, $fullStoragePath);
                    }

                    MobileAppRelease::create([
                        'version'       => $version,
                        'filename'      => $filename,
                        'original_name' => $filename,
                        'size'          => $sizeFormatted,
                        'size_bytes'    => $sizeBytes,
                        'file_path'     => $storagePath,
                        'is_active'     => false,
                    ]);
                    $found++;
                }
            }
        }

        return redirect()->route('admin.mobile.index')
            ->with('status', $found > 0 
                ? "Berhasil memindai dan mendaftarkan {$found} berkas APK lokal di server." 
                : "Pemindaian selesai: Semua berkas APK lokal di server sudah terdaftar.");
    }

    private function formatBytes(int $bytes, int $precision = 2): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min((int) $pow, count($units) - 1);
        $bytes /= pow(1024, $pow);
        return round($bytes, $precision) . ' ' . $units[$pow];
    }
}