<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('character_histories', static function (Blueprint $table) {
            $table->id();
            $table->foreignId('character_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('body')->nullable();
            $table->timestamps();

            $table->index('character_id');
        });

        Schema::create('character_arcs', static function (Blueprint $table) {
            $table->id();
            $table->foreignId('character_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('stage')->nullable();
            $table->timestamps();

            $table->index(['character_id', 'stage']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('character_arcs');
        Schema::dropIfExists('character_histories');
    }
};
