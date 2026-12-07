<?php
namespace App\Http\Controllers;
use App\Http\Controllers\Controller;
use App\Models\{Book,ReservationCartItem};
use App\Services\ReservationCartService;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use RuntimeException;

class ReservationCartController extends Controller
{
    public function index(ReservationCartService $service): View
    {
        $cart=$service->cart(auth()->id())->load('items.book');
        return view('user.reservation-cart.index',compact('cart'));
    }
    public function add(Request $request, Book $book, ReservationCartService $service): RedirectResponse
    {
        $data=$request->validate([
            'quantity'=>['required','integer','min:1','max:2'],
            'pickup_date'=>['required','date','after_or_equal:today'],
            'due_date'=>['required','date','after:pickup_date'],
            'pickup_time'=>['nullable','date_format:H:i'],
            'transaction_type'=>['required','in:borrow,rent'],
        ]);
        try {$service->add($request->user()->id,$book->id,$data['quantity'],$data['pickup_date'],$data['due_date'],$data['pickup_time']??null,$data['transaction_type']);}
        catch(RuntimeException $e){return back()->withInput()->with('error',$e->getMessage());}
        return redirect()->route('reservation-cart.index')->with('success','Đã thêm sách vào giỏ đặt mượn.');
    }
    public function update(Request $request, ReservationCartItem $item, ReservationCartService $service): RedirectResponse
    {
        abort_unless((int)$item->cart->user_id===(int)$request->user()->id,403);
        $data=$request->validate(['quantity'=>['required','integer','min:1','max:2'],'pickup_date'=>['required','date','after_or_equal:today'],'due_date'=>['required','date','after:pickup_date'],'pickup_time'=>['nullable','date_format:H:i'],'transaction_type'=>['required','in:borrow,rent']]);
        try {$service->update($item,$request->user()->id,$data);} catch(RuntimeException $e){return back()->with('error',$e->getMessage());}
        return back()->with('success','Đã cập nhật dòng đặt mượn.');
    }
    public function remove(Request $request, ReservationCartItem $item, ReservationCartService $service): RedirectResponse
    {
        $service->remove($item,$request->user()->id);
        return back()->with('success','Đã xóa sách khỏi giỏ.');
    }
    public function checkout(Request $request, ReservationCartService $service): RedirectResponse
    {   
        if ($request->has('selection_present') && empty($request->input('item_ids'))) return back()->with('error','Vui lòng chọn ít nhất một đầu sách để gửi yêu cầu.');
        $data=$request->validate(['item_ids'=>['nullable','array'],'item_ids.*'=>['integer','exists:reservation_cart_items,id']]);
        try {$count=$service->checkout($request->user()->id,$data['item_ids']??[]);} catch(RuntimeException $e){return back()->with('error',$e->getMessage());}
        return redirect()->route('my-reservations.index')->with('success',"Đã gửi {$count} yêu cầu đặt mượn. Các yêu cầu được xếp hàng theo từng đầu sách.");
    }
}
