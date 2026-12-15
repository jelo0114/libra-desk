<?php

namespace Tests\Unit;

use App\Models\User;
use App\Models\UserNotification;
use App\Services\NotificationDestination;
use Tests\TestCase;

class NotificationDestinationTest extends TestCase
{
    public function test_new_borrower_registration_notifications_open_the_borrower_list(): void
    {
        $admin = new User;
        $admin->role = User::ROLE_ADMIN;
        $notification = new UserNotification;
        $notification->type = 'new_borrower_registration';
        $notification->title = 'New borrower registration';

        $this->assertSame(
            '/admin_dashboard/borrowers',
            (new NotificationDestination)->for($notification, $admin),
        );
    }

    public function test_return_confirmation_notifications_open_as_details_instead_of_navigating(): void
    {
        $borrower = new User;
        $borrower->role = User::ROLE_BORROWER;
        $notification = new UserNotification;
        $notification->type = 'returns';
        $notification->title = 'Return confirmed';

        $this->assertNull((new NotificationDestination)->for($notification, $borrower));
    }
}
