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
        Schema::create('post_products', function (Blueprint $table) {
            $table->foreignId('post_id')->constrained('posts', indexName: 'fk_post_products_post_id')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products', indexName: 'fk_post_products_product_id')->cascadeOnDelete();
            $table->integer('sort_order')->default(0);

            $table->primary(['post_id', 'product_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('post_products');
    }
};
