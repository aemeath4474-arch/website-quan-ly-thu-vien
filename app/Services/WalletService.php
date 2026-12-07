<?php
namespace App\Services;
use App\Models\WalletAccount;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
class WalletService {
 public function post(int $userId,string $type,float $amount,string $reference,?string $description=null,?int $actorId=null): WalletAccount {
  if(!in_array($type,['credit','debit'],true)||$amount<=0) throw ValidationException::withMessages(['wallet'=>'Giao dịch ví không hợp lệ.']);
  return DB::transaction(function()use($userId,$type,$amount,$reference,$description,$actorId){
   $wallet=WalletAccount::firstOrCreate(['user_id'=>$userId],['balance'=>0,'status'=>'active']); $wallet=WalletAccount::whereKey($wallet->id)->lockForUpdate()->firstOrFail();
   if($wallet->transactions()->where('reference',$reference)->exists()) return $wallet;
   if($wallet->status!=='active') throw ValidationException::withMessages(['wallet'=>'Ví đang bị khóa.']);
   $new=(float)$wallet->balance+($type==='credit'?$amount:-$amount); if($new<0) throw ValidationException::withMessages(['wallet'=>'Số dư ví không đủ.']);
   $wallet->update(['balance'=>$new]); $wallet->transactions()->create(['type'=>$type,'amount'=>$amount,'balance_after'=>$new,'reference'=>$reference,'description'=>$description,'created_by'=>$actorId]); return $wallet->fresh();
  });
 }
}
