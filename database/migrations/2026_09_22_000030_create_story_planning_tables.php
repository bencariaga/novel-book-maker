<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('themes', static function (Blueprint $table) {
            $table->id();
            $table->foreignId('franchise_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('slug')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['franchise_id', 'slug']);
            $table->index('franchise_id');
        });

        Schema::create('novel_themes', static function (Blueprint $table) {
            $table->foreignId('novel_id')->constrained()->cascadeOnDelete();
            $table->foreignId('theme_id')->constrained()->cascadeOnDelete();
            $table->text('description')->nullable();
            $table->timestamps();

            $table->primary(['novel_id', 'theme_id']);
            $table->index('theme_id');
        });

        Schema::create('character_themes', static function (Blueprint $table) {
            $table->foreignId('character_id')->constrained()->cascadeOnDelete();
            $table->foreignId('theme_id')->constrained()->cascadeOnDelete();
            $table->text('description')->nullable();
            $table->timestamps();

            $table->primary(['character_id', 'theme_id']);
            $table->index('theme_id');
        });

        Schema::create('scene_themes', static function (Blueprint $table) {
            $table->foreignId('scene_id')->constrained()->cascadeOnDelete();
            $table->foreignId('theme_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->primary(['scene_id', 'theme_id']);
            $table->index('theme_id');
        });

        Schema::create('story_arcs', static function (Blueprint $table) {
            $table->id();
            $table->foreignId('novel_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('arc_type')->nullable();
            $table->text('description')->nullable();
            $table->foreignId('start_chapter_id')->nullable()->constrained('chapters')->nullOnDelete();
            $table->foreignId('end_chapter_id')->nullable()->constrained('chapters')->nullOnDelete();
            $table->timestamps();

            $table->index('novel_id');
        });

        Schema::create('arc_characters', static function (Blueprint $table) {
            $table->foreignId('story_arc_id')->constrained()->cascadeOnDelete();
            $table->foreignId('character_id')->constrained()->cascadeOnDelete();
            $table->string('role')->nullable();
            $table->timestamps();

            $table->primary(['story_arc_id', 'character_id']);
            $table->index('character_id');
        });

        Schema::create('plot_points', static function (Blueprint $table) {
            $table->id();
            $table->foreignId('novel_id')->constrained()->cascadeOnDelete();
            $table->foreignId('chapter_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('scene_id')->nullable()->constrained()->nullOnDelete();
            $table->string('plot_point_type');
            $table->string('title');
            $table->text('description')->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->index(['novel_id', 'sort_order']);
            $table->index('chapter_id');
            $table->index('scene_id');
        });

        Schema::create('timelines', static function (Blueprint $table) {
            $table->id();
            $table->foreignId('franchise_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('slug')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['franchise_id', 'slug']);
            $table->index('franchise_id');
        });

        Schema::create('timeline_events', static function (Blueprint $table) {
            $table->id();
            $table->foreignId('timeline_id')->constrained()->cascadeOnDelete();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->string('date_label')->nullable();
            $table->integer('sort_order')->default(0);

            $table->index(['timeline_id', 'sort_order']);
            $table->unique(['timeline_id', 'event_id']);
        });

        Schema::create('narrative_settings', static function (Blueprint $table) {
            $table->id();
            $table->foreignId('novel_id')->constrained()->cascadeOnDelete();
            $table->string('point_of_view')->nullable();
            $table->string('narrative_person')->nullable();
            $table->string('tense')->nullable();
            $table->string('narrative_style')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();

            $table->unique('novel_id');
        });

        Schema::create('genres', static function (Blueprint $table) {
            $table->id();
            $table->foreignId('franchise_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('slug')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['franchise_id', 'slug']);
            $table->index('franchise_id');
        });

        Schema::create('novel_genres', static function (Blueprint $table) {
            $table->foreignId('novel_id')->constrained()->cascadeOnDelete();
            $table->foreignId('genre_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->primary(['novel_id', 'genre_id']);
            $table->index('genre_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('novel_genres');
        Schema::dropIfExists('genres');
        Schema::dropIfExists('narrative_settings');
        Schema::dropIfExists('timeline_events');
        Schema::dropIfExists('timelines');
        Schema::dropIfExists('plot_points');
        Schema::dropIfExists('arc_characters');
        Schema::dropIfExists('story_arcs');
        Schema::dropIfExists('scene_themes');
        Schema::dropIfExists('character_themes');
        Schema::dropIfExists('novel_themes');
        Schema::dropIfExists('themes');
    }
};
