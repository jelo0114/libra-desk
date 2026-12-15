<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('categories') && ! Schema::hasColumn('categories', 'status')) {
            Schema::table('categories', function (Blueprint $table): void {
                $table->string('status', 20)->default('Active');
            });
        }

        if (Schema::hasTable('activity_logs')
            && Schema::hasColumn('activity_logs', 'created_at')
            && ! Schema::hasIndex('activity_logs', ['created_at'])) {
            Schema::table('activity_logs', function (Blueprint $table): void {
                $table->index('created_at', 'activity_logs_recent_created_at_index');
            });
        }

        if (Schema::hasTable('user_notifications')
            && Schema::hasColumn('user_notifications', 'user_id')
            && Schema::hasColumn('user_notifications', 'created_at')
            && ! Schema::hasIndex('user_notifications', ['user_id', 'created_at'])) {
            Schema::table('user_notifications', function (Blueprint $table): void {
                $table->index(['user_id', 'created_at'], 'user_notifications_recent_user_created_at_index');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('activity_logs')
            && Schema::hasIndex('activity_logs', 'activity_logs_recent_created_at_index')) {
            Schema::table('activity_logs', function (Blueprint $table): void {
                $table->dropIndex('activity_logs_recent_created_at_index');
            });
        }

        if (Schema::hasTable('user_notifications')
            && Schema::hasIndex('user_notifications', 'user_notifications_recent_user_created_at_index')) {
            Schema::table('user_notifications', function (Blueprint $table): void {
                $table->dropIndex('user_notifications_recent_user_created_at_index');
            });
        }

        if (Schema::hasTable('categories') && Schema::hasColumn('categories', 'status')) {
            Schema::table('categories', function (Blueprint $table): void {
                $table->dropColumn('status');
            });
        }
    }
};
