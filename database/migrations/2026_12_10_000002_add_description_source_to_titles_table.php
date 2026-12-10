<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('titles', function (Blueprint $table) {
            // "tmdb" or "anilist": credited under the synopsis (TMDB's terms require it).
            $table->string('description_source', 20)->nullable();
        });

        // Synopses fetched before this have an unknown source: look them up again on the next view.
        DB::table('titles')->whereNotNull('description')->update(['description_checked_at' => null]);
    }

    public function down(): void
    {
        Schema::table('titles', function (Blueprint $table) {
            $table->dropColumn('description_source');
        });
    }
};
