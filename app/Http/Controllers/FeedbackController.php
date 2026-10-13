<?php

namespace App\Http\Controllers;

use App\Models\FeedbackReport;
use App\Services\SecurityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * User-side feedback submission (Modul 4).
 *
 * Every report is stamped with the author's identity and marked with the
 * category + an optional screenshot so the inbox has something to act on.
 */
class FeedbackController extends Controller
{
    public function create(Request $request): View
    {
        $feedbacks = $request->user()->feedbackReports()->paginate(10);

        return view('pages.feedback', [
            'categories' => FeedbackReport::CATEGORIES,
            'feedbacks'  => $feedbacks,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'category'   => ['required', 'string', 'in:'.implode(',', FeedbackReport::CATEGORIES)],
            'message'    => ['required', 'string', 'min:5', 'max:2000'],
            'screenshot' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:5120'],
        ], [], [
            'category' => 'kategori',
            'message'  => 'pesan',
        ]);

        $screenshot = null;
        if ($request->hasFile('screenshot')) {
            $screenshot = $request->file('screenshot')->store('feedback', 'local');
        }

        $report = FeedbackReport::create([
            'user_id'         => $request->user()->id,
            'category'        => $data['category'],
            'message'         => $data['message'],
            'screenshot_path' => $screenshot,
            'status'          => FeedbackReport::STATUS_NEW,
            'ip'              => $request->ip(),
            'user_agent'      => mb_substr((string) $request->userAgent(), 0, 250),
        ]);

        app(SecurityLogger::class)->fromRequest('feedback.submitted', 'success', [
            'id'       => $report->id,
            'category' => $data['category'],
        ]);

        return redirect()->route('feedback.create')
            ->with('success', 'Terima kasih! Masukanmu sudah masuk ke tim kami.');
    }
}