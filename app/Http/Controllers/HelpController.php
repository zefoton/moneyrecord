<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Support\HelpArticles;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * /help — multi-page documentation.
 *
 * Articles live in the database so an admin can write and edit them. The
 * bundled HelpArticles array stays as the fallback (and the source used to seed
 * the database), so a fresh install is never left with an empty help section.
 */
class HelpController extends Controller
{
    public function index(): View
    {
        // Flat list; the view does the grouping so DB-backed and bundled
        // articles take the exact same path.
        return view('help.index', [
            'groups' => $this->articles(),
        ]);
    }

    public function show(Request $request, string $slug): View
    {
        $article = Article::published()->where('slug', $slug)->first();

        // Fall back to the bundled article so existing links keep working.
        $data = $article?->toHelpArray() ?? HelpArticles::find($slug);

        abort_if($data === null, 404);

        return view('help.show', [
            'article' => $data,
            'related' => $this->related($slug, $data['group']),
        ]);
    }

    /**
     * Published articles, falling back to the bundled set when the database has
     * nothing yet — a fresh install still gets a full help section.
     *
     * @return \Illuminate\Support\Collection<int, array>
     */
    private function articles()
    {
        $articles = Article::published()
            ->orderBy('group')
            ->orderBy('display_order')
            ->get()
            ->map(fn (Article $a) => $a->toHelpArray());

        return $articles->isEmpty()
            ? collect(HelpArticles::all())
            : $articles;
    }

    /** @return list<array{slug: string, title: string, summary: string}> */
    private function related(string $slug, string $group): array
    {
        return Article::published()
            ->where('slug', '!=', $slug)
            ->where('group', $group)
            ->orderBy('display_order')
            ->limit(3)
            ->get()
            ->map(fn (Article $a) => [
                'slug' => $a->slug,
                'title' => $a->title,
                'summary' => $a->summary,
            ])
            ->all();
    }
}
