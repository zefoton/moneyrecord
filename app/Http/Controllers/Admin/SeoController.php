<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\AdminAudit;
use App\Services\SecurityLogger;
use App\Support\Seo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Bagian 4 — SEO settings panel: meta title/description/keywords, OG image,
 * favicon, robots policy and the JSON-LD organisation block. All stored in
 * the `seo` settings group; robots.txt and sitemap.xml read the same keys.
 */
class SeoController extends Controller
{
    public function __construct(
        private readonly AdminAudit $audit,
        private readonly SecurityLogger $security,
    ) {}

    public function index(): View
    {
        return view('admin.seo', [
            'config'   => Seo::config(),
            'settings' => Seo::SETTINGS,
            'url'      => url('/'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        // Flat names mirror the dotted storage keys, as with backup/mail: a
        // dotted field would make the validator treat it as a nested array.
        $data = $request->validate([
            'seo_title'        => ['nullable', 'string', 'max:190'],
            'seo_description'  => ['nullable', 'string', 'max:400'],
            'seo_keywords'     => ['nullable', 'string', 'max:500'],
            'seo_og_image'     => ['nullable', 'url', 'max:500'],
            'seo_favicon'      => ['nullable', 'url', 'max:500'],
            'seo_favicon_file' => ['nullable', 'image', 'mimes:png,ico,svg,webp', 'max:2048'],
            'seo_logo_file'    => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp,svg', 'max:4096'],
            'seo_robots_allow' => ['nullable', 'boolean'],
            'seo_organization_name' => ['nullable', 'string', 'max:120'],
            'seo_organization_url'  => ['nullable', 'url', 'max:255'],
            'seo_organization_logo' => ['nullable', 'url', 'max:500'],
        ], [], [
            'seo_title'      => 'judul situs',
            'seo_description' => 'deskripsi',
            'seo_keywords'   => 'kata kunci',
            'seo_og_image'   => 'gambar OG',
            'seo_favicon'    => 'favicon',
            'seo_organization_name' => 'nama organisasi',
            'seo_organization_url'  => 'URL organisasi',
            'seo_organization_logo' => 'logo organisasi',
        ]);

        $old = Seo::config();

        if ($request->hasFile('seo_logo_file')) {
            $logoPath = $request->file('seo_logo_file')->store('branding', 'public');
            $data['seo_organization_logo'] = asset('storage/' . $logoPath);
        }

        if ($request->hasFile('seo_favicon_file')) {
            $favPath = $request->file('seo_favicon_file')->store('branding', 'public');
            $data['seo_favicon'] = asset('storage/' . $favPath);
        }

        Setting::set('seo.title', (string) $data['seo_title'], 'seo');
        Setting::set('seo.description', (string) $data['seo_description'], 'seo');
        Setting::set('seo.keywords', (string) $data['seo_keywords'], 'seo');
        Setting::set('seo.og_image', (string) $data['seo_og_image'], 'seo');
        Setting::set('seo.favicon', (string) $data['seo_favicon'], 'seo');
        Setting::set('seo.robots_allow', $request->boolean('seo_robots_allow', true), 'seo');
        Setting::set('seo.organization_name', (string) $data['seo_organization_name'], 'seo');
        Setting::set('seo.organization_url', (string) $data['seo_organization_url'], 'seo');
        Setting::set('seo.organization_logo', (string) $data['seo_organization_logo'], 'seo');

        $this->audit->record($request->user(), 'seo.config_updated', null, [
            'title'      => $old['title'],
            'robots'     => $old['robots_allow'],
        ], [
            'title'      => (string) $data['seo_title'],
            'robots'     => $request->boolean('seo_robots_allow', true),
        ], 'Pengaturan SEO diperbarui.');

        $this->security->fromRequest('seo.config_updated', 'success', [
            'title'  => (string) $data['seo_title'],
            'robots' => $request->boolean('seo_robots_allow', true),
            'og'     => $data['seo_og_image'] ? true : false,
        ]);

        return back()->with('success', 'Pengaturan SEO disimpan.');
    }
}