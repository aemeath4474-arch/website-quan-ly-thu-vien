<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        if (!Schema::hasColumn('reservation_cart_items','transaction_type')) {
            Schema::table('reservation_cart_items', function (Blueprint $table) {
                $table->string('transaction_type',12)->default('borrow')->after('quantity');
            });
        }
        if (!Schema::hasColumn('book_reservations','transaction_type')) {
            Schema::table('book_reservations', function (Blueprint $table) {
                $table->string('transaction_type',12)->default('borrow')->after('quantity');
            });
        }
    }
    public function down(): void {
        if (Schema::hasColumn('book_reservations','transaction_type')) Schema::table('book_reservations',fn(Blueprint $table)=>$table->dropColumn('transaction_type'));
        if (Schema::hasColumn('reservation_cart_items','transaction_type')) Schema::table('reservation_cart_items',fn(Blueprint $table)=>$table->dropColumn('transaction_type'));
    }
};
