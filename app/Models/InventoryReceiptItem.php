<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class InventoryReceiptItem extends Model {
    protected $fillable = ['inventory_receipt_id','book_id','quantity','unit_cost'];
    protected function casts(): array { return ['unit_cost'=>'decimal:2']; }
    public function receipt(): BelongsTo { return $this->belongsTo(InventoryReceipt::class,'inventory_receipt_id'); }
    public function book(): BelongsTo { return $this->belongsTo(Book::class); }
}