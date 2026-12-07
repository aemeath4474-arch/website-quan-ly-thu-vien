<?php
namespace App\Services;

use App\Models\Payment;
use App\Models\PaymentTransaction;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PaymentGatewayService
{
    public function initiate(Payment $payment, string $gateway, array $context=[]): array
    {
        $gateway=strtolower($gateway);
        if (!in_array($gateway,['vnpay','momo'],true)) throw ValidationException::withMessages(['gateway'=>'Cổng thanh toán không được hỗ trợ.']);
        $cfg=config('services.'.$gateway);
        $required=$gateway==='vnpay'?['url','tmn_code','hash_secret','return_url']:['endpoint','partner_code','access_key','secret_key','return_url','ipn_url'];
        foreach($required as $key) if(empty($cfg[$key])) return ['configured'=>false,'message'=>strtoupper($gateway).' chưa được cấu hình đầy đủ.'];
        $reference='BH'.now()->format('ymdHis').Str::upper(Str::random(8));
        $transaction=PaymentTransaction::create(['payment_id'=>$payment->id,'gateway'=>$gateway,'request_reference'=>$reference,'amount'=>$payment->amount,'status'=>'initiated','request_payload'=>['ip'=>$context['ip'] ?? null]]);
        $payment->update(['gateway'=>$gateway,'gateway_reference'=>$reference,'payment_method'=>'online']);
        if ($gateway==='vnpay') return $this->vnpayUrl($payment,$transaction,$context);
        return $this->momoUrl($payment,$transaction,$context);
    }

    private function vnpayUrl(Payment $payment, PaymentTransaction $tx, array $context): array
    {
        $cfg=config('services.vnpay');
        if (empty($cfg['url']) || empty($cfg['tmn_code']) || empty($cfg['hash_secret']) || empty($cfg['return_url'])) return ['configured'=>false,'message'=>'VNPay chưa được cấu hình đầy đủ.','reference'=>$tx->request_reference];
        $params=['vnp_Version'=>'2.1.0','vnp_Command'=>'pay','vnp_TmnCode'=>$cfg['tmn_code'],'vnp_Amount'=>(int)round($payment->amount*100),'vnp_CurrCode'=>'VND','vnp_TxnRef'=>$tx->request_reference,'vnp_OrderInfo'=>'Thanh toan '.$tx->request_reference,'vnp_OrderType'=>'other','vnp_Locale'=>'vn','vnp_ReturnUrl'=>$cfg['return_url'],'vnp_IpAddr'=>$context['ip'] ?? '127.0.0.1','vnp_CreateDate'=>now()->format('YmdHis')];
        ksort($params); $query=http_build_query($params,'','&',PHP_QUERY_RFC3986); $params['vnp_SecureHash']=hash_hmac('sha512',$query,$cfg['hash_secret']);
        $url=$cfg['url'].'?'.http_build_query($params,'','&',PHP_QUERY_RFC3986); $tx->update(['request_payload'=>$params]);
        return ['configured'=>true,'url'=>$url,'reference'=>$tx->request_reference];
    }

    private function momoUrl(Payment $payment, PaymentTransaction $tx, array $context): array
    {
        $cfg=config('services.momo');
        if (empty($cfg['endpoint']) || empty($cfg['partner_code']) || empty($cfg['access_key']) || empty($cfg['secret_key']) || empty($cfg['return_url']) || empty($cfg['ipn_url'])) return ['configured'=>false,'message'=>'MoMo chưa được cấu hình đầy đủ.','reference'=>$tx->request_reference];
        $data=['partnerCode'=>$cfg['partner_code'],'requestId'=>$tx->request_reference,'amount'=>(string)(int)round($payment->amount),'orderId'=>$tx->request_reference,'orderInfo'=>'Thanh toan '.$tx->request_reference,'redirectUrl'=>$cfg['return_url'],'ipnUrl'=>$cfg['ipn_url'],'requestType'=>'captureWallet','extraData'=>'','lang'=>'vi'];
        $raw='accessKey='.$cfg['access_key'].'&amount='.$data['amount'].'&extraData='.$data['extraData'].'&ipnUrl='.$data['ipnUrl'].'&orderId='.$data['orderId'].'&orderInfo='.$data['orderInfo'].'&partnerCode='.$data['partnerCode'].'&redirectUrl='.$data['redirectUrl'].'&requestId='.$data['requestId'].'&requestType='.$data['requestType'];
        $data['signature']=hash_hmac('sha256',$raw,$cfg['secret_key']); $tx->update(['request_payload'=>$data]);
        $response=\Illuminate\Support\Facades\Http::timeout(15)->post($cfg['endpoint'],$data)->json();
        $tx->update(['response_payload'=>$response ?? []]);
        if (!is_array($response) || (int)($response['resultCode'] ?? -1) !== 0 || empty($response['payUrl'])) return ['configured'=>true,'created'=>false,'message'=>'MoMo không trả về liên kết thanh toán.','reference'=>$tx->request_reference];
        return ['configured'=>true,'created'=>true,'url'=>$response['payUrl'],'reference'=>$tx->request_reference];
    }

    public function verifyVnpay(array $data): bool
    {
        $secret=config('services.vnpay.hash_secret'); if (!$secret || empty($data['vnp_SecureHash'])) return false;
        $provided=$data['vnp_SecureHash']; unset($data['vnp_SecureHash'],$data['vnp_SecureHashType']); ksort($data);
        return hash_equals(hash_hmac('sha512',http_build_query($data,'','&',PHP_QUERY_RFC3986),$secret),$provided);
    }

    public function verifyMomo(array $data): bool
    {
        $cfg=config('services.momo');
        $required=['signature','amount','extraData','message','orderId','orderInfo','orderType','partnerCode','payType','requestId','responseTime','resultCode','transId'];
        if (empty($cfg['secret_key']) || empty($cfg['access_key'])) return false;
        foreach($required as $key) if(!array_key_exists($key,$data)) return false;
        $raw='accessKey='.$cfg['access_key'].'&amount='.$data['amount'].'&extraData='.$data['extraData'].'&message='.$data['message'].'&orderId='.$data['orderId'].'&orderInfo='.$data['orderInfo'].'&orderType='.$data['orderType'].'&partnerCode='.$data['partnerCode'].'&payType='.$data['payType'].'&requestId='.$data['requestId'].'&responseTime='.$data['responseTime'].'&resultCode='.$data['resultCode'].'&transId='.$data['transId'];
        return hash_equals(hash_hmac('sha256',$raw,$cfg['secret_key']),$data['signature']);
    }
}
