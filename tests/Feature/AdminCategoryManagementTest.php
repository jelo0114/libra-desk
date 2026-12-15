<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminCategoryManagementTest extends TestCase
{
    use RefreshDatabase;

    public function refreshDatabase(): void
    {
        $this->artisan('migrate:fresh', ['--force' => true]);
        Schema::create('categories', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 100)->unique();
            $table->text('description')->nullable();
            $table->string('status', 20)->default('Active');
            $table->timestamps();
        });
        Schema::create('books', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('category_id');
        });
        $this->beginDatabaseTransaction();
    }

    public function test_admin_can_create_update_and_fetch_database_categories(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->post('/admin_dashboard/categories', [
                'name' => '  Computer Science  ',
                'description' => 'Computing and software',
                'status' => 'Active',
            ])
            ->assertRedirect('/admin_dashboard/categories');

        $category = Category::query()->where('name', 'Computer Science')->firstOrFail();
        $this->assertSame('Active', $category->status);

        $this->actingAs($admin)
            ->put("/admin_dashboard/categories/{$category->getKey()}", [
                'name' => 'Computing',
                'description' => 'Computing, software, and systems',
                'status' => 'Inactive',
            ])
            ->assertRedirect('/admin_dashboard/categories');

        $this->assertDatabaseHas('categories', [
            'id' => $category->getKey(),
            'name' => 'Computing',
            'status' => 'Inactive',
        ]);
        $this->actingAs($admin)
            ->getJson('/admin_dashboard/categories/options')
            ->assertOk()
            ->assertJsonPath('categories.0.name', 'Computing');
    }

    public function test_category_with_assigned_books_cannot_be_deleted(): void
    {
        $admin = User::factory()->admin()->create();
        $category = Category::query()->create([
            'name' => 'In Use',
            'status' => 'Active',
        ]);
        DB::table('books')->insert(['category_id' => $category->getKey()]);

        $this->from('/admin_dashboard/categories')
            ->actingAs($admin)
            ->delete("/admin_dashboard/categories/{$category->getKey()}")
            ->assertSessionHasErrors('category');

        $this->assertDatabaseHas('categories', ['id' => $category->getKey()]);
    }
}
