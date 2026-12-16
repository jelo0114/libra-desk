<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Book;
use App\Models\Borrowing;
use App\Models\Fine;
use App\Models\FineSetting;
use App\Models\ReturnRequest;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminReturnAssessmentTest extends TestCase
{
    use RefreshDatabase;

    public function refreshDatabase(): void
    {
        $this->artisan('migrate:fresh', ['--force' => true]);

        Schema::create('books', function (Blueprint $table): void {
            $table->id();
            $table->string('title');
            $table->string('author')->default('Test Author');
            $table->string('isbn', 20)->nullable();
            $table->unsignedInteger('total_copies')->default(1);
            $table->unsignedInteger('available_copies')->default(1);
            $table->unsignedInteger('damaged_copies')->default(0);
            $table->unsignedInteger('destroyed_copies')->default(0);
            $table->unsignedInteger('lost_copies')->default(0);
            $table->decimal('replacement_cost', 10, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('borrowings', function (Blueprint $table): void {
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

        Schema::create('return_requests', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('borrowing_id');
            $table->dateTime('request_date')->nullable();
            $table->string('status')->default('Pending');
            $table->string('book_condition')->nullable();
            $table->text('notes')->nullable();
            $table->string('condition_notes', 255)->nullable();
            $table->decimal('damage_fee', 10, 2)->default(0);
            $table->decimal('overdue_fee', 10, 2)->default(0);
            $table->unsignedBigInteger('processed_by')->nullable();
            $table->dateTime('processed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('borrowing_requests', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('borrower_id');
            $table->unsignedBigInteger('book_id');
            $table->dateTime('request_date')->nullable();
            $table->string('status')->default('Pending');
            $table->text('notes')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->dateTime('reviewed_at')->nullable();
            $table->dateTime('released_at')->nullable();
            $table->timestamps();
        });

        Schema::create('fines', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('borrowing_id');
            $table->unsignedBigInteger('borrower_id');
            $table->decimal('amount', 10, 2);
            $table->string('reason', 255);
            $table->string('status')->default('Unpaid');
            $table->dateTime('paid_at')->nullable();
            $table->string('fine_type')->nullable();
            $table->unsignedInteger('overdue_days')->nullable();
            $table->string('paid_to')->nullable();
            $table->timestamps();
        });
        $this->beginDatabaseTransaction();
    }

    protected function setUp(): void
    {
        parent::setUp();

        DB::table('circulation_settings')->where('id', 1)->update(['overdue_rate' => 5.00]);
        FineSetting::query()->findOrFail(1)->update([
            'damaged_book_fine' => 25.00,
            'destroyed_book_fine' => 500.00,
            'lost_book_fine' => 300.00,
            'use_replacement_cost_for_destroyed' => false,
            'use_replacement_cost_for_lost' => false,
        ]);
    }

    public function test_confirm_return_records_each_adjusted_fine_and_audit_details_atomically(): void
    {
        [$admin, $borrower, $book, $borrowing, $returnRequest] = $this->makePendingReturn();
        Storage::fake('local');
        $existingOverdueFine = Fine::query()->create([
            'borrowing_id' => $borrowing->getKey(),
            'borrower_id' => $borrower->getKey(),
            'fine_type' => 'Overdue',
            'amount' => 10.00,
            'reason' => 'Overdue fine assessed when the borrower requested a return.',
            'overdue_days' => 2,
            'status' => 'Unpaid',
        ]);

        $response = $this->actingAs($admin)->post(
            "/admin_dashboard/returns/{$returnRequest->getKey()}/confirm",
            [
                'book_condition' => 'Damaged',
                'condition_notes' => 'Water damage to several pages.',
                'overdue_fine_amount' => '8.00',
                'condition_fine_amount' => '30.00',
                'fine_override_reason' => 'The damage was more extensive than the standard assessment.',
                'evidence' => [
                    UploadedFile::fake()->createWithContent(
                        'damage.png',
                        base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADUlEQVR4nGP4z8AAAAMBAQDJ/pLvAAAAAElFTkSuQmCC'),
                    ),
                ],
            ],
        );

        $response->assertRedirect(route('admin.returns'));
        $this->assertSame('Returned', $borrowing->fresh()->status);
        $this->assertNotNull($borrowing->fresh()->returned_date);
        $this->assertSame(1, $book->fresh()->available_copies);
        $this->assertSame(1, $book->fresh()->damaged_copies);
        $this->assertSame('Confirmed', $returnRequest->fresh()->status);
        $this->assertSame('8.00', $returnRequest->fresh()->overdue_fee);
        $this->assertSame('30.00', $returnRequest->fresh()->damage_fee);

        $this->assertDatabaseCount('fines', 2);
        $this->assertDatabaseHas('fines', [
            'borrowing_id' => $borrowing->getKey(),
            'borrower_id' => $borrower->getKey(),
            'fine_type' => 'Overdue',
            'amount' => '8.00',
            'status' => 'Unpaid',
        ]);
        $this->assertSame('8.00', $existingOverdueFine->fresh()->amount);
        $this->assertDatabaseHas('fines', [
            'borrowing_id' => $borrowing->getKey(),
            'borrower_id' => $borrower->getKey(),
            'fine_type' => 'Damaged',
            'amount' => '30.00',
            'status' => 'Unpaid',
        ]);

        $activity = ActivityLog::query()->where('action', 'Return confirmed')->firstOrFail();
        $this->assertSame($admin->getKey(), $activity->user_id);
        $this->assertEquals(10.0, $activity->metadata['fine_assessments']['Overdue']['policy_calculated_amount']);
        $this->assertEquals(8.0, $activity->metadata['fine_assessments']['Overdue']['assessed_amount']);
        $this->assertEquals(25.0, $activity->metadata['fine_assessments']['Damaged']['policy_calculated_amount']);
        $this->assertEquals(30.0, $activity->metadata['fine_assessments']['Damaged']['assessed_amount']);
        $this->assertSame(
            'The damage was more extensive than the standard assessment.',
            $activity->metadata['fine_override_reason'],
        );
    }

    public function test_confirm_return_rejects_invalid_amounts_missing_reasons_and_missing_condition_notes(): void
    {
        [$admin, , , , $returnRequest] = $this->makePendingReturn();
        $this->actingAs($admin);

        $this->from('/admin_dashboard/returns')->post(
            "/admin_dashboard/returns/{$returnRequest->getKey()}/confirm",
            [
                'book_condition' => 'Damaged',
                'condition_notes' => 'Scratched cover.',
                'overdue_fine_amount' => '-1.00',
                'condition_fine_amount' => '25.00',
            ],
        )->assertSessionHasErrors('overdue_fine_amount');

        $this->from('/admin_dashboard/returns')->post(
            "/admin_dashboard/returns/{$returnRequest->getKey()}/confirm",
            [
                'book_condition' => 'Damaged',
                'condition_notes' => 'Scratched cover.',
                'overdue_fine_amount' => '10.001',
                'condition_fine_amount' => '25.00',
            ],
        )->assertSessionHasErrors('overdue_fine_amount');

        $this->from('/admin_dashboard/returns')->post(
            "/admin_dashboard/returns/{$returnRequest->getKey()}/confirm",
            [
                'book_condition' => 'Damaged',
                'condition_notes' => 'Scratched cover.',
                'overdue_fine_amount' => '8.00',
                'condition_fine_amount' => '25.00',
            ],
        )->assertSessionHasErrors('fine_override_reason');

        $this->from('/admin_dashboard/returns')->post(
            "/admin_dashboard/returns/{$returnRequest->getKey()}/confirm",
            [
                'book_condition' => 'Lost',
                'condition_notes' => '  ',
                'overdue_fine_amount' => '10.00',
                'condition_fine_amount' => '300.00',
            ],
        )->assertSessionHasErrors('condition_notes');

        $this->assertSame('Pending', $returnRequest->fresh()->status);
        $this->assertDatabaseCount('fines', 0);
    }

    public function test_confirm_return_does_not_create_zero_fines_or_process_the_same_return_twice(): void
    {
        [$admin, $borrower, $book, $borrowing, $returnRequest] = $this->makePendingReturn(overdueDays: 0);
        Fine::query()->create([
            'borrowing_id' => $borrowing->getKey(),
            'borrower_id' => $borrower->getKey(),
            'fine_type' => 'Overdue',
            'amount' => 10.00,
            'reason' => 'Pre-return overdue assessment.',
            'overdue_days' => 2,
            'status' => 'Unpaid',
        ]);
        $this->actingAs($admin);
        $payload = [
            'book_condition' => 'Good Condition',
            'condition_notes' => '',
            'overdue_fine_amount' => '0.00',
            'condition_fine_amount' => '0.00',
            'fine_override_reason' => '',
        ];

        $this->post("/admin_dashboard/returns/{$returnRequest->getKey()}/confirm", $payload)
            ->assertRedirect(route('admin.returns'));
        $this->assertDatabaseCount('fines', 0);
        $this->assertSame(2, $book->fresh()->available_copies);

        $this->from('/admin_dashboard/returns')->post(
            "/admin_dashboard/returns/{$returnRequest->getKey()}/confirm",
            $payload,
        )->assertSessionHasErrors('returnRequest');

        $this->assertDatabaseCount('fines', 0);
        $this->assertSame('Returned', $borrowing->fresh()->status);
        $this->assertSame(2, $book->fresh()->available_copies);
    }

    private function makePendingReturn(int $overdueDays = 2): array
    {
        $admin = User::factory()->admin()->create();
        $borrower = User::factory()->create(['role' => User::ROLE_BORROWER]);
        $book = Book::query()->create([
            'title' => 'Return Assessment Test Book',
            'author' => 'Test Author',
            'isbn' => '9781234567',
            'total_copies' => 3,
            'available_copies' => 1,
            'replacement_cost' => 450.00,
        ]);
        $borrowing = Borrowing::query()->create([
            'borrower_id' => $borrower->getKey(),
            'book_id' => $book->getKey(),
            'borrowed_date' => now('Asia/Manila')->subDays(5),
            'due_date' => now('Asia/Manila')->startOfDay()->subDays($overdueDays)->toDateString(),
            'status' => 'Borrowed',
        ]);
        $returnRequest = ReturnRequest::query()->create([
            'borrowing_id' => $borrowing->getKey(),
            'request_date' => now('Asia/Manila'),
            'status' => 'Pending',
        ]);

        return [$admin, $borrower, $book, $borrowing, $returnRequest];
    }
}
