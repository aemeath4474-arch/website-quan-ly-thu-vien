<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Deposit extends Model
{
    protected $fillable = ['order_id', 'user_id', 'amount', 'refunded_amount', 'status', 'payment_reference', 'paid_at', 'refunded_at'];
    protected function casts(): array { return ['amount' => 'decimal:2', 'refunded_amount' => 'decimal:2', 'paid_at' => 'datetime', 'refunded_at' => 'datetime']; }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function order(): BelongsTo { return $this->belongsTo(BorrowOrder::class); }
    public function refunds(): HasMany { return $this->hasMany(Refund::class); }
}
