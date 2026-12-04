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
        Schema::create('novels', static function (Blueprint $table) {
            $table->id();
            $table->foreignId('franchise_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->string('slug');
            $table->string('subtitle')->nullable();
            $table->string('novel_type')->default('Original');
            $table->unsignedInteger('series_order')->nullable();
            $table->string('cover_front')->nullable();
            $table->string('cover_back')->nullable();
            $table->string('author_name');
            $table->string('isbn', 50)->nullable();
            $table->string('publisher_name')->nullable();
            $table->text('blurb')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique('slug');
            $table->index('franchise_id');
            $table->index(['franchise_id', 'series_order']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('novels');
    }
};
