<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Services\Auth\RememberTokenService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PasswordResetFlowTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'session.driver' => 'database',
        ]);
        DB::purge('sqlite');

        Schema::connection('sqlite')->create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('username')->unique();
            $table->string('email')->nullable()->unique();
            $table->string('password');
            $table->string('role')->default(User::ROLE_BORROWER);
            $table->string('borrower_id')->nullable()->unique();
            $table->string('status')->default('Active');
            $table->timestamp('email_verified_at')->nullable();
            $table->string('remember_token')->nullable();
            $table->string('phone')->nullable();
            $table->string('profile_photo_path')->nullable();
            $table->text('address')->nullable();
            $table->boolean('must_change_password')->default(false);
            $table->foreignId('password_reset_by')->nullable();
            $table->timestamp('password_reset_at')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::connection('sqlite')->create('activity_logs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('action');
            $table->text('description');
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->nullable();
        });

        Schema::connection('sqlite')->create('remember_tokens', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('selector', 32)->unique();
            $table->string('token_hash', 64);
            $table->timestamp('expires_at');
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamp('created_at')->nullable();
        });

        Schema::connection('sqlite')->create('user_settings', function (Blueprint $table): void {
            $table->unsignedBigInteger('user_id')->primary();
            $table->json('account_preferences')->nullable();
            $table->json('notification_preferences')->nullable();
            $table->timestamps();
        });

        Schema::connection('sqlite')->create('user_notifications', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('event_key')->unique();
            $table->string('type');
            $table->string('title');
            $table->text('message');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        Schema::connection('sqlite')->create('email_verifications', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
        });

        Schema::connection('sqlite')->create('sessions', function (Blueprint $table): void {
            $table->string('id')->primary();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function test_admin_reset_sets_default_password_logs_out_remember_tokens_and_records_audit(): void
    {
        $admin = User::factory()->admin()->create();
        $borrower = User::factory()->create([
            'password' => Hash::make('BorrowerOldPass123'),
        ]);

        DB::table('remember_tokens')->insert([
            'user_id' => $borrower->getKey(),
            'selector' => str_repeat('a', 32),
            'token_hash' => str_repeat('b', 64),
            'expires_at' => now()->addDay(),
            'created_at' => now(),
        ]);
        DB::table('sessions')->insert([
            'id' => 'borrower-device-session',
            'user_id' => $borrower->getKey(),
            'payload' => '',
            'last_activity' => now()->timestamp,
        ]);

        $this->actingAs($admin)
            ->post(route('admin.borrowers.reset-password', $borrower))
            ->assertRedirect()
            ->assertSessionHas('status', 'Password reset successful.')
            ->assertSessionHas('passwordReset', [
                'username' => $borrower->username,
                'defaultPassword' => 'libradeskborrower01!',
            ]);

        $borrower->refresh();
        $this->assertTrue(Hash::check('libradeskborrower01!', $borrower->password));
        $this->assertFalse(Hash::check('BorrowerOldPass123', $borrower->password));
        $this->assertTrue($borrower->must_change_password);
        $this->assertSame($admin->getKey(), $borrower->password_reset_by);
        $this->assertNotNull($borrower->password_reset_at);
        $this->assertNotNull(DB::table('remember_tokens')->value('revoked_at'));
        $this->assertDatabaseMissing('sessions', ['id' => 'borrower-device-session']);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->getKey(),
            'action' => 'Borrower password reset',
            'description' => "Reset password for borrower {$borrower->name} (@{$borrower->username}, ID {$borrower->getKey()}).",
        ]);
    }

    public function test_failed_reset_keeps_existing_password_and_returns_an_error(): void
    {
        $admin = User::factory()->admin()->create();
        $borrower = User::factory()->create([
            'password' => Hash::make('BorrowerOldPass123'),
        ]);
        DB::statement(
            "CREATE TRIGGER reject_activity_log BEFORE INSERT ON activity_logs
             BEGIN SELECT RAISE(FAIL, 'test reset failure'); END"
        );

        $this->actingAs($admin)
            ->post(route('admin.borrowers.reset-password', $borrower))
            ->assertSessionHasErrors('resetPassword');

        $borrower->refresh();
        $this->assertTrue(Hash::check('BorrowerOldPass123', $borrower->password));
        $this->assertFalse($borrower->must_change_password);
    }

    public function test_forced_password_change_blocks_requests_and_validates_passwords(): void
    {
        $borrower = User::factory()->create([
            'password' => Hash::make('BorrowerOldPass123'),
        ]);
        $borrower->forceFill(['must_change_password' => true])->save();

        $this->actingAs($borrower)
            ->get('/borrower/dashboard')
            ->assertRedirect(route('password.force.edit'));
        $this->post('/borrower_dashboard/requests', [])
            ->assertRedirect(route('password.force.edit'));
        $this->get(route('password.force.edit'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Auth/ForcePasswordChange'));

        $this->from(route('password.force.edit'))
            ->post(route('password.force.update'), [
                'password' => 'short',
                'password_confirmation' => 'short',
            ])
            ->assertSessionHasErrors('password');

        $this->from(route('password.force.edit'))
            ->post(route('password.force.update'), [
                'password' => 'NewBorrowerPass123',
                'password_confirmation' => 'DifferentBorrowerPass123',
            ])
            ->assertSessionHasErrors('password_confirmation');

        $this->from(route('password.force.edit'))
            ->post(route('password.force.update'), [
                'password' => 'libradeskborrower01!',
                'password_confirmation' => 'libradeskborrower01!',
            ])
            ->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('BorrowerOldPass123', $borrower->fresh()->password));
        $this->assertTrue($borrower->fresh()->must_change_password);

        $this->post(route('password.force.update'), [
            'password' => 'NewBorrowerPass123',
            'password_confirmation' => 'NewBorrowerPass123',
        ])->assertRedirect(route('borrower.dashboard'))
            ->assertSessionHas('status', 'Password changed successfully.');

        $this->assertTrue(Hash::check('NewBorrowerPass123', $borrower->fresh()->password));
        $this->assertFalse($borrower->fresh()->must_change_password);
    }

    public function test_login_with_the_default_password_redirects_borrower_to_change_password(): void
    {
        $borrower = User::factory()->create();
        $borrower->forceFill([
            'password' => Hash::make('libradeskborrower01!'),
            'must_change_password' => true,
        ])->save();

        $this->post('/login', [
            'username' => $borrower->username,
            'access_code' => 'libradeskborrower01!',
        ])->assertRedirect(route('password.force.edit'));

        $this->assertAuthenticatedAs($borrower);
        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_login_page_provides_a_current_csrf_token(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('csrfToken', csrf_token())
            );
    }

    public function test_http_login_cookies_follow_session_security_and_samesite_settings(): void
    {
        config([
            'session.secure' => false,
            'session.http_only' => true,
            'session.same_site' => 'lax',
        ]);
        $borrower = User::factory()->create();

        $response = $this->post('/login', [
            'username' => $borrower->username,
            'access_code' => 'access1234',
            'remember' => true,
        ])->assertRedirect(route('borrower.dashboard'));

        foreach ([
            config('session.cookie'),
            RememberTokenService::COOKIE_NAME,
            RememberTokenService::ACCOUNT_COOKIE_NAME,
        ] as $cookieName) {
            $cookie = $response->getCookie($cookieName);
            $this->assertNotNull($cookie);
            $this->assertFalse($cookie->isSecure());
            $this->assertTrue($cookie->isHttpOnly());
            $this->assertSame('lax', $cookie->getSameSite());
        }

        $xsrfCookie = $response->getCookie('XSRF-TOKEN');
        $this->assertNotNull($xsrfCookie);
        $this->assertFalse($xsrfCookie->isSecure());
        $this->assertSame('lax', $xsrfCookie->getSameSite());
    }
}
