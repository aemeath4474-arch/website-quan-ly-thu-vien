<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo,HasMany};
class InventoryReceipt extends Model {
    protected $fillable = ['receipt_code','supplier_id','purchase_order_id','inventory_location_id','created_by','approved_by','inventory_document_id','status','supplier_reference','note','submitted_at','approved_at','rejection_reason'];
    protected function casts(): array { return ['submitted_at'=>'datetime','approved_at'=>'datetime']; }
    public function supplier(): BelongsTo { return $this->belongsTo(Supplier::class); }
    public function purchaseOrder(): BelongsTo { return $this->belongsTo(PurchaseOrder::class); }
    public function location(): BelongsTo { return $this->belongsTo(InventoryLocation::class,'inventory_location_id'); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class,'created_by'); }
    public function approver(): BelongsTo { return $this->belongsTo(User::class,'approved_by'); }
    public function items(): HasMany { return $this->hasMany(InventoryReceiptItem::class); }
}