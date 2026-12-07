<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\ReaderProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
class ReaderController extends Controller {
 public function index(Request $request) { $users=User::with('readerProfile')->where('role','!=','admin')->when($request->filled('q'),fn($q)=>$q->where(fn($s)=>$s->where('name','like','%'.$request->q.'%')->orWhere('email','like','%'.$request->q.'%')))->latest()->paginate(25); return view('admin.readers.index',compact('users')); }
 public function save(Request $request,User $user) { $d=$request->validate(['identity_number'=>['nullable','string','max:40'],'date_of_birth'=>['nullable','date'],'card_status'=>['required','in:active,suspended,expired'],'card_expires_at'=>['nullable','date'],'verification_note'=>['nullable','string','max:2000']]); $profile=ReaderProfile::firstOrNew(['user_id'=>$user->id]); if(!$profile->reader_code) $profile->reader_code='RD-'.Str::upper(Str::random(10)); $profile->fill($d)->save(); return back()->with('success','Đã cập nhật hồ sơ độc giả.'); }
}
