<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('authors', function (Blueprint $table) {
            $table->id();
            // Optional link to a staff login (a writer's own articles, NP2). Unique: one profile per user.
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('name', 120);
            $table->string('name_2nd', 120)->nullable();
            $table->string('slug', 140)->unique();
            $table->string('title', 120)->nullable();
            $table->string('title_2nd', 120)->nullable();
            $table->text('bio')->nullable();
            $table->text('bio_2nd')->nullable();
            $table->string('image')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('authors');
    }
};
