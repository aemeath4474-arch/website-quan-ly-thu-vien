<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('inventory_transactions', function (Blueprint $table) {
            $table->unsignedInteger('available_quantity_before')->nullable()->after('quantity_after');
            $table->unsignedInteger('available_quantity_after')->nullable()->after('available_quantity_before');
        });

        Schema::table('inventory_document_items', function (Blueprint $table) {
            $table->unsignedInteger('available_quantity_before')->nullable()->after('quantity_after');
            $table->unsignedInteger('available_quantity_after')->nullable()->after('available_quantity_before');
        });
    }

    public function down(): void
    {
        Schema::table('inventory_document_items', function (Blueprint $table) {
            $table->dropColumn(['available_quantity_before', 'available_quantity_after']);
        });
        Schema::table('inventory_transactions', function (Blueprint $table) {
            $table->dropColumn(['available_quantity_before', 'available_quantity_after']);
        });
    }
};
