<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('character_relationships', static function (Blueprint $table) {
            $table->id();
            $table->foreignId('character_id')->constrained()->cascadeOnDelete();
            $table->foreignId('related_character_id')->constrained('characters')->cascadeOnDelete();
            $table->string('type');
            $table->text('description')->nullable();
            $table->timestamps();

            $table->index(['character_id', 'related_character_id']);
            $table->index('related_character_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('character_relationships');
    }
};
