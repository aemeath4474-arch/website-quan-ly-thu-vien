<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class ReservationCartItem extends Model {
    protected $fillable = ['reservation_cart_id','book_id','quantity','transaction_type','pickup_date','due_date','pickup_time'];
    protected function casts(): array { return ['pickup_date'=>'date','due_date'=>'date']; }
    public function cart(): BelongsTo { return $this->belongsTo(ReservationCart::class,'reservation_cart_id'); }
    public function book(): BelongsTo { return $this->belongsTo(Book::class); }
}