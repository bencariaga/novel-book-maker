<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('franchises', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('novels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('franchise_id')->nullable()->constrained('franchises')->nullOnDelete();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('subtitle')->nullable();
            $table->string('author_name');
            $table->string('isbn', 50)->nullable();
            $table->string('publisher_name')->nullable();
            $table->text('blurb')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('chapters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('novel_id')->constrained('novels')->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('chapters')->cascadeOnDelete();
            $table->string('title');
            $table->string('slug');
            $table->longText('content')->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_visible')->default(true);
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['novel_id', 'slug']);
            $table->index(['novel_id', 'sort_order']);
        });

        Schema::create('characters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('novel_id')->constrained('novels')->cascadeOnDelete();
            $table->string('name');
            $table->string('role', 100)->nullable();
            $table->text('description')->nullable();
            $table->text('arc')->nullable();
            $table->timestamps();
            $table->index(['novel_id', 'role']);
        });

        Schema::create('inspirations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('novel_id')->constrained('novels')->cascadeOnDelete();
            $table->enum('category', ['real_life', 'works']);
            $table->string('title');
            $table->text('reference_details')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['novel_id', 'category']);
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('novel_id')->constrained('novels')->cascadeOnDelete();
            $table->string('name');
            $table->string('category', 100)->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
            $table->index(['novel_id', 'category']);
        });

        Schema::create('novel_metadata', function (Blueprint $table) {
            $table->id();
            $table->foreignId('novel_id')->constrained('novels')->cascadeOnDelete();
            $table->string('meta_key');
            $table->text('meta_value')->nullable();
            $table->timestamps();
            $table->unique(['novel_id', 'meta_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('novel_metadata');
        Schema::dropIfExists('settings');
        Schema::dropIfExists('inspirations');
        Schema::dropIfExists('characters');
        Schema::dropIfExists('chapters');
        Schema::dropIfExists('novels');
        Schema::dropIfExists('franchises');
    }
};
