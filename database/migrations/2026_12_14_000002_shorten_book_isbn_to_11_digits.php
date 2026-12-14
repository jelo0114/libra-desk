<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('books') || ! Schema::hasColumn('books', 'isbn')) {
            return;
        }

        $hasLongIsbn = DB::table('books')
            ->whereNotNull('isbn')
            ->whereRaw('CHAR_LENGTH(isbn) > 11')
            ->exists();

        if ($hasLongIsbn) {
            throw new RuntimeException('Cannot shorten books.isbn: existing ISBN values exceed 11 characters.');
        }

        DB::statement('ALTER TABLE `books` MODIFY `isbn` VARCHAR(11) NULL');
    }

    public function down(): void
    {
        if (Schema::hasTable('books') && Schema::hasColumn('books', 'isbn')) {
            DB::statement('ALTER TABLE `books` MODIFY `isbn` VARCHAR(20) NULL');
        }
    }
};
