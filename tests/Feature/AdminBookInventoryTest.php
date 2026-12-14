<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminBookInventoryTest extends TestCase
{
    use RefreshDatabase;

    public function refreshDatabase(): void
    {
        $this->artisan('migrate:fresh', ['--force' => true]);
        Schema::create('categories', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->unique();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('books', function (Blueprint $table): void {
            $table->id();
            $table->string('book_code', 64)->nullable()->unique();
            $table->unsignedBigInteger('category_id');
            $table->string('title');
            $table->string('author');
            $table->string('isbn', 20)->nullable()->unique();
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('publication_year')->nullable();
            $table->unsignedInteger('total_copies')->default(1);
            $table->unsignedInteger('available_copies')->default(1);
            $table->string('cover_image')->nullable();
            $table->unsignedInteger('damaged_copies')->default(0);
            $table->unsignedInteger('destroyed_copies')->default(0);
            $table->decimal('replacement_cost', 10, 2)->default(0);
            $table->timestamps();
        });
        $this->beginDatabaseTransaction();
    }

    public function test_existing_isbn_adds_copies_to_the_existing_book(): void
    {
        $admin = User::factory()->admin()->create();
        $category = Category::query()->create(['name' => 'Book Intake Test']);
        $book = Book::query()->create([
            'book_code' => 'LD-BK-A1',
            'category_id' => $category->getKey(),
            'title' => 'Existing Title',
            'author' => 'Existing Author',
            'isbn' => '9780306406157',
            'total_copies' => 3,
            'available_copies' => 2,
            'replacement_cost' => 12.50,
        ]);

        $this->actingAs($admin)->post('/admin_dashboard/books', [
            'book_mode' => 'existing',
            'book_code' => 'LD-BK-B2',
            'category_id' => $category->getKey(),
            'title' => 'Ignored Submitted Title',
            'author' => 'Ignored Submitted Author',
            'isbn' => '0-306-40615-2',
            'total_copies' => 2,
            'replacement_cost' => 0,
        ])->assertSessionHas('status');

        $book->refresh();
        $this->assertSame(5, $book->total_copies);
        $this->assertSame(4, $book->available_copies);
        $this->assertSame('Existing Title', $book->title);
        $this->assertSame(1, Book::query()->where('isbn', '9780306406157')->count());
    }

    public function test_new_book_creation_requires_a_valid_isbn_and_unique_internal_identifier(): void
    {
        $admin = User::factory()->admin()->create();
        $category = Category::query()->create(['name' => 'New Book Test']);
        $this->actingAs($admin);

        $this->post('/admin_dashboard/books', [
            'book_mode' => 'new',
            'book_code' => 'LD-BK-C3',
            'category_id' => $category->getKey(),
            'title' => 'Invalid ISBN',
            'author' => 'Test Author',
            'isbn' => '9780306406158',
            'total_copies' => 1,
            'replacement_cost' => 0,
        ])->assertSessionHasErrors('isbn');

        $this->post('/admin_dashboard/books', [
            'book_mode' => 'new',
            'book_code' => 'LD-BK-D4',
            'category_id' => $category->getKey(),
            'title' => 'Valid ISBN',
            'author' => 'Test Author',
            'isbn' => '9780306406157',
            'total_copies' => 2,
            'replacement_cost' => 0,
        ])->assertSessionHas('status');

        $book = Book::query()->where('isbn', '9780306406157')->firstOrFail();
        $this->assertSame('LD-BK-D4', $book->book_code);
        $this->assertSame(2, $book->available_copies);

        $this->getJson('/admin_dashboard/books/isbn?isbn=0306406153')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('isbn');

        $this->from('/admin_dashboard/books')->post('/admin_dashboard/books', [
            'book_mode' => 'new',
            'book_code' => 'LD-BK-E5',
            'category_id' => $category->getKey(),
            'title' => 'Duplicate ISBN',
            'author' => 'Test Author',
            'isbn' => '0306406152',
            'total_copies' => 1,
            'replacement_cost' => 0,
        ])->assertSessionHasErrors('isbn');

        $this->from('/admin_dashboard/books')->post('/admin_dashboard/books', [
            'book_mode' => 'new',
            'book_code' => 'LD-BK-D4',
            'category_id' => $category->getKey(),
            'title' => 'Duplicate Identifier',
            'author' => 'Test Author',
            'isbn' => '0306406152',
            'total_copies' => 1,
            'replacement_cost' => 0,
        ])->assertSessionHasErrors('book_code');
    }
}
