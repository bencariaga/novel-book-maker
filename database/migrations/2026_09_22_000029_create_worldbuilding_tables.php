<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('species', function (Blueprint $table) {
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

        Schema::create('cultures', function (Blueprint $table) {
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

        Schema::create('languages', function (Blueprint $table) {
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

        Schema::create('religions', function (Blueprint $table) {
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

        Schema::create('organizations', function (Blueprint $table) {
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

        Schema::create('items', function (Blueprint $table) {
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

        Schema::create('events', function (Blueprint $table) {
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

        Schema::create('technologies', function (Blueprint $table) {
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

        Schema::create('magic_systems', function (Blueprint $table) {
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

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('franchise_id')->constrained()->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('settings')->nullOnDelete();
            $table->string('name');
            $table->string('slug')->nullable();
            $table->string('setting_type')->default('Other');
            $table->text('summary')->nullable();
            $table->longText('description')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['franchise_id', 'slug']);
            $table->index(['franchise_id', 'parent_id']);
        });

        Schema::create('setting_attributes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('setting_id')->constrained()->cascadeOnDelete();
            $table->string('attribute_name');
            $table->text('attribute_value')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();

            $table->index(['setting_id', 'attribute_name']);
        });

        Schema::create('novel_settings', function (Blueprint $table) {
            $table->foreignId('novel_id')->constrained()->cascadeOnDelete();
            $table->foreignId('setting_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->primary(['novel_id', 'setting_id']);
            $table->index('setting_id');
        });

        Schema::create('setting_cultures', function (Blueprint $table) {
            $table->foreignId('setting_id')->constrained()->cascadeOnDelete();
            $table->foreignId('culture_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->primary(['setting_id', 'culture_id']);
            $table->index('culture_id');
        });

        Schema::create('character_cultures', function (Blueprint $table) {
            $table->foreignId('character_id')->constrained()->cascadeOnDelete();
            $table->foreignId('culture_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->primary(['character_id', 'culture_id']);
            $table->index('culture_id');
        });

        Schema::create('character_languages', function (Blueprint $table) {
            $table->foreignId('character_id')->constrained()->cascadeOnDelete();
            $table->foreignId('language_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->primary(['character_id', 'language_id']);
            $table->index('language_id');
        });

        Schema::create('character_religions', function (Blueprint $table) {
            $table->foreignId('character_id')->constrained()->cascadeOnDelete();
            $table->foreignId('religion_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->primary(['character_id', 'religion_id']);
            $table->index('religion_id');
        });

        Schema::create('character_organizations', function (Blueprint $table) {
            $table->foreignId('character_id')->constrained()->cascadeOnDelete();
            $table->foreignId('organization_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->primary(['character_id', 'organization_id']);
            $table->index('organization_id');
        });

        Schema::create('character_items', function (Blueprint $table) {
            $table->foreignId('character_id')->constrained()->cascadeOnDelete();
            $table->foreignId('item_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->primary(['character_id', 'item_id']);
            $table->index('item_id');
        });

        Schema::create('event_characters', function (Blueprint $table) {
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('character_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->primary(['event_id', 'character_id']);
            $table->index('character_id');
        });

        Schema::create('event_locations', function (Blueprint $table) {
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('setting_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->primary(['event_id', 'setting_id']);
            $table->index('setting_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_locations');
        Schema::dropIfExists('event_characters');
        Schema::dropIfExists('character_items');
        Schema::dropIfExists('character_organizations');
        Schema::dropIfExists('character_religions');
        Schema::dropIfExists('character_languages');
        Schema::dropIfExists('character_cultures');
        Schema::dropIfExists('setting_cultures');
        Schema::dropIfExists('novel_settings');
        Schema::dropIfExists('setting_attributes');
        Schema::dropIfExists('settings');
        Schema::dropIfExists('magic_systems');
        Schema::dropIfExists('technologies');
        Schema::dropIfExists('events');
        Schema::dropIfExists('items');
        Schema::dropIfExists('organizations');
        Schema::dropIfExists('religions');
        Schema::dropIfExists('languages');
        Schema::dropIfExists('cultures');
        Schema::dropIfExists('species');
    }
};
