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
        Schema::create('scenes', static function (Blueprint $table) {
            $table->id();
            $table->foreignId('chapter_id')->constrained()->cascadeOnDelete();
            $table->foreignId('setting_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('pov_character_id')->nullable()->constrained('characters')->nullOnDelete();
            $table->unsignedInteger('scene_number')->nullable();
            $table->string('title')->nullable();
            $table->text('summary')->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->index(['chapter_id', 'sort_order']);
            $table->index('setting_id');
            $table->index('pov_character_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('scenes');
    }
};
