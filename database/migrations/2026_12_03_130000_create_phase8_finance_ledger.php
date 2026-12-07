<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('financial_ledger_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('order_id')->nullable()->constrained('borrow_orders')->nullOnDelete();
            $table->string('entry_type', 40);
            $table->string('direction', 10); // in | out
            $table->decimal('amount', 12, 2);
            $table->string('source_type', 80)->nullable();
            $table->unsignedBigInteger('source_id')->nullable();
            $table->string('reference', 140)->unique();
            $table->string('payment_method', 30)->nullable();
            $table->string('description', 500)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('occurred_at')->useCurrent();
            $table->timestamps();
            $table->index(['entry_type', 'direction', 'occurred_at']);
            $table->index(['user_id', 'occurred_at']);
            $table->index(['order_id', 'occurred_at']);
            $table->index(['source_type', 'source_id']);
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->decimal('refunded_amount', 12, 2)->default(0)->after('amount');
        });
        Schema::table('refunds', function (Blueprint $table) {
            $table->string('payout_method', 30)->nullable()->after('provider_reference');
            $table->text('processing_note')->nullable()->after('payout_method');
        });
    }

    public function down(): void
    {
        Schema::table('refunds', function (Blueprint $table) {
            $table->dropColumn(['payout_method', 'processing_note']);
        });
        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn('refunded_amount');
        });
        Schema::dropIfExists('financial_ledger_entries');
    }
};
