<?php

namespace Tests\Feature;

use App\Http\Middleware\PreventAuthenticatedResponseCaching;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class RouteSecurityTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::hasTable('user_settings')) {
            Schema::create('user_settings', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->json('account_preferences')->nullable();
            });
        }

        if (! Schema::hasTable('user_notifications')) {
            Schema::create('user_notifications', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->string('event_key')->unique();
                $table->string('type');
                $table->string('title');
                $table->text('message');
                $table->timestamp('read_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('system_settings')) {
            Schema::create('system_settings', function (Blueprint $table): void {
                $table->id();
            });
        }
    }

    public function test_protected_urls_redirect_guests_to_the_shared_login(): void
    {
        foreach ([
            '/admin_dashboard',
            '/admin_dashboard/books',
            '/admin/dashboard',
            '/borrower_dashboard',
            '/borrower_dashboard/profile',
            '/borrower/dashboard',
        ] as $path) {
            $this->get($path)->assertRedirect(route('login'));
        }
    }

    public function test_role_middleware_returns_forbidden_for_cross_role_access(): void
    {
        $this->actingAs($this->userWithRole(User::ROLE_BORROWER))
            ->get('/admin_dashboard/books')
            ->assertForbidden();

        $this->actingAs($this->userWithRole(User::ROLE_ADMIN))
            ->get('/borrower_dashboard/profile')
            ->assertForbidden();
    }

    public function test_chat_endpoints_are_unregistered(): void
    {
        $this->get('/chat/conversations')->assertNotFound();
        $this->getJson('/chat/conversations')->assertNotFound();
        $this->postJson('/chat/conversations/1/messages', ['message' => 'Hello'])->assertNotFound();
        $this->get('/chat/messages/1/attachment')->assertNotFound();
    }

    public function test_legacy_chat_notifications_are_hidden_and_preserved(): void
    {
        $borrower = $this->userWithRole(User::ROLE_BORROWER);
        $chatNotification = UserNotification::query()->create([
            'user_id' => $borrower->getKey(),
            'event_key' => 'legacy-chat-test',
            'type' => 'chat',
            'title' => 'New message from the library',
            'message' => 'Legacy chat data remains stored.',
        ]);
        UserNotification::query()->create([
            'user_id' => $borrower->getKey(),
            'event_key' => 'fine-update-test',
            'type' => 'fines',
            'title' => 'Fine payment verified',
            'message' => 'Your payment was verified.',
        ]);

        $this->actingAs($borrower)
            ->get('/borrower_dashboard/notifications')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Borrower/Notifications')
                ->has('notifications', 1)
                ->where('notifications.0.type', 'fines')
                ->where('unreadCount', 1)
                ->where('unreadNotificationsCount', 1)
            );

        $this->actingAs($borrower)
            ->patch("/borrower_dashboard/notifications/{$chatNotification->getKey()}/read")
            ->assertNotFound();
        $this->assertNull($chatNotification->fresh()->read_at);
        $this->assertDatabaseCount('user_notifications', 2);
    }

    public function test_logout_invalidates_authentication_and_requests_inertia_history_clear(): void
    {
        $response = $this->actingAs($this->userWithRole(User::ROLE_BORROWER))
            ->post('/logout');

        $response->assertRedirect(route('login'))
            ->assertSessionHas('inertia.clear_history', true);
        $this->assertGuest();
        $this->get('/borrower_dashboard')->assertRedirect(route('login'));
    }

    public function test_authenticated_responses_receive_no_store_headers(): void
    {
        $request = Request::create('/protected');
        $request->setUserResolver(fn () => $this->userWithRole(User::ROLE_BORROWER));

        $response = (new PreventAuthenticatedResponseCaching)->handle(
            $request,
            fn () => response('protected'),
        );

        $cacheControl = $response->headers->get('Cache-Control');
        $this->assertStringContainsString('private', $cacheControl);
        $this->assertStringContainsString('no-store', $cacheControl);
        $this->assertStringContainsString('no-cache', $cacheControl);
        $this->assertStringContainsString('must-revalidate', $cacheControl);
        $this->assertStringContainsString('max-age=0', $cacheControl);
        $this->assertSame('no-cache', $response->headers->get('Pragma'));
        $this->assertSame('0', $response->headers->get('Expires'));
    }

    private function userWithRole(string $role): User
    {
        return (new User)->forceFill([
            'id' => 1,
            'role' => $role,
            'status' => 'Active',
            'remember_token' => null,
        ]);
    }
}
