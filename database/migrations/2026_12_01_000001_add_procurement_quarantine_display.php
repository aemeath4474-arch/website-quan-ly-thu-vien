<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('books', 'barcode')) {
            Schema::table('books', function (Blueprint $table) {
                $table->string('barcode', 80)->nullable()->unique()->after('isbn');
            });
        }
        if (!Schema::hasColumn('inventory_stocks', 'damaged_quantity')) {
            Schema::table('inventory_stocks', function (Blueprint $table) {
                $table->unsignedInteger('damaged_quantity')->default(0)->after('available_quantity');
            });
        }

        if (!Schema::hasTable('suppliers')) {
            Schema::create('suppliers', function (Blueprint $table) {
                $table->id();
                $table->string('code', 30)->unique();
                $table->string('name', 180);
                $table->string('contact_name', 150)->nullable();
                $table->string('phone', 30)->nullable();
                $table->string('email', 180)->nullable();
                $table->text('address')->nullable();
                $table->text('note')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('inventory_receipts')) {
            Schema::create('inventory_receipts', function (Blueprint $table) {
                $table->id();
                $table->string('receipt_code', 40)->unique();
                $table->foreignId('supplier_id')->nullable()->constrained('suppliers')->nullOnDelete();
                $table->foreignId('inventory_location_id')->constrained('inventory_locations')->restrictOnDelete();
                $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('inventory_document_id')->nullable()->constrained('inventory_documents')->nullOnDelete();
                $table->enum('status', ['draft', 'pending', 'approved', 'rejected', 'cancelled'])->default('draft');
                $table->string('supplier_reference', 100)->nullable();
                $table->text('note')->nullable();
                $table->timestamp('submitted_at')->nullable();
                $table->timestamp('approved_at')->nullable();
                $table->text('rejection_reason')->nullable();
                $table->timestamps();
                $table->index(['status', 'created_at']);
            });
            Schema::create('inventory_receipt_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('inventory_receipt_id')->constrained('inventory_receipts')->cascadeOnDelete();
                $table->foreignId('book_id')->constrained('books')->restrictOnDelete();
                $table->unsignedInteger('quantity');
                $table->decimal('unit_cost', 14, 2)->default(0);
                $table->timestamps();
                $table->unique(['inventory_receipt_id', 'book_id']);
            });
        }

        if (!Schema::hasTable('inventory_repairs')) {
            Schema::create('inventory_repairs', function (Blueprint $table) {
                $table->id();
                $table->string('repair_code', 40)->unique();
                $table->foreignId('inventory_location_id')->constrained('inventory_locations')->restrictOnDelete();
                $table->foreignId('book_id')->constrained('books')->restrictOnDelete();
                $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
                $table->foreignId('completed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->unsignedInteger('quantity');
                $table->enum('status', ['pending', 'completed', 'written_off', 'cancelled'])->default('pending');
                $table->decimal('repair_cost', 14, 2)->default(0);
                $table->text('issue_description')->nullable();
                $table->text('resolution_note')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->timestamps();
                $table->index(['status', 'created_at']);
            });
        }

        if (!Schema::hasTable('display_allocations')) {
            Schema::create('display_allocations', function (Blueprint $table) {
                $table->id();
                $table->string('allocation_code', 40)->unique();
                $table->foreignId('inventory_location_id')->constrained('inventory_locations')->restrictOnDelete();
                $table->foreignId('book_id')->constrained('books')->restrictOnDelete();
                $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
                $table->foreignId('released_by')->nullable()->constrained('users')->nullOnDelete();
                $table->unsignedInteger('quantity');
                $table->enum('status', ['active', 'released'])->default('active');
                $table->string('display_area', 120)->nullable();
                $table->timestamp('released_at')->nullable();
                $table->timestamps();
                $table->index(['book_id', 'status']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('display_allocations');
        Schema::dropIfExists('inventory_repairs');
        Schema::dropIfExists('inventory_receipt_items');
        Schema::dropIfExists('inventory_receipts');
        Schema::dropIfExists('suppliers');
        if (Schema::hasColumn('inventory_stocks', 'damaged_quantity')) {
            Schema::table('inventory_stocks', fn (Blueprint $table) => $table->dropColumn('damaged_quantity'));
        }
        if (Schema::hasColumn('books', 'barcode')) {
            Schema::table('books', fn (Blueprint $table) => $table->dropUnique(['barcode']));
            Schema::table('books', fn (Blueprint $table) => $table->dropColumn('barcode'));
        }
    }
};
