<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('reservation_carts')) {
            Schema::create('reservation_carts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
                $table->enum('status', ['active', 'checked_out'])->default('active');
                $table->timestamps();
            });
            Schema::create('reservation_cart_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('reservation_cart_id')->constrained('reservation_carts')->cascadeOnDelete();
                $table->foreignId('book_id')->constrained('books')->restrictOnDelete();
                $table->unsignedInteger('quantity')->default(1);
                $table->date('pickup_date');
                $table->date('due_date');
                $table->time('pickup_time')->nullable();
                $table->timestamps();
                $table->unique(['reservation_cart_id', 'book_id']);
            });
        }
        foreach (['pickup_date', 'due_date'] as $column) {
            if (!Schema::hasColumn('book_reservations', $column)) {
                Schema::table('book_reservations', function (Blueprint $table) use ($column) {
                    $table->date($column)->nullable();
                });
            }
        }
        if (!Schema::hasColumn('book_reservations', 'pickup_time')) {
            Schema::table('book_reservations', fn (Blueprint $table) => $table->time('pickup_time')->nullable());
        }
        if (!Schema::hasColumn('book_reservations', 'reservation_cart_id')) {
            Schema::table('book_reservations', fn (Blueprint $table) => $table->foreignId('reservation_cart_id')->nullable()->constrained('reservation_carts')->nullOnDelete());
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('book_reservations', 'reservation_cart_id')) {
            Schema::table('book_reservations', fn (Blueprint $table) => $table->dropConstrainedForeignId('reservation_cart_id'));
        }
        foreach (['pickup_time', 'pickup_date', 'due_date'] as $column) {
            if (Schema::hasColumn('book_reservations', $column)) {
                Schema::table('book_reservations', fn (Blueprint $table) => $table->dropColumn($column));
            }
        }
        Schema::dropIfExists('reservation_cart_items');
        Schema::dropIfExists('reservation_carts');
    }
};
