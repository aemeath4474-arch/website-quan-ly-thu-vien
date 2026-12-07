<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use App\Services\ShippingRateService;
class ShippingRateController extends Controller {
 public function quote(Request $request,ShippingRateService $service) { $data=$request->validate(['from'=>['required','array'],'to'=>['required','array'],'weight_gram'=>['required','integer','min:1','max:100000'],'declared_value'=>['nullable','numeric','min:0']]); return response()->json($service->quote($data)); }
}
