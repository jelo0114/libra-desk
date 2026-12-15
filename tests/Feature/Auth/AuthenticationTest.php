<?php

namespace Tests\Feature\Auth;

use App\Models\ActivityLog;
use App\Mail\EmailVerificationCode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_shared_login_page_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page->component('Auth/BorrowerLogin'));
    }

    public function test_main_login_page_is_the_shared_login(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page->component('Auth/BorrowerLogin'));
    }

    public function test_borrower_register_page_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page->component('Auth/BorrowerRegister'));
    }

    public function test_separate_admin_and_borrower_login_routes_are_removed(): void
    {
        $this->get('/admin/login')->assertNotFound();
        $this->get('/borrower/login')->assertNotFound();
    }

    public function test_borrower_can_register_and_cannot_self_assign_admin_role(): void
    {
        config(['mail.default' => 'smtp']);
        Mail::fake();

        $response = $this->post('/register', [
            'name' => 'Clara Oswald',
            'username' => 'clara.oswald',
            'email' => 'clara.oswald@example.test',
            'access_code' => 'SecretCode123',
            'access_code_confirmation' => 'SecretCode123',
            'terms' => true,
            'role' => User::ROLE_ADMIN,
        ]);

        $response->assertRedirect(route('verification.notice'));
        $response->assertSessionHas('status');
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'clara.oswald@example.test']);

        $code = null;
        Mail::assertSent(EmailVerificationCode::class, function (EmailVerificationCode $mail) use (&$code): bool {
            $code = $mail->code;

            return true;
        });
        $this->post('/verify-email', ['code' => $code])
            ->assertRedirect(route('login'));
        $user = User::query()->where('username', 'clara.oswald')->firstOrFail();

        $this->assertSame('Clara Oswald', $user->name);
        $this->assertSame('clara.oswald@example.test', $user->email);
        $this->assertSame(User::ROLE_BORROWER, $user->role);
        $this->assertNull($user->email_verified_at);
        $this->assertNotSame('SecretCode123', $user->password);
        $this->assertTrue(Hash::check('SecretCode123', $user->password));
    }

    public function test_borrower_registration_validates_required_and_security_constraints(): void
    {
        User::factory()->create(['username' => 'existing_reader']);

        $response = $this->from('/register')->post('/register', [
            'name' => 'Test Reader',
            'username' => 'existing_reader',
            'email' => 'reader@example.test',
            'access_code' => 'short',
            'access_code_confirmation' => 'mismatch',
            'terms' => false,
        ]);

        $response->assertRedirect('/register');
        $response->assertSessionHasErrors(['username', 'access_code', 'terms']);
    }

    public function test_borrower_can_login_with_valid_credentials_and_regenerates_session(): void
    {
        $borrower = User::factory()->create([
            'username' => 'reader_one',
            'password' => Hash::make('ReaderPass123'),
            'role' => User::ROLE_BORROWER,
            'remember_token' => null,
        ]);

        $this->get('/login');
        $initialSessionId = session()->getId();

        $response = $this->post('/login', [
            'username' => 'reader_one',
            'access_code' => 'ReaderPass123',
            'remember' => true,
        ]);

        $response->assertRedirect(route('borrower.dashboard'));
        $this->assertAuthenticatedAs($borrower);
        $this->assertNotSame($initialSessionId, session()->getId());
        $this->assertNotEmpty($borrower->fresh()->getRememberToken());

        $recallerName = Auth::guard('web')->getRecallerName();
        $response->assertCookieNotExpired($recallerName);
        $recallerValue = $response->getCookie($recallerName)->getValue();

        $this->flushSession();
        Auth::forgetGuards();
        $this->withCookie(config('session.cookie'), '')
            ->withCookie($recallerName, $recallerValue)
            ->get('/login')
            ->assertRedirect(route('borrower.dashboard'));
        $this->assertAuthenticatedAs($borrower);
        $this->assertTrue(Auth::guard('web')->viaRemember());
    }

    public function test_standard_password_field_authenticates_and_flashes_username_preference_after_success(): void
    {
        $borrower = User::factory()->create([
            'username' => 'browser_password_manager',
            'password' => Hash::make('BrowserPass123'),
            'role' => User::ROLE_BORROWER,
        ]);

        $response = $this->post('/login', [
            'username' => 'browser_password_manager',
            'password' => 'BrowserPass123',
            'remember' => '1',
        ]);

        $response->assertRedirect(route('borrower.dashboard'));
        $response->assertSessionHas('auth.remembered_login', [
            'username' => 'browser_password_manager',
            'remember' => true,
        ]);
        $this->assertAuthenticatedAs($borrower);
    }

    public function test_unchecked_remember_me_does_not_create_a_remember_token(): void
    {
        $borrower = User::factory()->create([
            'username' => 'session_reader',
            'password' => Hash::make('ReaderPass123'),
            'role' => User::ROLE_BORROWER,
            'remember_token' => null,
        ]);

        $response = $this->post('/login', [
            'username' => 'session_reader',
            'access_code' => 'ReaderPass123',
            'remember' => false,
        ]);
        $response->assertRedirect(route('borrower.dashboard'));

        $this->assertAuthenticatedAs($borrower);
        $this->assertEmpty($borrower->fresh()->getRememberToken());
        $this->assertNull($response->getCookie(Auth::guard('web')->getRecallerName()));
        $this->assertTrue(config('session.expire_on_close'));
    }

    public function test_borrower_login_fails_with_incorrect_access_code(): void
    {
        User::factory()->create([
            'username' => 'reader_two',
            'password' => Hash::make('CorrectPass123'),
            'role' => User::ROLE_BORROWER,
        ]);

        $response = $this->from('/login')->post('/login', [
            'username' => 'reader_two',
            'access_code' => 'WrongPass999',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_admin_can_login_from_the_shared_login_page(): void
    {
        User::factory()->admin()->create([
            'username' => 'chief_librarian',
            'password' => Hash::make('AdminPass123'),
        ]);

        $response = $this->from('/login')->post('/login', [
            'username' => 'chief_librarian',
            'access_code' => 'AdminPass123',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs(User::query()->where('username', 'chief_librarian')->firstOrFail());

    }

    public function test_admin_can_login_on_the_shared_page_without_remember_me(): void
    {
        $admin = User::factory()->admin()->create([
            'username' => 'portal_admin',
            'password' => Hash::make('AdminSecret99'),
            'remember_token' => null,
        ]);

        $response = $this->post('/login', [
            'username' => 'portal_admin',
            'access_code' => 'AdminSecret99',
            'remember' => false,
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);
        $this->assertEmpty($admin->fresh()->getRememberToken());
        $this->assertNull($response->getCookie(Auth::guard('web')->getRecallerName()));
    }

    public function test_admin_remember_me_restores_authentication_after_session_cookie_is_lost(): void
    {
        $admin = User::factory()->admin()->create([
            'username' => 'remember_admin',
            'password' => Hash::make('AdminSecret99'),
            'remember_token' => null,
        ]);

        $response = $this->post('/login', [
            'username' => 'remember_admin',
            'access_code' => 'AdminSecret99',
            'remember' => true,
        ])->assertRedirect(route('admin.dashboard'));

        $recallerName = Auth::guard('web')->getRecallerName();
        $response->assertCookieNotExpired($recallerName);
        $this->flushSession();
        Auth::forgetGuards();
        $this->withCookie(config('session.cookie'), '')
            ->withCookie($recallerName, $response->getCookie($recallerName)->getValue())
            ->get('/login')
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
        $this->assertTrue(Auth::guard('web')->viaRemember());
    }

    public function test_role_middleware_prevents_unauthorized_dashboard_access(): void
    {
        $this->get('/borrower/dashboard')->assertRedirect(route('login'));
        $this->get('/admin/dashboard')->assertRedirect(route('login'));

        $borrower = User::factory()->create(['role' => User::ROLE_BORROWER]);
        $this->actingAs($borrower)->get('/admin/dashboard')->assertForbidden();

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get('/borrower/dashboard')->assertForbidden();
    }

    public function test_authenticated_users_are_redirected_to_their_role_dashboard_from_login(): void
    {
        $borrower = User::factory()->create(['role' => User::ROLE_BORROWER]);
        $this->actingAs($borrower)
            ->get('/login')
            ->assertRedirect(route('borrower.dashboard'));

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)
            ->get('/login')
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_three_failed_attempts_lock_the_account_for_one_minute_and_countdown_survives_refresh(): void
    {
        User::factory()->create([
            'username' => 'throttled_user',
            'password' => Hash::make('ValidCode123'),
            'role' => User::ROLE_BORROWER,
        ]);

        $firstFailure = $this->from('/login')->post('/login', [
            'username' => 'throttled_user',
            'access_code' => 'InvalidCode',
        ]);
        $firstFailure->assertSessionHasErrors('username');
        $this->assertSame(
            'Invalid username or password. You have 2 attempts remaining.',
            session('errors')->first('username')
        );

        $secondFailure = $this->from('/login')->post('/login', [
            'username' => 'THROTTLED_USER',
            'access_code' => 'InvalidCode',
        ]);
        $secondFailure->assertSessionHasErrors('username');
        $this->assertSame(
            'Invalid username or password. You have 1 attempts remaining.',
            session('errors')->first('username')
        );

        $thirdFailure = $this->from('/login')->post('/login', [
            'username' => 'throttled_user',
            'access_code' => 'InvalidCode',
        ]);
        $thirdFailure->assertSessionHasErrors('username');
        $this->assertSame(
            'Too many failed login attempts. Please try again after 1 minute.',
            session('errors')->first('username')
        );

        $this->get('/login')->assertInertia(fn (Assert $page) => $page
            ->where('lockout.username', 'throttled_user')
            ->where('lockout.scope', 'account')
            ->where('lockout.seconds', 60)
        );

        $this->travel(1)->seconds();
        $lockedResponse = $this->from('/login')->post('/login', [
            'username' => 'throttled_user',
            'access_code' => 'ValidCode123',
        ]);

        $lockedResponse->assertSessionHasErrors('username');
        $this->assertSame(
            'Login temporarily locked. Please try again in 00:59.',
            session('errors')->first('username')
        );
        $this->assertGuest();

        $this->get('/login')->assertInertia(fn (Assert $page) => $page
            ->where('lockout.seconds', 59)
        );

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'Login temporarily locked',
        ]);
        $securityLogs = ActivityLog::query()->whereIn('action', [
            'Failed login attempt',
            'Login temporarily locked',
        ])->get();
        $this->assertNotEmpty($securityLogs);
        foreach ($securityLogs as $securityLog) {
            $this->assertStringNotContainsString('InvalidCode', $securityLog->description);
            $this->assertStringNotContainsString('ValidCode123', $securityLog->description);
        }

        $this->travel(60)->seconds();
        $this->get('/login')->assertInertia(fn (Assert $page) => $page
            ->where('lockout', null)
        );
    }

    public function test_successful_login_resets_failed_attempts(): void
    {
        $reader = User::factory()->create([
            'username' => 'reset_attempts',
            'password' => Hash::make('ValidCode123'),
            'role' => User::ROLE_BORROWER,
        ]);

        $this->post('/login', ['username' => 'reset_attempts', 'access_code' => 'WrongCode'])
            ->assertSessionHasErrors('username');
        $this->post('/login', ['username' => 'reset_attempts', 'access_code' => 'WrongCode'])
            ->assertSessionHasErrors('username');

        $this->post('/login', ['username' => 'reset_attempts', 'access_code' => 'ValidCode123'])
            ->assertRedirect(route('borrower.dashboard'));
        $this->assertAuthenticatedAs($reader);
        $this->post('/logout')->assertRedirect(route('login'));

        $this->post('/login', ['username' => 'reset_attempts', 'access_code' => 'WrongCode'])
            ->assertSessionHasErrors('username');
        $this->assertSame(
            'Invalid username or password. You have 2 attempts remaining.',
            session('errors')->first('username')
        );
    }

    public function test_logout_invalidates_session_and_redirects_by_role(): void
    {
        $borrower = User::factory()->create([
            'username' => 'logout_reader',
            'password' => Hash::make('ReaderPass123'),
            'role' => User::ROLE_BORROWER,
            'remember_token' => null,
        ]);
        $loginResponse = $this->post('/login', [
            'username' => 'logout_reader',
            'access_code' => 'ReaderPass123',
            'remember' => true,
        ]);
        $loginResponse->assertRedirect(route('borrower.dashboard'));
        $rememberTokenBefore = $borrower->fresh()->getRememberToken();
        $this->assertNotEmpty($rememberTokenBefore);
        $recallerName = Auth::guard('web')->getRecallerName();
        $oldRecaller = $loginResponse->getCookie($recallerName)->getValue();
        $tokenBefore = csrf_token();

        $borrowerLogout = $this->post('/logout');
        $borrowerLogout->assertRedirect(route('login'));
        $borrowerLogout->assertCookieExpired($recallerName);
        $this->assertGuest();
        $this->assertNotSame($tokenBefore, csrf_token());
        $this->assertNotSame($rememberTokenBefore, $borrower->fresh()->getRememberToken());
        $this->flushSession();
        Auth::forgetGuards();
        $this->withCookie(config('session.cookie'), '')
            ->withCookie($recallerName, $oldRecaller)
            ->get('/login')
            ->assertOk();
        $this->assertGuest();

        $admin = User::factory()->admin()->create([
            'username' => 'logout_admin',
            'password' => Hash::make('AdminSecret99'),
            'remember_token' => null,
        ]);
        $adminLogin = $this->post('/login', [
            'username' => 'logout_admin',
            'access_code' => 'AdminSecret99',
            'remember' => true,
        ]);
        $adminRecallerName = Auth::guard('web')->getRecallerName();
        $adminLogin->assertCookieNotExpired($adminRecallerName);

        $adminLogout = $this->post('/logout');
        $adminLogout->assertRedirect(route('login'));
        $adminLogout->assertCookieExpired($adminRecallerName);
        $this->assertGuest();
    }

    public function test_artisan_command_creates_admin_account_with_hashed_access_code(): void
    {
        $this->artisan('libra:create-admin', [
            '--name' => 'Head Librarian',
            '--username' => 'head_librarian',
            '--access-code' => 'LibraryMaster123',
        ])->assertSuccessful();

        $admin = User::query()->where('username', 'head_librarian')->firstOrFail();

        $this->assertSame('Head Librarian', $admin->name);
        $this->assertSame(User::ROLE_ADMIN, $admin->role);
        $this->assertTrue(Hash::check('LibraryMaster123', $admin->password));

        // Reject duplicate username
        $this->artisan('libra:create-admin', [
            '--name' => 'Duplicate Admin',
            '--username' => 'head_librarian',
            '--access-code' => 'LibraryMaster123',
        ])->assertFailed();

        // Reject short access code
        $this->artisan('libra:create-admin', [
            '--name' => 'Weak Admin',
            '--username' => 'weak_admin',
            '--access-code' => 'short',
        ])->assertFailed();
    }
}
