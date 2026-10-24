<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\AdminAudit;
use App\Services\DonationService;
use App\Services\SecurityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Modul 1 — donation & support links.
 *
 * URL-only by locked decision 1.3: no QRIS image upload, no file handling.
 * Every write is audited (content.donation_updated) so "who changed the
 * Saweria link?" is a query, not a guess.
 */
class DonationController extends Controller
{
    public function __construct(
        private readonly AdminAudit $audit,
        private readonly SecurityLogger $security,
    ) {}

    public function index(): View
    {
        return view('admin.donasi', [
            'current'   => app(DonationService::class)->config(),
            'platforms' => DonationService::PLATFORMS,
            'icons'     => DonationService::ICONS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $valid = $this->validatePayload($request);

        $old = app(DonationService::class)->config();

        Setting::set('donasi.visible', $request->boolean('visible'), 'donasi');
        Setting::set('donasi.title', $valid['title'], 'donasi');
        Setting::set('donasi.description', $valid['description'], 'donasi');
        Setting::set('donasi.icon', $valid['icon'], 'donasi');
        Setting::set('donasi.platforms', $valid['platforms'], 'donasi');

        $this->audit->record($request->user(), 'content.donation_updated', null, [
            'visible' => $old['visible'],
            'title'   => $old['title'],
        ], [
            'visible' => $request->boolean('visible'),
            'title'   => $valid['title'],
        ], 'Pengaturan donasi diperbarui.');

        $this->security->fromRequest('content.donation_updated', 'success', [
            'visible'   => $request->boolean('visible'),
            'platforms' => count($valid['platforms']),
        ]);

        return back()->with('success', 'Pengaturan donasi disimpan.');
    }

    /**
     * @return array{title: string, description: string, icon: string, platforms: list<array{platform: string, url: string, label: string}>}
     */
    private function validatePayload(Request $request): array
    {
        $rawPlatforms = $request->input('platforms', []);
        if (is_array($rawPlatforms) && !empty($rawPlatforms)) {
            $normalized = [];
            $currentRow = [];
            foreach ($rawPlatforms as $item) {
                if (is_array($item)) {
                    if (isset($item['platform'], $item['url'])) {
                        $normalized[] = $item;
                    } else {
                        if (isset($item['platform'])) $currentRow['platform'] = $item['platform'];
                        if (isset($item['url'])) $currentRow['url'] = $item['url'];
                        if (isset($item['label'])) $currentRow['label'] = $item['label'];

                        if (isset($currentRow['platform'], $currentRow['url'])) {
                            $normalized[] = $currentRow;
                            $currentRow = [];
                        }
                    }
                }
            }
            if (!empty($normalized)) {
                $request->merge(['platforms' => $normalized]);
            }
        }

        $data = $request->validate([
            'title'          => ['required', 'string', 'max:120'],
            'description'    => ['required', 'string', 'max:300'],
            'icon'           => ['required', 'string', Rule::in(array_keys(DonationService::ICONS))],
            'platforms'      => ['nullable', 'array', 'max:12'],
            'platforms.*.platform' => ['required', 'string', Rule::in(array_keys(DonationService::PLATFORMS))],
            'platforms.*.url'      => ['required', 'url', 'max:500'],
            'platforms.*.label'    => ['nullable', 'string', 'max:80'],
        ], [], [
            'title'       => 'judul banner',
            'description' => 'deskripsi ajakan',
            'icon'        => 'ikon',
            'platforms'   => 'tautan platform',
        ]);

        return [
            'title'       => $data['title'],
            'description' => $data['description'],
            'icon'        => $data['icon'],
            'platforms'   => array_values(array_map(
                static fn (array $row) => [
                    'platform' => $row['platform'],
                    'url'      => $row['url'],
                    'label'    => trim((string) ($row['label'] ?? '')),
                ],
                $data['platforms'] ?? []
            )),
        ];
    }
}