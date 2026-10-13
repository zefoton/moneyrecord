<?php

namespace App\Support;

use App\Models\Category;
use App\Models\User;

/**
 * Modul 3 — default category templates.
 *
 * Single source of truth for the seeded categories (1.3.1). Each entry pairs a
 * FontAwesome class with a palette hex so new accounts get a colourful,
 * actionable category list instead of six plain text rows.
 */
final class CategoryTemplates
{
    private const TYPES = [
        'income' => [
            ['name' => 'Gaji',          'icon' => 'fa-solid fa-sack-dollar',  'color' => '#10b981'],
            ['name' => 'Bonus',         'icon' => 'fa-solid fa-gift',         'color' => '#f59e0b'],
            ['name' => 'Usaha',         'icon' => 'fa-solid fa-store',        'color' => '#3b82f6'],
        ],
        'expense' => [
            ['name' => 'Makan & Minum', 'icon' => 'fa-solid fa-utensils',     'color' => '#f97316'],
            ['name' => 'Transportasi',  'icon' => 'fa-solid fa-car',          'color' => '#8b5cf6'],
            ['name' => 'Tagihan',       'icon' => 'fa-solid fa-file-invoice', 'color' => '#ef4444'],
        ],
    ];

    /** Palette a newly typed (wizard / custom) category falls back to. */
    private const PALETTE = [
        'income' => [
            ['fa-solid fa-coins', '#10b981'],
            ['fa-solid fa-hand-holding-dollar', '#f59e0b'],
            ['fa-solid fa-briefcase', '#3b82f6'],
        ],
        'expense' => [
            ['fa-solid fa-cart-shopping', '#f97316'],
            ['fa-solid fa-house', '#8b5cf6'],
            ['fa-solid fa-truck-fast', '#ef4444'],
        ],
    ];

    /** @return list<array{name: string, icon: string, color: string}> */
    public static function byType(string $type): array
    {
        return self::TYPES[$type] ?? [];
    }

    /** @return array{icon: string, color: string} */
    public static function paletteAt(string $type, int $order): array
    {
        $list = self::PALETTE[$type] ?? self::PALETTE['expense'];
        $slot = $list[$order % count($list)];

        return ['icon' => $slot[0], 'color' => $slot[1]];
    }

    /**
     * Seed a fresh account with the default categories.
     *
     * @return int number of rows created
     */
    public static function seedFor(User $user): int
    {
        $order = 0;

        foreach (['income', 'expense'] as $type) {
            foreach (self::byType($type) as $tpl) {
                Category::create([
                    'user_id'       => $user->id,
                    'name'          => $tpl['name'],
                    'type'          => $type,
                    'icon'          => $tpl['icon'],
                    'color'         => $tpl['color'],
                    'display_order' => ++$order,
                ]);
            }
        }

        return $order;
    }
}