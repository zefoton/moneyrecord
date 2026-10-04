<?php

namespace App\Http\Controllers;

use App\Support\HelpArticles;
use Illuminate\View\View;

/**
 * /help — multi-page documentation.
 *
 * Articles live in app/Support/help.php as plain arrays so non-developers can
 * edit the text without touching Blade. Adding a page is one array entry.
 */
class HelpController extends Controller
{
    public function index(): View
    {
        return view('help.index', [
            'groups' => HelpArticles::all(),
        ]);
    }

    public function show(string $slug): View
    {
        $article = HelpArticles::find($slug);

        abort_if($article === null, 404);

        return view('help.show', [
            'article' => $article,
            'related' => HelpArticles::related($slug),
        ]);
    }
}
