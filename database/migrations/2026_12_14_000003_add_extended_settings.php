<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('circulation_settings')) {
            Schema::create('circulation_settings', function (Blueprint $table): void {
                $table->unsignedInteger('id')->primary();
                $table->unsignedInteger('borrowing_limit')->default(3);
                $table->unsignedInteger('borrowing_days')->default(3);
                $table->decimal('overdue_rate', 10, 2)->default(5);
                $table->boolean('require_borrowing_approval')->default(true);
                $table->boolean('require_return_confirmation')->default(true);
                $table->boolean('exclude_weekends')->default(true);
                $table->boolean('block_unpaid_fines')->default(false);
                $table->timestamp('updated_at')->nullable();
            });
        } else {
            Schema::table('circulation_settings', function (Blueprint $table): void {
                if (! Schema::hasColumn('circulation_settings', 'require_borrowing_approval')) {
                    $table->boolean('require_borrowing_approval')->default(true);
                }
                if (! Schema::hasColumn('circulation_settings', 'require_return_confirmation')) {
                    $table->boolean('require_return_confirmation')->default(true);
                }
                if (! Schema::hasColumn('circulation_settings', 'exclude_weekends')) {
                    $table->boolean('exclude_weekends')->default(true);
                }
                if (! Schema::hasColumn('circulation_settings', 'block_unpaid_fines')) {
                    $table->boolean('block_unpaid_fines')->default(false);
                }
            });
        }

        if (DB::table('circulation_settings')->where('id', 1)->exists()) {
            DB::table('circulation_settings')->where('id', 1)->update([
                'borrowing_days' => 3,
                'overdue_rate' => 5.00,
                'updated_at' => now(),
            ]);
        } else {
            DB::table('circulation_settings')->insert([
                'id' => 1,
                'borrowing_limit' => 3,
                'borrowing_days' => 3,
                'overdue_rate' => 5.00,
                'require_borrowing_approval' => true,
                'require_return_confirmation' => true,
                'exclude_weekends' => true,
                'block_unpaid_fines' => false,
                'updated_at' => now(),
            ]);
        }

        if (! Schema::hasTable('library_settings')) {
            Schema::create('library_settings', function (Blueprint $table): void {
                $table->unsignedInteger('id')->primary();
                $table->string('library_name')->default('Libra Desk Library Management System');
                $table->string('logo_path')->nullable();
                $table->text('address')->nullable();
                $table->string('contact_number', 40)->nullable();
                $table->string('email_address')->nullable();
                $table->string('librarian_name')->nullable();
                $table->time('opening_time')->nullable();
                $table->time('closing_time')->nullable();
                $table->json('operating_days');
                $table->timestamps();
            });
        }

        DB::table('library_settings')->insertOrIgnore([
                'id' => 1,
                'library_name' => 'Libra Desk Library Management System',
                'logo_path' => null,
                'operating_days' => json_encode(['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday']),
                'created_at' => now(),
                'updated_at' => now(),
        ]);

        if (! Schema::hasTable('fine_settings')) {
            Schema::create('fine_settings', function (Blueprint $table): void {
                $table->unsignedInteger('id')->primary();
                $table->decimal('damaged_book_fine', 10, 2)->default(0);
                $table->decimal('destroyed_book_fine', 10, 2)->default(0);
                $table->decimal('lost_book_fine', 10, 2)->default(0);
                $table->boolean('use_replacement_cost_for_destroyed')->default(true);
                $table->boolean('use_replacement_cost_for_lost')->default(true);
                $table->timestamps();
            });
        }

        DB::table('fine_settings')->insertOrIgnore([
                'id' => 1,
                'damaged_book_fine' => 0,
                'destroyed_book_fine' => 0,
                'lost_book_fine' => 0,
                'use_replacement_cost_for_destroyed' => true,
                'use_replacement_cost_for_lost' => true,
                'created_at' => now(),
                'updated_at' => now(),
        ]);

        if (! Schema::hasTable('report_settings')) {
            Schema::create('report_settings', function (Blueprint $table): void {
                $table->unsignedInteger('id')->primary();
                $table->string('report_header')->default('Libra Desk');
                $table->boolean('show_library_logo')->default(true);
                $table->string('librarian_name')->nullable();
                $table->boolean('show_signature_section')->default(true);
                $table->string('paper_size', 20)->default('A4');
                $table->string('orientation', 20)->default('Portrait');
                $table->string('date_format', 30)->default('m/d/Y');
                $table->string('time_format', 30)->default('h:i:s A');
                $table->timestamps();
            });
        }

        DB::table('report_settings')->insertOrIgnore([
                'id' => 1,
                'report_header' => 'Libra Desk',
                'show_library_logo' => true,
                'librarian_name' => null,
                'show_signature_section' => true,
                'paper_size' => 'A4',
                'orientation' => 'Portrait',
                'date_format' => 'm/d/Y',
                'time_format' => 'h:i:s A',
                'created_at' => now(),
                'updated_at' => now(),
        ]);

        if (! Schema::hasTable('system_settings')) {
            Schema::create('system_settings', function (Blueprint $table): void {
                $table->unsignedInteger('id')->primary();
                $table->string('system_name')->default('Libra Desk Library Management System');
                $table->string('timezone', 64)->default('Asia/Manila');
                $table->string('currency', 8)->default('PHP');
                $table->boolean('allow_borrower_registration')->default(true);
                $table->string('default_borrower_status', 20)->default('Active');
                $table->boolean('maintenance_mode')->default(false);
                $table->unsignedSmallInteger('low_stock_threshold')->default(5);
                $table->json('reminder_days_before');
                $table->time('reminder_send_time')->default('08:00:00');
                $table->unsignedSmallInteger('overdue_reminder_interval_days')->default(1);
                $table->json('admin_notification_preferences');
                $table->timestamps();
            });
        }

        DB::table('system_settings')->insertOrIgnore([
                'id' => 1,
                'system_name' => 'Libra Desk Library Management System',
                'timezone' => 'Asia/Manila',
                'currency' => 'PHP',
                'allow_borrower_registration' => true,
                'default_borrower_status' => 'Active',
                'maintenance_mode' => false,
                'low_stock_threshold' => 5,
                'reminder_days_before' => json_encode([1]),
                'reminder_send_time' => '08:00:00',
                'overdue_reminder_interval_days' => 1,
                'admin_notification_preferences' => json_encode([
                    'new_borrowing_requests' => true,
                    'new_return_requests' => true,
                    'overdue_books' => true,
                    'low_book_inventory' => true,
                    'new_borrower_registration' => true,
                    'fine_payment_updates' => true,
                    'damaged_book_alerts' => true,
                    'destroyed_book_alerts' => true,
                    'lost_book_alerts' => true,
                    'automatic_due_date_reminders' => true,
                ]),
                'created_at' => now(),
                'updated_at' => now(),
        ]);

        if (! Schema::hasTable('backup_logs')) {
            Schema::create('backup_logs', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $table->string('operation', 20);
                $table->string('file_name');
                $table->string('file_path');
                $table->unsignedBigInteger('file_size')->default(0);
                $table->string('checksum', 64)->nullable();
                $table->string('status', 20);
                $table->text('message')->nullable();
                $table->timestamp('created_at')->useCurrent();
                $table->index(['operation', 'created_at']);
            });
        }

        if (Schema::hasTable('activity_logs') && ! Schema::hasColumn('activity_logs', 'metadata')) {
            Schema::table('activity_logs', function (Blueprint $table): void {
                $table->json('metadata')->nullable();
            });
        }

        if (Schema::hasTable('books') && ! Schema::hasColumn('books', 'lost_copies')) {
            Schema::table('books', function (Blueprint $table): void {
                $table->unsignedInteger('lost_copies')->default(0);
            });
        }

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)
            && Schema::hasTable('fines')
            && Schema::hasColumn('fines', 'fine_type')) {
            DB::statement("ALTER TABLE `fines` MODIFY `fine_type` ENUM('Overdue','Damaged','Destroyed','Lost','Other') DEFAULT NULL");
        }
    }

    public function down(): void
    {
        // Settings and audit records are retained when rolling back application code.
    }
};
