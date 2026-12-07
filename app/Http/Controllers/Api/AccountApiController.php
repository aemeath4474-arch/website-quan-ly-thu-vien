<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\WalletAccount;
use Illuminate\Http\Request;
class AccountApiController extends Controller {
 public function me(Request $request){return response()->json($request->user()->only(['id','name','email','phone','role']));}
 public function wallet(Request $request){$wallet=WalletAccount::with(['transactions'=>fn($q)=>$q->latest()->limit(30)])->firstOrCreate(['user_id'=>$request->user()->id],['balance'=>0,'status'=>'active']);return response()->json($wallet);}
 public function notifications(Request $request){return response()->json($request->user()->bookNotifications()->latest()->paginate(30));}
}
