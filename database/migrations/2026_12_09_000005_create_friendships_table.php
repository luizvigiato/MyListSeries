<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('friendships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('requester_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('addressee_id')->constrained('users')->cascadeOnDelete();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamps();

            // The reversed pair (B→A while A→B exists) is blocked in FriendController.
            $table->unique(['requester_id', 'addressee_id']);
            $table->index('addressee_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('friendships');
    }
};
