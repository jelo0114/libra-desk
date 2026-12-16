<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $addIndex = function (string $table, string|array $columns, string $name): void {
            if (! Schema::hasTable($table)) {
                return;
            }
            $existing = collect(Schema::getIndexes($table))->pluck('name')->all();
            if (in_array($name, $existing, true)) {
                return;
            }
            Schema::table($table, function (Blueprint $t) use ($columns, $name) {
                $t->index($columns, $name);
            });
        };

        $addIndex('books', ['category_id', 'title'], 'idx_books_cat_title');
        $addIndex('books', 'available_copies', 'idx_books_avail');
        $addIndex('borrowing_requests', ['borrower_id', 'status'], 'idx_breq_borrower_status');
        $addIndex('borrowing_requests', ['status', 'created_at'], 'idx_breq_status_created');
        $addIndex('borrowings', ['borrower_id', 'status'], 'idx_brw_borrower_status');
        $addIndex('borrowings', ['status', 'due_date'], 'idx_brw_status_due');
        $addIndex('return_requests', ['status', 'created_at'], 'idx_ret_status_created');
        $addIndex('fines', ['borrower_id', 'status'], 'idx_fines_borrower_status');
        $addIndex('fines', ['status', 'created_at'], 'idx_fines_status_created');
        $addIndex('activity_logs', ['user_id', 'created_at'], 'idx_logs_user_created');
    }

    public function down(): void
    {
        // Indexes are non-destructive; safe no-op on rollback.
    }
};
