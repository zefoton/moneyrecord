<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\SharedBookInvitation;
use App\Models\UserNotificationRead;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotificationWebController extends Controller
{
    /**
     * Tandai satu notifikasi (undangan atau pengumuman) sebagai sudah dibaca.
     */
    public function markRead(Request $request): RedirectResponse
    {
        $user = $request->user();
        $type = $request->input('type');
        $id = $request->input('id');

        if (in_array($type, ['invitation', 'announcement'], true) && !empty($id)) {
            UserNotificationRead::firstOrCreate([
                'user_id'           => $user->id,
                'notification_type' => $type,
                'notification_id'   => (string) $id,
            ]);
        }

        return back();
    }

    /**
     * Tandai seluruh notifikasi yang belum dibaca sebagai sudah dibaca.
     */
    public function markAllRead(Request $request): RedirectResponse
    {
        $user = $request->user();

        // 1. Tandai semua pengumuman aktif sebagai sudah dibaca
        $announcements = Announcement::query()
            ->where('is_active', true)
            ->where('starts_at', '<=', now())
            ->where(function ($q) {
                $q->whereNull('ends_at')->orWhere('ends_at', '>=', now());
            })
            ->pluck('id');

        foreach ($announcements as $annId) {
            UserNotificationRead::firstOrCreate([
                'user_id'           => $user->id,
                'notification_type' => 'announcement',
                'notification_id'   => (string) $annId,
            ]);
        }

        // 2. Tandai semua undangan catat bersama pending sebagai sudah dibaca
        $invitations = SharedBookInvitation::query()
            ->where('user_id', $user->id)
            ->where('status', 'pending')
            ->pluck('id');

        foreach ($invitations as $invId) {
            UserNotificationRead::firstOrCreate([
                'user_id'           => $user->id,
                'notification_type' => 'invitation',
                'notification_id'   => (string) $invId,
            ]);
        }

        return back();
    }
}
