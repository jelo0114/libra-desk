<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_borrower_login_page_can_be_rendered(): void
    {
        $response = $this->get('/borrower/login');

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

    public function test_admin_login_page_can_be_rendered(): void
    {
        $response = $this->get('/admin/login');

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page->component('Auth/AdminLogin'));
    }

    public function test_borrower_can_register_and_cannot_self_assign_admin_role(): void
    {
        $response = $this->post('/register', [
            'name' => 'Clara Oswald',
            'username' => 'clara.oswald',
            'access_code' => 'SecretCode123',
            'access_code_confirmation' => 'SecretCode123',
            'terms' => true,
            'role' => User::ROLE_ADMIN,
        ]);

        $response->assertRedirect(route('borrower.login'));
        $response->assertSessionHas('status');
        $this->assertGuest();

        $user = User::query()->where('username', 'clara.oswald')->firstOrFail();

        $this->assertSame('Clara Oswald', $user->name);
        $this->assertSame(User::ROLE_BORROWER, $user->role);
        $this->assertNotSame('SecretCode123', $user->password);
        $this->assertTrue(Hash::check('SecretCode123', $user->password));
    }

    public function test_borrower_registration_validates_required_and_security_constraints(): void
    {
        User::factory()->create(['username' => 'existing_reader']);

        $response = $this->from('/register')->post('/register', [
            'name' => 'Test Reader',
            'username' => 'existing_reader',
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

        $dashboard = $this->get('/borrower_dashboard');
        $dashboard->assertOk();
        $dashboard->assertInertia(fn (Assert $page) => $page
            ->component('Borrower/borrower_dashboard')
            ->where('borrower.username', 'reader_one')
            ->where('borrower.role', User::ROLE_BORROWER)
        );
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

        $this->get('/admin_dashboard')->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/admin_dashboard')
                ->where('admin.username', 'chief_librarian')
            );
    }

    public function test_borrower_credentials_are_rejected_on_admin_only_login_page(): void
    {
        User::factory()->create([
            'username' => 'student_borrower',
            'password' => Hash::make('StudentPass123'),
            'role' => User::ROLE_BORROWER,
        ]);

        $response = $this->from('/admin/login')->post('/admin/login', [
            'username' => 'student_borrower',
            'access_code' => 'StudentPass123',
        ]);

        $response->assertRedirect('/admin/login');
        $response->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_admin_can_login_on_admin_portal_and_access_admin_dashboard(): void
    {
        $admin = User::factory()->admin()->create([
            'username' => 'portal_admin',
            'password' => Hash::make('AdminSecret99'),
        ]);

        $response = $this->post('/admin/login', [
            'username' => 'portal_admin',
            'access_code' => 'AdminSecret99',
            'remember' => false,
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($admin);

        $dashboard = $this->get('/admin_dashboard');
        $dashboard->assertOk();
        $dashboard->assertInertia(fn (Assert $page) => $page
            ->component('Admin/admin_dashboard')
            ->where('admin.username', 'portal_admin')
            ->where('admin.role', User::ROLE_ADMIN)
        );
    }

    public function test_role_middleware_prevents_unauthorized_dashboard_access(): void
    {
        $this->get('/borrower_dashboard')->assertRedirect(route('borrower.login'));
        $this->get('/admin_dashboard')->assertRedirect(route('login'));

        $borrower = User::factory()->create(['role' => User::ROLE_BORROWER]);
        $this->actingAs($borrower)->get('/admin_dashboard')->assertForbidden();

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get('/borrower_dashboard')->assertForbidden();
    }

    public function test_login_rate_limiting_blocks_repeated_failed_attempts(): void
    {
        User::factory()->create([
            'username' => 'throttled_user',
            'password' => Hash::make('ValidCode123'),
            'role' => User::ROLE_BORROWER,
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->from('/borrower/login')->post('/borrower/login', [
                'username' => 'throttled_user',
                'access_code' => 'InvalidCode',
            ])->assertSessionHasErrors('username');
        }

        $lockedResponse = $this->from('/borrower/login')->post('/borrower/login', [
            'username' => 'throttled_user',
            'access_code' => 'ValidCode123',
        ]);

        $lockedResponse->assertSessionHasErrors('username');
        $this->assertStringContainsString(
            'Too many login attempts',
            session('errors')->first('username')
        );
        $this->assertGuest();
    }

    public function test_logout_invalidates_session_and_redirects_by_role(): void
    {
        $borrower = User::factory()->create(['role' => User::ROLE_BORROWER]);
        $this->actingAs($borrower);
        $tokenBefore = csrf_token();

        $borrowerLogout = $this->post('/logout');
        $borrowerLogout->assertRedirect(route('borrower.login'));
        $this->assertGuest();
        $this->assertNotSame($tokenBefore, csrf_token());

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        $adminLogout = $this->post('/logout');
        $adminLogout->assertRedirect(route('login'));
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
