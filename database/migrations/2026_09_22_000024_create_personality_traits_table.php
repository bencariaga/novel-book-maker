<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('personality_traits', static function (Blueprint $table) {
            $table->id();
            $table->foreignId('franchise_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->timestamps();

            $table->unique(['franchise_id', 'name']);
            $table->index('franchise_id');
        });

        Schema::create('character_traits', static function (Blueprint $table) {
            $table->id();
            $table->foreignId('character_id')->constrained()->cascadeOnDelete();
            $table->foreignId('personality_trait_id')->constrained()->cascadeOnDelete();
            $table->string('polarity')->default('neutral');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['character_id', 'personality_trait_id']);
            $table->index('personality_trait_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('character_traits');
        Schema::dropIfExists('personality_traits');
    }
};
