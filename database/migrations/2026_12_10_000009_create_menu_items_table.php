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
        Schema::create('menu_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('menu_items', indexName: 'fk_menu_items_parent_id')->cascadeOnDelete();
            $table->enum('location', ['main', 'footer']);
            $table->string('label', 100);
            $table->string('url');
            $table->integer('sort_order')->default(0);
            $table->boolean('is_visible')->default(true);

            $table->index(['location', 'sort_order'], 'ix_menu_items_location_sort_order');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('menu_items');
    }
};
