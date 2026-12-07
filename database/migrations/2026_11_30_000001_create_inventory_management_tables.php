<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_locations', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 150);
            $table->string('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('inventory_stocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventory_location_id')->constrained('inventory_locations')->cascadeOnDelete();
            $table->foreignId('book_id')->constrained('books')->cascadeOnDelete();
            $table->unsignedInteger('quantity')->default(0);
            $table->timestamps();
            $table->unique(['inventory_location_id', 'book_id']);
        });

        Schema::create('inventory_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('transaction_code', 40)->unique();
            $table->foreignId('inventory_location_id')->constrained('inventory_locations')->restrictOnDelete();
            $table->foreignId('book_id')->constrained('books')->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->enum('type', ['receipt', 'issue']);
            $table->unsignedInteger('quantity');
            $table->unsignedInteger('quantity_before');
            $table->unsignedInteger('quantity_after');
            $table->string('reference', 100)->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
            $table->index(['book_id', 'created_at']);
            $table->index(['inventory_location_id', 'created_at']);
        });

        DB::table('inventory_locations')->insert([
            'code' => 'MAIN',
            'name' => 'Kho chính',
            'description' => 'Vị trí kho mặc định được tạo khi nâng cấp Bookhub.',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $locationId = (int) DB::table('inventory_locations')->where('code', 'MAIN')->value('id');
        DB::table('books')->select(['id', 'total_copies'])->orderBy('id')->chunk(200, function ($books) use ($locationId) {
            $rows = [];
            foreach ($books as $book) {
                $rows[] = [
                    'inventory_location_id' => $locationId,
                    'book_id' => $book->id,
                    'quantity' => (int) $book->total_copies,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
            if ($rows) DB::table('inventory_stocks')->insert($rows);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory_transactions');
        Schema::dropIfExists('inventory_stocks');
        Schema::dropIfExists('inventory_locations');
    }
};
