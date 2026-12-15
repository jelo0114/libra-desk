<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('borrowings')
            && Schema::hasColumn('borrowings', 'borrower_id')
            && Schema::hasColumn('borrowings', 'returned_date')
            && ! Schema::hasIndex('borrowings', ['borrower_id', 'returned_date'])) {
            Schema::table('borrowings', function (Blueprint $table): void {
                $table->index(['borrower_id', 'returned_date'], 'borrowings_borrower_returned_date_index');
            });
        }

        if (Schema::hasTable('borrowing_requests')
            && Schema::hasColumn('borrowing_requests', 'borrower_id')
            && Schema::hasColumn('borrowing_requests', 'status')
            && ! Schema::hasIndex('borrowing_requests', ['borrower_id', 'status'])) {
            Schema::table('borrowing_requests', function (Blueprint $table): void {
                $table->index(['borrower_id', 'status'], 'borrowing_requests_borrower_status_index');
            });
        }

        if (Schema::hasTable('return_requests')
            && Schema::hasColumn('return_requests', 'status')
            && Schema::hasColumn('return_requests', 'borrowing_id')
            && ! Schema::hasIndex('return_requests', ['status', 'borrowing_id'])) {
            Schema::table('return_requests', function (Blueprint $table): void {
                $table->index(['status', 'borrowing_id'], 'return_requests_status_borrowing_index');
            });
        }

        if (Schema::hasTable('fine_payments')
            && Schema::hasColumn('fine_payments', 'fine_id')
            && Schema::hasColumn('fine_payments', 'submitted_at')
            && ! Schema::hasIndex('fine_payments', ['fine_id', 'submitted_at', 'id'])) {
            Schema::table('fine_payments', function (Blueprint $table): void {
                $table->index(['fine_id', 'submitted_at', 'id'], 'fine_payments_fine_submitted_id_index');
            });
        }

        if (Schema::hasTable('fine_payments')
            && Schema::hasColumn('fine_payments', 'borrower_id')
            && Schema::hasColumn('fine_payments', 'submitted_at')
            && ! Schema::hasIndex('fine_payments', ['borrower_id', 'submitted_at', 'id'])) {
            Schema::table('fine_payments', function (Blueprint $table): void {
                $table->index(['borrower_id', 'submitted_at', 'id'], 'fine_payments_borrower_submitted_id_index');
            });
        }
    }

    public function down(): void
    {
        foreach ([
            'borrowings' => 'borrowings_borrower_returned_date_index',
            'borrowing_requests' => 'borrowing_requests_borrower_status_index',
            'return_requests' => 'return_requests_status_borrowing_index',
            'fine_payments' => [
                'fine_payments_fine_submitted_id_index',
                'fine_payments_borrower_submitted_id_index',
            ],
        ] as $table => $indexes) {
            foreach ((array) $indexes as $index) {
                if (Schema::hasTable($table) && Schema::hasIndex($table, $index)) {
                    Schema::table($table, function (Blueprint $blueprint) use ($index): void {
                        $blueprint->dropIndex($index);
                    });
                }
            }
        }
    }
};
