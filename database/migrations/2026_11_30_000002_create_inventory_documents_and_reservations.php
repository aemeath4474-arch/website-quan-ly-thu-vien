<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('inventory_documents', function (Blueprint $table) {
            $table->id();
            $table->string('document_code', 40)->unique();
            $table->enum('type', ['receipt', 'issue', 'transfer', 'stocktake', 'writeoff']);
            $table->enum('status', ['completed', 'cancelled'])->default('completed');
            $table->foreignId('from_location_id')->nullable()->constrained('inventory_locations')->restrictOnDelete();
            $table->foreignId('to_location_id')->nullable()->constrained('inventory_locations')->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('reference', 100)->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
            $table->index(['type', 'created_at']);
        });
        Schema::create('inventory_document_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventory_document_id')->constrained('inventory_documents')->cascadeOnDelete();
            $table->foreignId('book_id')->constrained('books')->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->unsignedInteger('quantity_before')->default(0);
            $table->unsignedInteger('quantity_after')->default(0);
            $table->string('condition', 30)->nullable();
            $table->timestamps();
        });
        Schema::create('book_reservations', function (Blueprint $table) {
            $table->id();
            $table->string('reservation_code', 40)->unique();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('book_id')->constrained('books')->restrictOnDelete();
            $table->unsignedInteger('quantity')->default(1);
            $table->enum('status', ['queued', 'ready', 'fulfilled', 'cancelled', 'expired'])->default('queued');
            $table->timestamp('requested_at');
            $table->timestamp('ready_until')->nullable();
            $table->foreignId('fulfilled_order_id')->nullable()->constrained('borrow_orders')->nullOnDelete();
            $table->text('note')->nullable();
            $table->timestamps();
            $table->index(['book_id', 'status', 'requested_at']);
            $table->index(['user_id', 'status']);
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('book_reservations');
        Schema::dropIfExists('inventory_document_items');
        Schema::dropIfExists('inventory_documents');
    }
};
