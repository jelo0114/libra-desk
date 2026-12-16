<?php

namespace App\Http\Controllers;

use App\Models\UserNotification;
use App\Services\NotificationDestination;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class UserNotificationController extends Controller
{
    public function index(Request $request): Response
    {
        $notifications = UserNotification::query()
            ->where('user_id', $request->user()->getKey())
            ->where('type', '<>', 'chat')
            ->latest('created_at')
            ->limit(250)
            ->get(['id', 'type', 'title', 'message', 'read_at', 'created_at'])
            ->map(fn (UserNotification $notification): array => [
                'id' => $notification->getKey(),
                'type' => $notification->type,
                'title' => $notification->title,
                'message' => $notification->message,
                'read' => $notification->read_at !== null,
                'date' => $notification->created_at
                    ? Carbon::parse($notification->created_at)->timezone('Asia/Manila')->format('m/d/Y h:i:s A')
                    : '—',
                'actionUrl' => app(NotificationDestination::class)->for($notification, $request->user()),
            ]);

        return Inertia::render($request->user()->isAdmin() ? 'Admin/Notifications' : 'Borrower/Notifications', [
            'notifications' => $notifications,
            'unreadCount' => UserNotification::query()
                ->where('user_id', $request->user()->getKey())
                ->where('type', '<>', 'chat')
                ->whereNull('read_at')
                ->count(),
        ]);
    }

    public function markRead(Request $request, UserNotification $notification): RedirectResponse
    {
        abort_unless(
            $notification->user_id === $request->user()->getKey() && $notification->type !== 'chat',
            404,
        );
        $notification->update(['read_at' => now()]);

        return back(303);
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        UserNotification::query()
            ->where('user_id', $request->user()->getKey())
            ->where('type', '<>', 'chat')
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return back(303);
    }
}
