<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('return_request_images', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('return_request_id')->constrained()->cascadeOnDelete();
            $table->string('file_path')->unique();
            $table->timestamps();
            $table->index(['return_request_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('return_request_images');
    }
};
