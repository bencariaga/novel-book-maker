<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('character_profiles', static function (Blueprint $table) {
            $table->id();
            $table->foreignId('character_id')->constrained()->cascadeOnDelete();
            $table->foreignId('setting_id')->nullable()->constrained('settings')->nullOnDelete();
            $table->string('age')->nullable();
            $table->string('birth_place')->nullable();
            $table->string('gender')->nullable();
            $table->string('orientation')->nullable();
            $table->text('bio')->nullable();
            $table->text('appearance')->nullable();
            $table->timestamps();

            $table->unique('character_id');
            $table->index('setting_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('character_profiles');
    }
};
