<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo,HasMany};
class InventoryDocument extends Model {
 protected $fillable=['document_code','type','status','from_location_id','to_location_id','created_by','reference','note'];
 public function items():HasMany{return $this->hasMany(InventoryDocumentItem::class);}
 public function creator():BelongsTo{return $this->belongsTo(User::class,'created_by');}
 public function fromLocation():BelongsTo{return $this->belongsTo(InventoryLocation::class,'from_location_id');}
 public function toLocation():BelongsTo{return $this->belongsTo(InventoryLocation::class,'to_location_id');}
}
