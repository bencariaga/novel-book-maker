<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('character_personalities', static function (Blueprint $table) {
            $table->char('mbti_energy', 1)->nullable();
            $table->char('mbti_information', 1)->nullable();
            $table->char('mbti_decision', 1)->nullable();
            $table->char('mbti_lifestyle', 1)->nullable();
            $table->text('mbti_notes')->nullable();

            $table->unsignedTinyInteger('enneagram_type')->nullable();
            $table->unsignedTinyInteger('enneagram_wing')->nullable();
            $table->text('enneagram_motivations')->nullable();
            $table->text('enneagram_fears')->nullable();
            $table->text('enneagram_desires')->nullable();
            $table->text('enneagram_tendencies')->nullable();
            $table->text('enneagram_notes')->nullable();

            $table->unsignedTinyInteger('big_five_openness')->nullable();
            $table->unsignedTinyInteger('big_five_conscientiousness')->nullable();
            $table->unsignedTinyInteger('big_five_extraversion')->nullable();
            $table->unsignedTinyInteger('big_five_agreeableness')->nullable();
            $table->unsignedTinyInteger('big_five_neuroticism')->nullable();
            $table->text('big_five_openness_notes')->nullable();
            $table->text('big_five_conscientiousness_notes')->nullable();
            $table->text('big_five_extraversion_notes')->nullable();
            $table->text('big_five_agreeableness_notes')->nullable();
            $table->text('big_five_neuroticism_notes')->nullable();
            $table->text('big_five_notes')->nullable();

            $table->unsignedTinyInteger('tki_competing')->nullable();
            $table->unsignedTinyInteger('tki_collaborating')->nullable();
            $table->unsignedTinyInteger('tki_compromising')->nullable();
            $table->unsignedTinyInteger('tki_avoiding')->nullable();
            $table->unsignedTinyInteger('tki_accommodating')->nullable();
            $table->unsignedTinyInteger('tki_assertiveness')->nullable();
            $table->unsignedTinyInteger('tki_cooperativeness')->nullable();
            $table->text('tki_examples')->nullable();
            $table->text('tki_notes')->nullable();

            $table->text('expected_tendencies')->nullable();
            $table->text('expected_strengths')->nullable();
            $table->text('expected_weaknesses')->nullable();
            $table->text('expected_development')->nullable();
            $table->text('expected_changes')->nullable();
            $table->text('expected_notes')->nullable();
        });

        Schema::table('personality_traits', static function (Blueprint $table) {
            $table->foreignId('franchise_id')->nullable()->change();
            $table->foreignId('user_id')->nullable()->after('franchise_id')->constrained()->cascadeOnDelete();
            $table->unique(['user_id', 'name']);
            $table->string('category')->default('neutral');
            $table->boolean('is_custom')->default(false);
            $table->index(['franchise_id', 'category']);
        });

        DB::table('character_traits')->whereRaw('LOWER(polarity) = ?', ['positive'])->update(['polarity' => 'Positive']);
        DB::table('character_traits')->whereRaw('LOWER(polarity) = ?', ['negative'])->update(['polarity' => 'Negative']);
        DB::table('character_traits')->whereRaw('LOWER(polarity) = ?', ['neutral'])->update(['polarity' => 'Neutral']);
        Schema::table('character_traits', static function (Blueprint $table) {
            $table->string('polarity')->default('Neutral')->change();
        });

        $vocabulary = [
            ['brave', 'positive'], ['patient', 'positive'], ['generous', 'positive'],
            ['curious', 'positive'], ['resilient', 'positive'], ['candid', 'positive'],
            ['compassionate', 'positive'], ['resourceful', 'positive'], ['disciplined', 'positive'],
            ['loyal', 'positive'], ['inventive', 'positive'], ['perceptive', 'positive'],
            ['adaptable', 'positive'], ['decisive', 'positive'], ['humble', 'positive'],
            ['impulsive', 'negative'], ['guarded', 'negative'], ['arrogant', 'negative'],
            ['vindictive', 'negative'], ['evasive', 'negative'], ['stubborn', 'negative'],
            ['jealous', 'negative'], ['reckless', 'negative'], ['manipulative', 'negative'],
            ['cynical', 'negative'], ['reserved', 'neutral'], ['ambitious', 'neutral'],
            ['cautious', 'neutral'], ['intense', 'neutral'], ['independent', 'neutral'],
            ['meticulous', 'neutral'], ['pragmatic', 'neutral'], ['idealistic', 'neutral'],
            ['skeptical', 'neutral'], ['playful', 'neutral'], ['secretive', 'neutral'],
            ['assertive', 'social'], ['charismatic', 'social'], ['aloof', 'social'],
            ['persuasive', 'social'], ['diplomatic', 'social'], ['empathetic', 'emotional'],
            ['volatile', 'emotional'], ['stoic', 'emotional'], ['sentimental', 'emotional'],
            ['analytical', 'intellectual'], ['imaginative', 'intellectual'], ['methodical', 'intellectual'],
            ['principled', 'moral'], ['self-serving', 'moral'], ['dutiful', 'moral'],
            ['forgiving', 'moral'], ['punctual', 'behavioral'], ['erratic', 'behavioral'],
            ['observant', 'behavioral'], ['restless', 'behavioral'], ['earnest', 'behavioral'],
        ];

        foreach ($vocabulary as [$name, $category]) {
            DB::table('personality_traits')->insert([
                'franchise_id' => null,
                'user_id' => null,
                'name' => $name,
                'description' => null,
                'category' => $category,
                'is_custom' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('personality_traits')->whereNotNull('user_id')->delete();
        DB::table('personality_traits')->whereNull('franchise_id')->delete();

        Schema::table('character_traits', static function (Blueprint $table) {
            $table->string('polarity')->default('neutral')->change();
        });

        Schema::table('personality_traits', static function (Blueprint $table) {
            $table->dropIndex(['franchise_id', 'category']);
            $table->dropUnique(['user_id', 'name']);
            $table->dropColumn(['category', 'is_custom']);
            $table->dropConstrainedForeignId('user_id');
            $table->foreignId('franchise_id')->nullable(false)->change();
        });

        Schema::table('character_personalities', static function (Blueprint $table) {
            $table->dropColumn([
                'mbti_energy',
                'mbti_information',
                'mbti_decision',
                'mbti_lifestyle',
                'mbti_notes',
                'enneagram_type',
                'enneagram_wing',
                'enneagram_motivations',
                'enneagram_fears',
                'enneagram_desires',
                'enneagram_tendencies',
                'enneagram_notes',
                'big_five_openness',
                'big_five_conscientiousness',
                'big_five_extraversion',
                'big_five_agreeableness',
                'big_five_neuroticism',
                'big_five_openness_notes',
                'big_five_conscientiousness_notes',
                'big_five_extraversion_notes',
                'big_five_agreeableness_notes',
                'big_five_neuroticism_notes',
                'big_five_notes',
                'tki_competing',
                'tki_collaborating',
                'tki_compromising',
                'tki_avoiding',
                'tki_accommodating',
                'tki_assertiveness',
                'tki_cooperativeness',
                'tki_examples',
                'tki_notes',
                'expected_tendencies',
                'expected_strengths',
                'expected_weaknesses',
                'expected_development',
                'expected_changes',
                'expected_notes',
            ]);
        });
    }
};
