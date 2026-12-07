<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class PurchaseOrderItem extends Model {
 protected $fillable=['purchase_order_id','book_id','quantity','received_quantity','unit_cost'];
 protected function casts():array{return ['unit_cost'=>'decimal:2'];}
 public function order():BelongsTo{return $this->belongsTo(PurchaseOrder::class,'purchase_order_id');}
 public function book():BelongsTo{return $this->belongsTo(Book::class);}
}