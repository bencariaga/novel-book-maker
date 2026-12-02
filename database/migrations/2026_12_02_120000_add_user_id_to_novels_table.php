<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('novels', static function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('franchise_id')->constrained()->nullOnDelete();
        });

        DB::table('novels')
            ->whereNotNull('franchise_id')
            ->whereNull('user_id')
            ->update([
                'user_id' => DB::raw(
                    '(SELECT user_id FROM franchises WHERE franchises.id = novels.franchise_id)',
                ),
            ]);
    }

    public function down(): void
    {
        Schema::table('novels', static function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
        });
    }
};
