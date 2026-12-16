<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Book;
use App\Models\Borrowing;
use App\Models\BorrowingRequest;
use App\Models\Category;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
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
        $inventory = Book::query()
            ->selectRaw('COUNT(*) as titles')
            ->selectRaw('COALESCE(SUM(total_copies), 0) as total_copies')
            ->selectRaw('COALESCE(SUM(available_copies), 0) as available_copies')
            ->selectRaw('COALESCE(SUM(CASE WHEN available_copies = 0 THEN 1 ELSE 0 END), 0) as unavailable')
            ->firstOrFail();
        $borrowedCopies = (int) Borrowing::query()->whereNull('returned_date')->count();
        $reservedCopies = (int) BorrowingRequest::query()->where('status', 'Approved')->count();

        return Inertia::render('Admin/Books', [
            'books' => Book::query()
                ->select([
                    'id',
                    'category_id',
                    'title',
                    'author',
                    'isbn',
                    'description',
                    'publication_year',
                    'total_copies',
                    'available_copies',
                    'damaged_copies',
                    'destroyed_copies',
                    'lost_copies',
                    'replacement_cost',
                    'cover_image',
                    'book_code',
                ])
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
                    'lostCopies' => $book->lost_copies,
                    'replacementCost' => (float) $book->replacement_cost,
                    'coverImage' => $book->cover_image,
                    'coverImageUrl' => $this->coverImageUrl($book->cover_image),
                ])
                ->all(),
            'categories' => Category::query()
                ->orderBy('name')
                ->get(['id', 'name']),
            'summary' => [
                'titles' => (int) $inventory->titles,
                'totalCopies' => (int) $inventory->total_copies,
                'availableCopies' => (int) $inventory->available_copies,
                'borrowedCopies' => $borrowedCopies,
                'reservedCopies' => $reservedCopies,
                'unavailable' => (int) $inventory->unavailable,
            ],
        ]);
    }

    public function lookupIsbn(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'isbn' => ['required', 'string', 'max:11', $this->isbnFormatRuleOnly()],
        ]);
        $book = $this->findByIsbn($validated['isbn']);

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

    public function generateIsbn(): JsonResponse
    {
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $isbn = (string) random_int(1_000_000_000, 99_999_999_999);

            if (! Book::query()->where('isbn', $isbn)->exists()) {
                return response()->json(['isbn' => $isbn]);
            }
        }

        return response()->json([
            'message' => 'Unable to generate an available ISBN. Please try again.',
        ], 503);
    }

    public function lookup(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'query' => ['required', 'string', 'min:2', 'max:200'],
        ]);

        try {
            $response = Http::timeout(8)
                ->acceptJson()
                ->get('https://openlibrary.org/search.json', [
                    'q' => trim($validated['query']),
                    'limit' => 5,
                ]);

            if (! $response->successful()) {
                return response()->json(['results' => [], 'message' => 'Book lookup service is temporarily unavailable.'], 502);
            }

            $docs = $response->json('docs', []);
            $results = collect($docs)->map(function (array $doc): array {
                $isbns = $doc['isbn'] ?? [];
                $isbn13 = collect($isbns)->first(fn ($i) => strlen((string) $i) === 13);
                $isbn = $isbn13 ?: ($isbns[0] ?? null);
                $coverId = $doc['cover_i'] ?? null;

                return [
                    'title' => $doc['title'] ?? '',
                    'author' => isset($doc['author_name']) ? implode(', ', array_slice($doc['author_name'], 0, 2)) : '',
                    'isbn' => $isbn ? (string) $isbn : '',
                    'publisher' => $doc['publisher'][0] ?? '',
                    'publishedYear' => $doc['first_publish_year'] ?? null,
                    'category' => $doc['subject'][0] ?? '',
                    'description' => is_string($doc['first_sentence'][0] ?? null) ? $doc['first_sentence'][0] : '',
                    'coverUrl' => $coverId ? "https://covers.openlibrary.org/b/id/{$coverId}-L.jpg" : '',
                ];
            })->filter(fn (array $r) => $r['title'] !== '')->values()->all();

            return response()->json(['results' => $results]);
        } catch (\Throwable) {
            return response()->json(['results' => [], 'message' => 'Unable to reach book lookup service.'], 502);
        }
    }

    public function store(Request $request, NotificationService $notifications): RedirectResponse
    {
        $mode = $request->validate([
            'book_mode' => ['required', Rule::in(['new', 'existing'])],
        ])['book_mode'];

        $isbn = $request->validate([
            'isbn' => ['required', 'string', 'max:11', $this->isbnFormatRuleOnly()],
        ])['isbn'];
        $existingBook = $mode === 'existing' ? $this->findByIsbn($isbn) : null;

        if ($mode === 'existing' && $existingBook === null) {
            throw ValidationException::withMessages([
                'isbn' => 'No existing book was found with this ISBN. Use Add Book to register a new title.',
            ]);
        }

        $validated = $request->validate($this->bookRules(
            existingBook: $existingBook,
            includeBookCode: true,
            requireIsbn: true,
        ));

        if ($existingBook !== null) {
            $additionalCopies = (int) $validated['total_copies'];
            $book = DB::transaction(function () use ($request, $existingBook, $validated, $additionalCopies, $notifications): Book {
                $lockedBook = Book::query()->lockForUpdate()->findOrFail($existingBook->getKey());

                if ($lockedBook->isbn !== $validated['isbn']) {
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
                $notifications->notifyLowInventory(
                    $lockedBook->refresh(),
                    'low-inventory-add-copies-'.$lockedBook->getKey().'-'.$lockedBook->updated_at?->timestamp,
                );

                return $lockedBook;
            }, 3);

            return redirect()->route('admin.books', [], 303)->with(
                'status',
                "Added {$additionalCopies} copies of \"{$book->title}\" to inventory."
            );
        }

        $coverPath = $this->storeCover($request);
        unset($validated['cover_image'], $validated['cover_image_url']);

        if ($coverPath !== null) {
            $validated['cover_image'] = $coverPath;
        }

        try {
            DB::transaction(function () use ($request, $validated, $notifications): void {
                $book = Book::query()->create([
                    ...$validated,
                    'available_copies' => $validated['total_copies'],
                    'damaged_copies' => 0,
                    'destroyed_copies' => 0,
                ]);

                $this->logActivity($request, 'Book added', "Added \"{$book->title}\" ({$book->book_code}) to the catalog.");
                $notifications->notifyLowInventory($book, 'low-inventory-new-book-'.$book->getKey());
            });
        } catch (Throwable $exception) {
            if ($coverPath !== null) {
                Storage::disk('public')->delete($coverPath);
            }

            throw $exception;
        }

        return redirect()->route('admin.books', [], 303)->with('status', 'Book added to the catalog.');
    }

    public function update(Request $request, Book $book, NotificationService $notifications): RedirectResponse
    {
        $validated = $request->validate($this->rules($book));
        $coverPath = $this->storeCover($request);
        unset($validated['cover_image'], $validated['cover_image_url']);

        if ($coverPath !== null) {
            $validated['cover_image'] = $coverPath;
        }

        $previousCoverPath = null;

        try {
            DB::transaction(function () use ($request, $book, $validated, &$previousCoverPath, $notifications): void {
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
                $previousAvailableCopies = $lockedBook->available_copies;
                $lockedBook->update([
                    ...$validated,
                    'available_copies' => $validated['total_copies'] - $occupiedCopies,
                ]);

                $this->logActivity($request, 'Book updated', "Updated \"{$lockedBook->title}\" in the catalog.");
                if ($lockedBook->available_copies !== $previousAvailableCopies) {
                    $notifications->notifyLowInventory($lockedBook, 'low-inventory-book-updated-'.$lockedBook->getKey().'-'.$lockedBook->updated_at?->timestamp);
                }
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
        $isbnUniqueRule = Rule::unique('books', 'isbn');
        if ($book !== null || $existingBook !== null) {
            $isbnUniqueRule->ignore($book?->getKey() ?? $existingBook->getKey());
        }

        $rules = [
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')],
            'title' => ['required', 'string', 'max:255'],
            'author' => ['required', 'string', 'max:255'],
            'isbn' => [
                $requireIsbn ? 'required' : 'nullable',
                'string',
                'max:11',
                $isbnUniqueRule,
                $this->isbnFormatRule($book),
            ],
            'description' => ['nullable', 'string', 'max:10000'],
            'publication_year' => ['nullable', 'integer', 'between:1901,2155'],
            'total_copies' => ['required', 'integer', 'min:'.($book === null ? 1 : 0)],
            'replacement_cost' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'cover_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'cover_image_url' => ['nullable', 'url', 'max:2048'],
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

    private function isbnFormatRule(?Book $book = null): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail) use ($book): void {
            if ($value === null || $value === '') {
                return;
            }

            if ($book !== null && $value === $book->isbn) {
                return;
            }

            if (! is_string($value) || preg_match('/^[0-9]{10,11}$/D', $value) !== 1) {
                $fail('ISBN must contain 10 or 11 digits only.');
            }
        };
    }

    private function isbnFormatRuleOnly(): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail): void {
            if (! is_string($value) || preg_match('/^[0-9]{10,11}$/D', $value) !== 1) {
                $fail('ISBN must contain 10 or 11 digits only.');
            }
        };
    }

    private function findByIsbn(string $isbn): ?Book
    {
        return Book::query()->where('isbn', $isbn)->first();
    }

    private function storeCover(Request $request): ?string
    {
        if ($request->hasFile('cover_image')) {
            $path = $request->file('cover_image')->store('books', 'public');

            if (! is_string($path) || $path === '') {
                throw ValidationException::withMessages([
                    'cover_image' => 'The cover image could not be uploaded. Please try again.',
                ]);
            }

            return $path;
        }

        if ($request->filled('cover_image_url')) {
            return $this->downloadRemoteCover((string) $request->input('cover_image_url'));
        }

        return null;
    }

    private function downloadRemoteCover(string $url): string
    {
        $parts = parse_url($url);
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = (string) ($parts['host'] ?? '');

        if (! in_array($scheme, ['http', 'https'], true) || $host === '') {
            throw ValidationException::withMessages(['cover_image_url' => 'Enter a valid HTTP or HTTPS image URL.']);
        }

        $ip = gethostbyname($host);
        if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            throw ValidationException::withMessages(['cover_image_url' => 'Unsafe or private network image URLs are not allowed.']);
        }

        try {
            $response = Http::timeout(8)->get($url);
        } catch (\Throwable) {
            throw ValidationException::withMessages(['cover_image_url' => 'Could not download the cover image from that URL.']);
        }

        if (! $response->successful()) {
            throw ValidationException::withMessages(['cover_image_url' => 'The cover image URL returned an error or is unavailable.']);
        }

        $bytes = $response->body();
        if (strlen($bytes) === 0 || strlen($bytes) > 5 * 1024 * 1024) {
            throw ValidationException::withMessages(['cover_image_url' => 'Downloaded cover image must be between 1 byte and 5 MB.']);
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->buffer($bytes);
        $extMap = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
        ];

        if (! isset($extMap[$mime])) {
            throw ValidationException::withMessages(['cover_image_url' => 'The URL must point to a valid JPG, JPEG, PNG, or WEBP image.']);
        }

        $filename = 'books/'.bin2hex(random_bytes(16)).'.'.$extMap[$mime];
        Storage::disk('public')->put($filename, $bytes);

        return $filename;
    }

    private function coverImageUrl(?string $path): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }

        if (filter_var($path, FILTER_VALIDATE_URL)) {
            $parts = parse_url($path);
            if (! in_array(strtolower($parts['host'] ?? ''), ['localhost', '127.0.0.1', '0.0.0.0'], true)) {
                return $path;
            }
            $path = $parts['path'] ?? '';
        }

        if (str_starts_with($path, '/')) {
            return $path;
        }

        if (str_starts_with($path, 'storage/')) {
            $path = substr($path, strlen('storage/'));
        }

        return '/storage/'.ltrim($path, '/');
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
