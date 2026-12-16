<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('fines') && ! Schema::hasColumn('fines', 'receipt_number')) {
            Schema::table('fines', function (Blueprint $table) {
                $table->string('receipt_number', 64)->nullable()->unique()->after('paid_to');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('fines') && Schema::hasColumn('fines', 'receipt_number')) {
            Schema::table('fines', function (Blueprint $table) {
                $table->dropUnique(['receipt_number']);
                $table->dropColumn('receipt_number');
            });
        }
    }
};
