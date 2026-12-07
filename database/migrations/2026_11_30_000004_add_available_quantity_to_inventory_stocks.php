<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {
  Schema::table('inventory_stocks',function(Blueprint $table){$table->unsignedInteger('available_quantity')->default(0)->after('quantity');});
  DB::table('books')->select(['id','available_copies'])->orderBy('id')->chunk(200,function($books){foreach($books as $book){$remaining=(int)$book->available_copies;$stocks=DB::table('inventory_stocks')->where('book_id',$book->id)->orderBy('inventory_location_id')->get();foreach($stocks as $stock){$available=min((int)$stock->quantity,$remaining);DB::table('inventory_stocks')->where('id',$stock->id)->update(['available_quantity'=>$available]);$remaining-=$available;}}});
  Schema::table('book_reservations',function(Blueprint $table){$table->foreignId('inventory_location_id')->nullable()->after('book_id')->constrained('inventory_locations')->nullOnDelete();});
 }
 public function down():void {
  Schema::table('book_reservations',function(Blueprint $table){$table->dropConstrainedForeignId('inventory_location_id');});
  Schema::table('inventory_stocks',function(Blueprint $table){$table->dropColumn('available_quantity');});
 }
};
