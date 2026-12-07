<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Fine extends Model
{
    protected $fillable = ['order_id', 'order_item_id', 'user_id', 'type', 'description', 'amount', 'paid_amount', 'status', 'created_by'];
    protected function casts(): array { return ['amount' => 'decimal:2', 'paid_amount' => 'decimal:2']; }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function order(): BelongsTo { return $this->belongsTo(BorrowOrder::class); }
    public function orderItem(): BelongsTo { return $this->belongsTo(BorrowOrderItem::class, 'order_item_id'); }
}
