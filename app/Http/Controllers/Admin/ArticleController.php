<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Services\AdminAudit;
use App\Services\SecurityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * CRUD for the /help documentation articles.
 *
 * The body is a small structured format — a list of sections, each with a
 * heading and bullet lines — rather than free-form HTML. That keeps stored
 * XSS impossible by construction: there is nowhere to put a tag.
 */
class ArticleController extends Controller
{
    public function __construct(
        private readonly AdminAudit $audit,
        private readonly SecurityLogger $security,
    ) {}

    public function index(Request $request): View
    {
        $filter = $request->validate([
            'q'    => ['nullable', 'string', 'max:100'],
            'group' => ['nullable', 'string', 'max:50'],
        ]);

        $articles = Article::query()
            ->with('user')
            ->when($filter['q'] ?? null, function ($query, $q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('title', 'like', "%{$q}%")
                        ->orWhere('summary', 'like', "%{$q}%")
                        ->orWhere('slug', 'like', "%{$q}%");
                });
            })
            ->when($filter['group'] ?? null, fn ($query, $g) => $query->where('group', $g))
            ->orderBy('group')
            ->orderBy('display_order')
            ->paginate(20)
            ->withQueryString();

        return view('admin.articles', [
            'articles' => $articles,
            'filter' => $filter,
            'groups' => Article::selectRaw('DISTINCT `group`')->pluck('group')->sort()->values(),
        ]);
    }

    public function create(): View
    {
        return view('admin.article-form', [
            'article' => null,
            'groups'  => \App\Support\HelpArticles::groups(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatePayload($request);

        $article = Article::create($data + [
            'author_id' => $request->user()->id,
            'display_order' => (int) (Article::max('display_order') ?? 0) + 1,
        ]);

        $this->audit->record($request->user(), 'content.article_created', $article, [], $data, 'Artikel "'.$data['title'].'" dibuat.');
        $this->security->fromRequest('content.article_created', 'success', ['title' => $data['title']]);

        return redirect()->route('admin.articles.index')
            ->with('success', 'Artikel "'.$data['title'].'" dibuat.');
    }

    public function edit(Article $article): View
    {
        return view('admin.article-form', [
            'article' => $article,
            'groups'  => \App\Support\HelpArticles::groups(),
        ]);
    }

    public function update(Request $request, Article $article): RedirectResponse
    {
        $data = $this->validatePayload($request, $article);
        [$old, $new] = AdminAudit::diff(
            array_intersect_key($article->only(['title', 'slug', 'group', 'summary', 'is_published', 'display_order']), $data),
            $data,
        );
        $article->update($data);

        $this->audit->record($request->user(), 'content.article_updated', $article, $old, $new, 'Artikel "'.$data['title'].'" diperbarui.');
        $this->security->fromRequest('content.article_updated', 'success', ['title' => $data['title']]);

        return redirect()->route('admin.articles.index')
            ->with('success', 'Artikel diperbarui.');
    }

    public function destroy(Request $request, Article $article): RedirectResponse
    {
        $title = $article->title;
        $article->delete();

        $this->audit->record($request->user(), 'content.article_deleted', $article, [], ['title' => $title], 'Hapus artikel "'.$title.'".');
        $this->security->fromRequest('content.article_deleted', 'success', ['title' => $title]);

        return back()->with('success', 'Artikel "'.$title.'" dihapus.');
    }

    /** Backtick a column name so reserved words like `group` work. */
    private function quote(string $column): string
    {
        return '`'.$column.'`';
    }

    /**
     * @return array<string, mixed>
     */
    private function validatePayload(Request $request, ?Article $existing = null): array
    {
        $data = $request->validate([
            'title'         => ['required', 'string', 'max:150'],
            'slug'          => ['nullable', 'string', 'max:100', Rule::unique('articles', 'slug')->ignore($existing?->id)],
            'group'         => ['required', 'string', 'max:50'],
            'icon'          => ['nullable', 'string', 'max:80'],
            'summary'       => ['required', 'string', 'max:500'],
            'is_published'  => ['nullable', 'boolean'],
            'display_order' => ['nullable', 'integer', 'min:0', 'max:999'],

            'sections'      => ['required', 'array', 'min:1', 'max:30'],
            'sections.*.heading' => ['required', 'string', 'max:150'],
            'sections.*.body'    => ['nullable', 'array'],
            'sections.*.body.*'  => ['required', 'string', 'max:500'],
        ], [
            'sections.required' => 'Minimal satu bagian isi.',
            'sections.*.heading.required' => 'Judul bagian wajib diisi.',
            'sections.*.body.*.required' => 'Baris isi bagian tidak boleh kosong.',
            'slug.unique' => 'Slug itu sudah dipakai artikel lain.',
        ], [
            'title' => 'judul',
            'group' => 'kategori',
            'summary' => 'ringkasan',
            'sections' => 'isi artikel',
        ]);

        $slug = filled($data['slug'] ?? null)
            ? Str::slug($data['slug'])
            : Article::uniqueSlug($data['title'], $existing?->id);

        if ($existing && $existing->slug !== $slug
            && Article::where('slug', $slug)->exists()) {
            throw ValidationException::withMessages(['slug' => 'Slug itu sudah dipakai.']);
        }

        return [
            'title'         => $data['title'],
            'slug'          => $slug,
            'group'         => $data['group'],
            'icon'          => $data['icon'] ?? 'fa-solid fa-file-lines',
            'summary'       => $data['summary'],
            // Only the two known keys survive — no free-form HTML is stored.
            'sections'      => array_values(array_map(static fn (array $s) => [
                'heading' => $s['heading'],
                'body'    => array_values(array_filter(
                    array_map('trim', $s['body'] ?? []),
                    static fn ($line) => $line !== ''
                )),
            ], $data['sections'])),
            'is_published'  => $request->boolean('is_published'),
            'display_order' => $data['display_order'] ?? 0,
        ];
    }
}
