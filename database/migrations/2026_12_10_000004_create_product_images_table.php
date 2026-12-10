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
        Schema::create('product_images', function (Blueprint $table) {
            $table->foreignId('product_id')->constrained('products', indexName: 'fk_product_images_product_id')->cascadeOnDelete();
            $table->foreignId('media_id')->constrained('media', indexName: 'fk_product_images_media_id')->restrictOnDelete();
            $table->integer('sort_order')->default(0);

            $table->primary(['product_id', 'media_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_images');
    }
};
