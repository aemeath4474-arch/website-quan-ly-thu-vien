<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinancialLedgerEntry extends Model
{
    protected $fillable = [
        'user_id', 'order_id', 'entry_type', 'direction', 'amount', 'source_type',
        'source_id', 'reference', 'payment_method', 'description', 'created_by', 'occurred_at',
    ];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'occurred_at' => 'datetime'];
    }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function order(): BelongsTo { return $this->belongsTo(BorrowOrder::class); }
}
