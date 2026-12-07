<?php
namespace App\Http\Controllers;
use App\Models\PaymentTransaction;
use App\Models\Payment;
use App\Services\FinanceLedgerService;
use App\Services\PaymentGatewayService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class PaymentGatewayController extends Controller {
 public function initiate(Request $request, Payment $payment, PaymentGatewayService $gateway) { abort_unless((int)$payment->order->user_id===(int)$request->user()->id,404); abort_unless($payment->status==='pending',422,'Khoản thanh toán không còn ở trạng thái chờ.'); $data=$request->validate(['gateway'=>['required','in:vnpay,momo']]); $result=$gateway->initiate($payment,$data['gateway'],['ip'=>$request->ip()]); return $result['configured'] && !empty($result['url']) ? redirect()->away($result['url']) : back()->withErrors(['gateway'=>$result['message'] ?? 'Chưa cấu hình cổng thanh toán.']); }
 public function vnpayReturn(Request $request, PaymentGatewayService $gateway) { $result=$this->handle($request->all(),'vnpay',$gateway); $ref=$request->input('vnp_TxnRef'); $tx=PaymentTransaction::where('request_reference',$ref)->first(); return $tx ? redirect()->route('my-payments.show',$tx->payment_id)->with(($result['RspCode']??'97')==='00'?'success':'error',($result['Message']??'Không xác nhận được thanh toán.')) : redirect()->route('my-orders.index')->with('error','Không tìm thấy giao dịch thanh toán.'); }
 public function vnpayIpn(Request $request, PaymentGatewayService $gateway) { return response()->json($this->handle($request->all(),'vnpay',$gateway)); }
 public function momoIpn(Request $request, PaymentGatewayService $gateway) { return response()->json($this->handle($request->all(),'momo',$gateway)); }
 public function momoReturn(Request $request, PaymentGatewayService $gateway) { $result=$this->handle($request->all(),'momo',$gateway); $ref=$request->input('orderId'); $tx=PaymentTransaction::where('request_reference',$ref)->first(); return $tx ? redirect()->route('my-payments.show',$tx->payment_id)->with(($result['resultCode']??-1)===0?'success':'error',($result['message']??'Không xác nhận được thanh toán.')) : redirect()->route('my-orders.index')->with('error','Không tìm thấy giao dịch thanh toán.'); }
 private function handle(array $data,string $provider,PaymentGatewayService $gateway): array {
  $valid=$provider==='vnpay'?$gateway->verifyVnpay($data):$gateway->verifyMomo($data);
  $ref=$provider==='vnpay'?($data['vnp_TxnRef']??null):($data['orderId']??null);
  $log=DB::table('payment_callback_logs')->insertGetId(['gateway'=>$provider,'request_reference'=>$ref,'signature_valid'=>$valid,'processed'=>false,'payload'=>json_encode($data,JSON_UNESCAPED_UNICODE),'created_at'=>now(),'updated_at'=>now()]);
  $fail=fn($code,$message)=>$provider==='vnpay'?['RspCode'=>$code,'Message'=>$message]:['resultCode'=>1,'message'=>$message];
  if (!$valid || !$ref) return $fail('97','Invalid signature');
  $tx=PaymentTransaction::where('request_reference',$ref)->where('gateway',$provider)->first();
  if (!$tx) return $fail('01','Order not found');
  $amountMatches=$provider==='vnpay' ? ((int)($data['vnp_Amount']??0)===(int)round($tx->amount*100)) : ((int)($data['amount']??-1)===(int)round($tx->amount));
  if(!$amountMatches) { DB::table('payment_callback_logs')->where('id',$log)->update(['processing_message'=>'Amount mismatch','updated_at'=>now()]); return $fail('04','Invalid amount'); }
  $gatewaySuccess=$provider==='vnpay' ? (($data['vnp_ResponseCode']??'')==='00') : ((int)($data['resultCode']??-1)===0);
  $applied=false;
  DB::transaction(function() use($tx,$data,$gatewaySuccess,$log,&$applied) {
   $locked=PaymentTransaction::lockForUpdate()->findOrFail($tx->id);
   if ($locked->status==='paid') { $applied=true; DB::table('payment_callback_logs')->where('id',$log)->update(['processed'=>true,'processing_message'=>'Duplicate callback ignored','updated_at'=>now()]); return; }
   $payment=$locked->payment()->lockForUpdate()->firstOrFail();
   if($gatewaySuccess && $payment->status!=='pending') { DB::table('payment_callback_logs')->where('id',$log)->update(['processed'=>false,'processing_message'=>'Payment is not pending; callback not applied','updated_at'=>now()]); return; }
   $locked->update(['status'=>$gatewaySuccess?'paid':'failed','gateway_transaction_id'=>(string)($data['vnp_TransactionNo']??$data['transId']??''),'response_payload'=>$data,'paid_at'=>$gatewaySuccess?now():null]);
   if($gatewaySuccess) { $payment->update(['status'=>'completed','paid_at'=>now()]); \App\Models\Deposit::where('payment_reference',(string)$locked->payment_id)->update(['status'=>'paid','paid_at'=>now()]); app(FinanceLedgerService::class)->recordPayment($payment->fresh('order')); }
   DB::table('payment_callback_logs')->where('id',$log)->update(['processed'=>true,'processing_message'=>$gatewaySuccess?'Payment confirmed':'Gateway reported payment failure','updated_at'=>now()]); $applied=true;
  });
  if(!$applied && $gatewaySuccess) return $fail('02','Payment is no longer pending');
  return $provider==='vnpay'?['RspCode'=>'00','Message'=>'Confirm Success']:['resultCode'=>0,'message'=>'Success'];
 }

}
