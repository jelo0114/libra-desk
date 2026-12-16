<?php

namespace App\Http\Middleware;

use App\Models\UserNotification;
use App\Models\UserSetting;
use App\Services\NotificationDestination;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $settings = $user?->settings;

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'username' => $user->username,
                    'role' => $user->role,
                    'profilePhotoUrl' => $user->profile_photo_path
                        ? '/storage/'.ltrim(preg_replace('#^storage/#', '', $user->profile_photo_path), '/')
                        : null,
                ] : null,
            ],
            'unreadNotificationsCount' => $user
                ? UserNotification::query()
                    ->where('user_id', $user->getKey())
                    ->where('type', '<>', 'chat')
                    ->whereNull('read_at')
                    ->count()
                : 0,
            'notificationsPreview' => $user
                ? UserNotification::query()
                    ->where('user_id', $user->getKey())
                    ->where('type', '<>', 'chat')
                    ->latest('created_at')
                    ->limit(5)
                    ->get(['id', 'title', 'message', 'read_at', 'created_at'])
                    ->map(fn (UserNotification $notification): array => [
                        'id' => $notification->getKey(),
                        'title' => $notification->title,
                        'message' => $notification->message,
                        'read' => $notification->read_at !== null,
                        'createdAt' => $notification->created_at?->timezone('Asia/Manila')->format('m/d/Y h:i A'),
                        'actionUrl' => app(NotificationDestination::class)->for($notification, $user),
                    ])
                    ->all()
                : [],
            'userSettings' => $user ? [
                'accountPreferences' => $settings?->effectiveAccountPreferences()
                    ?? UserSetting::DEFAULT_ACCOUNT_PREFERENCES,
            ] : null,
            'flash' => [
                'status' => fn () => $request->session()->get('status'),
                'passwordReset' => fn () => $request->session()->get('passwordReset'),
                'rememberedLogin' => fn () => $request->session()->get('auth.remembered_login'),
            ],
        ];
    }
}
