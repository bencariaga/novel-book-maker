<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('abilities', static function (Blueprint $table) {
            $table->id();
            $table->foreignId('franchise_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->timestamps();

            $table->unique(['franchise_id', 'name']);
            $table->index('franchise_id');
        });

        Schema::create('character_abilities', static function (Blueprint $table) {
            $table->id();
            $table->foreignId('character_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ability_id')->constrained()->cascadeOnDelete();
            $table->string('level')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['character_id', 'ability_id']);
            $table->index('ability_id');
        });

        Schema::create('character_roles', static function (Blueprint $table) {
            $table->id();
            $table->foreignId('character_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->timestamps();

            $table->index('character_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('character_roles');
        Schema::dropIfExists('character_abilities');
        Schema::dropIfExists('abilities');
    }
};
