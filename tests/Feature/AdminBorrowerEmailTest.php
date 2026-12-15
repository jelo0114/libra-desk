<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdminBorrowerEmailTest extends TestCase
{
    use RefreshDatabase;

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
