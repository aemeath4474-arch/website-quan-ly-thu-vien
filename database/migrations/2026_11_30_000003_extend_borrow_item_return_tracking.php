<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('borrow_order_items', function (Blueprint $table) {
            $table->string('return_condition', 20)->nullable()->after('returned_date');
            $table->foreignId('inventory_location_id')->nullable()->after('book_id')->constrained('inventory_locations')->nullOnDelete();
            $table->decimal('damage_fee', 12, 2)->default(0)->after('late_fee');
        });

        // Các khoản mượn đang lưu hành trước khi có quản lý vị trí kho được gán về MAIN.
        $mainLocationId = DB::table('inventory_locations')->where('code', 'MAIN')->value('id');
        if ($mainLocationId) {
            DB::table('borrow_order_items')
                ->whereNull('returned_date')
                ->whereIn('status', ['borrowing', 'approved', 'overdue'])
                ->update(['inventory_location_id' => $mainLocationId]);
        }
    }

    public function down(): void
    {
        Schema::table('borrow_order_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('inventory_location_id');
            $table->dropColumn(['return_condition', 'damage_fee']);
        });
    }
};
