<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAdminSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    public function rules(): array
    {
        return [
            'library.library_name' => ['required', 'string', 'max:255'],
            'library.logo' => ['nullable', 'image', 'max:5120'],
            'library.address' => ['nullable', 'string', 'max:2000'],
            'library.contact_number' => ['nullable', 'string', 'max:40', 'regex:/^(?=(?:.*[0-9]){7,})\+?[0-9][0-9\s().-]{5,38}[0-9]$/'],
            'library.email_address' => ['nullable', 'email', 'max:255'],
            'library.librarian_name' => ['nullable', 'string', 'max:255'],
            'library.opening_time' => ['nullable', 'date_format:H:i'],
            'library.closing_time' => ['nullable', 'date_format:H:i'],
            'library.gcash_account_name' => ['nullable', 'string', 'max:255'],
            'library.gcash_account_number' => ['nullable', 'string', 'max:255'],
            'library.operating_days' => ['required', 'array', 'min:1'],
            'library.operating_days.*' => ['required', Rule::in(['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'])],
            'circulation.borrowing_limit' => ['required', 'integer', 'min:1', 'max:100'],
            'circulation.borrowing_days' => ['required', 'integer', 'min:1', 'max:365'],
            'circulation.overdue_rate' => ['required', 'numeric', 'min:0', 'max:100000'],
            'circulation.require_borrowing_approval' => ['required', 'boolean'],
            'circulation.require_return_confirmation' => ['required', 'boolean'],
            'circulation.exclude_weekends' => ['required', 'boolean'],
            'circulation.block_unpaid_fines' => ['required', 'boolean'],
            'fine.damaged_book_fine' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'fine.destroyed_book_fine' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'fine.lost_book_fine' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'fine.use_replacement_cost_for_destroyed' => ['required', 'boolean'],
            'fine.use_replacement_cost_for_lost' => ['required', 'boolean'],
            'report.report_header' => ['required', 'string', 'max:255'],
            'report.show_library_logo' => ['required', 'boolean'],
            'report.librarian_name' => ['nullable', 'string', 'max:255'],
            'report.show_signature_section' => ['required', 'boolean'],
            'report.paper_size' => ['required', Rule::in(['A4', 'Letter', 'Legal'])],
            'report.orientation' => ['required', Rule::in(['Portrait', 'Landscape'])],
            'report.date_format' => ['required', Rule::in(['m/d/Y', 'd/m/Y', 'Y-m-d'])],
            'report.time_format' => ['required', Rule::in(['h:i:s A', 'H:i:s'])],
            'system.system_name' => ['required', 'string', 'max:255'],
            'system.timezone' => ['required', Rule::in(['Asia/Manila'])],
            'system.currency' => ['required', Rule::in(['PHP'])],
            'system.allow_borrower_registration' => ['required', 'boolean'],
            'system.default_borrower_status' => ['required', Rule::in(['Active', 'Inactive'])],
            'system.maintenance_mode' => ['required', 'boolean'],
            'system.low_stock_threshold' => ['required', 'integer', 'min:0', 'max:10000'],
            'system.reminder_days_before' => ['required', 'array', 'max:8'],
            'system.reminder_days_before.*' => ['required', 'integer', 'min:0', 'max:365'],
            'system.reminder_send_time' => ['required', 'date_format:H:i'],
            'system.overdue_reminder_interval_days' => ['required', 'integer', 'min:1', 'max:365'],
            'system.admin_notification_preferences' => ['required', 'array:new_borrowing_requests,new_return_requests,overdue_books,low_book_inventory,new_borrower_registration,fine_payment_updates,damaged_book_alerts,destroyed_book_alerts,lost_book_alerts,automatic_due_date_reminders'],
            'system.admin_notification_preferences.*' => ['required', 'boolean'],
        ];
    }
}
