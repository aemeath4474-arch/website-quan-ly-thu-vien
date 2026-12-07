<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        if (!Schema::hasTable('purchase_orders')) {
            Schema::create('purchase_orders', function (Blueprint $table) {
                $table->id();
                $table->string('order_code',40)->unique();
                $table->foreignId('supplier_id')->constrained('suppliers')->restrictOnDelete();
                $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->enum('status',['draft','submitted','approved','partially_received','received','cancelled'])->default('draft');
                $table->date('expected_date')->nullable();
                $table->string('supplier_reference',100)->nullable();
                $table->text('note')->nullable();
                $table->timestamp('submitted_at')->nullable();
                $table->timestamp('approved_at')->nullable();
                $table->timestamps();
                $table->index(['supplier_id','status']);
            });
            Schema::create('purchase_order_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('purchase_order_id')->constrained('purchase_orders')->cascadeOnDelete();
                $table->foreignId('book_id')->constrained('books')->restrictOnDelete();
                $table->unsignedInteger('quantity');
                $table->unsignedInteger('received_quantity')->default(0);
                $table->decimal('unit_cost',14,2)->default(0);
                $table->timestamps();
                $table->unique(['purchase_order_id','book_id']);
            });
        }
        if (!Schema::hasColumn('inventory_receipts','purchase_order_id')) {
            Schema::table('inventory_receipts', function (Blueprint $table) {
                $table->foreignId('purchase_order_id')->nullable()->after('supplier_id')->constrained('purchase_orders')->nullOnDelete();
            });
        }
    }
    public function down(): void {
        if (Schema::hasColumn('inventory_receipts','purchase_order_id')) {
            Schema::table('inventory_receipts', fn(Blueprint $table)=>$table->dropConstrainedForeignId('purchase_order_id'));
        }
        Schema::dropIfExists('purchase_order_items');
        Schema::dropIfExists('purchase_orders');
    }
};
