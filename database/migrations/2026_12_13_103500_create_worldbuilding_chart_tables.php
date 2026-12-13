<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('worldbuilding_categories', static function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('label');
            $table->string('pillar');
            $table->string('branch')->nullable();
            $table->foreignId('parent_id')->nullable()->constrained('worldbuilding_categories')->nullOnDelete();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['pillar', 'branch', 'sort_order']);
        });

        Schema::create('worldbuilding_elements', static function (Blueprint $table) {
            $table->id();
            $table->foreignId('novel_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained('worldbuilding_categories')->restrictOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->timestamps();

            $table->index(['novel_id', 'category_id']);
            $table->index(['novel_id', 'name']);
        });

        Schema::create('worldbuilding_relationships', static function (Blueprint $table) {
            $table->id();
            $table->foreignId('element_id')->constrained('worldbuilding_elements')->cascadeOnDelete();
            $table->foreignId('related_element_id')->constrained('worldbuilding_elements')->cascadeOnDelete();
            $table->string('style')->default('solid');
            $table->timestamps();

            $table->unique(['element_id', 'related_element_id'], 'worldbuilding_relationships_pair_unique');
        });

        Schema::create('worldbuilding_category_links', static function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('worldbuilding_categories')->cascadeOnDelete();
            $table->foreignId('related_category_id')->constrained('worldbuilding_categories')->cascadeOnDelete();
            $table->string('style')->default('dashed');
            $table->timestamps();

            $table->unique(['category_id', 'related_category_id'], 'worldbuilding_category_links_pair_unique');
        });

        $categories = [
            ['creation', 'Creation / Beginning', 'root', 'root', null],
            ['gods_optional', 'Gods?', 'root', 'optional', null],
            ['geography', 'Geography', 'geography', 'pillar', 'creation'],
            ['natural_laws', 'Natural Laws', 'geography', 'left', 'geography'],
            ['natural_divides', 'Natural Divides', 'geography', 'left', 'geography'],
            ['uniqueness', 'Uniqueness', 'geography', 'left', 'geography'],
            ['dimensions', 'Dimensions', 'geography', 'left', 'geography'],
            ['planes', 'Planes', 'geography', 'left', 'geography'],
            ['magic', 'Magic', 'geography', 'left', 'geography'],
            ['connected_worlds', 'Connected Worlds', 'geography', 'left', 'geography'],
            ['continents', 'Continents', 'geography', 'right', 'geography'],
            ['biomes', 'Biomes', 'geography', 'right', 'geography'],
            ['man_made_borders', 'Man-made Borders', 'geography', 'right', 'geography'],
            ['countries', 'Countries', 'geography', 'right', 'geography'],
            ['cities', 'Cities', 'geography', 'right', 'geography'],
            ['pantheon', 'Pantheon', 'geography', 'right', 'geography'],
            ['population', 'Population', 'population', 'pillar', 'creation'],
            ['nations', 'Nations', 'population', 'left', 'population'],
            ['factions', 'Factions', 'population', 'left', 'population'],
            ['laws', 'Laws', 'population', 'left', 'population'],
            ['conflicts', 'Conflicts', 'population', 'left', 'population'],
            ['species', 'Species', 'population', 'right', 'population'],
            ['languages', 'Languages', 'population', 'right', 'population'],
            ['resources', 'Resources', 'population', 'right', 'population'],
            ['prominent_people', 'Prominent People', 'population', 'right', 'population'],
            ['wars', 'Wars', 'population', 'convergence', 'population'],
            ['religions', 'Religions', 'population', 'convergence', 'population'],
            ['science', 'Science', 'population', 'convergence', 'population'],
            ['beliefs', 'Beliefs', 'population', 'convergence', 'population'],
            ['history', 'History', 'history', 'pillar', 'creation'],
            ['political', 'Political', 'history', 'lens', 'history'],
            ['cultural', 'Cultural', 'history', 'lens', 'history'],
            ['social', 'Social', 'history', 'lens', 'history'],
            ['economic', 'Economic', 'history', 'lens', 'history'],
            ['diplomatic', 'Diplomatic', 'history', 'lens', 'history'],
            ['of_the_people', 'Of the People', 'history', 'left', 'history'],
            ['written', 'Written', 'history', 'left', 'history'],
            ['truth', 'Truth', 'history', 'left', 'history'],
            ['natural_history', 'Natural History', 'history', 'right', 'history'],
            ['oral', 'Oral', 'history', 'right', 'history'],
            ['lies', 'Lies', 'history', 'right', 'history'],
        ];

        $ids = [];
        foreach ($categories as $index => [$slug, $label, $pillar, $branch, $parentSlug]) {
            $ids[$slug] = DB::table('worldbuilding_categories')->insertGetId([
                'slug' => $slug,
                'label' => $label,
                'pillar' => $pillar,
                'branch' => $branch,
                'parent_id' => $parentSlug === null ? null : $ids[$parentSlug],
                'sort_order' => $index,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $links = [
            ['natural_laws', 'continents', 'solid'],
            ['natural_divides', 'biomes', 'solid'],
            ['magic', 'pantheon', 'solid'],
            ['continents', 'population', 'dashed'],
            ['man_made_borders', 'laws', 'dashed'],
            ['countries', 'conflicts', 'dashed'],
            ['cities', 'population', 'dashed'],
            ['pantheon', 'religions', 'dashed'],
            ['nations', 'species', 'solid'],
            ['factions', 'population', 'solid'],
            ['conflicts', 'prominent_people', 'solid'],
            ['resources', 'population', 'solid'],
            ['prominent_people', 'history', 'dashed'],
            ['conflicts', 'wars', 'solid'],
            ['conflicts', 'religions', 'solid'],
            ['conflicts', 'science', 'solid'],
            ['conflicts', 'beliefs', 'solid'],
            ['prominent_people', 'wars', 'solid'],
            ['prominent_people', 'religions', 'solid'],
            ['prominent_people', 'science', 'solid'],
            ['prominent_people', 'beliefs', 'solid'],
            ['religions', 'science', 'solid'],
            ['beliefs', 'history', 'dashed'],
            ['of_the_people', 'natural_history', 'solid'],
            ['written', 'oral', 'solid'],
            ['truth', 'lies', 'solid'],
            ['truth', 'beliefs', 'dashed'],
            ['lies', 'beliefs', 'dashed'],
            ['natural_history', 'history', 'solid'],
        ];

        foreach ($links as [$category, $relatedCategory, $style]) {
            [$categoryId, $relatedCategoryId] = $ids[$category] < $ids[$relatedCategory]
                ? [$ids[$category], $ids[$relatedCategory]]
                : [$ids[$relatedCategory], $ids[$category]];

            DB::table('worldbuilding_category_links')->insert([
                'category_id' => $categoryId,
                'related_category_id' => $relatedCategoryId,
                'style' => $style,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('worldbuilding_category_links');
        Schema::dropIfExists('worldbuilding_relationships');
        Schema::dropIfExists('worldbuilding_elements');
        Schema::dropIfExists('worldbuilding_categories');
    }
};
