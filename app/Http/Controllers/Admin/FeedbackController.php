<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FeedbackReport;
use App\Services\AdminAudit;
use App\Services\SecurityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Modul 4 — feedback inbox.
 *
 * Reports carry a user's message, an optional screenshot, and a status the
 * staff can move from new → read → done. Replying stamps the report with the
 * admin's identity so the trail names the person who closed it.
 */
class FeedbackController extends Controller
{
    public function __construct(
        private readonly AdminAudit $audit,
        private readonly SecurityLogger $security,
    ) {}

    public function index(Request $request): View
    {
        $filter = $request->validate([
            'q'      => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:all,new,read,done'],
        ]);

        $status = $filter['status'] ?? 'all';

        $reports = FeedbackReport::query()
            ->with('user')
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->when($filter['q'] ?? null, fn ($q) => $q->where(function ($sub) use ($filter) {
                $sub->where('message', 'like', '%'.$filter['q'].'%')
                    ->orWhere('reply', 'like', '%'.$filter['q'].'%');
            }))
            ->orderByRaw("CASE WHEN status = 'new' THEN 0 ELSE 1 END")
            ->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString();

        return view('admin.feedback', [
            'reports'  => $reports,
            'filter'   => $filter,
            'status'   => $status,
        ]);
    }

    public function show(FeedbackReport $feedback): View
    {
        $feedback->load('user');

        return view('admin.feedback-show', [
            'report' => $feedback,
        ]);
    }

    public function reply(Request $request, FeedbackReport $feedback): RedirectResponse
    {
        $data = $request->validate([
            'reply' => ['required', 'string', 'max:2000'],
        ], [], ['reply' => 'balasan']);

        $feedback->update([
            'reply'         => $data['reply'],
            'replied_at'    => now(),
            'replier_name'  => $request->user()->nama_lengkap ?: $request->user()->username,
            'status'        => FeedbackReport::STATUS_DONE,
        ]);

        $this->audit->record($request->user(), 'feedback.replied', $feedback, [], ['reply' => $data['reply']], 'Balasan feedback #'.$feedback->id.'.');
        $this->security->fromRequest('feedback.replied', 'success', ['id' => $feedback->id]);

        return back()->with('success', 'Balasan terkirim dan laporan ditutup.');
    }

    public function markDone(Request $request, FeedbackReport $feedback): RedirectResponse
    {
        $was = $feedback->status;
        $feedback->update(['status' => FeedbackReport::STATUS_DONE]);

        $this->audit->record($request->user(), 'feedback.marked_done', $feedback, ['status' => $was], ['status' => FeedbackReport::STATUS_DONE], 'Tutup feedback #'.$feedback->id.'.');
        $this->security->fromRequest('feedback.marked_done', 'success', ['id' => $feedback->id]);

        return back()->with('success', 'Laporan ditandai selesai.');
    }

    public function reopen(Request $request, FeedbackReport $feedback): RedirectResponse
    {
        $was = $feedback->status;
        $feedback->update(['status' => FeedbackReport::STATUS_READ]);

        $this->audit->record($request->user(), 'feedback.reopened', $feedback, ['status' => $was], ['status' => FeedbackReport::STATUS_READ], 'Buka kembali feedback #'.$feedback->id.'.');
        $this->security->fromRequest('feedback.reopened', 'success', ['id' => $feedback->id]);

        return back()->with('success', 'Laporan dibuka kembali.');
    }

    /** The screenshot is stored off the web root and served only to admins. */
    public function screenshot(FeedbackReport $feedback): BinaryFileResponse
    {
        $path = $feedback->screenshot_path;

        abort_if(! $path || ! Storage::disk('local')->exists($path), 404);

        return response()->file(Storage::disk('local')->path($path));
    }
}