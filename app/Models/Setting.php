<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * A runtime-editable key/value setting.
 *
 * Values are stored as text and cast on read by `type`, which lets one table
 * carry a URL, a boolean toggle, a JSON block and a secret API key without
 * needing a schema change every time the panel gains a screen.
 */
class Setting extends Model
{
    use HasUuids;

    public function uniqueIds(): array
    {
        return ['id'];
    }

    protected $keyType = 'string';

    public $incrementing = false;

    /** @var list<string> */
    protected $fillable = [
        'key',
        'group',
        'label',
        'value',
        'type',
        'is_secret',
    ];

    protected function casts(): array
    {
        return [
            'is_secret' => 'boolean',
        ];
    }

    public const TYPES = ['string', 'boolean', 'integer', 'json', 'url', 'color'];

    /** Types the panel may store — a value never loses its shape silently. */
    public static function types(): array
    {
        return self::TYPES;
    }

    /**
     * Read a setting in its typed form.
     *
     * Caching matters: settings are read on every rendered dashboard (donation
     * widget, banner, SEO head), and this must not turn into one query per row
     * per request. The memo lives in the container so forgetMemo() can actually
     * invalidate it after a write — a `static` local cannot be reset from
     * outside its own function.
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        if (! app()->bound('settings.memo')) {
            app()->instance(
                'settings.memo',
                static::query()->get(['key', 'value', 'type'])->keyBy('key')
            );
        }

        $setting = app('settings.memo')->get($key);

        if ($setting === null) {
            return $default;
        }

        return $setting->castValue();
    }

    /** Every setting of a group, keyed by key — one query for a whole panel screen. */
    public static function group(string $group): array
    {
        $rows = static::query()->where('group', $group)->get();

        $out = [];

        foreach ($rows as $row) {
            $out[$row->key] = $row->is_secret
                ? ['type' => $row->type, 'secret' => true, 'value' => null]
                : $row->castValue();
        }

        return $out;
    }

    public static function set(string $key, mixed $value, string $group = 'general'): static
    {
        $type = static::guessType($value);

        /** @var static $row */
        $row = static::query()->firstOrNew(['key' => $key]);

        $row->group = $group;
        $row->value = $type === 'json' ? json_encode($value, JSON_UNESCAPED_SLASHES) : (string) $value;
        $row->type = $type;
        $row->save();

        static::forgetMemo();

        return $row;
    }

    /** Reset the per-request memo — call after any write. */
    public static function forgetMemo(): void
    {
        if (app()->bound('settings.memo')) {
            app()->forgetInstance('settings.memo');
        }
    }

    public function castValue(): mixed
    {
        return match ($this->type) {
            'boolean' => in_array(strtolower((string) $this->value), ['1', 'true', 'yes', 'on'], true),
            'integer' => (int) $this->value,
            'json'    => json_decode((string) $this->value, true),
            default   => $this->value,
        };
    }

    private static function guessType(mixed $value): string
    {
        if (is_bool($value)) {
            return 'boolean';
        }

        if (is_array($value) || is_object($value)) {
            return 'json';
        }

        if (is_int($value)) {
            return 'integer';
        }

        return 'string';
    }
}