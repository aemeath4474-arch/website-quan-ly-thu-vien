<?php
namespace App\Http\Controllers\Api;
use App\Http\Controllers\Controller;
use App\Models\BorrowOrder;
use App\Services\ShippingWorkflowService;
use Illuminate\Http\Request;
class ShippingWebhookController extends Controller {
 public function __invoke(Request $request,ShippingWorkflowService $workflow) { $secret=(string)config('services.shipping.webhook_secret'); $signature=(string)$request->header('X-Bookhub-Signature'); abort_unless($secret!=='' && $signature!=='' && hash_equals(hash_hmac('sha256',$request->getContent(),$secret),$signature),401,'Invalid webhook signature'); $d=$request->validate(['tracking_number'=>['required','string','max:120'],'status'=>['required','in:in_transit,out_for_delivery,delivery_failed,delivered,return_in_transit,return_received'],'description'=>['nullable','string','max:2000'],'location'=>['nullable','string','max:180']]); $order=BorrowOrder::where('tracking_number',$d['tracking_number'])->orWhere('return_tracking_number',$d['tracking_number'])->firstOrFail(); $workflow->transition($order,$d['status'],$d,null); return response()->json(['accepted'=>true]); }
}
