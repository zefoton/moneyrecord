<?php

namespace App\Services;

use App\Models\Setting;

/**
 * Modul 1 — donation widget configuration.
 *
 * The brief locked "URL only, no QRIS upload", so a platform is just a name +
 * a link. Everything lives in the `donasi.*` settings group so the panel user
 * can edit it from the UI and the sidebar widget reads it with one memoised
 * get per key.
 */
class DonationService
{
    public const PLATFORMS = [
        'trakteer'       => ['label' => 'Trakteer',       'icon' => 'fa-solid fa-heart'],
        'saweria'        => ['label' => 'Saweria',        'icon' => 'fa-solid fa-mug-hot'],
        'buy-me-a-coffee' => ['label' => 'Buy Me a Coffee', 'icon' => 'fa-solid fa-cup-togo'],
        'patreon'        => ['label' => 'Patreon',        'icon' => 'fa-solid fa-user-ninja'],
    ];

    /** Curated FontAwesome set the admin can pick for the widget badge. */
    public const ICONS = [
        'fa-solid fa-hand-holding-heart' => 'Hand holding heart',
        'fa-solid fa-heart'              => 'Heart',
        'fa-solid fa-mug-hot'            => 'Mug hot',
        'fa-solid fa-cup-togo'           => 'Cup to-go',
        'fa-solid fa-gift'               => 'Gift',
        'fa-solid fa-wine-glass'         => 'Wine glass',
        'fa-solid fa-bowl-food'          => 'Bowl food',
        'fa-solid fa-user-ninja'         => 'Ninja',
    ];

    /** @return array<string, mixed> full config incl. visibility + raw rows. */
    public function config(): array
    {
        return [
            'visible'     => (bool) Setting::get('donasi.visible', false),
            'title'       => (string) Setting::get('donasi.title', 'Dukung Server Kami'),
            'description' => (string) Setting::get('donasi.description', ''),
            'icon'        => (string) Setting::get('donasi.icon', 'fa-solid fa-hand-holding-heart'),
            'platforms'   => (array) Setting::get('donasi.platforms', []),
        ];
    }

    /**
     * What the sidebar widget renders, or null when it should stay hidden.
     *
     * @return array<string, mixed>|null
     */
    public function widget(): ?array
    {
        $config = $this->config();

        if (! $config['visible'] || $config['platforms'] === []) {
            return null;
        }

        $links = [];

        foreach ($config['platforms'] as $row) {
            $key = (string) ($row['platform'] ?? '');
            $meta = self::PLATFORMS[$key] ?? ['label' => ucfirst($key), 'icon' => 'fa-solid fa-link'];

            $links[] = [
                'url'   => (string) ($row['url'] ?? '#'),
                'label' => trim((string) ($row['label'] ?? '')) ?: $meta['label'],
                'icon'  => $meta['icon'],
            ];
        }

        return [
            'title'       => $config['title'],
            'description' => $config['description'],
            'icon'        => $config['icon'],
            'platforms'   => $links,
        ];
    }
}