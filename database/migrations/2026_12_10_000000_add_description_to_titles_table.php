<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('titles', function (Blueprint $table) {
            // Synopsis shared by everyone with this title, fetched in the background.
            $table->text('description')->nullable();
            // Set once looked up, found or not, so the lookup isn't repeated for every new series.
            $table->timestamp('description_checked_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('titles', function (Blueprint $table) {
            $table->dropColumn(['description', 'description_checked_at']);
        });
    }
};
