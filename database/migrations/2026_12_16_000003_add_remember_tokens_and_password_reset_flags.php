<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (! Schema::hasColumn('users', 'must_change_password')) {
                    $table->boolean('must_change_password')->default(false)->after('password');
                }
                if (! Schema::hasColumn('users', 'password_reset_by')) {
                    $table->foreignId('password_reset_by')->nullable()->after('must_change_password')->constrained('users')->nullOnDelete();
                }
                if (! Schema::hasColumn('users', 'password_reset_at')) {
                    $table->timestamp('password_reset_at')->nullable()->after('password_reset_by');
                }
            });
        }

        if (! Schema::hasTable('remember_tokens')) {
            Schema::create('remember_tokens', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('selector', 32)->unique();
                $table->string('token_hash', 64);
                $table->timestamp('expires_at');
                $table->timestamp('last_used_at')->nullable();
                $table->timestamp('revoked_at')->nullable();
                $table->timestamp('created_at')->nullable();

                $table->index(['user_id', 'revoked_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('remember_tokens');

        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (Schema::hasColumn('users', 'password_reset_by')) {
                    $table->dropConstrainedForeignId('password_reset_by');
                }
                if (Schema::hasColumn('users', 'password_reset_at')) {
                    $table->dropColumn('password_reset_at');
                }
                if (Schema::hasColumn('users', 'must_change_password')) {
                    $table->dropColumn('must_change_password');
                }
            });
        }
    }
};
