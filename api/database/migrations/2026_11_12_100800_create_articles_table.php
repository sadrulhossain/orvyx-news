<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('articles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('author_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->string('title_2nd')->nullable();
            $table->string('slug', 150)->unique();
            $table->text('summary')->nullable();
            $table->text('summary_2nd')->nullable();
            $table->longText('body')->nullable();
            $table->longText('body_2nd')->nullable();
            $table->string('image')->nullable();
            $table->string('image_caption')->nullable();
            $table->string('image_caption_2nd')->nullable();
            // draft | in_review | published | scheduled (see App\Enums\ArticleStatus)
            $table->string('status', 20)->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_breaking')->default(false);
            $table->unsignedBigInteger('view_count')->default(0);
            $table->string('seo_title')->nullable();
            $table->string('seo_title_2nd')->nullable();
            $table->string('seo_description', 320)->nullable();
            $table->string('seo_description_2nd', 320)->nullable();
            $table->timestamps();

            $table->index(['status', 'published_at']);
            $table->index(['is_featured', 'published_at']);
            $table->index(['is_breaking', 'published_at']);
            $table->index('view_count');
            $table->fullText(['title', 'summary', 'body'], 'articles_search_first');
            $table->fullText(['title_2nd', 'summary_2nd', 'body_2nd'], 'articles_search_second');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('articles');
    }
};
