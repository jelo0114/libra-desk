<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateAdminSettingsRequest;
use App\Models\ActivityLog;
use App\Models\BackupLog;
use App\Models\CirculationSetting;
use App\Models\FineSetting;
use App\Models\LibrarySetting;
use App\Models\ReportSetting;
use App\Models\SystemSetting;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class AdminSettingsController extends Controller
{
    private const ADMIN_NOTIFICATION_DEFAULTS = [
        'new_borrowing_requests' => true,
        'new_return_requests' => true,
        'overdue_books' => true,
        'low_book_inventory' => true,
        'new_borrower_registration' => true,
        'fine_payment_updates' => true,
        'damaged_book_alerts' => true,
        'destroyed_book_alerts' => true,
        'lost_book_alerts' => true,
    ];

    public function show(): Response
    {
        $library = LibrarySetting::query()->findOrFail(1);
        $sessions = [];
        if (config('session.driver') === 'database' && Schema::hasTable(config('session.table', 'sessions'))) {
            $sessions = DB::table(config('session.table', 'sessions'))
                ->where('user_id', auth()->id())
                ->orderByDesc('last_activity')
                ->limit(20)
                ->get(['user_agent', 'ip_address', 'last_activity', 'id'])
                ->map(fn (object $session): array => [
                    'device' => mb_substr((string) ($session->user_agent ?? 'Unknown device'), 0, 140),
                    'ipAddress' => $session->ip_address ?: 'Unknown',
                    'lastActive' => \Carbon\Carbon::createFromTimestamp((int) $session->last_activity, 'Asia/Manila')->format('m/d/Y h:i:s A'),
                    'current' => hash_equals(request()->session()->getId(), (string) $session->id),
                ])
                ->all();
        }

        return Inertia::render('Admin/Settings', [
            'librarySettings' => [
                ...$library->toArray(),
                'logo_url' => $library->logo_path ? Storage::disk('public')->url($library->logo_path) : null,
            ],
            'circulationSettings' => CirculationSetting::query()->findOrFail(1),
            'fineSettings' => FineSetting::query()->findOrFail(1),
            'reportSettings' => ReportSetting::query()->findOrFail(1),
            'systemSettings' => SystemSetting::query()->findOrFail(1),
            'accountSettings' => $this->accountSettings(auth()->user()),
            'activeSessions' => $sessions,
            'backupActionsEnabled' => in_array(config('database.connections.'.config('database.default').'.driver'), ['mysql', 'mariadb'], true),
            'backupRestoreEnabled' => app()->environment('production'),
            'notificationPreferences' => auth()->user()->settings?->effectiveNotificationPreferences()
                ?? \App\Models\UserSetting::DEFAULT_NOTIFICATION_PREFERENCES,
            'backupHistory' => BackupLog::query()
                ->latest('created_at')
                ->limit(20)
                ->get()
                ->map(fn (BackupLog $backup): array => [
                    'id' => $backup->getKey(),
                    'operation' => $backup->operation,
                    'fileName' => $backup->file_name,
                    'fileSize' => $backup->file_size,
                    'status' => $backup->status,
                    'message' => $backup->message,
                    'date' => $backup->created_at?->timezone('Asia/Manila')->format('m/d/Y'),
                    'time' => $backup->created_at?->timezone('Asia/Manila')->format('h:i:s A'),
                ])
                ->all(),
        ]);
    }

    public function update(UpdateAdminSettingsRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $oldLogo = null;
        $newLogo = $request->file('library.logo')?->store('library', 'public');
        $libraryData = [
            'library_name' => $validated['library']['library_name'],
            'address' => $validated['library']['address'] ?? null,
            'contact_number' => $validated['library']['contact_number'] ?? null,
            'email_address' => $validated['library']['email_address'] ?? null,
            'librarian_name' => $validated['library']['librarian_name'] ?? null,
            'opening_time' => $validated['library']['opening_time'] ?? null,
            'closing_time' => $validated['library']['closing_time'] ?? null,
            'gcash_account_name' => $validated['library']['gcash_account_name'] ?? null,
            'gcash_account_number' => $validated['library']['gcash_account_number'] ?? null,
            'operating_days' => array_values(array_unique($validated['library']['operating_days'])),
        ];
        if ($newLogo !== null) {
            $libraryData['logo_path'] = $newLogo;
        }

        try {
            DB::transaction(function () use ($request, $validated, $libraryData, &$oldLogo): void {
                $models = [
                    'Library Information' => [LibrarySetting::query()->lockForUpdate()->findOrFail(1), $libraryData],
                    'Borrowing Policy' => [CirculationSetting::query()->lockForUpdate()->findOrFail(1), $validated['circulation']],
                    'Fine Policy' => [FineSetting::query()->lockForUpdate()->findOrFail(1), $validated['fine']],
                    'Report Settings' => [ReportSetting::query()->lockForUpdate()->findOrFail(1), $validated['report']],
                    'General System Settings' => [SystemSetting::query()->lockForUpdate()->findOrFail(1), $validated['system']],
                ];

                foreach ($models as $category => [$model, $values]) {
                    if ($category === 'Library Information') {
                        $oldLogo = $model->logo_path;
                    }
                    $before = collect(array_keys($values))
                        ->mapWithKeys(fn (string $key): array => [$key => $model->{$key}])
                        ->all();
                    $model->fill($values);
                    if (! $model->isDirty(array_keys($values))) {
                        continue;
                    }

                    $model->updated_at = now();
                    $model->save();
                    ActivityLog::query()->create([
                        'user_id' => $request->user()->getAuthIdentifier(),
                        'action' => 'Settings updated',
                        'description' => "Updated {$category}.",
                        'metadata' => [
                            'category' => $category,
                            'previous_value' => $before,
                            'new_value' => collect(array_keys($values))
                                ->mapWithKeys(fn (string $key): array => [$key => $model->{$key}])
                                ->all(),
                        ],
                        'created_at' => now(),
                    ]);
                }
            }, 3);
        } catch (\Throwable $exception) {
            if ($newLogo !== null) {
                Storage::disk('public')->delete($newLogo);
            }

            throw $exception;
        }

        if ($newLogo !== null && $oldLogo !== null) {
            Storage::disk('public')->delete($oldLogo);
        }

        return back(303)->with('status', 'System settings saved successfully.');
    }

    public function updatePolicies(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'library' => ['nullable', 'array:gcash_account_name,gcash_account_number'],
            'library.gcash_account_name' => ['nullable', 'string', 'max:255'],
            'library.gcash_account_number' => ['nullable', 'string', 'max:255'],
            'circulation' => ['required', 'array:borrowing_limit,borrowing_days,overdue_rate,require_borrowing_approval,require_return_confirmation,exclude_weekends,block_unpaid_fines'],
            'circulation.borrowing_limit' => ['required', 'integer', 'min:1', 'max:100'],
            'circulation.borrowing_days' => ['required', 'integer', 'min:1', 'max:365'],
            'circulation.overdue_rate' => ['required', 'numeric', 'min:0', 'max:100000'],
            'circulation.require_borrowing_approval' => ['required', 'boolean'],
            'circulation.require_return_confirmation' => ['required', 'boolean'],
            'circulation.exclude_weekends' => ['required', 'boolean'],
            'circulation.block_unpaid_fines' => ['required', 'boolean'],
            'fine' => ['required', 'array:damaged_book_fine,destroyed_book_fine,lost_book_fine'],
            'fine.damaged_book_fine' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'fine.destroyed_book_fine' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'fine.lost_book_fine' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
        ]);

        if (isset($validated['library'])) {
            $library = LibrarySetting::query()->lockForUpdate()->findOrFail(1);
            $library->gcash_account_name = $validated['library']['gcash_account_name'] ?? null;
            $library->gcash_account_number = $validated['library']['gcash_account_number'] ?? null;
            $library->save();
        }
        $this->persistPolicySettings($request, $validated['circulation'], $validated['fine']);

        return back(303)->with('status', 'Borrowing and fine policies saved.');
    }

    public function resetPolicies(Request $request): RedirectResponse
    {
        $this->persistPolicySettings(
            $request,
            [
                'borrowing_limit' => 3,
                'borrowing_days' => 3,
                'overdue_rate' => 5.00,
                'require_borrowing_approval' => true,
                'require_return_confirmation' => true,
                'exclude_weekends' => true,
                'block_unpaid_fines' => false,
            ],
            [
                'damaged_book_fine' => 0,
                'destroyed_book_fine' => 0,
                'lost_book_fine' => 0,
            ],
        );

        return back(303)->with('status', 'Borrowing and fine policies reset to defaults.');
    }

    public function updateNotifications(Request $request): RedirectResponse
    {
        $keys = implode(',', array_keys(self::ADMIN_NOTIFICATION_DEFAULTS));
        $rules = [
            'admin_notification_preferences' => ['required', 'array:'.$keys],
        ];
        foreach (array_keys(self::ADMIN_NOTIFICATION_DEFAULTS) as $key) {
            $rules['admin_notification_preferences.'.$key] = ['required', 'boolean'];
        }
        $validated = $request->validate($rules);

        $this->persistAdminNotifications(
            $request,
            array_map('boolval', $validated['admin_notification_preferences']),
        );

        return back(303)->with('status', 'System notification preferences saved.');
    }

    public function resetNotifications(Request $request): RedirectResponse
    {
        $this->persistAdminNotifications($request, self::ADMIN_NOTIFICATION_DEFAULTS);

        return back(303)->with('status', 'System notifications reset to defaults.');
    }

    private function persistPolicySettings(Request $request, array $circulationValues, array $fineValues): void
    {
        DB::transaction(function () use ($request, $circulationValues, $fineValues): void {
            $models = [
                'Borrowing Policy' => [
                    CirculationSetting::query()->lockForUpdate()->findOrFail(1),
                    $circulationValues,
                ],
                'Fine Policy' => [
                    FineSetting::query()->lockForUpdate()->findOrFail(1),
                    $fineValues,
                ],
            ];

            foreach ($models as $category => [$model, $values]) {
                $before = collect(array_keys($values))
                    ->mapWithKeys(fn (string $key): array => [$key => $model->{$key}])
                    ->all();
                $model->fill($values);
                if (! $model->isDirty(array_keys($values))) {
                    continue;
                }

                if ($model instanceof CirculationSetting) {
                    $model->updated_at = now();
                }
                $model->save();
                ActivityLog::query()->create([
                    'user_id' => $request->user()->getAuthIdentifier(),
                    'action' => 'Settings updated',
                    'description' => "Updated {$category}.",
                    'metadata' => [
                        'category' => $category,
                        'previous_value' => $before,
                        'new_value' => collect(array_keys($values))
                            ->mapWithKeys(fn (string $key): array => [$key => $model->{$key}])
                            ->all(),
                    ],
                    'created_at' => now(),
                ]);
            }
        }, 3);
    }

    private function persistAdminNotifications(Request $request, array $preferences): void
    {
        DB::transaction(function () use ($request, $preferences): void {
            $settings = SystemSetting::query()->lockForUpdate()->findOrFail(1);
            $previous = $settings->admin_notification_preferences ?? [];
            $updated = array_replace($previous, $preferences);
            $previousCompare = $previous;
            $updatedCompare = $updated;
            ksort($previousCompare);
            ksort($updatedCompare);

            if ($previousCompare === $updatedCompare) {
                return;
            }

            $settings->admin_notification_preferences = $updated;
            $settings->save();
            ActivityLog::query()->create([
                'user_id' => $request->user()->getAuthIdentifier(),
                'action' => 'System notifications updated',
                'description' => 'Updated system notification preferences.',
                'metadata' => [
                    'category' => 'System Notifications',
                    'previous_value' => $previous,
                    'new_value' => $updated,
                ],
                'created_at' => now(),
            ]);
        }, 3);
    }

    private function accountSettings(User $user): array
    {
        $preferences = $user->settings?->effectiveAccountPreferences()
            ?? \App\Models\UserSetting::DEFAULT_ACCOUNT_PREFERENCES;

        return [
            'displayName' => $user->name,
            'compactLayout' => (bool) $preferences['compact_layout'],
            'language' => $preferences['language'],
            'dateFormat' => $preferences['date_format'],
            'timeFormat' => $preferences['time_format'],
        ];
    }

}
