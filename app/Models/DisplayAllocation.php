<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class DisplayAllocation extends Model {
    protected $fillable = ['allocation_code','inventory_location_id','book_id','created_by','released_by','quantity','status','display_area','released_at'];
    protected function casts(): array { return ['released_at'=>'datetime']; }
    public function book(): BelongsTo { return $this->belongsTo(Book::class); }
    public function location(): BelongsTo { return $this->belongsTo(InventoryLocation::class,'inventory_location_id'); }
}