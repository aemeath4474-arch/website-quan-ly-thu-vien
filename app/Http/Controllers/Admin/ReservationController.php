<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\BookReservation;
use App\Services\ReservationService;
use Illuminate\Http\{Request,RedirectResponse};
use Illuminate\View\View;
use RuntimeException;
class ReservationController extends Controller
{
 public function index(Request $request):View{$query=BookReservation::with(['user','book'])->latest('requested_at');if($request->filled('status'))$query->where('status',$request->string('status'));if($request->filled('q')){$term=$request->string('q')->toString();$query->where(fn($q)=>$q->where('reservation_code','like',"%{$term}%")->orWhereHas('user',fn($u)=>$u->where('name','like',"%{$term}%"))->orWhereHas('book',fn($b)=>$b->where('title','like',"%{$term}%")));}$reservations=$query->paginate(15)->withQueryString();return view('admin.reservations.index',compact('reservations'));}
 public function ready(BookReservation $reservation,ReservationService $service):RedirectResponse{try{$service->markReady($reservation);}catch(RuntimeException $e){return back()->with('error',$e->getMessage());}return back()->with('success','Đã giữ sách và thông báo sách sẵn sàng nhận.');}
 public function fulfill(BookReservation $reservation,ReservationService $service):RedirectResponse{try{$order=$service->fulfill($reservation);}catch(RuntimeException $e){return back()->with('error',$e->getMessage());}return redirect()->route('admin.orders.show',$order)->with('success','Đã tạo phiếu mượn từ yêu cầu đặt trước.');}
 public function cancel(BookReservation $reservation,ReservationService $service):RedirectResponse{try{$service->cancel($reservation,$reservation->user_id,true);}catch(RuntimeException $e){return back()->with('error',$e->getMessage());}return back()->with('success','Đã hủy yêu cầu đặt trước.');}
}
