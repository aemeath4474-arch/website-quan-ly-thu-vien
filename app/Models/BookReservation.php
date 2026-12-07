<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class BookReservation extends Model {
 protected $fillable=['reservation_code','user_id','book_id','inventory_location_id','quantity','transaction_type','status','requested_at','ready_until','fulfilled_order_id','note','pickup_date','due_date','pickup_time','reservation_cart_id'];
 protected function casts():array{return ['requested_at'=>'datetime','ready_until'=>'datetime','pickup_date'=>'date','due_date'=>'date'];}
 public function user():BelongsTo{return $this->belongsTo(User::class);}
 public function book():BelongsTo{return $this->belongsTo(Book::class);}
 public function fulfilledOrder():BelongsTo{return $this->belongsTo(BorrowOrder::class,'fulfilled_order_id');}
}
