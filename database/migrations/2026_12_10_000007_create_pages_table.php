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
        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->enum('type', ['system', 'static', 'area']);
            $table->string('title', 200);
            $table->string('slug', 190)->unique('uq_pages_slug');
            $table->mediumText('content')->nullable();
            $table->string('area_name', 100)->nullable();
            $table->foreignId('cover_media_id')->nullable()->constrained('media', indexName: 'fk_pages_cover_media_id')->nullOnDelete();
            $table->enum('status', ['draft', 'published', 'hidden'])->default('draft');
            $table->string('meta_title')->nullable();
            $table->string('meta_description', 320)->nullable();
            $table->foreignId('og_media_id')->nullable()->constrained('media', indexName: 'fk_pages_og_media_id')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pages');
    }
};
