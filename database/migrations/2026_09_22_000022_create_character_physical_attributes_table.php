<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('character_physical_attributes', static function (Blueprint $table) {
            $table->id();
            $table->foreignId('character_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('value')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['character_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('character_physical_attributes');
    }
};
