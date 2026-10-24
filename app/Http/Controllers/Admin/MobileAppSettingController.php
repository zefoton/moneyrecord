<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\AdminAudit;
use App\Services\SecurityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class MobileAppSettingController extends Controller
{
    public function __construct(
        private readonly AdminAudit $audit,
        private readonly SecurityLogger $security,
    ) {}

    public function index(): View
    {
        $settings = [
            'api_base_url'     => Setting::get('mobile.api_base_url', config('app.url').'/api/mobile-v1'),
            'api_path'         => Setting::get('mobile.api_path', '/api/mobile-v1'),
            'min_version'      => Setting::get('mobile.min_version', '1.3.0'),
            'force_update'     => (bool) Setting::get('mobile.force_update', false),
            'update_message'   => Setting::get('mobile.update_message', 'Tersedia pembaruan penting. Silakan perbarui aplikasi Anda.'),
            'enable_playstore' => (bool) Setting::get('mobile.enable_playstore', false),
            'playstore_url'    => Setting::get('mobile.playstore_url', ''),
            'maintenance_mode' => (bool) Setting::get('mobile.maintenance_mode', false),
            'apk_path'         => Setting::get('mobile.apk_path'),
            'apk_filename'     => Setting::get('mobile.apk_filename', 'moneyrecord-v1.3.0.apk'),
            'apk_size'         => Setting::get('mobile.apk_size', '24.5 MB'),
            'apk_version'      => Setting::get('mobile.apk_version', '1.3.0'),
            'apk_uploaded_at'  => Setting::get('mobile.apk_uploaded_at'),
        ];

        return view('admin.mobile-settings', [
            'config' => $settings,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'api_base_url'     => ['required', 'url'],
            'api_path'         => ['required', 'string'],
            'min_version'      => ['required', 'string', 'regex:/^\d+\.\d+\.\d+$/'],
            'force_update'     => ['nullable', 'boolean'],
            'update_message'   => ['required', 'string', 'max:500'],
            'enable_playstore' => ['nullable', 'boolean'],
            'playstore_url'    => ['nullable', 'required_if:enable_playstore,1', 'url'],
            'maintenance_mode' => ['nullable', 'boolean'],
            'apk_file'         => ['nullable', 'file', 'max:153600'], // Maks 150MB
        ]);

        $oldValues = [
            'api_base_url'     => Setting::get('mobile.api_base_url'),
            'api_path'         => Setting::get('mobile.api_path'),
            'min_version'      => Setting::get('mobile.min_version'),
            'force_update'     => Setting::get('mobile.force_update'),
            'update_message'   => Setting::get('mobile.update_message'),
            'enable_playstore' => Setting::get('mobile.enable_playstore'),
            'playstore_url'    => Setting::get('mobile.playstore_url'),
            'maintenance_mode' => Setting::get('mobile.maintenance_mode'),
            'apk_filename'     => Setting::get('mobile.apk_filename'),
        ];

        Setting::set('mobile.api_base_url', $validated['api_base_url'], 'mobile');
        Setting::set('mobile.api_path', $validated['api_path'], 'mobile');
        Setting::set('mobile.min_version', $validated['min_version'], 'mobile');
        Setting::set('mobile.force_update', $request->boolean('force_update'), 'mobile');
        Setting::set('mobile.update_message', $validated['update_message'], 'mobile');
        Setting::set('mobile.enable_playstore', $request->boolean('enable_playstore'), 'mobile');
        Setting::set('mobile.playstore_url', $request->boolean('enable_playstore') ? ($validated['playstore_url'] ?? '') : '', 'mobile');
        Setting::set('mobile.maintenance_mode', $request->boolean('maintenance_mode'), 'mobile');

        // Handle upload APK rilis terbaru
        if ($request->hasFile('apk_file') && $request->file('apk_file')->isValid()) {
            $file = $request->file('apk_file');
            $ver = $validated['min_version'];
            $ext = $file->getClientOriginalExtension() ?: 'apk';
            $filename = 'moneyrecord-v'.$ver.'.'.$ext;
            $sizeMb = round($file->getSize() / (1024 * 1024), 2).' MB';

            $path = $file->storeAs('apk', $filename, 'local');

            Setting::set('mobile.apk_path', $path, 'mobile');
            Setting::set('mobile.apk_filename', $filename, 'mobile');
            Setting::set('mobile.apk_size', $sizeMb, 'mobile');
            Setting::set('mobile.apk_version', $ver, 'mobile');
            Setting::set('mobile.apk_uploaded_at', now()->toDateTimeString(), 'mobile');
        }

        $this->audit->record($request->user(), 'system.mobile_settings_updated', null, [
            'old' => $oldValues,
            'new' => $validated,
        ]);

        return redirect()->route('admin.mobile.index')
            ->with('status', 'Pengaturan Aplikasi Mobile Android & File APK berhasil diperbarui.');
    }
}
