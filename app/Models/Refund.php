<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Refund extends Model
{
    protected $fillable = [
        'payment_id', 'deposit_id', 'user_id', 'amount', 'reason', 'status',
        'provider_reference', 'payout_method', 'processing_note', 'processed_by', 'processed_at',
    ];

    protected function casts(): array { return ['amount' => 'decimal:2', 'processed_at' => 'datetime']; }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function payment(): BelongsTo { return $this->belongsTo(Payment::class); }
    public function deposit(): BelongsTo { return $this->belongsTo(Deposit::class); }
    public function processor(): BelongsTo { return $this->belongsTo(User::class, 'processed_by'); }
}
