<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'email')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->string('email')->nullable()->unique();
            });
        } elseif (! collect(Schema::getIndexes('users'))->contains(
            fn (array $index): bool => $index['columns'] === ['email'] && $index['unique'],
        )) {
            $hasDuplicateEmails = DB::table('users')
                ->whereNotNull('email')
                ->where('email', '<>', '')
                ->select('email')
                ->groupBy('email')
                ->havingRaw('COUNT(*) > 1')
                ->exists();

            if ($hasDuplicateEmails) {
                throw new RuntimeException('Duplicate user email addresses must be resolved before enabling email verification.');
            }

            Schema::table('users', function (Blueprint $table): void {
                $table->unique('email');
            });
        }

        if (! Schema::hasColumn('users', 'email_verified_at')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->timestamp('email_verified_at')->nullable();
            });
        }

        if (! Schema::hasTable('email_verifications')) {
            Schema::create('email_verifications', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
                $table->string('verification_code');
                $table->timestamp('expires_at')->index();
                $table->timestamp('last_sent_at')->nullable();
                $table->unsignedTinyInteger('attempts')->default(0);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('email_verifications');

        if (Schema::hasColumn('users', 'email_verified_at')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->dropColumn('email_verified_at');
            });
        }
    }
};
