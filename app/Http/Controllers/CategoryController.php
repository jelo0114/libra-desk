<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Category;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class CategoryController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Categories', [
            'categories' => Category::query()
                ->withCount('books')
                ->orderBy('name')
                ->get()
                ->map(fn (Category $category): array => [
                    'id' => $category->getKey(),
                    'name' => $category->name,
                    'description' => $category->description,
                    'status' => $category->status,
                    'booksCount' => $category->books_count,
                    'createdAt' => $category->created_at?->format('Y-m-d'),
                ])
                ->all(),
        ]);
    }

    public function options(): JsonResponse
    {
        return response()->json([
            'categories' => Category::query()
                ->orderBy('name')
                ->get(['id', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['name' => trim((string) $request->input('name'))]);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('categories', 'name')],
            'description' => ['nullable', 'string'],
            'status' => ['required', Rule::in(['Active', 'Inactive'])],
        ]);

        DB::transaction(function () use ($request, $validated): void {
            $category = Category::query()->create($validated);
            $this->logChange($request, 'Category created', $category, null);
        });

        return redirect()->route('admin.categories', [], 303)->with('status', 'Category added successfully.');
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $request->merge(['name' => trim((string) $request->input('name'))]);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('categories', 'name')->ignore($category->getKey())],
            'description' => ['nullable', 'string'],
            'status' => ['required', Rule::in(['Active', 'Inactive'])],
        ]);

        DB::transaction(function () use ($request, $category, $validated): void {
            $previous = [
                'name' => $category->name,
                'description' => $category->description,
                'status' => $category->status,
            ];
            $category->update($validated);
            $this->logChange($request, 'Category updated', $category, $previous);
        });

        return redirect()->route('admin.categories', [], 303)->with('status', 'Category updated successfully.');
    }

    public function destroy(Request $request, Category $category): RedirectResponse
    {
        DB::transaction(function () use ($request, $category): void {
            $lockedCategory = Category::query()->lockForUpdate()->findOrFail($category->getKey());

            if ($lockedCategory->books()->exists()) {
                throw ValidationException::withMessages([
                    'category' => 'This category still has books assigned to it and cannot be deleted.',
                ]);
            }

            $this->logChange($request, 'Category deleted', $lockedCategory, [
                'name' => $lockedCategory->name,
                'description' => $lockedCategory->description,
                'status' => $lockedCategory->status,
            ]);
            $lockedCategory->delete();
        });

        return redirect()->route('admin.categories', [], 303)->with('status', 'Category deleted successfully.');
    }

    private function logChange(Request $request, string $action, Category $category, ?array $previous): void
    {
        ActivityLog::query()->create([
            'user_id' => $request->user()->getKey(),
            'action' => $action,
            'description' => "{$action}: \"{$category->name}\".",
            'metadata' => [
                'category' => 'Book Categories',
                'previous_value' => $previous,
                'new_value' => $action === 'Category deleted' ? null : [
                    'name' => $category->name,
                    'description' => $category->description,
                    'status' => $category->status,
                ],
            ],
        ]);
    }
}
