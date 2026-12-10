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
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('categories', indexName: 'fk_products_category_id')->restrictOnDelete();
            $table->string('code', 50)->unique('uq_products_code');
            $table->string('name', 200);
            $table->string('slug', 190)->unique('uq_products_slug');
            $table->string('short_description', 500)->nullable();
            $table->mediumText('description')->nullable();
            $table->enum('status', ['draft', 'published', 'hidden'])->default('draft');
            $table->dateTime('published_at')->nullable();
            $table->string('meta_title')->nullable();
            $table->string('meta_description', 320)->nullable();
            $table->foreignId('og_media_id')->nullable()->constrained('media', indexName: 'fk_products_og_media_id')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();

            $table->index(['category_id', 'status', 'published_at'], 'ix_products_category_id_status_published_at');
            $table->index(['status', 'published_at'], 'ix_products_status_published_at');

            // SQLite không hỗ trợ FULLTEXT.
            if (Schema::getConnection()->getDriverName() !== 'sqlite') {
                $table->fullText(['name', 'short_description'], 'ft_products');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
