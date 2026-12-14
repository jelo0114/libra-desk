<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use App\Models\UserSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
                'role' => $user->role,
                'status' => $user->status ?? 'Active',
                'registeredAt' => $user->created_at?->timezone('Asia/Manila')->format('m/d/Y'),
                'photoUrl' => $user->profile_photo_path
                    ? Storage::disk('public')->url($user->profile_photo_path)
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
            'phone' => ['nullable', 'string', 'max:20'],
            'profile_picture' => ['nullable', 'image', 'max:2048'],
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
            $this->logActivity($request, 'Password changed', 'Changed account password.');
        }, 3);

        return back(303)->with('status', 'Password changed successfully.');
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'compact_layout' => ['required', 'boolean'],
            'notifications' => ['required', 'array:borrowing,returns,reminders,fines,account'],
            'notifications.borrowing' => ['required', 'boolean'],
            'notifications.returns' => ['required', 'boolean'],
            'notifications.reminders' => ['required', 'boolean'],
            'notifications.fines' => ['required', 'boolean'],
            'notifications.account' => ['required', 'boolean'],
        ]);
        $user = $request->user();
        $preferences = ['compact_layout' => (bool) $validated['compact_layout']];
        $notificationPreferences = array_map('boolval', $validated['notifications']);

        DB::transaction(function () use ($request, $user, $preferences, $notificationPreferences): void {
            User::query()->lockForUpdate()->findOrFail($user->getKey());
            $settings = UserSetting::query()
                ->whereKey($user->getKey())
                ->lockForUpdate()
                ->firstOrNew(['user_id' => $user->getKey()]);
            $changed = $settings->account_preferences !== $preferences
                || $settings->notification_preferences !== $notificationPreferences;

            if ($changed) {
                $settings->account_preferences = $preferences;
                $settings->notification_preferences = $notificationPreferences;
                $settings->save();
                $this->logActivity($request, 'Account settings updated', 'Updated account and notification preferences.');
            }
        }, 3);

        return back(303)->with('status', 'Account settings saved.');
    }

    private function logActivity(Request $request, string $action, string $description): void
    {
        ActivityLog::query()->create([
            'user_id' => $request->user()->getAuthIdentifier(),
            'action' => $action,
            'description' => $description,
            'created_at' => now(),
        ]);
    }
}
