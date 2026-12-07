<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
class BorrowOrder extends Model {
    protected $fillable = ['user_id','order_code','transaction_type','order_date','status','total_amount','note','approved_at','returned_at','shipping_status','shipping_carrier','tracking_number','recipient_name','recipient_phone','shipping_address','shipping_fee','packed_at','shipped_at','delivered_at','received_confirmed_at','shipping_note','return_tracking_number','return_requested_at','return_shipped_at','return_received_at'];
    protected function casts(): array { return ['order_date'=>'datetime','approved_at'=>'datetime','returned_at'=>'datetime','total_amount'=>'decimal:2','shipping_fee'=>'decimal:2','packed_at'=>'datetime','shipped_at'=>'datetime','delivered_at'=>'datetime','received_confirmed_at'=>'datetime','return_requested_at'=>'datetime','return_shipped_at'=>'datetime','return_received_at'=>'datetime']; }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function items(): HasMany { return $this->hasMany(BorrowOrderItem::class, 'order_id'); }
    public function payments(): HasMany { return $this->hasMany(Payment::class, 'order_id'); }
   public function deliveryEvidences(): HasMany
{
    return $this->hasMany(
        DeliveryEvidence::class,
        'borrow_order_id'
    );
}
    public function shippingEvents(): HasMany { return $this->hasMany(ShippingEvent::class, 'borrow_order_id')->orderBy('occurred_at'); }
}
