<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * A documentation page under /help, editable by an admin.
 */
class Article extends Model
{
    use HasFactory, HasUuids;

    public function uniqueIds(): array
    {
        return ['id'];
    }

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = [
        'slug', 'title', 'group', 'icon', 'summary', 'sections',
        'display_order', 'is_published', 'author_id',
    ];

    protected function casts(): array
    {
        return [
            'sections' => 'array',
            'is_published' => 'boolean',
            'display_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        // Slugs stay URL-safe and unique without the caller thinking about it.
        static::saving(function (self $article) {
            if (blank($article->slug)) {
                $article->slug = static::uniqueSlug($article->title);
            } else {
                $article->slug = Str::slug($article->slug);
            }
        });
    }

    public static function uniqueSlug(string $title, ?string $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'artikel';
        $slug = $base;
        $i = 2;

        while (static::query()
            ->where('slug', $slug)
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
            ->exists()
        ) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('is_published', true);
    }

    /**
     * Shape the view layer already expects, so DB-backed and bundled articles
     * render through exactly the same template.
     *
     * @return array{slug: string, title: string, group: string, icon: string, summary: string, sections: list<array{heading: string, body: list<string>}>}
     */
    public function toHelpArray(): array
    {
        return [
            'slug' => $this->slug,
            'title' => $this->title,
            'group' => $this->group,
            'icon' => $this->icon,
            'summary' => $this->summary,
            'sections' => array_values(array_map(static fn (array $s) => [
                'heading' => (string) ($s['heading'] ?? ''),
                'body' => array_values(array_map('strval', $s['body'] ?? [])),
            ], $this->sections ?? [])),
        ];
    }

    /** Estimated reading time, used on the index page. */
    public function readingMinutes(): int
    {
        $words = str_word_count(strip_tags(json_encode($this->sections)));

        return max(1, (int) ceil($words / 200));
    }
}
