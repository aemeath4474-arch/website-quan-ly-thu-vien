<?php
namespace App\Http\Controllers;
use App\Http\Controllers\Controller;
use App\Models\{Book,BookReservation};
use App\Services\ReservationService;
use Illuminate\Http\{Request,RedirectResponse};
use Illuminate\View\View;
use RuntimeException;
class ReservationController extends Controller
{
 public function index():View{$reservations=BookReservation::with('book')->where('user_id',auth()->id())->latest()->paginate(12);return view('user.reservations.index',compact('reservations'));}
 public function store(Request $request,Book $book,ReservationService $service):RedirectResponse{$data=$request->validate(['quantity'=>['required','integer','min:1','max:5'],'note'=>['nullable','string','max:500']]);try{$service->reserve($request->user()->id,$book->id,$data['quantity'],$data['note']??null);}catch(RuntimeException $e){return back()->with('error',$e->getMessage());}return redirect()->route('my-reservations.index')->with('success','Đã ghi nhận yêu cầu đặt trước theo thứ tự thời gian.');}
 public function cancel(BookReservation $reservation,Request $request,ReservationService $service):RedirectResponse{abort_unless((int) $reservation->user_id === (int) $request->user()->id, 403);try{$service->cancel($reservation,$request->user()->id);}catch(RuntimeException $e){return back()->with('error',$e->getMessage());}return back()->with('success','Đã hủy yêu cầu đặt trước.');}
}
