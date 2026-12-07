<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\BorrowOrder;
use App\Models\Book;
use App\Models\Payment;
use App\Models\InventoryStock;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;
class ReportController extends Controller {
 public function index(Request $request) { $from=$request->date('from') ?? now()->startOfMonth(); $to=$request->date('to') ?? now()->endOfDay(); $orders=BorrowOrder::whereBetween('created_at',[$from,$to]); $payments=Payment::where('status','completed')->whereBetween('paid_at',[$from,$to]); return view('admin.reports.index',['from'=>$from,'to'=>$to,'orderCount'=>(clone $orders)->count(),'activeOrders'=>(clone $orders)->whereIn('status',['borrowing','overdue'])->count(),'revenue'=>(clone $payments)->sum('amount'),'overdue'=>BorrowOrder::where('status','overdue')->count(),'lowStock'=>InventoryStock::where('available_quantity','<=',2)->count(),'topBooks'=>Book::withCount('borrowOrderItems')->orderByDesc('borrow_order_items_count')->limit(10)->get()]); }
 public function export(Request $request): StreamedResponse { $kind=$request->validate(['type'=>['required','in:orders,payments,inventory']])['type']; $name='bookhub-'.$kind.'-'.now()->format('Ymd-His').'.csv'; return response()->streamDownload(function() use($kind) { $out=fopen('php://output','w'); fprintf($out,chr(0xEF).chr(0xBB).chr(0xBF)); if($kind==='orders'){ fputcsv($out,['Ma don','Nguoi muon','Trang thai','Ngay tao','Tong tien','Trang thai giao']); BorrowOrder::with('user')->chunk(500,function($rows)use($out){foreach($rows as $r)fputcsv($out,[$r->order_code,$r->user?->name,$r->status,$r->created_at,$r->total_amount,$r->shipping_status]);}); } elseif($kind==='payments'){ fputcsv($out,['ID','Ma don','So tien','Loai','Phuong thuc','Trang thai','Ngay thanh toan']); Payment::with('order')->chunk(500,function($rows)use($out){foreach($rows as $r)fputcsv($out,[$r->id,$r->order?->order_code,$r->amount,$r->payment_type,$r->payment_method,$r->status,$r->paid_at]);}); } else { fputcsv($out,['Sach ID','Ma sach','Tong ton','Ton kha dung']); InventoryStock::with('book')->chunk(500,function($rows)use($out){foreach($rows as $r)fputcsv($out,[$r->book_id,$r->book?->title,$r->quantity,$r->available_quantity]);}); } fclose($out); },$name,['Content-Type'=>'text/csv; charset=UTF-8']); }
}
