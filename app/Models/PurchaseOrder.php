<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo,HasMany};
class PurchaseOrder extends Model {
 protected $fillable=['order_code','supplier_id','created_by','approved_by','status','expected_date','supplier_reference','note','submitted_at','approved_at'];
 protected function casts():array{return ['expected_date'=>'date','submitted_at'=>'datetime','approved_at'=>'datetime'];}
 public function supplier():BelongsTo{return $this->belongsTo(Supplier::class);}
 public function items():HasMany{return $this->hasMany(PurchaseOrderItem::class);}
}