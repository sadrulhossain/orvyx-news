<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row per article placed in a named homepage slot; `position` orders the slot (1 = first).
        Schema::create('homepage_slots', function (Blueprint $table) {
            $table->id();
            $table->string('slot', 30);
            $table->unsignedSmallInteger('position');
            $table->foreignId('article_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['slot', 'position']);
            $table->unique(['slot', 'article_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('homepage_slots');
    }
};
