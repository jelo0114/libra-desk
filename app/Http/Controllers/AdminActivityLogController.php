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
        $filters = $request->validate([
            'search' => ['sometimes', 'nullable', 'string', 'max:150'],
            'action' => ['sometimes', 'nullable', 'string', 'max:150'],
            'date' => ['sometimes', 'nullable', 'date'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ]);
        $query = ActivityLog::query()
            ->select(['id', 'user_id', 'action', 'description', 'created_at', 'metadata'])
            ->with('user:id,name,role');

        if (! empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(function ($query) use ($search): void {
                $query->where('description', 'like', "%{$search}%")
                    ->orWhere('action', 'like', "%{$search}%")
                    ->orWhere('id', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($userQuery) => $userQuery->where('name', 'like', "%{$search}%"));
            });
        }

        if (! empty($filters['action']) && $filters['action'] !== 'All') {
            $query->where('action', $filters['action']);
        }

        if (! empty($filters['date'])) {
            $query->whereDate('created_at', $filters['date']);
        }

        $logs = $query
            ->latest('created_at')
            ->latest('id')
            ->paginate(50)
            ->withQueryString()
            ->through(fn (ActivityLog $log): array => [
                'id' => 'LOG-'.$log->id,
                'user' => $log->user?->name ?? 'System',
                'role' => $log->user?->role ?? 'System',
                'action' => $log->action,
                'description' => $log->description,
                'category' => $log->metadata['category'] ?? '—',
                'changes' => isset($log->metadata['previous_value']) || isset($log->metadata['new_value'])
                    ? json_encode([
                        'previous' => $log->metadata['previous_value'] ?? null,
                        'new' => $log->metadata['new_value'] ?? null,
                    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                    : '—',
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
            'actions' => ActivityLog::query()->distinct()->orderBy('action')->pluck('action'),
            'filters' => [
                'search' => $filters['search'] ?? '',
                'action' => $filters['action'] ?? 'All',
                'date' => $filters['date'] ?? '',
            ],
        ]);
    }
}
