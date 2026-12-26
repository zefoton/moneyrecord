<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\AdminAudit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Manage Open Source & GitHub repository links displayed on the public site.
 */
class OpenSourceController extends Controller
{
    public function __construct(
        private readonly AdminAudit $audit,
    ) {}

    public function index(): View
    {
        $config = [
            'github_url'   => (string) Setting::get('opensource.github_url', 'https://github.com/zefoton-technologies/moneyrecord'),
            'show_navbar'  => (bool) Setting::get('opensource.show_navbar', true),
            'repo_label'   => (string) Setting::get('opensource.repo_label', 'GitHub'),
            'license'      => (string) Setting::get('opensource.license', 'MIT License'),
            'description'  => (string) Setting::get(
                'opensource.description',
                'Money Record adalah proyek open source oleh Zefoton Technologies yang dapat diaudit, dikembangkan, dan di-self-host secara bebas.'
            ),
        ];

        return view('admin.opensource', [
            'config' => $config,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'github_url'  => ['required', 'url', 'max:500'],
            'show_navbar' => ['nullable', 'boolean'],
            'repo_label'  => ['nullable', 'string', 'max:40'],
            'license'     => ['nullable', 'string', 'max:60'],
            'description' => ['nullable', 'string', 'max:300'],
        ]);

        $oldValues = [
            'github_url'  => Setting::get('opensource.github_url'),
            'show_navbar' => Setting::get('opensource.show_navbar'),
            'repo_label'  => Setting::get('opensource.repo_label'),
            'license'     => Setting::get('opensource.license'),
        ];

        $newValues = [
            'github_url'  => trim($data['github_url']),
            'show_navbar' => $request->boolean('show_navbar'),
            'repo_label'  => trim((string) ($data['repo_label'] ?? 'GitHub')) ?: 'GitHub',
            'license'     => trim((string) ($data['license'] ?? 'MIT License')) ?: 'MIT License',
            'description' => trim((string) ($data['description'] ?? '')),
        ];

        Setting::set('opensource.github_url', $newValues['github_url'], 'opensource');
        Setting::set('opensource.show_navbar', $newValues['show_navbar'], 'opensource');
        Setting::set('opensource.repo_label', $newValues['repo_label'], 'opensource');
        Setting::set('opensource.license', $newValues['license'], 'opensource');
        Setting::set('opensource.description', $newValues['description'], 'opensource');

        $this->audit->record(
            $request->user(),
            'system.opensource.updated',
            null,
            $oldValues,
            $newValues,
            'Memperbarui pengaturan Open Source dan URL GitHub.'
        );

        return redirect()->back()->with('status', 'Pengaturan Open Source & URL GitHub berhasil disimpan.');
    }
}
