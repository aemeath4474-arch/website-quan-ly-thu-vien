<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('borrow_orders', function (Blueprint $table) {
            $table->string('shipping_status', 30)->default('not_required')->index();
            $table->string('shipping_carrier', 100)->nullable();
            $table->string('tracking_number', 120)->nullable()->index();
            $table->string('recipient_name', 120)->nullable();
            $table->string('recipient_phone', 30)->nullable();
            $table->text('shipping_address')->nullable();
            $table->decimal('shipping_fee', 12, 2)->default(0);
            $table->timestamp('packed_at')->nullable();
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('received_confirmed_at')->nullable();
            $table->text('shipping_note')->nullable();
        });

        Schema::create('shipping_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('borrow_order_id')->constrained('borrow_orders')->cascadeOnDelete();
            $table->string('status', 30);
            $table->string('title', 150);
            $table->text('description')->nullable();
            $table->string('location', 180)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('occurred_at');
            $table->timestamps();
            $table->index(['borrow_order_id', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shipping_events');
        Schema::table('borrow_orders', function (Blueprint $table) {
            $table->dropColumn([
                'shipping_status', 'shipping_carrier', 'tracking_number', 'recipient_name',
                'recipient_phone', 'shipping_address', 'shipping_fee', 'packed_at',
                'shipped_at', 'delivered_at', 'received_confirmed_at', 'shipping_note',
            ]);
        });
    }
};
