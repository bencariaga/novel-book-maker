<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inspirations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('franchise_id')->constrained()->cascadeOnDelete();
            $table->enum('category', ['real_life', 'works']);
            $table->string('title');
            $table->text('description')->nullable();
            $table->text('reference_details')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['franchise_id', 'category']);
        });

        Schema::create('real_life_inspirations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inspiration_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('person_or_subject')->nullable();
            $table->string('location')->nullable();
            $table->string('date')->nullable();
            $table->text('notes')->nullable();
        });

        Schema::create('work_inspirations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inspiration_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('work_title')->nullable();
            $table->string('creator')->nullable();
            $table->string('work_type')->nullable();
            $table->string('publication_year')->nullable();
            $table->text('notes')->nullable();
        });

        Schema::create('inspiration_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inspiration_id')->constrained()->cascadeOnDelete();
            $table->morphs('inspirationable');
            $table->string('relationship_type')->default('Referenced');
            $table->text('description')->nullable();
            $table->timestamps();

            $table->index(['inspirationable_type', 'inspirationable_id']);
        });

        Schema::create('trivia', function (Blueprint $table) {
            $table->id();
            $table->morphs('triviable');
            $table->string('title')->nullable();
            $table->longText('description');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['triviable_type', 'triviable_id']);
            $table->index('sort_order');
        });

        Schema::create('tags', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('taggables', function (Blueprint $table) {
            $table->foreignId('tag_id')->constrained()->cascadeOnDelete();
            $table->morphs('taggable');
            $table->timestamps();

            $table->primary(['tag_id', 'taggable_type', 'taggable_id']);
            $table->index(['taggable_type', 'taggable_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('taggables');
        Schema::dropIfExists('tags');
        Schema::dropIfExists('trivia');
        Schema::dropIfExists('inspiration_links');
        Schema::dropIfExists('work_inspirations');
        Schema::dropIfExists('real_life_inspirations');
        Schema::dropIfExists('inspirations');
    }
};
