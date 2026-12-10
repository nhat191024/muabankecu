<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->nullable()->constrained('categories', indexName: 'fk_posts_category_id')->restrictOnDelete();
            $table->foreignId('author_id')->nullable()->constrained('users', indexName: 'fk_posts_author_id')->nullOnDelete();
            $table->string('title', 200);
            $table->string('slug', 190)->unique('uq_posts_slug');
            $table->string('excerpt', 500)->nullable();
            $table->mediumText('content')->nullable();
            $table->foreignId('cover_media_id')->nullable()->constrained('media', indexName: 'fk_posts_cover_media_id')->nullOnDelete();
            $table->enum('status', ['draft', 'published', 'hidden'])->default('draft');
            $table->dateTime('published_at')->nullable();
            $table->string('meta_title')->nullable();
            $table->string('meta_description', 320)->nullable();
            $table->foreignId('og_media_id')->nullable()->constrained('media', indexName: 'fk_posts_og_media_id')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();

            $table->index(['status', 'published_at'], 'ix_posts_status_published_at');
            $table->index(['category_id', 'status', 'published_at'], 'ix_posts_category_id_status_published_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('posts');
    }
};
