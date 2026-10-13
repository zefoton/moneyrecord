<?php

namespace App\Support;

use App\Models\Setting;

/**
 * SEO head settings (Bagian 4) read from the `seo` settings group with
 * sensible marketing defaults, so the partial can emit correct meta even
 * before the owner has filled the panel.
 */
class Seo
{
    public const DEFAULT_TITLE = 'Money Record — Catat Keuangan Pribadi dengan Mudah';
    public const DEFAULT_DESCRIPTION = 'Aplikasi pencatat keuangan pribadi gratis: pemasukan, pengeluaran, aset, hutang piutang, dan asisten AI.';

    public const SETTINGS = [
        'seo.title'           => ['label' => 'Judul situs', 'hint' => 'Dipakai di tag <title> halaman publik dan pratinjau SERP.'],
        'seo.description'     => ['label' => 'Deskripsi', 'hint' => 'Muncul di hasil pencarian Google dan kartu media sosial. Maksimal ~160 karakter.'],
        'seo.keywords'        => ['label' => 'Kata kunci', 'hint' => 'Dipisahkan koma. Dampak SEO terbatas tapi tetap dipasang.'],
        'seo.og_image'        => ['label' => 'Gambar OG (opsional)', 'hint' => 'URL absolut gambar 1200×630 untuk kartu media sosial.'],
        'seo.favicon'         => ['label' => 'Favicon kustom (opsional)', 'hint' => 'URL absolut PNG/ICO. Kosongkan untuk memakai logo bawaan.'],
        'seo.robots_allow'    => ['label' => 'Izinkan perayap (robots)', 'hint' => 'Matikan untuk memblokir Google dari mengindeks halaman publik.'],
        'seo.organization_name' => ['label' => 'Nama organisasi', 'hint' => 'Dipakai JSON-LD Organization/SoftwareApplication.'],
        'seo.organization_url'  => ['label' => 'URL organisasi', 'hint' => 'Alamat kanonik domain, contoh: https://moneyrecord.app'],
        'seo.organization_logo' => ['label' => 'Logo organisasi', 'hint' => 'URL absolute gambar logo.'],
    ];

    public static function config(): array
    {
        // A public page can be rendered before any migration (a fresh deploy,
        // a smoke test without the schema), and the seo head is emitted on
        // every public layout. Seed an empty memo so Setting::get() below
        // returns defaults instead of hitting a missing `settings` table.
        if (! app()->bound('settings.memo') && ! \Illuminate\Support\Facades\Schema::hasTable('settings')) {
            app()->instance('settings.memo', collect());
        }

        return [
            'title'             => (string) Setting::get('seo.title', self::DEFAULT_TITLE),
            'description'       => (string) Setting::get('seo.description', self::DEFAULT_DESCRIPTION),
            'keywords'          => (string) Setting::get('seo.keywords', ''),
            'og_image'          => (string) Setting::get('seo.og_image', ''),
            'favicon'           => (string) Setting::get('seo.favicon', ''),
            'robots_allow'      => (bool) Setting::get('seo.robots_allow', true),
            'organization_name' => (string) Setting::get('seo.organization_name', config('app.name', 'Money Record')),
            'organization_url'  => (string) Setting::get('seo.organization_url', url('/')),
            'organization_logo' => (string) Setting::get('seo.organization_logo', asset('logo/logo-512.png')),
        ];
    }

    /** JSON-LD SoftwareApplication + Organization, null when nothing useful set. */
    public static function jsonLd(): ?array
    {
        $config = self::config();

        if ($config['organization_url'] === '') {
            return null;
        }

        return [
            '@context' => 'https://schema.org',
            '@type'    => 'SoftwareApplication',
            'name'     => config('app.name', 'Money Record'),
            'applicationCategory' => 'FinanceApplication',
            'operatingSystem'     => 'Web',
            'description'         => $config['description'],
            'url'                 => $config['organization_url'],
            'offers'              => [
                '@type' => 'Offer',
                'price' => '0',
                'priceCurrency' => 'IDR',
            ],
            'publisher' => [
                '@type' => 'Organization',
                'name'  => $config['organization_name'],
                'url'   => $config['organization_url'],
                'logo'  => $config['organization_logo'] ? ['@type' => 'ImageObject', 'url' => $config['organization_logo']] : null,
            ],
        ];
    }
}