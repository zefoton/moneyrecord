<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Changelog;
use App\Services\AdminAudit;
use App\Services\SecurityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ChangelogController extends Controller
{
    public function __construct(
        private readonly AdminAudit $audit,
        private readonly SecurityLogger $security,
    ) {}

    public function index(): View
    {
        $changelogs = Changelog::query()
            ->orderBy('display_order')
            ->orderByDesc('release_date')
            ->paginate(15);

        return view('admin.changelog.index', [
            'changelogs' => $changelogs,
        ]);
    }

    public function create(): View
    {
        return view('admin.changelog.form', [
            'changelog' => null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatePayload($request);

        $changelog = Changelog::create($data);

        $this->audit->record($request->user(), 'content.changelog_created', $changelog, [], ['version' => $data['version']], 'Buat catatan rilis "'.$data['version'].'".');
        $this->security->fromRequest('content.changelog_created', 'success', ['version' => $data['version']]);

        return redirect()->route('admin.changelog.index')
            ->with('success', 'Catatan rilis '.$data['version'].' berhasil dibuat.');
    }

    public function edit(Changelog $changelog): View
    {
        return view('admin.changelog.form', [
            'changelog' => $changelog,
        ]);
    }

    public function update(Request $request, Changelog $changelog): RedirectResponse
    {
        $data = $this->validatePayload($request, $changelog);

        [$old, $new] = AdminAudit::diff(
            $changelog->only(['version', 'title', 'is_published']),
            ['version' => $data['version'], 'title' => $data['title'], 'is_published' => $data['is_published']]
        );

        $changelog->update($data);

        $this->audit->record($request->user(), 'content.changelog_updated', $changelog, $old, $new, 'Perbarui catatan rilis "'.$data['version'].'".');
        $this->security->fromRequest('content.changelog_updated', 'success', ['version' => $data['version']]);

        return redirect()->route('admin.changelog.index')
            ->with('success', 'Catatan rilis '.$data['version'].' berhasil diperbarui.');
    }

    public function destroy(Request $request, Changelog $changelog): RedirectResponse
    {
        $version = $changelog->version;
        $changelog->delete();

        $this->audit->record($request->user(), 'content.changelog_deleted', $changelog, [], ['version' => $version], 'Hapus catatan rilis "'.$version.'".');
        $this->security->fromRequest('content.changelog_deleted', 'success', ['version' => $version]);

        return redirect()->route('admin.changelog.index')
            ->with('success', 'Catatan rilis '.$version.' berhasil dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validatePayload(Request $request, ?Changelog $existing = null): array
    {
        $validated = $request->validate([
            'version'       => ['required', 'string', 'max:50'],
            'title'         => ['required', 'string', 'max:255'],
            'badge_label'   => ['nullable', 'string', 'max:100'],
            'badge_class'   => ['nullable', 'string', 'max:50'],
            'summary'       => ['nullable', 'string'],
            'items_text'    => ['nullable', 'string'],
            'release_date'  => ['nullable', 'date'],
            'display_order' => ['nullable', 'integer'],
            'is_published'  => ['nullable', 'boolean'],
        ]);

        // Clean any long em-dashes (— or –) into regular hyphens (-)
        $cleanString = fn (?string $s) => $s !== null ? str_replace(['—', '–', '&mdash;'], '-', $s) : null;

        $items = [];
        if (!empty($validated['items_text'])) {
            $lines = explode("\n", $validated['items_text']);
            foreach ($lines as $line) {
                $trimmed = trim($line);
                if ($trimmed !== '') {
                    $items[] = str_replace(['—', '–', '&mdash;'], '-', $trimmed);
                }
            }
        }

        return [
            'version'       => $cleanString($validated['version']),
            'title'         => $cleanString($validated['title']),
            'badge_label'   => $cleanString($validated['badge_label'] ?? null),
            'badge_class'   => $validated['badge_class'] ?? 'badge-brand',
            'summary'       => $cleanString($validated['summary'] ?? null),
            'items'         => $items,
            'release_date'  => $validated['release_date'] ?? null,
            'display_order' => (int) ($validated['display_order'] ?? 0),
            'is_published'  => $request->boolean('is_published'),
        ];
    }
}
