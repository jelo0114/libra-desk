<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AdminActivityLogController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $tz = 'Asia/Manila';

        $logs = ActivityLog::with('user')
            ->latest('created_at')
            ->limit(250)
            ->get()
            ->map(fn (ActivityLog $log) => [
                'id' => 'LOG-'.$log->id,
                'user' => $log->user?->name ?? 'System',
                'role' => $log->user?->role ?? 'System',
                'action' => $log->action,
                'description' => $log->description,
                'date' => $log->created_at
                    ? Carbon::parse($log->created_at)->timezone($tz)->toDateString()
                    : '',
                'formattedDate' => $log->created_at
                    ? Carbon::parse($log->created_at)->timezone($tz)->format('m/d/Y')
                    : '—',
                'time' => $log->created_at
                    ? Carbon::parse($log->created_at)->timezone($tz)->format('h:i:s A')
                    : '—',
            ]);

        return Inertia::render('Admin/ActivityLogs', [
            'logs' => $logs,
        ]);
    }
}
