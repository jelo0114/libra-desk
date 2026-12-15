<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'address')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->text('address')->nullable()->after('phone');
            });
        }

        if (! Schema::hasColumn('borrowing_requests', 'requested_borrowing_date')) {
            Schema::table('borrowing_requests', function (Blueprint $table): void {
                $table->date('requested_borrowing_date')->nullable()->after('request_date');
            });
        }

        if (Schema::hasTable('library_settings')) {
            Schema::table('library_settings', function (Blueprint $table): void {
                if (! Schema::hasColumn('library_settings', 'gcash_account_name')) {
                    $table->string('gcash_account_name')->nullable();
                }
                if (! Schema::hasColumn('library_settings', 'gcash_account_number')) {
                    $table->string('gcash_account_number')->nullable();
                }
            });
        }

        if (! Schema::hasTable('fine_payments')) {
            Schema::create('fine_payments', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('fine_id')->constrained('fines')->cascadeOnDelete();
                $table->foreignId('borrower_id')->constrained('users')->cascadeOnDelete();
                $table->string('payment_method', 20);
                $table->decimal('amount', 10, 2);
                $table->string('reference_number')->nullable();
                $table->string('proof_path')->nullable();
                $table->string('status', 30);
                $table->timestamp('submitted_at')->nullable();
                $table->timestamp('verified_at')->nullable();
                $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
                $table->text('rejection_reason')->nullable();
                $table->timestamps();
                $table->index(['fine_id', 'status']);
                $table->index(['borrower_id', 'status']);
            });
        }

        if (! Schema::hasTable('conversations')) {
            Schema::create('conversations', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('borrower_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('admin_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('fine_id')->nullable()->constrained('fines')->nullOnDelete();
                $table->string('subject');
                $table->timestamps();
                $table->unique(['borrower_id', 'fine_id']);
            });
        }

        if (! Schema::hasTable('conversation_messages')) {
            Schema::create('conversation_messages', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('conversation_id')->constrained('conversations')->cascadeOnDelete();
                $table->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
                $table->text('message');
                $table->string('attachment_path')->nullable();
                $table->timestamps();
                $table->index(['conversation_id', 'created_at']);
            });
        }

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)
            && Schema::hasTable('fines')
            && Schema::hasColumn('fines', 'status')) {
            DB::statement("ALTER TABLE `fines` MODIFY `status` ENUM('Unpaid','Pending Verification','Paid','Rejected','Waived') NOT NULL DEFAULT 'Unpaid'");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('conversation_messages');
        Schema::dropIfExists('conversations');
        Schema::dropIfExists('fine_payments');
    }
};
