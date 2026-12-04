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
        // 1. Add optional novel_id and scope to timelines (franchise vs novel-specific)
        Schema::table('timelines', static function (Blueprint $table) {
            $table->foreignId('novel_id')->nullable()->after('franchise_id')->constrained()->nullOnDelete();
            $table->string('scope', 30)->default('novel')->after('description'); // 'franchise' or 'novel'
            $table->index(['novel_id', 'scope']);
        });

        // 2. Enhance timeline_events with optional scene_id, storyline_id, importance, and notes
        Schema::table('timeline_events', static function (Blueprint $table) {
            $table->foreignId('scene_id')->nullable()->after('event_id')->constrained()->nullOnDelete();
            $table->foreignId('storyline_id')->nullable()->after('scene_id')->constrained()->nullOnDelete();
            $table->string('importance', 20)->default('normal')->after('date_label'); // 'major', 'normal', 'minor'
            $table->text('notes')->nullable()->after('importance');
            $table->index('scene_id');
            $table->index('storyline_id');
        });

        // 3. Optional direct event_id on scenes for fast 1:1 or 1:many scene-to-event association
        Schema::table('scenes', static function (Blueprint $table) {
            $table->foreignId('event_id')->nullable()->after('setting_id')->constrained()->nullOnDelete();
            $table->index('event_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('scenes', static function (Blueprint $table) {
            $table->dropForeign(['event_id']);
            $table->dropColumn('event_id');
        });

        Schema::table('timeline_events', static function (Blueprint $table) {
            $table->dropForeign(['scene_id']);
            $table->dropForeign(['storyline_id']);
            $table->dropColumn(['scene_id', 'storyline_id', 'importance', 'notes']);
        });

        Schema::table('timelines', static function (Blueprint $table) {
            $table->dropForeign(['novel_id']);
            $table->dropColumn(['novel_id', 'scope']);
        });
    }
};
