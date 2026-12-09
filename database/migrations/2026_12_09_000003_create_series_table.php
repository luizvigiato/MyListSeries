<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('series', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('title_id')->constrained()->restrictOnDelete();
            $table->string('stream', 50)->nullable();
            $table->unsignedSmallInteger('season')->default(1);
            $table->unsignedSmallInteger('episode')->default(0);
            $table->string('cover')->nullable();
            $table->unsignedTinyInteger('rating')->nullable();
            $table->text('comment')->nullable();
            $table->boolean('is_public')->default(false);
            $table->timestamps();

            $table->unique(['user_id', 'title_id']);
            $table->index(['user_id', 'updated_at']);
            $table->index(['user_id', 'is_public']);
            $table->index(['title_id', 'is_public']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('series');
    }
};
