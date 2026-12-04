<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('character_personalities', static function (Blueprint $table) {
            $table->id();
            $table->foreignId('character_id')->constrained()->cascadeOnDelete();
            $table->text('overview')->nullable();
            $table->text('temperament')->nullable();
            $table->text('mannerisms')->nullable();
            $table->timestamps();

            $table->unique('character_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('character_personalities');
    }
};
