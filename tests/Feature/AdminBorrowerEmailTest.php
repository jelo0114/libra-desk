<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminBorrowerEmailTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge('sqlite');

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
        Schema::create('borrowings', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('borrower_id');
            $table->date('due_date')->nullable();
            $table->timestamp('returned_date')->nullable();
        });
        Schema::create('user_settings', function (Blueprint $table): void {
            $table->unsignedBigInteger('user_id')->primary();
            $table->json('account_preferences')->nullable();
            $table->json('notification_preferences')->nullable();
            $table->timestamps();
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
    }

    public function test_only_admins_receive_borrower_email_in_the_borrowers_list(): void
    {
        $this->createBorrowerListViews();
        $borrower = User::factory()->create([
            'email' => 'reader@example.test',
        ]);
        $admin = User::factory()->admin()->create();

        DB::table('borrower_management_summary')->insert([
            'totalBorrowers' => 1,
            'activeBorrowers' => 1,
            'inactiveBorrowers' => 0,
            'borrowersWithOverdueBooks' => 0,
        ]);
        DB::table('borrower_management_list')->insert([
            'id' => $borrower->getKey(),
            'borrowerId' => $borrower->borrower_id,
            'fullName' => $borrower->name,
            'username' => $borrower->username,
            'contact' => null,
            'registeredDate' => $borrower->created_at,
            'activeBorrowings' => 0,
            'overdueBooks' => 0,
            'fines' => 0,
            'status' => 'Active',
        ]);

        $this->get(route('admin.borrowers'))->assertRedirect(route('login'));
        $this->actingAs($borrower)->get(route('admin.borrowers'))->assertForbidden();

        $this->actingAs($admin)
            ->get(route('admin.borrowers'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Borrowers')
                ->has('borrowers', 1)
                ->where('borrowers.0.email', 'reader@example.test')
            );
    }

    public function test_soft_deleted_borrowers_are_excluded_from_the_list_and_totals(): void
    {
        $this->createBorrowerListViews();
        $activeBorrower = User::factory()->create(['name' => 'Active borrower']);
        $deletedBorrower = User::factory()->create(['name' => 'Deleted borrower']);
        $deletedBorrower->delete();
        $admin = User::factory()->admin()->create();

        foreach ([$activeBorrower, $deletedBorrower] as $borrower) {
            DB::table('borrower_management_list')->insert([
                'id' => $borrower->getKey(),
                'borrowerId' => $borrower->borrower_id,
                'fullName' => $borrower->name,
                'username' => $borrower->username,
                'contact' => null,
                'registeredDate' => $borrower->created_at,
                'activeBorrowings' => 0,
                'overdueBooks' => 0,
                'fines' => 0,
                'status' => 'Active',
            ]);
        }

        $this->actingAs($admin)
            ->get(route('admin.borrowers'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('borrowers', 1)
                ->where('borrowers.0.name', 'Active borrower')
                ->where('summary.total', 1)
                ->where('summary.active', 1)
            );
    }

    private function createBorrowerListViews(): void
    {
        Schema::create('borrower_management_summary', function (Blueprint $table): void {
            $table->unsignedInteger('totalBorrowers');
            $table->unsignedInteger('activeBorrowers');
            $table->unsignedInteger('inactiveBorrowers');
            $table->unsignedInteger('borrowersWithOverdueBooks');
        });
        Schema::create('borrower_management_list', function (Blueprint $table): void {
            $table->unsignedBigInteger('id');
            $table->string('borrowerId')->nullable();
            $table->string('fullName');
            $table->string('username');
            $table->string('contact')->nullable();
            $table->timestamp('registeredDate')->nullable();
            $table->unsignedInteger('activeBorrowings')->default(0);
            $table->unsignedInteger('overdueBooks')->default(0);
            $table->decimal('fines', 10, 2)->default(0);
            $table->string('status');
        });
    }
}
