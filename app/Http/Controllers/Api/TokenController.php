<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\ApiAccessToken;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
class TokenController extends Controller {
 public function store(Request $request) { $data=$request->validate(['name'=>['required','string','max:100']]); $plain=Str::random(64); ApiAccessToken::create(['user_id'=>$request->user()->id,'name'=>$data['name'],'token_hash'=>hash('sha256',$plain),'abilities'=>['books:read','orders:read'],'expires_at'=>now()->addDays(90)]); return back()->with('api_token_once',$plain)->with('success','Đã tạo API token. Hãy sao chép ngay; token không thể xem lại.'); }
 public function destroy(Request $request,ApiAccessToken $token) { abort_unless((int)$token->user_id===(int)$request->user()->id,404); $token->delete(); return back()->with('success','Đã thu hồi token.'); }
}
