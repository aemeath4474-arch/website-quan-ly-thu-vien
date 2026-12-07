<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('reader_profiles', function (Blueprint $table) {
            $table->id(); $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('reader_code', 40)->unique(); $table->string('identity_number', 40)->nullable()->index();
            $table->date('date_of_birth')->nullable(); $table->string('card_status', 20)->default('active');
            $table->date('card_expires_at')->nullable(); $table->text('verification_note')->nullable(); $table->timestamps();
        });
        Schema::create('deposits', function (Blueprint $table) {
            $table->id(); $table->foreignId('order_id')->constrained('borrow_orders')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete(); $table->decimal('amount',12,2);
            $table->decimal('refunded_amount',12,2)->default(0); $table->string('status',20)->default('pending');
            $table->string('payment_reference',120)->nullable(); $table->timestamp('paid_at')->nullable(); $table->timestamp('refunded_at')->nullable(); $table->timestamps();
            $table->index(['order_id','status']);
        });
        Schema::create('fines', function (Blueprint $table) {
            $table->id(); $table->foreignId('order_id')->constrained('borrow_orders')->cascadeOnDelete();
            $table->foreignId('order_item_id')->nullable()->constrained('borrow_order_items')->nullOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete(); $table->string('type',30);
            $table->text('description')->nullable(); $table->decimal('amount',12,2); $table->decimal('paid_amount',12,2)->default(0);
            $table->string('status',20)->default('unpaid'); $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); $table->timestamps();
            $table->index(['user_id','status']);
        });
        Schema::create('refunds', function (Blueprint $table) {
            $table->id(); $table->foreignId('payment_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('deposit_id')->nullable()->constrained()->nullOnDelete(); $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount',12,2); $table->string('reason',500)->nullable(); $table->string('status',20)->default('pending');
            $table->string('provider_reference',120)->nullable(); $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete(); $table->timestamp('processed_at')->nullable(); $table->timestamps();
        });
        Schema::create('payment_transactions', function (Blueprint $table) {
            $table->id(); $table->foreignId('payment_id')->constrained()->cascadeOnDelete();
            $table->string('gateway',30); $table->string('gateway_transaction_id',150)->nullable()->index();
            $table->string('request_reference',100)->unique(); $table->decimal('amount',12,2); $table->string('status',20)->default('initiated');
            $table->json('request_payload')->nullable(); $table->json('response_payload')->nullable(); $table->timestamp('paid_at')->nullable(); $table->timestamps();
        });
        Schema::create('payment_callback_logs', function (Blueprint $table) {
            $table->id(); $table->string('gateway',30); $table->string('request_reference',100)->nullable()->index();
            $table->boolean('signature_valid')->default(false); $table->boolean('processed')->default(false); $table->json('payload')->nullable(); $table->text('processing_message')->nullable(); $table->timestamps();
        });
        Schema::create('delivery_evidences', function (Blueprint $table) {
            $table->id(); $table->foreignId('borrow_order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete(); $table->string('kind',30);
            $table->string('file_path',500); $table->string('description',500)->nullable(); $table->timestamps();
        });
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id(); $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action',100); $table->string('subject_type',150)->nullable(); $table->unsignedBigInteger('subject_id')->nullable();
            $table->json('before_data')->nullable(); $table->json('after_data')->nullable(); $table->string('ip_address',45)->nullable();
            $table->text('user_agent')->nullable(); $table->timestamps(); $table->index(['subject_type','subject_id']);
        });
        Schema::create('api_access_tokens', function (Blueprint $table) {
            $table->id(); $table->foreignId('user_id')->constrained()->cascadeOnDelete(); $table->string('name',100);
            $table->char('token_hash',64)->unique(); $table->json('abilities')->nullable(); $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable(); $table->timestamps();
        });
        Schema::create('wallet_accounts', function (Blueprint $table) {
            $table->id(); $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->decimal('balance',12,2)->default(0); $table->string('status',20)->default('active'); $table->timestamps();
        });
        Schema::create('wallet_transactions', function (Blueprint $table) {
            $table->id(); $table->foreignId('wallet_account_id')->constrained()->cascadeOnDelete();
            $table->string('type',20); $table->decimal('amount',12,2); $table->decimal('balance_after',12,2);
            $table->string('reference',120)->unique(); $table->string('description',500)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete(); $table->timestamps();
        });
        Schema::create('roles', function (Blueprint $table) { $table->id(); $table->string('name',60)->unique(); $table->string('label',120); $table->timestamps(); });
        Schema::create('permissions', function (Blueprint $table) { $table->id(); $table->string('name',100)->unique(); $table->string('label',150); $table->timestamps(); });
        Schema::create('permission_role', function (Blueprint $table) {
            $table->foreignId('role_id')->constrained()->cascadeOnDelete(); $table->foreignId('permission_id')->constrained()->cascadeOnDelete();
            $table->primary(['role_id','permission_id']);
        });
        Schema::create('role_user', function (Blueprint $table) {
            $table->foreignId('role_id')->constrained()->cascadeOnDelete(); $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->primary(['role_id','user_id']);
        });
        Schema::table('borrow_orders', function (Blueprint $table) {
            $table->string('return_tracking_number',120)->nullable()->index();
            $table->timestamp('return_requested_at')->nullable();
            $table->timestamp('return_shipped_at')->nullable();
            $table->timestamp('return_received_at')->nullable();
        });
        Schema::table('payments', function (Blueprint $table) {
            $table->string('gateway',30)->nullable()->after('payment_method');
            $table->string('gateway_reference',120)->nullable()->index()->after('transaction_code');
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) { $table->dropColumn(['gateway','gateway_reference']); });
        Schema::table('borrow_orders', function (Blueprint $table) { $table->dropColumn(['return_tracking_number','return_requested_at','return_shipped_at','return_received_at']); });
        foreach (['role_user','permission_role','permissions','roles','api_access_tokens','wallet_transactions','wallet_accounts','audit_logs','delivery_evidences','payment_callback_logs','payment_transactions','refunds','fines','deposits','reader_profiles'] as $table) Schema::dropIfExists($table);
    }
};
