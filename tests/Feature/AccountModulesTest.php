<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\SystemSetting;
use App\Models\User;
use App\Models\UserNotification;
use App\Models\UserSetting;
use App\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AccountModulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_borrower_can_view_and_update_profile(): void
    {
        $borrower = User::factory()->create();

        $this->actingAs($borrower)
            ->get('/borrower_dashboard/profile')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Borrower/Profile')
                ->where('profile.username', $borrower->username)
                ->where('profile.role', User::ROLE_BORROWER)
            );

        $this->actingAs($borrower)->put('/borrower_dashboard/profile', [
            'name' => 'Updated Borrower',
            'username' => 'updated_borrower',
            'email' => 'updated@example.test',
            'phone' => '09171234567',
        ])->assertSessionHas('status');

        $this->assertDatabaseHas('users', [
            'id' => $borrower->getKey(),
            'name' => 'Updated Borrower',
            'username' => 'updated_borrower',
            'email' => 'updated@example.test',
            'phone' => '09171234567',
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $borrower->getKey(),
            'action' => 'Profile updated',
        ]);
    }

    public function test_profile_rejects_duplicate_username_and_email(): void
    {
        $borrower = User::factory()->create();
        $other = User::factory()->create([
            'username' => 'another_reader',
            'email' => 'taken@example.test',
        ]);

        $this->actingAs($borrower)
            ->from('/borrower_dashboard/profile')
            ->put('/borrower_dashboard/profile', [
                'name' => $borrower->name,
                'username' => $other->username,
                'email' => $other->email,
                'phone' => null,
            ])
            ->assertSessionHasErrors(['username', 'email']);
    }

    public function test_password_change_verifies_current_password(): void
    {
        $borrower = User::factory()->create(['password' => Hash::make('current-password')]);

        $this->actingAs($borrower)
            ->from('/borrower_dashboard/profile')
            ->put('/borrower_dashboard/password', [
                'current_password' => 'incorrect',
                'password' => 'new-password-123',
                'password_confirmation' => 'new-password-123',
            ])
            ->assertSessionHasErrors('current_password');

        $this->actingAs($borrower)->put('/borrower_dashboard/password', [
            'current_password' => 'current-password',
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])->assertSessionHas('status');

        $this->assertTrue(Hash::check('new-password-123', $borrower->fresh()->password));
    }

    public function test_notifications_are_user_scoped_and_can_be_marked_read(): void
    {
        $borrower = User::factory()->create();
        $other = User::factory()->create();
        $notification = UserNotification::query()->create([
            'user_id' => $borrower->getKey(),
            'event_key' => 'borrow-approved-test',
            'type' => 'borrowing',
            'title' => 'Request approved',
            'message' => 'Your request was approved.',
        ]);
        $otherNotification = UserNotification::query()->create([
            'user_id' => $other->getKey(),
            'event_key' => 'other-user-event',
            'type' => 'borrowing',
            'title' => 'Other notification',
            'message' => 'Private to another account.',
        ]);

        $this->actingAs($borrower)
            ->get('/borrower_dashboard/notifications')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Borrower/Notifications')
                ->has('notifications', 1)
                ->where('unreadCount', 1)
            );

        $this->actingAs($borrower)
            ->patch("/borrower_dashboard/notifications/{$notification->getKey()}/read")
            ->assertRedirect();
        $this->assertNotNull($notification->fresh()->read_at);

        $this->actingAs($borrower)
            ->patch("/borrower_dashboard/notifications/{$otherNotification->getKey()}/read")
            ->assertNotFound();
        $this->assertNull($otherNotification->fresh()->read_at);
    }

    public function test_notification_event_keys_prevent_duplicate_records(): void
    {
        $borrower = User::factory()->create();
        $notifications = app(NotificationService::class);

        $notifications->send($borrower, 'borrowing', 'Approved', 'Approved message.', 'request-approved-42');
        $notifications->send($borrower, 'borrowing', 'Approved', 'Approved message.', 'request-approved-42');

        $this->assertDatabaseCount('user_notifications', 1);
    }

    public function test_borrower_cannot_access_administrator_settings(): void
    {
        $borrower = User::factory()->create();

        $this->actingAs($borrower)->get('/admin_dashboard/settings')->assertForbidden();
        $this->actingAs($borrower)->put('/admin_dashboard/settings', [])->assertForbidden();
        $this->actingAs($borrower)
            ->put('/admin_dashboard/settings/notifications', [])
            ->assertForbidden();
        $this->actingAs($borrower)
            ->put('/admin_dashboard/settings/policies', [])
            ->assertForbidden();
    }

    public function test_saved_dark_preferences_are_ignored_and_theme_updates_are_disabled(): void
    {
        $borrower = User::factory()->create([
            'role' => User::ROLE_BORROWER,
        ]);
        $settings = UserSetting::query()->create([
            'user_id' => $borrower->getKey(),
            'account_preferences' => [
                ...UserSetting::DEFAULT_ACCOUNT_PREFERENCES,
                'appearance' => 'dark',
            ],
            'notification_preferences' => UserSetting::DEFAULT_NOTIFICATION_PREFERENCES,
        ]);

        $this->actingAs($borrower)->get('/borrower_dashboard/settings')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Borrower/Settings')
                ->missing('accountSettings.appearance')
                ->missing('userSettings.accountPreferences.appearance')
            );
        $this->actingAs($borrower)
            ->put('/account/appearance', ['appearance' => 'light'])
            ->assertNotFound();
        $this->assertSame('dark', $settings->fresh()->account_preferences['appearance']);
    }

    public function test_notification_settings_can_be_saved_and_reset_without_changing_appearance(): void
    {
        $borrower = User::factory()->create();
        UserSetting::query()->create([
            'user_id' => $borrower->getKey(),
            'account_preferences' => ['appearance' => 'dark'],
            'notification_preferences' => UserSetting::DEFAULT_NOTIFICATION_PREFERENCES,
        ]);

        $this->actingAs($borrower)
            ->put('/borrower_dashboard/settings/notifications', [
                'notifications' => [
                    ...UserSetting::DEFAULT_NOTIFICATION_PREFERENCES,
                    'library_announcements' => false,
                ],
            ])
            ->assertSessionHas('status');

        $settings = UserSetting::query()->findOrFail($borrower->getKey());
        $this->assertFalse($settings->notification_preferences['library_announcements']);
        $this->assertSame('dark', $settings->account_preferences['appearance']);

        $this->actingAs($borrower)
            ->post('/borrower_dashboard/settings/notifications/reset')
            ->assertSessionHas('status');

        $settings->refresh();
        $this->assertEquals(UserSetting::DEFAULT_NOTIFICATION_PREFERENCES, $settings->notification_preferences);
        $this->assertSame('dark', $settings->account_preferences['appearance']);
    }

    public function test_notification_preferences_gate_optional_updates_but_keep_security_notifications(): void
    {
        $borrower = User::factory()->create();
        $admin = User::factory()->admin()->create();
        UserSetting::query()->create([
            'user_id' => $borrower->getKey(),
            'account_preferences' => UserSetting::DEFAULT_ACCOUNT_PREFERENCES,
            'notification_preferences' => [
                ...UserSetting::DEFAULT_NOTIFICATION_PREFERENCES,
                'borrowing_request_updates' => false,
            ],
        ]);
        $systemSettings = SystemSetting::query()->findOrFail(1);
        $systemSettings->admin_notification_preferences = ['new_borrowing_requests' => false];
        $systemSettings->save();

        $notifications = app(NotificationService::class);
        $notifications->send($borrower, 'borrowing', 'Request update', 'A request changed.', 'optional-update');
        $notifications->send($borrower, 'account_security', 'Security alert', 'Password changed.', 'security-update');
        $notifications->sendToAdmins('borrowing', 'New request', 'A request was submitted.', 'admin-request');

        $this->assertDatabaseMissing('user_notifications', ['event_key' => 'optional-update']);
        $this->assertDatabaseHas('user_notifications', [
            'user_id' => $borrower->getKey(),
            'event_key' => 'security-update',
        ]);
        $this->assertDatabaseMissing('user_notifications', [
            'user_id' => $admin->getKey(),
            'event_key' => 'admin-request-admin-'.$admin->getKey(),
        ]);
    }

    public function test_borrower_preferences_are_persisted_and_respected(): void
    {
        $borrower = User::factory()->create();

        $this->actingAs($borrower)->put('/borrower_dashboard/settings', [
            'compact_layout' => true,
            'notifications' => [
                'borrowing' => false,
                'returns' => true,
                'reminders' => true,
                'fines' => true,
                'account' => true,
            ],
        ])->assertSessionHas('status');
        $this->actingAs($borrower)->put('/borrower_dashboard/settings', [
            'compact_layout' => true,
            'notifications' => [
                'borrowing' => false,
                'returns' => true,
                'reminders' => true,
                'fines' => true,
                'account' => true,
            ],
        ])->assertSessionHas('status');

        $this->assertSame(
            1,
            ActivityLog::query()->where('user_id', $borrower->getKey())->count(),
            'Idempotent preference saves should create one audit entry for this account.',
        );

        $this->assertSame(
            ['compact_layout' => true],
            UserSetting::query()->find($borrower->getKey())->account_preferences,
        );

        app(NotificationService::class)->send(
            $borrower,
            'borrowing',
            'Request approved',
            'This notification is disabled.',
            'disabled-borrowing-event',
        );

        $this->assertDatabaseMissing('user_notifications', ['event_key' => 'disabled-borrowing-event']);

        $this->actingAs($borrower)
            ->get('/borrower_dashboard/settings')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Borrower/Settings')
                ->where('accountSettings.compactLayout', true)
                ->where('notificationPreferences.borrowing', false)
            );
    }

    public function test_activity_log_exposes_separate_philippine_date_and_time(): void
    {
        $admin = User::factory()->admin()->create();
        ActivityLog::query()->create([
            'user_id' => $admin->getKey(),
            'action' => 'Book updated',
            'description' => 'Updated a test book.',
            'created_at' => '2026-01-02 03:04:05',
        ]);

        $this->actingAs($admin)
            ->get('/admin_dashboard/activity-logs')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/ActivityLogs')
                ->where('logs.data.0.formattedDate', '01/02/2026')
                ->where('logs.data.0.time', '03:04:05 AM')
            );
    }

    public function test_activity_log_results_are_paginated_and_searchable(): void
    {
        $admin = User::factory()->admin()->create();

        foreach (range(1, 55) as $number) {
            ActivityLog::query()->create([
                'user_id' => $admin->getKey(),
                'action' => 'Category updated',
                'description' => "Updated category {$number}.",
            ]);
        }

        $this->actingAs($admin)
            ->get('/admin_dashboard/activity-logs')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/ActivityLogs')
                ->where('logs.per_page', 50)
                ->where('logs.total', 55)
                ->has('logs.data', 50)
            );

        $this->actingAs($admin)
            ->get('/admin_dashboard/activity-logs?search=category%2055')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('logs.total', 1)
                ->where('logs.data.0.description', 'Updated category 55.')
            );
    }
}
