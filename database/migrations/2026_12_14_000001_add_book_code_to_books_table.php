<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('books') || Schema::hasColumn('books', 'book_code')) {
            return;
        }

        Schema::table('books', function (Blueprint $table): void {
            $table->string('book_code', 64)->nullable()->unique();
        });

        DB::table('books')
            ->whereNull('book_code')
            ->orderBy('id')
            ->chunkById(100, function ($books): void {
                foreach ($books as $book) {
                    DB::table('books')
                        ->where('id', $book->id)
                        ->update([
                            'book_code' => 'LD-BK-'.str_pad((string) $book->id, 6, '0', STR_PAD_LEFT),
                        ]);
                }
            });
    }

    public function down(): void
    {
        // Keep generated identifiers when rolling back application code.
    }
};
