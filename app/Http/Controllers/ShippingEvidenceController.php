<?php
namespace App\Http\Controllers;
use App\Http\Controllers\Controller;
use App\Models\BorrowOrder;
use App\Models\DeliveryEvidence;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
class ShippingEvidenceController extends Controller {
 public function show(Request $request,BorrowOrder $order,DeliveryEvidence $evidence){abort_unless((int)$evidence->borrow_order_id===(int)$order->id,404);abort_unless((int)$order->user_id===(int)$request->user()->id || $request->user()->role==='admin',403);abort_unless(Storage::disk('local')->exists($evidence->file_path),404);return Storage::disk('local')->download($evidence->file_path);}
}
