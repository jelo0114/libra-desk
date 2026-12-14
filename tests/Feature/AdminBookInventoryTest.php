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
            $table->string('isbn', 11)->nullable()->unique();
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
            'isbn' => '0123456789',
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
            'isbn' => '0123456789',
            'total_copies' => 2,
            'replacement_cost' => 0,
        ])->assertSessionHas('status');

        $book->refresh();
        $this->assertSame(5, $book->total_copies);
        $this->assertSame(4, $book->available_copies);
        $this->assertSame('Existing Title', $book->title);
        $this->assertSame(1, Book::query()->where('isbn', '0123456789')->count());
        $this->getJson('/admin_dashboard/books/isbn?isbn=0123456789')
            ->assertOk()
            ->assertJsonPath('exists', true)
            ->assertJsonPath('book.isbn', '0123456789');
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
            'isbn' => '123456789',
            'total_copies' => 1,
            'replacement_cost' => 0,
        ])->assertSessionHasErrors('isbn');

        $this->post('/admin_dashboard/books', [
            'book_mode' => 'new',
            'book_code' => 'LD-BK-C3',
            'category_id' => $category->getKey(),
            'title' => 'Non-numeric ISBN',
            'author' => 'Test Author',
            'isbn' => '12345A7890',
            'total_copies' => 1,
            'replacement_cost' => 0,
        ])->assertSessionHasErrors('isbn');

        $this->post('/admin_dashboard/books', [
            'book_mode' => 'new',
            'book_code' => 'LD-BK-D4',
            'category_id' => $category->getKey(),
            'title' => 'Valid ISBN',
            'author' => 'Test Author',
            'isbn' => '01234567890',
            'total_copies' => 2,
            'replacement_cost' => 0,
        ])->assertSessionHas('status');

        $book = Book::query()->where('isbn', '01234567890')->firstOrFail();
        $this->assertSame('LD-BK-D4', $book->book_code);
        $this->assertSame(2, $book->available_copies);
        $this->assertSame('01234567890', $book->isbn);

        $this->getJson('/admin_dashboard/books/isbn?isbn=123456789')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('isbn');

        $this->from('/admin_dashboard/books')->post('/admin_dashboard/books', [
            'book_mode' => 'new',
            'book_code' => 'LD-BK-E5',
            'category_id' => $category->getKey(),
            'title' => 'Duplicate ISBN',
            'author' => 'Test Author',
            'isbn' => '01234567890',
            'total_copies' => 1,
            'replacement_cost' => 0,
        ])->assertSessionHasErrors('isbn');

        $this->from('/admin_dashboard/books')->post('/admin_dashboard/books', [
            'book_mode' => 'new',
            'book_code' => 'LD-BK-D4',
            'category_id' => $category->getKey(),
            'title' => 'Duplicate Identifier',
            'author' => 'Test Author',
            'isbn' => '1111111111',
            'total_copies' => 1,
            'replacement_cost' => 0,
        ])->assertSessionHasErrors('book_code');
    }

    public function test_isbn_generator_returns_an_unused_ten_or_eleven_digit_value(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)
            ->getJson('/admin_dashboard/books/isbn/generate')
            ->assertOk()
            ->assertJsonStructure(['isbn']);
        $isbn = $response->json('isbn');

        $this->assertIsString($isbn);
        $this->assertMatchesRegularExpression('/^[0-9]{10,11}$/D', $isbn);
        $this->assertDatabaseMissing('books', ['isbn' => $isbn]);
    }

    public function test_add_existing_rejects_an_isbn_that_is_not_in_the_catalog(): void
    {
        $admin = User::factory()->admin()->create();
        $category = Category::query()->create(['name' => 'Missing Existing Book']);

        $this->from('/admin_dashboard/books')->actingAs($admin)->post('/admin_dashboard/books', [
            'book_mode' => 'existing',
            'book_code' => 'LD-BK-MISSING',
            'category_id' => $category->getKey(),
            'title' => 'Unknown Title',
            'author' => 'Unknown Author',
            'isbn' => '1234567890',
            'total_copies' => 1,
            'replacement_cost' => 0,
        ])->assertSessionHasErrors('isbn');

        $this->assertSame(0, Book::query()->count());
    }
}
