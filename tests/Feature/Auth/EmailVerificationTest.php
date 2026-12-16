<?php

namespace Tests\Feature\Auth;

use App\Mail\EmailVerificationCode;
use App\Models\EmailVerification;
use App\Models\User;
use App\Services\Auth\EmailVerificationMailer;
use App\Services\Auth\PendingBorrowerRegistrationStore;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    private string $pendingCachePath;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge('sqlite');

        $this->createTestSchema();
        $this->pendingCachePath = storage_path('framework/testing/pending-registrations-'.Str::uuid());
        config([
            'cache.stores.file.path' => $this->pendingCachePath,
            'cache.stores.file.lock_path' => $this->pendingCachePath,
        ]);
        Cache::purge('file');
    }

    protected function tearDown(): void
    {
        Cache::purge('file');
        File::deleteDirectory($this->pendingCachePath);

        parent::tearDown();
    }

    public function test_registration_sends_a_hashed_code_and_creates_no_sql_records_until_verification(): void
    {
        $this->fakeMail();

        $this->post('/register', $this->registrationData())
            ->assertRedirect(route('verification.notice'))
            ->assertSessionHas('status', "We've sent a 6-digit verification code to your email address.");

        $token = (string) session('pending_email_verification_token');
        $pending = app(PendingBorrowerRegistrationStore::class)->get($token);
        $this->assertNotEmpty($token);
        $this->assertIsArray($pending);
        $this->assertTrue(Hash::check('ReaderPass123', $pending['password_hash']));
        $this->assertNotSame('ReaderPass123', $pending['password_hash']);
        $expiresAt = Carbon::parse($pending['expires_at']);
        $this->assertGreaterThanOrEqual(now()->addMinutes(9)->timestamp, $expiresAt->timestamp);
        $this->assertLessThanOrEqual(now()->addMinutes(10)->timestamp, $expiresAt->timestamp);
        $this->assertSame(0, $pending['attempts']);
        $this->assertDatabaseMissing('users', ['email' => 'reader@example.test']);
        $this->assertDatabaseCount('activity_logs', 0);
        $this->assertDatabaseCount('user_notifications', 0);

        $code = $this->sentCode();
        $this->assertMatchesRegularExpression('/^\d{6}$/', $code);
        $this->assertTrue(Hash::check($code, $pending['verification_code_hash']));

        $this->post('/verify-email', ['code' => $code])
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Your email has been successfully verified!');

        $borrower = User::query()->where('email', 'reader@example.test')->firstOrFail();
        $this->assertSame(User::ROLE_BORROWER, $borrower->role);
        $this->assertNotNull($borrower->email_verified_at);
        $this->assertTrue(Hash::check('ReaderPass123', $borrower->password));
        $this->assertNotEmpty($borrower->borrower_id);
        $this->assertDatabaseMissing('email_verifications', ['user_id' => $borrower->getKey()]);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $borrower->getKey(),
            'action' => 'Borrower account registered',
        ]);
        $this->assertNull(app(PendingBorrowerRegistrationStore::class)->get($token));

        $this->post('/login', [
            'username' => 'email_reader',
            'access_code' => 'ReaderPass123',
        ])->assertRedirect(route('borrower.dashboard'));
        $this->assertAuthenticatedAs($borrower);
    }

    public function test_mail_failure_keeps_registration_in_file_cache_and_creates_no_sql_records(): void
    {
        config(['mail.default' => 'smtp']);
        $this->mock(EmailVerificationMailer::class, function ($mock): void {
            $mock->shouldReceive('send')
                ->once()
                ->with('reader@example.test', 'Email Reader', Mockery::type('string'))
                ->andThrow(new RuntimeException('SMTP authentication failed'));
        });
        Log::shouldReceive('error')
            ->once()
            ->withArgs(fn (string $message, array $context): bool => $message === 'Initial borrower email verification delivery failed.'
                && $context['exception'] instanceof RuntimeException);

        $this->post('/register', $this->registrationData())
            ->assertRedirect(route('verification.notice'))
            ->assertSessionHas('status', "We couldn't send your verification email. Please try again.");

        $pending = app(PendingBorrowerRegistrationStore::class)
            ->get((string) session('pending_email_verification_token'));
        $this->assertIsArray($pending);
        $this->assertTrue(Hash::check('ReaderPass123', $pending['password_hash']));
        $this->assertTrue(Carbon::parse($pending['expires_at'])->isPast());
        $this->assertNull($pending['last_sent_at']);
        $this->assertDatabaseMissing('users', ['username' => 'email_reader']);
        $this->assertDatabaseCount('email_verifications', 0);
        $this->assertDatabaseCount('activity_logs', 0);
        $this->assertDatabaseCount('user_notifications', 0);
    }

    public function test_wrong_code_attempts_are_limited_and_expired_code_is_rejected(): void
    {
        $this->fakeMail();
        $this->post('/register', $this->registrationData());
        $correctCode = $this->sentCode();
        $wrongCode = $correctCode === '000000' ? '000001' : '000000';

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->from('/verify-email')
                ->post('/verify-email', ['code' => $wrongCode])
                ->assertSessionHasErrors('code');
        }

        $pending = app(PendingBorrowerRegistrationStore::class)
            ->get((string) session('pending_email_verification_token'));
        $this->assertSame(5, $pending['attempts']);
        $this->from('/verify-email')
            ->post('/verify-email', ['code' => $wrongCode])
            ->assertSessionHasErrors('code');
        $this->assertSame(
            'Too many incorrect verification attempts. Please request a new code.',
            session('errors')->first('code')
        );
        $this->assertDatabaseMissing('users', ['email' => 'reader@example.test']);

        $this->fakeMail();
        $this->post('/register', $this->registrationData([
            'username' => 'expired_reader',
            'email' => 'expired.reader@example.test',
        ]));
        $expiredCode = $this->sentCode();
        $this->travel(10)->minutes();

        $this->from('/verify-email')
            ->post('/verify-email', ['code' => $expiredCode])
            ->assertSessionHasErrors('code');
        $this->assertSame(
            'Your verification code has expired. Please request a new one.',
            session('errors')->first('code')
        );
        $this->assertDatabaseMissing('users', ['email' => 'expired.reader@example.test']);
    }

    public function test_resend_obeys_cooldown_and_invalidates_the_previous_code(): void
    {
        $this->fakeMail();
        $this->post('/register', $this->registrationData());
        $oldCode = $this->sentCode();

        $this->from('/verify-email')
            ->post('/verify-email/resend')
            ->assertSessionHasErrors('resend');

        $this->travel(60)->seconds();
        $this->post('/verify-email/resend')
            ->assertRedirect(route('verification.notice'))
            ->assertSessionHas('status', 'A new verification code has been sent to your email.');

        $newCode = $this->sentCode(except: $oldCode, recipient: 'reader@example.test');
        $this->assertNotSame($oldCode, $newCode);
        $this->from('/verify-email')
            ->post('/verify-email', ['code' => $oldCode])
            ->assertSessionHasErrors('code');
        $this->assertDatabaseMissing('users', ['email' => 'reader@example.test']);

        $this->post('/verify-email', ['code' => $newCode])
            ->assertRedirect(route('login'));
        $this->assertNotNull(User::query()->where('email', 'reader@example.test')->firstOrFail()->email_verified_at);
    }

    public function test_change_email_sends_a_new_code_to_the_validated_address(): void
    {
        $this->fakeMail();
        $this->post('/register', $this->registrationData());
        $oldCode = $this->sentCode();

        $this->from('/verify-email')
            ->post('/verify-email/change-email', ['email' => 'new.reader@example.test'])
            ->assertRedirect(route('verification.notice'))
            ->assertSessionHas('status', 'A new verification code has been sent to your email.');

        $pending = app(PendingBorrowerRegistrationStore::class)
            ->get((string) session('pending_email_verification_token'));
        $this->assertSame('new.reader@example.test', $pending['email']);
        $this->assertDatabaseMissing('users', ['email' => 'new.reader@example.test']);
        $this->assertDatabaseCount('users', 0);

        $newCode = $this->sentCode(except: $oldCode, recipient: 'new.reader@example.test');
        $this->from('/verify-email')
            ->post('/verify-email', ['code' => $oldCode])
            ->assertSessionHasErrors('code');
        $this->post('/verify-email', ['code' => $newCode])
            ->assertRedirect(route('login'));
        $this->assertNotNull(User::query()->where('email', 'new.reader@example.test')->firstOrFail()->email_verified_at);
    }

    public function test_duplicate_email_is_rejected_at_submission_and_again_before_creation(): void
    {
        $existing = User::factory()->create([
            'email' => 'existing.reader@example.test',
        ]);
        $this->from('/register')
            ->post('/register', $this->registrationData([
                'email' => 'existing.reader@example.test',
            ]))
            ->assertSessionHasErrors('email');

        $this->fakeMail();
        $this->post('/register', $this->registrationData([
            'username' => 'racing_reader',
            'email' => 'racing.reader@example.test',
        ]));
        $code = $this->sentCode();

        $this->from('/verify-email')
            ->post('/verify-email/change-email', ['email' => 'existing.reader@example.test'])
            ->assertSessionHasErrors('email');

        User::factory()->create([
            'email' => 'racing.reader@example.test',
        ]);

        $this->from('/verify-email')
            ->post('/verify-email', ['code' => $code])
            ->assertSessionHasErrors('code');
        $this->assertDatabaseHas('users', ['id' => $existing->getKey()]);
        $this->assertDatabaseMissing('users', ['username' => 'racing_reader']);
    }

    public function test_legacy_unverified_accounts_can_still_verify_without_changing_login_behavior(): void
    {
        $user = User::factory()->create([
            'email' => 'legacy.reader@example.test',
            'email_verified_at' => null,
        ]);
        EmailVerification::query()->create([
            'user_id' => $user->getKey(),
            'verification_code' => Hash::make('123456'),
            'expires_at' => now()->addMinutes(10),
            'last_sent_at' => now(),
            'attempts' => 0,
        ]);

        $this->withSession(['pending_email_verification_user_id' => $user->getKey()])
            ->post('/verify-email', ['code' => '123456'])
            ->assertRedirect(route('login'));
        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function registrationData(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Email Reader',
            'username' => 'email_reader',
            'email' => 'reader@example.test',
            'access_code' => 'ReaderPass123',
            'access_code_confirmation' => 'ReaderPass123',
            'terms' => true,
        ], $overrides);
    }

    private function fakeMail(): void
    {
        config(['mail.default' => 'smtp']);
        Mail::fake();
    }

    private function sentCode(?string $except = null, ?string $recipient = null): string
    {
        $code = null;
        Mail::assertSent(EmailVerificationCode::class, function (EmailVerificationCode $mail) use (&$code, $except, $recipient): bool {
            $matchesCode = $except === null || $mail->code !== $except;
            $matchesRecipient = $recipient === null || $mail->hasTo($recipient);

            if ($matchesCode && $matchesRecipient) {
                $code = $mail->code;
            }

            return $matchesCode && $matchesRecipient;
        });

        $this->assertIsString($code);

        return $code;
    }

    private function createTestSchema(): void
    {
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('username')->unique();
            $table->string('email')->nullable()->unique();
            $table->string('password');
            $table->string('role')->default('Borrower');
            $table->string('borrower_id')->nullable()->unique();
            $table->string('status')->default('Active');
            $table->timestamp('email_verified_at')->nullable();
            $table->string('remember_token')->nullable();
            $table->string('phone')->nullable();
            $table->string('profile_photo_path')->nullable();
            $table->text('address')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });
        Schema::create('activity_logs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('action');
            $table->text('description');
            $table->timestamp('created_at')->useCurrent();
        });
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
        Schema::create('system_settings', function (Blueprint $table): void {
            $table->id();
            $table->boolean('allow_borrower_registration')->nullable();
            $table->string('default_borrower_status')->nullable();
            $table->json('admin_notification_preferences')->nullable();
            $table->timestamps();
        });
        Schema::create('email_verifications', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id')->unique();
            $table->string('verification_code');
            $table->timestamp('expires_at');
            $table->timestamp('last_sent_at')->nullable();
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamps();
        });
    }
}
