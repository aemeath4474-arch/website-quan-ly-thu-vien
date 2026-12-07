<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\BorrowOrder;
use Illuminate\Http\Request;
class LibraryApiController extends Controller {
 public function books(Request $request) { return Book::query()->when($request->filled('q'),fn($q)=>$q->where('title','like','%'.$request->string('q').'%'))->orderBy('title')->paginate(min(50,max(1,(int)$request->input('per_page',20)))); }
 public function orders(Request $request) { return BorrowOrder::with('items.book','shippingEvents')->where('user_id',$request->user()->id)->latest()->paginate(20); }
 public function order(Request $request, BorrowOrder $order) { abort_unless((int)$order->user_id===(int)$request->user()->id,404); return $order->load('items.book','payments','shippingEvents'); }
}
