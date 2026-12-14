<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Book;
use App\Models\Borrowing;
use App\Models\BorrowingRequest;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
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
                    'bookCode' => $book->book_code,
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

    public function lookupIsbn(Request $request): JsonResponse
    {
        if (is_string($request->input('isbn'))) {
            $request->merge(['isbn' => $this->normalizeIsbn($request->input('isbn'))]);
        }

        $validated = $request->validate([
            'isbn' => ['required', 'string', 'max:20', $this->isbnFormatRuleOnly()],
        ]);
        $book = $this->findByNormalizedIsbn($validated['isbn']);

        if ($book === null) {
            return response()->json(['exists' => false]);
        }

        return response()->json([
            'exists' => true,
            'book' => [
                'id' => $book->getKey(),
                'bookCode' => $book->book_code,
                'isbn' => $book->isbn,
                'title' => $book->title,
                'author' => $book->author,
                'categoryId' => $book->category_id,
                'description' => $book->description,
                'publicationYear' => $book->publication_year,
                'totalCopies' => $book->total_copies,
                'availableCopies' => $book->available_copies,
                'replacementCost' => (float) $book->replacement_cost,
                'coverImageUrl' => $this->coverImageUrl($book->cover_image),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $mode = $request->validate([
            'book_mode' => ['required', Rule::in(['new', 'existing'])],
        ])['book_mode'];
        if (is_string($request->input('isbn'))) {
            $request->merge(['isbn' => $this->normalizeIsbn($request->input('isbn'))]);
        }

        $existingBook = $mode === 'existing'
            && is_string($request->input('isbn'))
            && $request->input('isbn') !== ''
            ? $this->findByNormalizedIsbn($request->input('isbn'))
            : null;
        $validated = $request->validate($this->bookRules(
            existingBook: $existingBook,
            includeBookCode: true,
            requireIsbn: $mode === 'existing',
        ));

        if ($existingBook !== null) {
            $additionalCopies = (int) $validated['total_copies'];
            $book = DB::transaction(function () use ($request, $existingBook, $validated, $additionalCopies): Book {
                $lockedBook = Book::query()->lockForUpdate()->findOrFail($existingBook->getKey());

                if ($this->canonicalIsbn($lockedBook->isbn) !== $this->canonicalIsbn($validated['isbn'])) {
                    throw ValidationException::withMessages([
                        'isbn' => 'The matching book changed while this form was open. Look up the ISBN again.',
                    ]);
                }

                $lockedBook->total_copies += $additionalCopies;
                $lockedBook->available_copies += $additionalCopies;
                $lockedBook->save();

                $this->logActivity(
                    $request,
                    'Book copies added',
                    "Added {$additionalCopies} copies of \"{$lockedBook->title}\" ({$lockedBook->book_code})."
                );

                return $lockedBook;
            }, 3);

            return redirect()->route('admin.books', [], 303)->with(
                'status',
                "Added {$additionalCopies} copies of \"{$book->title}\" to inventory."
            );
        }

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

                $this->logActivity($request, 'Book added', "Added \"{$book->title}\" ({$book->book_code}) to the catalog.");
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
        return $this->bookRules($book);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function bookRules(
        ?Book $book = null,
        ?Book $existingBook = null,
        bool $includeBookCode = false,
        bool $requireIsbn = false,
    ): array {
        $rules = [
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')],
            'title' => ['required', 'string', 'max:255'],
            'author' => ['required', 'string', 'max:255'],
            'isbn' => [
                $requireIsbn ? 'required' : 'nullable',
                'string',
                'max:20',
                $this->isbnFormatRule($book, $existingBook),
            ],
            'description' => ['nullable', 'string', 'max:10000'],
            'publication_year' => ['nullable', 'integer', 'between:1901,2155'],
            'total_copies' => ['required', 'integer', 'min:'.($book === null ? 1 : 0)],
            'replacement_cost' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'cover_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];

        if ($includeBookCode) {
            $rules['book_code'] = [
                'required',
                'string',
                'max:64',
                'regex:/^LD-BK-[A-F0-9-]+$/',
                Rule::unique('books', 'book_code')->ignore($existingBook?->getKey()),
            ];
        }

        return $rules;
    }

    private function isbnFormatRule(?Book $book = null, ?Book $existingBook = null): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail) use ($book, $existingBook): void {
            if ($value === null || $value === '') {
                return;
            }

            if (! is_string($value) || ! $this->isValidIsbn($value)) {
                $fail('Enter a valid ISBN-10 or ISBN-13.');

                return;
            }

            $match = $this->findByNormalizedIsbn($value);
            if ($match !== null
                && $match->getKey() !== $book?->getKey()
                && $match->getKey() !== $existingBook?->getKey()) {
                $fail('This ISBN already exists. Use Add Existing Book to add copies.');
            }
        };
    }

    private function isbnFormatRuleOnly(): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail): void {
            if (! is_string($value) || ! $this->isValidIsbn($value)) {
                $fail('Enter a valid ISBN-10 or ISBN-13.');
            }
        };
    }

    private function normalizeIsbn(?string $isbn): ?string
    {
        if ($isbn === null || trim($isbn) === '') {
            return null;
        }

        return strtoupper((string) preg_replace('/[\s-]+/', '', trim($isbn)));
    }

    private function isValidIsbn(string $isbn): bool
    {
        $isbn = $this->normalizeIsbn($isbn) ?? '';

        if (preg_match('/^\d{9}[\dX]$/', $isbn) === 1) {
            $sum = 0;
            for ($index = 0; $index < 10; $index++) {
                $digit = $isbn[$index] === 'X' ? 10 : (int) $isbn[$index];
                $sum += (10 - $index) * $digit;
            }

            return $sum % 11 === 0;
        }

        if (preg_match('/^\d{13}$/', $isbn) !== 1) {
            return false;
        }

        $sum = 0;
        for ($index = 0; $index < 12; $index++) {
            $sum += (int) $isbn[$index] * ($index % 2 === 0 ? 1 : 3);
        }

        return (10 - ($sum % 10)) % 10 === (int) $isbn[12];
    }

    private function findByNormalizedIsbn(string $isbn): ?Book
    {
        $normalized = $this->normalizeIsbn($isbn);
        $canonical = $this->canonicalIsbn($normalized);
        $matches = array_values(array_unique(array_filter([
            $normalized,
            $canonical,
            $canonical !== null && str_starts_with($canonical, '978')
                ? $this->isbn10FromIsbn13($canonical)
                : null,
        ], static fn (?string $value): bool => $value !== null && $value !== '')));

        return Book::query()
            ->whereNotNull('isbn')
            ->whereRaw(
                'REPLACE(REPLACE(UPPER(isbn), \'-\', \'\'), \' \', \'\') IN ('.implode(', ', array_fill(0, count($matches), '?')).')',
                $matches
            )
            ->first();
    }

    private function canonicalIsbn(?string $isbn): ?string
    {
        $normalized = $this->normalizeIsbn($isbn);

        if ($normalized === null) {
            return null;
        }

        if (preg_match('/^\d{9}[\dX]$/', $normalized) === 1 && $this->isValidIsbn($normalized)) {
            $isbn13 = '978'.substr($normalized, 0, 9);

            return $isbn13.$this->isbn13CheckDigit($isbn13);
        }

        return preg_match('/^\d{13}$/', $normalized) === 1 && $this->isValidIsbn($normalized)
            ? $normalized
            : null;
    }

    private function isbn13CheckDigit(string $firstTwelveDigits): string
    {
        $sum = 0;
        for ($index = 0; $index < 12; $index++) {
            $sum += (int) $firstTwelveDigits[$index] * ($index % 2 === 0 ? 1 : 3);
        }

        return (string) ((10 - ($sum % 10)) % 10);
    }

    private function isbn10FromIsbn13(string $isbn13): ?string
    {
        if (! str_starts_with($isbn13, '978')) {
            return null;
        }

        $firstNineDigits = substr($isbn13, 3, 9);
        $sum = 0;
        for ($index = 0; $index < 9; $index++) {
            $sum += (int) $firstNineDigits[$index] * (10 - $index);
        }

        $checkDigit = (11 - ($sum % 11)) % 11;

        return $firstNineDigits.($checkDigit === 10 ? 'X' : (string) $checkDigit);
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
