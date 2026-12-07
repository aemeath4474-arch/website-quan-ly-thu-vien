<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class InventoryDocumentItem extends Model {
 protected $fillable=['inventory_document_id','book_id','quantity','quantity_before','quantity_after','available_quantity_before','available_quantity_after','condition'];
 public function document():BelongsTo{return $this->belongsTo(InventoryDocument::class,'inventory_document_id');}
 public function book():BelongsTo{return $this->belongsTo(Book::class);}
}
