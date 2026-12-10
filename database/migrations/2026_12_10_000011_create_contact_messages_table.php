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
        Schema::create('contact_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->nullable()->constrained('products', indexName: 'fk_contact_messages_product_id')->nullOnDelete();
            $table->string('full_name', 100);
            $table->string('phone', 20);
            $table->text('content');
            $table->string('source_url')->nullable();
            $table->enum('status', ['new', 'handled', 'spam'])->default('new');
            $table->dateTime('consented_at')->nullable();
            $table->dateTime('notified_at')->nullable();
            $table->dateTime('handled_at')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['status', 'created_at'], 'ix_contact_messages_status_created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('contact_messages');
    }
};
