<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Auth\RememberTokenService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AccountDeletionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'session.driver' => 'database',
            'session.connection' => 'sqlite',
            'session.table' => 'sessions',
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

        Schema::connection('sqlite')->create('books', function (Blueprint $table): void {
            $table->id();
            $table->string('title');
            $table->unsignedInteger('available_copies')->default(0);
            $table->timestamps();
        });

        Schema::connection('sqlite')->create('borrowing_requests', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('borrower_id');
            $table->unsignedBigInteger('book_id');
            $table->timestamp('request_date')->nullable();
            $table->string('status');
            $table->text('notes')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('released_at')->nullable();
            $table->date('requested_borrowing_date')->nullable();
            $table->timestamps();
        });

        Schema::connection('sqlite')->create('borrowings', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('borrower_id');
            $table->unsignedBigInteger('book_id');
            $table->dateTime('borrowed_date')->nullable();
            $table->date('due_date')->nullable();
            $table->dateTime('returned_date')->nullable();
            $table->string('status')->nullable();
            $table->timestamps();
        });

        Schema::connection('sqlite')->create('fines', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('borrower_id');
            $table->unsignedBigInteger('borrowing_id')->nullable();
            $table->decimal('amount', 10, 2);
            $table->string('status');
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

        Schema::connection('sqlite')->create('sessions', function (Blueprint $table): void {
            $table->string('id')->primary();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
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

        Schema::connection('sqlite')->create('system_settings', function (Blueprint $table): void {
            $table->id();
            $table->boolean('maintenance_mode')->default(false);
            $table->timestamps();
        });
    }

    public function test_borrower_deletion_requires_current_password_and_revokes_sessions_and_tokens(): void
    {
        $borrower = User::factory()->create(['password' => 'BorrowerCurrent123!']);
        $this->createRememberToken($borrower);
        DB::table('sessions')->insert([
            'id' => 'other-device-session',
            'user_id' => $borrower->getKey(),
            'payload' => '',
            'last_activity' => now()->timestamp,
        ]);

        $this->actingAs($borrower)
            ->delete(route('borrower.account.destroy'), ['current_password' => 'wrong-password'])
            ->assertSessionHasErrors('current_password');

        $this->assertNotNull(User::query()->find($borrower->getKey()));

        $this->delete(route('borrower.account.destroy'), ['current_password' => 'BorrowerCurrent123!'])
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Your account has been deleted.');

        $deletedBorrower = User::withTrashed()->findOrFail($borrower->getKey());
        $this->assertTrue($deletedBorrower->trashed());
        $this->assertNull(User::query()->find($borrower->getKey()));
        $this->assertDatabaseMissing('sessions', ['user_id' => $borrower->getKey()]);
        $this->assertNotNull(DB::table('remember_tokens')->value('revoked_at'));
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $borrower->getKey(),
            'action' => 'Borrower account deleted',
        ]);

        $rememberedAccountRequest = Request::create('/login', 'GET', [], [
            RememberTokenService::ACCOUNT_COOKIE_NAME => json_encode([
                'name' => $borrower->name,
                'username' => $borrower->username,
            ], JSON_THROW_ON_ERROR),
        ]);
        $this->assertNull(app(RememberTokenService::class)->getRememberedAccount($rememberedAccountRequest));
    }

    public function test_admin_deletion_cancels_pending_and_approved_requests_and_restores_reserved_copies(): void
    {
        $admin = User::factory()->admin()->create();
        $borrower = User::factory()->create();
        $this->createRememberToken($borrower);
        DB::table('sessions')->insert([
            'id' => 'borrower-device-session',
            'user_id' => $borrower->getKey(),
            'payload' => '',
            'last_activity' => now()->timestamp,
        ]);

        $bookId = DB::table('books')->insertGetId([
            'title' => 'Reserved title',
            'available_copies' => 2,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        foreach (['Pending', 'Approved'] as $status) {
            DB::table('borrowing_requests')->insert([
                'borrower_id' => $borrower->getKey(),
                'book_id' => $bookId,
                'request_date' => now(),
                'status' => $status,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->actingAs($admin)
            ->delete(route('admin.borrowers.destroy', $borrower))
            ->assertRedirect(route('admin.borrowers'))
            ->assertSessionHas('status', "Borrower account {$borrower->name} (@{$borrower->username}) deleted.");

        $this->assertTrue(User::withTrashed()->findOrFail($borrower->getKey())->trashed());
        $this->assertSame(3, (int) DB::table('books')->where('id', $bookId)->value('available_copies'));
        $this->assertDatabaseHas('borrowing_requests', [
            'borrower_id' => $borrower->getKey(),
            'status' => 'Cancelled',
            'reviewed_by' => $admin->getKey(),
        ]);
        $this->assertDatabaseMissing('sessions', ['user_id' => $borrower->getKey()]);
        $this->assertNotNull(DB::table('remember_tokens')->value('revoked_at'));
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->getKey(),
            'action' => 'Borrower account deleted',
            'description' => "Deleted borrower account #{$borrower->getKey()} ({$borrower->name}, @{$borrower->username}).",
        ]);
        $audit = DB::table('activity_logs')->where('action', 'Borrower account deleted')->first();
        $this->assertNotNull($audit->created_at);
        $this->assertSame($admin->username, json_decode($audit->metadata, true, flags: JSON_THROW_ON_ERROR)['deleted_by_username']);
    }

    public function test_unreturned_books_and_unpaid_fines_block_admin_deletion_with_details(): void
    {
        $admin = User::factory()->admin()->create();
        $borrower = User::factory()->create();
        $bookId = DB::table('books')->insertGetId([
            'title' => 'Overdue book title',
            'available_copies' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $borrowingId = DB::table('borrowings')->insertGetId([
            'borrower_id' => $borrower->getKey(),
            'book_id' => $bookId,
            'borrowed_date' => now()->subDays(10),
            'due_date' => now()->subDay()->toDateString(),
            'returned_date' => null,
            'status' => 'Overdue',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('fines')->insert([
            'borrower_id' => $borrower->getKey(),
            'borrowing_id' => $borrowingId,
            'amount' => 12.50,
            'status' => 'Unpaid',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($admin)
            ->getJson(route('admin.borrowers.deletion-eligibility', $borrower))
            ->assertOk()
            ->assertJsonPath('canDelete', false)
            ->assertJsonPath('unreturnedBooks.0.title', 'Overdue book title')
            ->assertJsonPath('unreturnedBooks.0.dueDate', now()->subDay()->format('M j, Y'))
            ->assertJsonPath('unpaidFineCount', 1)
            ->assertJsonPath('unpaidFineAmount', '12.50');

        $this->from(route('admin.borrowers'))
            ->delete(route('admin.borrowers.destroy', $borrower))
            ->assertSessionHasErrors('deletion');

        $this->assertNotNull(User::query()->find($borrower->getKey()));
    }

    public function test_borrower_settings_receive_unreturned_book_and_fine_deletion_blockers(): void
    {
        $borrower = User::factory()->create();
        $bookId = DB::table('books')->insertGetId([
            'title' => 'Settings overdue title',
            'available_copies' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $borrowingId = DB::table('borrowings')->insertGetId([
            'borrower_id' => $borrower->getKey(),
            'book_id' => $bookId,
            'due_date' => now()->subDay()->toDateString(),
            'returned_date' => null,
            'status' => 'Overdue',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('fines')->insert([
            'borrower_id' => $borrower->getKey(),
            'borrowing_id' => $borrowingId,
            'amount' => 5.00,
            'status' => 'Unpaid',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($borrower)
            ->get(route('borrower.settings'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Borrower/Settings')
                ->where('deletionAssessment.canDelete', false)
                ->where('deletionAssessment.unreturnedBooks.0.title', 'Settings overdue title')
                ->where('deletionAssessment.unpaidFineAmount', '5.00')
            );
    }

    public function test_only_admins_can_delete_accounts_from_the_admin_endpoints(): void
    {
        $borrower = User::factory()->create();
        $target = User::factory()->create();

        $this->actingAs($borrower)
            ->getJson(route('admin.borrowers.deletion-eligibility', $target))
            ->assertForbidden();

        $this->delete(route('admin.borrowers.destroy', $target))->assertForbidden();
        $this->assertNotNull(User::query()->find($target->getKey()));
    }

    private function createRememberToken(User $borrower): void
    {
        DB::table('remember_tokens')->insert([
            'user_id' => $borrower->getKey(),
            'selector' => bin2hex(random_bytes(16)),
            'token_hash' => hash('sha256', random_bytes(32)),
            'expires_at' => now()->addDay(),
            'created_at' => now(),
        ]);
    }
}
