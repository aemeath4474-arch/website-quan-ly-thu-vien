<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class PaymentTransaction extends Model { public function payment() { return $this->belongsTo(Payment::class); } protected $fillable=['payment_id','gateway','gateway_transaction_id','request_reference','amount','status','request_payload','response_payload','paid_at']; protected function casts(): array { return ['request_payload'=>'array','response_payload'=>'array','paid_at'=>'datetime','amount'=>'decimal:2']; } }
