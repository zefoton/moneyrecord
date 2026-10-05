<?php

namespace App\Models;

/**
 * Role ladder. Ordered by authority, lowest first.
 */
enum UserRole: string
{
    case User = 'user';
    case Admin = 'admin';
    case SuperAdmin = 'superadmin';

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(fn (self $c) => $c->value, self::cases());
    }

    public function label(): string
    {
        return match ($this) {
            self::User       => 'Pengguna',
            self::Admin      => 'Admin',
            self::SuperAdmin => 'Super Admin',
        };
    }

    /** Numeric weight, so "at least admin" is a simple comparison. */
    public function level(): int
    {
        return match ($this) {
            self::User       => 1,
            self::Admin      => 2,
            self::SuperAdmin => 3,
        };
    }

    public function atLeast(self $minimum): bool
    {
        return $this->level() >= $minimum->level();
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::User       => 'badge-neutral',
            self::Admin      => 'badge-info',
            self::SuperAdmin => 'badge-brand',
        };
    }
}
