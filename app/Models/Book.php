<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
class Book extends Model {
    protected $fillable = ['category_id','title','isbn','barcode','publisher','publication_year','description','cover_image','price','rental_price','total_copies','available_copies','status'];

    protected static function booted(): void
    {
        static::created(function (Book $book): void {
            if (!\Illuminate\Support\Facades\Schema::hasTable('inventory_locations')) return;
            $main = InventoryLocation::where('code', 'MAIN')->first();
            if (!$main) return;
            InventoryStock::firstOrCreate(
                ['inventory_location_id' => $main->id, 'book_id' => $book->id],
                ['quantity' => (int) $book->total_copies, 'available_quantity' => (int) $book->available_copies]
            );
        });
    }

    protected function casts(): array { return ['price'=>'decimal:2','rental_price'=>'decimal:2']; }
    public function category(): BelongsTo { return $this->belongsTo(Category::class); }
    public function authors(): BelongsToMany { return $this->belongsToMany(Author::class, 'book_authors'); }
    public function reviews(): HasMany { return $this->hasMany(Review::class); }
    public function borrowOrderItems(): HasMany { return $this->hasMany(BorrowOrderItem::class, 'book_id'); }
    public function inventoryStocks(): HasMany { return $this->hasMany(InventoryStock::class); }
    public function inventoryTransactions(): HasMany { return $this->hasMany(InventoryTransaction::class); }
    public function averageRating(): float { return (float) ($this->reviews()->avg('rating') ?? 0); }
}
