<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use App\Models\UserSetting;
use App\Services\AccountDeletionService;
use App\Services\Auth\RememberTokenService;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AccountController extends Controller
{
    public function profile(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render($user->isAdmin() ? 'Admin/Profile' : 'Borrower/Profile', [
            'profile' => [
                'id' => $user->getKey(),
                'name' => $user->name,
                'username' => $user->username,
                'email' => $user->email,
                'phone' => $user->phone,
                'address' => $user->address,
                'role' => $user->role,
                'status' => $user->status ?? 'Active',
                'registeredAt' => $user->created_at?->timezone('Asia/Manila')->format('m/d/Y'),
                'photoUrl' => $user->profile_photo_path
                    ? '/storage/'.ltrim(preg_replace('#^storage/#', '', $user->profile_photo_path), '/')
                    : null,
            ],
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();
        $request->merge([
            'name' => is_string($request->input('name')) ? trim($request->input('name')) : $request->input('name'),
            'username' => is_string($request->input('username')) ? trim($request->input('username')) : $request->input('username'),
            'email' => is_string($request->input('email')) ? trim($request->input('email')) : $request->input('email'),
            'phone' => is_string($request->input('phone')) ? trim($request->input('phone')) : $request->input('phone'),
            'address' => is_string($request->input('address')) ? trim($request->input('address')) : $request->input('address'),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'username' => [
                'required',
                'string',
                'min:3',
                'max:50',
                'regex:/^[a-zA-Z0-9._-]+$/',
                Rule::unique('users', 'username')->ignore($user->getKey()),
            ],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->getKey())],
            'phone' => $user->isBorrower()
                ? ['nullable', 'string', 'digits:11']
                : ['nullable', 'string', 'max:20', 'regex:/^(?=(?:.*[0-9]){7,})\+?[0-9][0-9\s().-]{5,18}[0-9]$/'],
            'address' => ['nullable', 'string', 'max:1000'],
            'profile_picture' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $oldPhoto = $user->profile_photo_path;
        $newPhoto = isset($validated['profile_picture'])
            ? $validated['profile_picture']->store('profiles', 'public')
            : null;

        DB::transaction(function () use ($user, $validated, $newPhoto, $request): void {
            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->getKey());
            $lockedUser->name = $validated['name'];
            $lockedUser->username = $validated['username'];
            $lockedUser->email = $validated['email'] ?? null;
            $lockedUser->phone = $validated['phone'] ?? null;
            $lockedUser->address = $validated['address'] ?? null;

            if ($newPhoto !== null) {
                $lockedUser->profile_photo_path = $newPhoto;
            }

            if ($lockedUser->isDirty()) {
                $lockedUser->save();
                $this->logActivity($request, 'Profile updated', 'Updated account profile details.');
            }
        }, 3);

        if ($newPhoto !== null && $oldPhoto !== null) {
            Storage::disk('public')->delete($oldPhoto);
        }

        return back(303)->with('status', 'Profile updated successfully.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);
        $user = $request->user();

        if (! Hash::check($validated['current_password'], $user->password)) {
            return back()->withErrors(['current_password' => 'The current password is incorrect.']);
        }

        if (Hash::check($validated['password'], $user->password)) {
            return back()->withErrors(['password' => 'Choose a password different from your current password.']);
        }

        DB::transaction(function () use ($request, $user, $validated): void {
            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->getKey());
            $lockedUser->password = $validated['password'];
            $lockedUser->save();
            $this->logActivity($request, 'Password changed', 'Changed account password.', ['category' => 'Security']);
        }, 3);

        app(NotificationService::class)->send(
            $user,
            'account_security',
            'Password changed',
            'Your account password was changed.',
            'password-changed-'.$user->getKey().'-'.now()->timestamp,
        );

        return back(303)->with('status', 'Password changed successfully.');
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $user = $request->user();
        $submittedNotifications = $request->input('notifications', []);
        $legacySettingsRequest = is_array($submittedNotifications)
            && (array_key_exists('borrowing', $submittedNotifications)
                || array_key_exists('returns', $submittedNotifications));
        $existingSettings = UserSetting::query()->find($user->getKey());
        $accountDefaults = $existingSettings?->effectiveAccountPreferences()
            ?? UserSetting::DEFAULT_ACCOUNT_PREFERENCES;
        $notifications = is_array($submittedNotifications)
            ? array_replace(
                $existingSettings?->effectiveNotificationPreferences() ?? UserSetting::DEFAULT_NOTIFICATION_PREFERENCES,
                $submittedNotifications,
            )
            : $submittedNotifications;
        if (is_array($submittedNotifications)) {
            foreach ([
                'borrowing' => ['borrowing_request_updates'],
                'returns' => ['return_request_updates'],
                'reminders' => ['due_date_reminders', 'overdue_book_alerts'],
                'fines' => ['fine_notifications'],
            ] as $legacyKey => $preferenceKeys) {
                if (array_key_exists($legacyKey, $submittedNotifications)) {
                    foreach ($preferenceKeys as $preferenceKey) {
                        if (! array_key_exists($preferenceKey, $submittedNotifications)) {
                            $notifications[$preferenceKey] = (bool) $submittedNotifications[$legacyKey];
                        }
                    }
                    unset($notifications[$legacyKey]);
                }
            }
            unset(
                $notifications['borrowing'],
                $notifications['returns'],
                $notifications['reminders'],
                $notifications['fines'],
                $notifications['account'],
            );
        }
        $request->merge([
            'display_name' => $request->input('display_name', $user->name),
            'language' => $request->input('language', $accountDefaults['language']),
            'date_format' => $request->input('date_format', $accountDefaults['date_format']),
            'time_format' => $request->input('time_format', $accountDefaults['time_format']),
            'notifications' => $notifications,
        ]);

        $validated = $request->validate([
            'compact_layout' => ['required', 'boolean'],
            'display_name' => ['required', 'string', 'min:2', 'max:255'],
            'language' => ['required', Rule::in(['en', 'fil'])],
            'date_format' => ['required', Rule::in(['m/d/Y', 'd/m/Y', 'Y-m-d'])],
            'time_format' => ['required', Rule::in(['h:i:s A', 'H:i:s'])],
            'notifications' => ['required', 'array:borrowing_request_updates,return_request_updates,due_date_reminders,overdue_book_alerts,fine_notifications,library_announcements'],
            'notifications.borrowing_request_updates' => ['required', 'boolean'],
            'notifications.return_request_updates' => ['required', 'boolean'],
            'notifications.due_date_reminders' => ['required', 'boolean'],
            'notifications.overdue_book_alerts' => ['required', 'boolean'],
            'notifications.fine_notifications' => ['required', 'boolean'],
            'notifications.library_announcements' => ['required', 'boolean'],
        ]);
        $preferences = $legacySettingsRequest
            ? ['compact_layout' => (bool) $validated['compact_layout']]
            : [
                ...UserSetting::DEFAULT_ACCOUNT_PREFERENCES,
                'compact_layout' => (bool) $validated['compact_layout'],
                'language' => $validated['language'],
                'date_format' => $validated['date_format'],
                'time_format' => $validated['time_format'],
            ];
        $notificationPreferences = array_map('boolval', $validated['notifications']);

        DB::transaction(function () use ($request, $user, $preferences, $notificationPreferences, $validated): void {
            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->getKey());
            $settings = UserSetting::query()
                ->whereKey($user->getKey())
                ->lockForUpdate()
                ->firstOrNew(['user_id' => $user->getKey()]);
            $previous = [
                'display_name' => $lockedUser->name,
                'account_preferences' => $settings->account_preferences ?? [],
                'notification_preferences' => $settings->notification_preferences ?? [],
            ];
            $storedAccountPreferences = $settings->account_preferences ?? [];
            $storedNotificationPreferences = $settings->notification_preferences ?? [];
            ksort($storedAccountPreferences);
            ksort($storedNotificationPreferences);
            ksort($preferences);
            ksort($notificationPreferences);
            $changed = $storedAccountPreferences !== $preferences
                || $storedNotificationPreferences !== $notificationPreferences
                || $lockedUser->name !== $validated['display_name'];

            if ($changed) {
                $lockedUser->name = $validated['display_name'];
                $lockedUser->save();
                $settings->account_preferences = $preferences;
                $settings->notification_preferences = $notificationPreferences;
                $settings->save();
                $this->logActivity(
                    $request,
                    'Account settings updated',
                    'Updated personal account and notification preferences.',
                    [
                        'category' => 'Account Preferences',
                        'previous_value' => $previous,
                        'new_value' => [
                            'display_name' => $lockedUser->name,
                            'account_preferences' => $preferences,
                            'notification_preferences' => $notificationPreferences,
                        ],
                    ],
                );
            }
        }, 3);

        return back(303)->with('status', 'Account settings saved.');
    }

    public function updateNotifications(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'notifications' => ['required', 'array:borrowing_request_updates,return_request_updates,due_date_reminders,overdue_book_alerts,fine_notifications,library_announcements'],
            'notifications.borrowing_request_updates' => ['required', 'boolean'],
            'notifications.return_request_updates' => ['required', 'boolean'],
            'notifications.due_date_reminders' => ['required', 'boolean'],
            'notifications.overdue_book_alerts' => ['required', 'boolean'],
            'notifications.fine_notifications' => ['required', 'boolean'],
            'notifications.library_announcements' => ['required', 'boolean'],
        ]);

        $this->persistNotificationPreferences(
            $request,
            array_map('boolval', $validated['notifications']),
            'Notification preferences saved.',
        );

        return back(303)->with('status', 'Notification preferences saved.');
    }

    public function resetNotifications(Request $request): RedirectResponse
    {
        $this->persistNotificationPreferences(
            $request,
            UserSetting::DEFAULT_NOTIFICATION_PREFERENCES,
            'Notification preferences reset to defaults.',
        );

        return back(303)->with('status', 'Notification preferences reset to defaults.');
    }

    private function persistNotificationPreferences(Request $request, array $preferences, string $description): void
    {
        $user = $request->user();
        ksort($preferences);

        DB::transaction(function () use ($request, $user, $preferences, $description): void {
            $settings = UserSetting::query()
                ->whereKey($user->getKey())
                ->lockForUpdate()
                ->firstOrNew(['user_id' => $user->getKey()]);
            $previous = array_intersect_key(
                $settings->effectiveNotificationPreferences(),
                UserSetting::DEFAULT_NOTIFICATION_PREFERENCES,
            );
            ksort($previous);

            if ($previous === $preferences) {
                return;
            }

            $settings->account_preferences ??= UserSetting::DEFAULT_ACCOUNT_PREFERENCES;
            $settings->notification_preferences = $preferences;
            $settings->save();
            $this->logActivity(
                $request,
                'Notification preferences updated',
                $description,
                [
                    'category' => 'Notification Preferences',
                    'previous_value' => $previous,
                    'new_value' => $preferences,
                ],
            );
        }, 3);
    }

    public function resetSettings(Request $request): RedirectResponse
    {
        $user = $request->user();
        $settings = UserSetting::query()->find($user->getKey());
        $previous = [
            'account_preferences' => $settings?->account_preferences ?? [],
            'notification_preferences' => $settings?->notification_preferences ?? [],
        ];

        DB::transaction(function () use ($request, $user, $previous): void {
            $settings = UserSetting::query()->firstOrNew(['user_id' => $user->getKey()]);
            $settings->account_preferences = UserSetting::DEFAULT_ACCOUNT_PREFERENCES;
            $settings->notification_preferences = UserSetting::DEFAULT_NOTIFICATION_PREFERENCES;
            $settings->save();
            $this->logActivity(
                $request,
                'Account settings reset',
                'Reset personal preferences and notification settings to defaults.',
                [
                    'category' => 'Account Preferences',
                    'previous_value' => $previous,
                    'new_value' => [
                        'account_preferences' => UserSetting::DEFAULT_ACCOUNT_PREFERENCES,
                        'notification_preferences' => UserSetting::DEFAULT_NOTIFICATION_PREFERENCES,
                    ],
                ],
            );
        }, 3);

        return back(303)->with('status', 'Account preferences reset to defaults.');
    }

    public function logoutAllSessions(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string'],
        ]);
        $user = $request->user();

        if (! Hash::check($validated['current_password'], $user->password)) {
            return back()->withErrors(['current_password' => 'The current password is incorrect.']);
        }

        DB::transaction(function () use ($request, $user, $validated): void {
            $this->logActivity($request, 'Sessions logged out', 'Signed out all active sessions.', ['category' => 'Security']);
            if (config('session.driver') === 'database') {
                DB::table(config('session.table', 'sessions'))
                    ->where('user_id', $user->getKey())
                    ->delete();
            } else {
                Auth::guard('web')->logoutOtherDevices($validated['current_password']);
            }
        }, 3);

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('status', 'All sessions have been signed out. Please sign in again.');
    }

    public function destroy(
        Request $request,
        AccountDeletionService $deletion,
        RememberTokenService $rememberTokens,
    ): RedirectResponse {
        $borrower = $request->user();
        abort_unless($borrower->isBorrower(), 403);

        $validated = $request->validate([
            'current_password' => ['required', 'string'],
        ]);

        $deletion->delete($borrower, $borrower, $rememberTokens, $validated['current_password']);
        $rememberTokens->revokeCookieToken($request);
        $rememberTokens->forgetAccountOnDevice();

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Your account has been deleted.');
    }

    private function logActivity(Request $request, string $action, string $description, array $metadata = []): void
    {
        ActivityLog::query()->create([
            'user_id' => $request->user()->getAuthIdentifier(),
            'action' => $action,
            'description' => $description,
            'metadata' => $metadata ?: null,
            'created_at' => now(),
        ]);
    }
}
