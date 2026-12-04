<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('novel_characters', static function (Blueprint $table) {
            $table->id();
            $table->foreignId('novel_id')->constrained()->cascadeOnDelete();
            $table->foreignId('character_id')->constrained()->cascadeOnDelete();
            $table->string('role')->nullable();
            $table->string('significance')->nullable();
            $table->foreignId('first_chapter_id')->nullable()->constrained('chapters')->nullOnDelete();
            $table->foreignId('last_chapter_id')->nullable()->constrained('chapters')->nullOnDelete();
            $table->text('description')->nullable();
            $table->timestamps();

            $table->unique(['novel_id', 'character_id']);
            $table->index('character_id');
            $table->index('first_chapter_id');
            $table->index('last_chapter_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('novel_characters');
    }
};
