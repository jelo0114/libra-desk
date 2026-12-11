<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Book;
use App\Models\Borrowing;
use App\Models\BorrowingRequest;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class AdminBookController extends Controller
{
    public function index(): Response
    {
        $totalCopies = (int) Book::query()->sum('total_copies');
        $availableCopies = (int) Book::query()->sum('available_copies');
        $borrowedCopies = (int) Borrowing::query()->whereNull('returned_date')->count();
        $reservedCopies = (int) BorrowingRequest::query()->where('status', 'Approved')->count();

        return Inertia::render('Admin/Books', [
            'books' => Book::query()
                ->with('category:id,name')
                ->orderBy('title')
                ->get()
                ->map(fn (Book $book): array => [
                    'id' => $book->id,
                    'categoryId' => $book->category_id,
                    'category' => $book->category->name,
                    'title' => $book->title,
                    'author' => $book->author,
                    'isbn' => $book->isbn,
                    'description' => $book->description,
                    'publicationYear' => $book->publication_year,
                    'totalCopies' => $book->total_copies,
                    'availableCopies' => $book->available_copies,
                    'damagedCopies' => $book->damaged_copies,
                    'destroyedCopies' => $book->destroyed_copies,
                    'replacementCost' => (float) $book->replacement_cost,
                    'coverImage' => $book->cover_image,
                    'coverImageUrl' => $this->coverImageUrl($book->cover_image),
                ])
                ->all(),
            'categories' => Category::query()
                ->orderBy('name')
                ->get(['id', 'name']),
            'summary' => [
                'titles' => Book::query()->count(),
                'totalCopies' => $totalCopies,
                'availableCopies' => $availableCopies,
                'borrowedCopies' => $borrowedCopies,
                'reservedCopies' => $reservedCopies,
                'unavailable' => Book::query()->where('available_copies', 0)->count(),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->rules());
        $coverPath = $this->storeCover($request);
        unset($validated['cover_image']);

        if ($coverPath !== null) {
            $validated['cover_image'] = $coverPath;
        }

        try {
            DB::transaction(function () use ($request, $validated): void {
                $book = Book::query()->create([
                    ...$validated,
                    'available_copies' => $validated['total_copies'],
                    'damaged_copies' => 0,
                    'destroyed_copies' => 0,
                ]);

                $this->logActivity($request, 'Book added', "Added \"{$book->title}\" to the catalog.");
            });
        } catch (Throwable $exception) {
            if ($coverPath !== null) {
                Storage::disk('public')->delete($coverPath);
            }

            throw $exception;
        }

        return redirect()->route('admin.books', [], 303)->with('status', 'Book added to the catalog.');
    }

    public function update(Request $request, Book $book): RedirectResponse
    {
        $validated = $request->validate($this->rules($book));
        $coverPath = $this->storeCover($request);
        unset($validated['cover_image']);

        if ($coverPath !== null) {
            $validated['cover_image'] = $coverPath;
        }

        $previousCoverPath = null;

        try {
            DB::transaction(function () use ($request, $book, $validated, &$previousCoverPath): void {
                $lockedBook = Book::query()->lockForUpdate()->findOrFail($book->getKey());
                $activeBorrowings = Borrowing::query()
                    ->where('book_id', $lockedBook->getKey())
                    ->whereNull('returned_date')
                    ->count();
                $approvedReservations = BorrowingRequest::query()
                    ->where('book_id', $lockedBook->getKey())
                    ->where('status', 'Approved')
                    ->count();
                $occupiedCopies = $activeBorrowings + $approvedReservations + $lockedBook->damaged_copies;

                if ($validated['total_copies'] < $occupiedCopies) {
                    throw ValidationException::withMessages([
                        'total_copies' => 'Total copies cannot be less than copies currently borrowed, reserved, or damaged.',
                    ]);
                }

                $previousCoverPath = $lockedBook->cover_image;
                $lockedBook->update([
                    ...$validated,
                    'available_copies' => $validated['total_copies'] - $occupiedCopies,
                ]);

                $this->logActivity($request, 'Book updated', "Updated \"{$lockedBook->title}\" in the catalog.");
            });
        } catch (Throwable $exception) {
            if ($coverPath !== null) {
                Storage::disk('public')->delete($coverPath);
            }

            throw $exception;
        }

        if ($coverPath !== null && $this->isManagedCover($previousCoverPath)) {
            Storage::disk('public')->delete($previousCoverPath);
        }

        return redirect()->route('admin.books', [], 303)->with('status', 'Book details updated.');
    }

    public function restoreDamagedCopy(Request $request, Book $book): RedirectResponse
    {
        DB::transaction(function () use ($request, $book): void {
            $lockedBook = Book::query()->lockForUpdate()->findOrFail($book->getKey());

            if ($lockedBook->damaged_copies < 1) {
                throw ValidationException::withMessages([
                    'book' => 'There are no damaged copies available to restore.',
                ]);
            }

            if ($lockedBook->available_copies + $lockedBook->damaged_copies > $lockedBook->total_copies) {
                throw ValidationException::withMessages([
                    'book' => 'Book inventory is inconsistent; the damaged copy was not restored.',
                ]);
            }

            $lockedBook->decrement('damaged_copies');
            $lockedBook->increment('available_copies');

            $this->logActivity(
                $request,
                'Damaged book repaired',
                "Restored one repaired copy of \"{$lockedBook->title}\" to available inventory."
            );
        }, 3);

        return redirect()->route('admin.books', [], 303)->with('status', 'One repaired copy is available for borrowing.');
    }

    public function destroy(Request $request, Book $book): RedirectResponse
    {
        $coverPath = null;

        DB::transaction(function () use ($request, $book, &$coverPath): void {
            $lockedBook = Book::query()->lockForUpdate()->findOrFail($book->getKey());

            if ($lockedBook->borrowingRequests()->exists() || $lockedBook->borrowings()->exists()) {
                throw ValidationException::withMessages([
                    'book' => 'This book has borrowing history and cannot be deleted.',
                ]);
            }

            $title = $lockedBook->title;
            $coverPath = $lockedBook->cover_image;
            $lockedBook->delete();

            $this->logActivity($request, 'Book deleted', "Removed \"{$title}\" from the catalog.");
        });

        if ($this->isManagedCover($coverPath)) {
            Storage::disk('public')->delete($coverPath);
        }

        return redirect()->route('admin.books', [], 303)->with('status', 'Book deleted from the catalog.');
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function rules(?Book $book = null): array
    {
        return [
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')],
            'title' => ['required', 'string', 'max:255'],
            'author' => ['required', 'string', 'max:255'],
            'isbn' => [
                'nullable',
                'string',
                'max:20',
                Rule::unique('books', 'isbn')->ignore($book?->getKey()),
            ],
            'description' => ['nullable', 'string', 'max:10000'],
            'publication_year' => ['nullable', 'integer', 'between:1901,2155'],
            'total_copies' => ['required', 'integer', 'min:'.($book === null ? 1 : 0)],
            'replacement_cost' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'cover_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    private function storeCover(Request $request): ?string
    {
        if (! $request->hasFile('cover_image')) {
            return null;
        }

        $path = $request->file('cover_image')->store('books', 'public');

        if (! is_string($path) || $path === '') {
            throw ValidationException::withMessages([
                'cover_image' => 'The cover image could not be uploaded. Please try again.',
            ]);
        }

        return $path;
    }

    private function coverImageUrl(?string $path): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }

        if (filter_var($path, FILTER_VALIDATE_URL)) {
            return $path;
        }

        if (str_starts_with($path, '/')) {
            return $path;
        }

        if (str_starts_with($path, 'storage/')) {
            $path = substr($path, strlen('storage/'));
        }

        return Storage::disk('public')->url($path);
    }

    private function isManagedCover(?string $path): bool
    {
        return $path !== null && str_starts_with($path, 'books/');
    }

    private function logActivity(Request $request, string $action, string $description): void
    {
        ActivityLog::query()->create([
            'user_id' => $request->user()->getAuthIdentifier(),
            'action' => $action,
            'description' => $description,
            'created_at' => now(),
        ]);
    }
}
