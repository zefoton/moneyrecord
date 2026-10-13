<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Services\AdminAudit;
use App\Services\SecurityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Modul 4 — in-app announcements (broadcast).
 *
 * The body is stored as Markdown and rendered through the same sanitizer that
 * guards AI output, so a stored announcement can never run raw HTML on every
 * user's dashboard.
 */
class AnnouncementController extends Controller
{
    public function __construct(
        private readonly AdminAudit $audit,
        private readonly SecurityLogger $security,
    ) {}

    public function index(): View
    {
        return view('admin.announcements', [
            'announcements' => Announcement::query()->orderByDesc('created_at')->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('admin.announcement-form', ['announcement' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatePayload($request);

        $announcement = Announcement::create($data);

        $this->audit->record($request->user(), 'content.announcement_created', $announcement, [], ['title' => $data['title']], 'Buat pengumuman "'.$data['title'].'".');
        $this->security->fromRequest('content.announcement_created', 'success', ['title' => $data['title']]);

        return redirect()->route('admin.announcements.index')
            ->with('success', 'Pengumuman "'.$data['title'].'" dibuat.');
    }

    public function edit(Announcement $announcement): View
    {
        return view('admin.announcement-form', ['announcement' => $announcement]);
    }

    public function update(Request $request, Announcement $announcement): RedirectResponse
    {
        $data = $this->validatePayload($request, $announcement);

        [$old, $new] = AdminAudit::diff(
            $announcement->only(['title', 'is_published']),
            ['title' => $data['title'], 'is_published' => $data['is_published']],
        );

        $announcement->update($data);

        $this->audit->record($request->user(), 'content.announcement_updated', $announcement, $old, $new, 'Pengumuman "'.$data['title'].'" diperbarui.');
        $this->security->fromRequest('content.announcement_updated', 'success', ['title' => $data['title']]);

        return redirect()->route('admin.announcements.index')
            ->with('success', 'Pengumuman diperbarui.');
    }

    public function destroy(Request $request, Announcement $announcement): RedirectResponse
    {
        $title = $announcement->title;
        $announcement->delete();

        $this->audit->record($request->user(), 'content.announcement_deleted', $announcement, [], ['title' => $title], 'Hapus pengumuman "'.$title.'".');
        $this->security->fromRequest('content.announcement_deleted', 'success', ['title' => $title]);

        return back()->with('success', 'Pengumuman "'.$title.'" dihapus.');
    }

    /**
     * @return array{title: string, body: string, is_published: bool, starts_at: ?string, ends_at: ?string}
     */
    private function validatePayload(Request $request, ?Announcement $existing = null): array
    {
        $data = $request->validate([
            'title'        => ['required', 'string', 'max:150'],
            'body'         => ['required', 'string', 'max:4000'],
            'is_published' => ['nullable', 'boolean'],
            'starts_at'    => ['nullable', 'date'],
            'ends_at'      => ['nullable', 'date', 'after_or_equal:starts_at'],
        ], [], [
            'title' => 'judul',
            'body'  => 'isi pengumuman',
        ]);

        return [
            'title'        => $data['title'],
            'body'         => $data['body'],
            'is_published' => $request->boolean('is_published'),
            'starts_at'    => $data['starts_at'] ?? null,
            'ends_at'      => $data['ends_at'] ?? null,
        ];
    }
}