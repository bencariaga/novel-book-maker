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
        // 1. Add premise fields, series, volume, and goal words to novels table
        Schema::table('novels', static function (Blueprint $table) {
            $table->string('series_name')->nullable()->after('subtitle');
            $table->unsignedInteger('volume_number')->nullable()->after('series_name');
            $table->string('genre')->nullable()->after('volume_number');
            $table->unsignedInteger('target_words')->default(50_000)->after('genre');
            $table->text('premise_one_sentence')->nullable()->after('blurb');
            $table->text('premise_one_paragraph')->nullable()->after('premise_one_sentence');
            $table->longText('premise_one_page')->nullable()->after('premise_one_paragraph');
            $table->longText('full_synopsis')->nullable()->after('premise_one_page');
        });

        // 2. Enhance scenes table with content, word_count, target_words, status, importance, notes
        Schema::table('scenes', static function (Blueprint $table) {
            $table->longText('content')->nullable()->after('summary');
            $table->text('notes')->nullable()->after('content');
            $table->unsignedInteger('word_count')->default(0)->after('notes');
            $table->unsignedInteger('target_words')->nullable()->after('word_count');
            // idea, outline, draft, revised, finished
            $table->string('status', 30)->default('idea')->after('target_words');
            $table->unsignedTinyInteger('importance')->default(1)->after('status'); // 1-5 scale
        });

        // 3. Create storylines table
        Schema::create('storylines', static function (Blueprint $table) {
            $table->id();
            $table->foreignId('novel_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('color', 20)->default('#0d9488'); // Hex color for visual distinction
            $table->text('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['novel_id', 'sort_order']);
        });

        // 4. Create scene_storylines pivot table
        Schema::create('scene_storylines', static function (Blueprint $table) {
            $table->foreignId('scene_id')->constrained()->cascadeOnDelete();
            $table->foreignId('storyline_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->primary(['scene_id', 'storyline_id']);
        });

        // 5. Enhance chapters table with status and notes
        Schema::table('chapters', static function (Blueprint $table) {
            $table->string('status', 30)->default('idea')->after('is_visible');
            $table->text('notes')->nullable()->after('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('chapters', static function (Blueprint $table) {
            $table->dropColumn(['status', 'notes']);
        });

        Schema::dropIfExists('scene_storylines');
        Schema::dropIfExists('storylines');

        Schema::table('scenes', static function (Blueprint $table) {
            $table->dropColumn([
                'content',
                'notes',
                'word_count',
                'target_words',
                'status',
                'importance',
            ]);
        });

        Schema::table('novels', static function (Blueprint $table) {
            $table->dropColumn([
                'series_name',
                'volume_number',
                'genre',
                'target_words',
                'premise_one_sentence',
                'premise_one_paragraph',
                'premise_one_page',
                'full_synopsis',
            ]);
        });
    }
};
