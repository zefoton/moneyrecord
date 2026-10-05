<?php

namespace App\Console\Commands;

use App\Models\Article;
use App\Models\User;
use App\Support\HelpArticles;
use Illuminate\Console\Command;

/**
 * Copies the bundled help articles into the database so an admin can edit them.
 * Existing rows are left alone unless --force is used, so re-running is safe.
 */
class SeedHelpArticles extends Command
{
    protected $signature = 'moneyrecord:seed-help {--force : Overwrite rows that already exist}';

    protected $description = 'Seed the /help articles from the bundled defaults';

    public function handle(): int
    {
        $authorId = User::orderBy('created_at')->value('id');
        $created = 0;
        $skipped = 0;

        foreach (HelpArticles::all() as $article) {
            $exists = Article::where('slug', $article['slug'])->exists();

            if ($exists && ! $this->option('force')) {
                $skipped++;

                continue;
            }

            Article::updateOrCreate(
                ['slug' => $article['slug']],
                [
                    'title' => $article['title'],
                    'group' => $article['group'],
                    'icon' => $article['icon'],
                    'summary' => $article['summary'],
                    'sections' => $article['sections'],
                    'is_published' => true,
                    'author_id' => $authorId,
                    'display_order' => $created + 1,
                ]
            );

            $created++;
        }

        $this->components->info("Artikel dibuat: {$created}, dilewati: {$skipped}");

        return self::SUCCESS;
    }
}
