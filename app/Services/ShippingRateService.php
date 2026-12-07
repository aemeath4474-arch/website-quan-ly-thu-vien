<?php
namespace App\Services;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
class ShippingRateService {
 public function quote(array $data): array {
  $cfg=config('services.shipping');
  if(empty($cfg['quote_url']) || empty($cfg['api_token'])) throw ValidationException::withMessages(['shipping'=>'Chưa cấu hình API báo giá của đơn vị vận chuyển.']);
  $response=Http::timeout(15)->withToken($cfg['api_token'])->post($cfg['quote_url'],['from'=>$data['from'],'to'=>$data['to'],'weight_gram'=>$data['weight_gram'],'declared_value'=>$data['declared_value']??0]);
  if(!$response->successful()) throw ValidationException::withMessages(['shipping'=>'Đơn vị vận chuyển không trả về báo giá hợp lệ.']);
  $json=$response->json(); if(!isset($json['fee']) || !is_numeric($json['fee']) || $json['fee']<0) throw ValidationException::withMessages(['shipping'=>'Dữ liệu báo giá không đúng cấu trúc cấu hình.']);
  return ['fee'=>(int)$json['fee'],'service_name'=>$json['service_name']??null,'estimated_days'=>$json['estimated_days']??null,'provider'=>$json['provider']??'configured_carrier'];
 }
}
