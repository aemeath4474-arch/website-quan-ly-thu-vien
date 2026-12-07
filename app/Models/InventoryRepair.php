<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class InventoryRepair extends Model {
    protected $fillable = ['repair_code','inventory_location_id','book_id','created_by','completed_by','quantity','status','repair_cost','issue_description','resolution_note','completed_at'];
    protected function casts(): array { return ['repair_cost'=>'decimal:2','completed_at'=>'datetime']; }
    public function book(): BelongsTo { return $this->belongsTo(Book::class); }
    public function location(): BelongsTo { return $this->belongsTo(InventoryLocation::class,'inventory_location_id'); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class,'created_by'); }
}