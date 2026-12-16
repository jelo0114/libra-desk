<?php

namespace Tests\Feature;

use App\Models\ReturnRequest;
use App\Models\ReturnRequestImage;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ReturnRequestEvidenceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'return_evidence_test',
            'database.connections.return_evidence_test' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => false,
            ],
        ]);
        DB::purge('return_evidence_test');

        Schema::connection('return_evidence_test')->create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('username')->unique();
            $table->string('email')->nullable();
            $table->string('password');
            $table->string('role');
            $table->string('status')->default('Active');
            $table->string('borrower_id')->nullable();
            $table->string('remember_token')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });
        Schema::connection('return_evidence_test')->create('books', function (Blueprint $table): void {
            $table->id();
            $table->string('title');
            $table->string('author')->nullable();
            $table->string('isbn')->nullable();
            $table->unsignedInteger('total_copies')->default(1);
            $table->unsignedInteger('available_copies')->default(1);
            $table->unsignedInteger('damaged_copies')->default(0);
            $table->unsignedInteger('destroyed_copies')->default(0);
            $table->unsignedInteger('lost_copies')->default(0);
            $table->decimal('replacement_cost', 10, 2)->default(0);
            $table->timestamps();
        });
        Schema::connection('return_evidence_test')->create('borrowings', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('request_id')->nullable();
            $table->unsignedBigInteger('borrower_id');
            $table->unsignedBigInteger('book_id');
            $table->dateTime('borrowed_date')->nullable();
            $table->date('due_date');
            $table->dateTime('returned_date')->nullable();
            $table->string('status')->default('Borrowed');
            $table->timestamps();
        });
        Schema::connection('return_evidence_test')->create('return_requests', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('borrowing_id');
            $table->dateTime('request_date')->nullable();
            $table->string('status')->default('Pending');
            $table->string('book_condition')->nullable();
            $table->text('notes')->nullable();
            $table->string('condition_notes')->nullable();
            $table->decimal('damage_fee', 10, 2)->default(0);
            $table->decimal('overdue_fee', 10, 2)->default(0);
            $table->unsignedBigInteger('processed_by')->nullable();
            $table->dateTime('processed_at')->nullable();
            $table->timestamps();
        });
        Schema::connection('return_evidence_test')->create('return_request_images', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('return_request_id');
            $table->string('file_path')->unique();
            $table->unsignedBigInteger('uploaded_by')->nullable();
            $table->timestamps();
        });
        Schema::connection('return_evidence_test')->create('borrowing_requests', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('borrower_id');
            $table->unsignedBigInteger('book_id');
            $table->string('status')->default('Pending');
            $table->timestamps();
        });
        Schema::connection('return_evidence_test')->create('fines', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('borrowing_id');
            $table->unsignedBigInteger('borrower_id');
            $table->string('fine_type')->nullable();
            $table->decimal('amount', 10, 2);
            $table->string('reason');
            $table->unsignedInteger('overdue_days')->nullable();
            $table->string('status')->default('Unpaid');
            $table->timestamps();
        });
        Schema::connection('return_evidence_test')->create('circulation_settings', function (Blueprint $table): void {
            $table->id();
            $table->unsignedInteger('borrowing_limit')->default(3);
            $table->unsignedInteger('borrowing_days')->default(14);
            $table->boolean('require_return_confirmation')->default(true);
            $table->decimal('overdue_rate', 10, 2)->default(0);
        });
        Schema::connection('return_evidence_test')->create('fine_settings', function (Blueprint $table): void {
            $table->id();
            $table->decimal('damaged_book_fine', 10, 2)->default(25);
            $table->decimal('destroyed_book_fine', 10, 2)->default(500);
            $table->decimal('lost_book_fine', 10, 2)->default(300);
            $table->boolean('use_replacement_cost_for_destroyed')->default(false);
            $table->boolean('use_replacement_cost_for_lost')->default(false);
        });
        Schema::connection('return_evidence_test')->create('system_settings', function (Blueprint $table): void {
            $table->id();
            $table->json('admin_notification_preferences')->nullable();
            $table->boolean('maintenance_mode')->default(false);
        });
        Schema::connection('return_evidence_test')->create('activity_logs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('action');
            $table->text('description');
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->nullable();
        });
        Schema::connection('return_evidence_test')->create('user_settings', function (Blueprint $table): void {
            $table->unsignedBigInteger('user_id')->primary();
            $table->json('account_preferences')->nullable();
            $table->json('notification_preferences')->nullable();
        });
        Schema::connection('return_evidence_test')->create('user_notifications', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('event_key')->unique();
            $table->string('type');
            $table->string('title');
            $table->text('message');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        DB::table('circulation_settings')->insert([
            'id' => 1,
            'require_return_confirmation' => true,
            'overdue_rate' => 5,
        ]);
        DB::table('fine_settings')->insert(['id' => 1]);
    }

    public function test_borrowers_cannot_upload_damage_images_with_a_return_request(): void
    {
        Storage::fake('local');
        $borrower = $this->createUser(User::ROLE_BORROWER);
        $borrowingId = $this->createBorrowing($borrower);

        $this->actingAs($borrower)
            ->from('/borrower_dashboard')
            ->post('/borrower_dashboard/returns', [
                'borrowing_id' => $borrowingId,
                'evidence' => [$this->validPng('borrower-image.png')],
            ])
            ->assertSessionHasErrors('evidence');

        $this->assertDatabaseCount('return_requests', 0);
        $this->assertDatabaseCount('return_request_images', 0);
        $this->assertSame([], Storage::disk('local')->allFiles('return-evidence'));
    }

    public function test_damaged_return_cannot_be_confirmed_without_admin_evidence(): void
    {
        Storage::fake('local');
        $borrower = $this->createUser(User::ROLE_BORROWER);
        $admin = $this->createUser(User::ROLE_ADMIN);
        $returnRequest = $this->createPendingReturn($borrower);

        $this->actingAs($admin)
            ->from('/admin_dashboard/returns')
            ->post("/admin_dashboard/returns/{$returnRequest->getKey()}/confirm", [
                'book_condition' => 'Damaged',
                'condition_notes' => 'A tear in the cover.',
                'overdue_fine_amount' => '0.00',
                'condition_fine_amount' => '25.00',
            ])
            ->assertSessionHasErrors('evidence');

        $this->assertSame('Pending', $returnRequest->fresh()->status);
        $this->assertDatabaseCount('return_request_images', 0);
        $this->assertSame([], Storage::disk('local')->allFiles('return-evidence'));
    }

    public function test_admin_can_attach_damage_images_and_their_identity_is_recorded(): void
    {
        Storage::fake('local');
        $borrower = $this->createUser(User::ROLE_BORROWER);
        $admin = $this->createUser(User::ROLE_ADMIN);
        $returnRequest = $this->createPendingReturn($borrower);

        $this->actingAs($admin)
            ->post("/admin_dashboard/returns/{$returnRequest->getKey()}/confirm", [
                'book_condition' => 'Damaged',
                'condition_notes' => 'A tear in the cover.',
                'overdue_fine_amount' => '0.00',
                'condition_fine_amount' => '25.00',
                'evidence' => [
                    $this->validPng('cover.png'),
                    $this->validPng('spine.png'),
                ],
            ])
            ->assertRedirect(route('admin.returns'));

        $images = ReturnRequestImage::query()->where('return_request_id', $returnRequest->getKey())->get();
        $this->assertCount(2, $images);
        $this->assertSame('Confirmed', $returnRequest->fresh()->status);
        foreach ($images as $image) {
            $this->assertSame($admin->getKey(), $image->uploaded_by);
            Storage::disk('local')->assertExists($image->file_path);
        }

        $this->actingAs($borrower)
            ->get('/borrower_dashboard/returns')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Borrower/ReturnRequests')
                ->has('returnRequests.0.evidenceImages', 2)
                ->where('returnRequests.0.evidenceImages.0.uploadedByName', $admin->name));

        $this->actingAs($borrower)
            ->get(route('borrower.returns.evidence', $images->first()->getKey()))
            ->assertOk();

        $anotherBorrower = $this->createUser(User::ROLE_BORROWER);
        $this->actingAs($anotherBorrower)
            ->get(route('borrower.returns.evidence', $images->first()->getKey()))
            ->assertForbidden();

        $this->actingAs($admin)
            ->get(route('admin.returns.evidence', $images->first()->getKey()))
            ->assertOk();
    }

    public function test_admin_damage_upload_rejects_unsupported_and_oversized_files(): void
    {
        Storage::fake('local');
        $borrower = $this->createUser(User::ROLE_BORROWER);
        $admin = $this->createUser(User::ROLE_ADMIN);
        $returnRequest = $this->createPendingReturn($borrower);

        $payload = [
            'book_condition' => 'Damaged',
            'condition_notes' => 'A tear in the cover.',
            'overdue_fine_amount' => '0.00',
            'condition_fine_amount' => '25.00',
        ];
        $this->actingAs($admin)
            ->from('/borrower_dashboard')
            ->post("/admin_dashboard/returns/{$returnRequest->getKey()}/confirm", [
                ...$payload,
                'evidence' => [UploadedFile::fake()->create('condition.gif', 10, 'image/gif')],
            ])
            ->assertSessionHasErrors('evidence.0');

        $this->from('/admin_dashboard/returns')
            ->post("/admin_dashboard/returns/{$returnRequest->getKey()}/confirm", [
                ...$payload,
                'evidence' => [UploadedFile::fake()->createWithContent(
                    'oversized.png',
                    $this->validPngContent().str_repeat('x', 5 * 1024 * 1024 + 1),
                )],
            ])
            ->assertSessionHasErrors('evidence.0');

        $this->assertSame('Pending', $returnRequest->fresh()->status);
        $this->assertDatabaseCount('return_request_images', 0);
        $this->assertSame([], Storage::disk('local')->allFiles('return-evidence'));
    }

    public function test_borrower_history_does_not_expose_unattributed_legacy_images(): void
    {
        $borrower = $this->createUser(User::ROLE_BORROWER);
        $returnRequest = $this->createPendingReturn($borrower);
        $imageId = DB::table('return_request_images')->insertGetId([
            'return_request_id' => $returnRequest->getKey(),
            'file_path' => 'return-evidence/legacy.png',
            'uploaded_by' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        Storage::fake('local');
        Storage::disk('local')->put('return-evidence/legacy.png', $this->validPngContent());

        $this->actingAs($borrower)
            ->get('/borrower_dashboard/returns')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Borrower/ReturnRequests')
                ->has('returnRequests.0.evidenceImages', 0));

        $this->actingAs($borrower)
            ->get(route('borrower.returns.evidence', $imageId))
            ->assertForbidden();
    }

    public function test_admin_return_details_include_evidence_for_inspection(): void
    {
        Storage::fake('local');
        $borrower = $this->createUser(User::ROLE_BORROWER);
        $admin = $this->createUser(User::ROLE_ADMIN);
        $returnRequest = $this->createPendingReturn($borrower);

        $this->actingAs($admin)->post("/admin_dashboard/returns/{$returnRequest->getKey()}/confirm", [
            'book_condition' => 'Damaged',
            'condition_notes' => 'A tear in the cover.',
            'overdue_fine_amount' => '0.00',
            'condition_fine_amount' => '25.00',
            'evidence' => [$this->validPng('condition.png')],
        ]);
        DB::statement("CREATE VIEW return_requests_list AS
            SELECT return_requests.id,
                'RET-' || return_requests.id AS returnId,
                borrowings.id AS borrowingId,
                users.name AS borrowerName,
                users.username,
                books.title AS bookTitle,
                return_requests.request_date AS requestDate,
                borrowings.due_date AS dueDate,
                0 AS overdueDays,
                return_requests.book_condition AS bookCondition,
                return_requests.condition_notes AS conditionNotes,
                return_requests.damage_fee AS damageFee,
                return_requests.overdue_fee AS overdueFee,
                return_requests.status
            FROM return_requests
            JOIN borrowings ON borrowings.id = return_requests.borrowing_id
            JOIN users ON users.id = borrowings.borrower_id
            JOIN books ON books.id = borrowings.book_id");

        $this->actingAs($admin)
            ->get('/admin_dashboard/returns')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/ReturnRequests')
                ->has('returnRequests.0.evidenceImages', 1)
                ->where('returnRequests.0.evidenceImages.0.uploadedByName', $admin->name));
    }

    private function createPendingReturn(User $borrower): ReturnRequest
    {
        $borrowingId = $this->createBorrowing($borrower);

        return ReturnRequest::query()->create([
            'borrowing_id' => $borrowingId,
            'request_date' => now(),
            'status' => 'Pending',
        ]);
    }

    private function createUser(string $role): User
    {
        $id = DB::table('users')->insertGetId([
            'name' => ucfirst($role).' User',
            'username' => strtolower($role).'-'.uniqid(),
            'password' => 'hashed-password',
            'role' => $role,
            'status' => 'Active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return User::query()->findOrFail($id);
    }

    private function validPng(string $name): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, $this->validPngContent());
    }

    private function validPngContent(): string
    {
        return base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADUlEQVR4nGP4z8AAAAMBAQDJ/pLvAAAAAElFTkSuQmCC');
    }

    private function createBorrowing(User $borrower): int
    {
        $bookId = DB::table('books')->insertGetId([
            'title' => 'Evidence Test Book',
            'available_copies' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return DB::table('borrowings')->insertGetId([
            'borrower_id' => $borrower->getKey(),
            'book_id' => $bookId,
            'borrowed_date' => now(),
            'due_date' => today()->addDays(5)->toDateString(),
            'status' => 'Borrowed',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
