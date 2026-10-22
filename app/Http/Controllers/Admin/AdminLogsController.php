<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\SecurityLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminLogsController extends Controller
{
    /**
     * Display administrative audit logs and authentication/security logs.
     */
    public function index(Request $request): View
    {
        $tab = $request->query('tab', 'audit');
        if (! in_array($tab, ['audit', 'security'], true)) {
            $tab = 'audit';
        }

        $q = trim((string) $request->query('q', ''));
        $from = $request->query('from');
        $to = $request->query('to');
        $filterEvent = $request->query('event');

        if ($tab === 'security') {
            $query = SecurityLog::query()->latest('created_at');

            if ($q !== '') {
                $query->where(function ($sub) use ($q) {
                    $sub->where('user_name', 'like', "%{$q}%")
                        ->orWhere('ip', 'like', "%{$q}%")
                        ->orWhere('event', 'like', "%{$q}%");
                });
            }

            if ($filterEvent) {
                $query->where('event', $filterEvent);
            }

            if ($from) {
                $query->whereDate('created_at', '>=', $from);
            }
            if ($to) {
                $query->whereDate('created_at', '<=', $to);
            }

            $logs = $query->paginate(25)->withQueryString();
            $events = SecurityLog::query()->distinct()->pluck('event')->filter()->values();
        } else {
            $query = AdminAuditLog::query()->latest('created_at');

            if ($q !== '') {
                $query->where(function ($sub) use ($q) {
                    $sub->where('actor_name', 'like', "%{$q}%")
                        ->orWhere('subject_label', 'like', "%{$q}%")
                        ->orWhere('summary', 'like', "%{$q}%")
                        ->orWhere('ip', 'like', "%{$q}%")
                        ->orWhere('action', 'like', "%{$q}%");
                });
            }

            if ($filterEvent) {
                $query->where('action', $filterEvent);
            }

            if ($from) {
                $query->whereDate('created_at', '>=', $from);
            }
            if ($to) {
                $query->whereDate('created_at', '<=', $to);
            }

            $logs = $query->paginate(25)->withQueryString();
            $events = AdminAuditLog::query()->distinct()->pluck('action')->filter()->values();
        }

        $auditCount = AdminAuditLog::query()->count();
        $securityCount = SecurityLog::query()->count();

        return view('admin.logs', [
            'tab'           => $tab,
            'logs'          => $logs,
            'events'        => $events,
            'q'             => $q,
            'from'          => $from,
            'to'            => $to,
            'filterEvent'   => $filterEvent,
            'auditCount'    => $auditCount,
            'securityCount' => $securityCount,
        ]);
    }
}
