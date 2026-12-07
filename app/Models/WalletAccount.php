<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class WalletAccount extends Model { protected $fillable=['user_id','balance','status']; protected function casts(): array { return ['balance'=>'decimal:2']; } public function transactions(){return $this->hasMany(WalletTransaction::class);} }
