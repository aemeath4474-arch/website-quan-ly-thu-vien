<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\{InventoryDocument,InventoryLocation};
use App\Services\InventoryWorkflowService;
use Illuminate\Http\{Request,RedirectResponse};
use Illuminate\View\View;
use RuntimeException;
class InventoryWorkflowController extends Controller
{
 public function index():View{$documents=InventoryDocument::with(['items.book','creator','fromLocation','toLocation'])->latest()->paginate(15);$locations=InventoryLocation::where('is_active',true)->orderBy('name')->get();return view('admin.inventory.documents',compact('documents','locations'));}
 public function store(Request $request,InventoryWorkflowService $service):RedirectResponse
 {
  $data=$request->validate(['type'=>['required','in:receipt,issue,transfer,stocktake,writeoff'],'from_location_id'=>['nullable','exists:inventory_locations,id'],'to_location_id'=>['nullable','exists:inventory_locations,id'],'reference'=>['nullable','string','max:100'],'note'=>['nullable','string','max:1000'],'items'=>['required','array','min:1'],'items.*.book_id'=>['required','exists:books,id'],'items.*.quantity'=>['required','integer','min:0','max:100000'],'items.*.condition'=>['nullable','in:good,damaged,lost']]);
  if (count(array_unique(array_column($data['items'], 'book_id'))) !== count($data['items'])) return back()->withInput()->with('error', 'Mỗi đầu sách chỉ được xuất hiện một lần trong cùng chứng từ.');
  foreach($data['items'] as $line){if($data['type']!=='stocktake' && (int)$line['quantity']<1)return back()->withInput()->with('error','Số lượng phải lớn hơn 0.'); if($data['type']==='writeoff' && !in_array($line['condition']??null,['damaged','lost'],true)) return back()->withInput()->with('error','Vui lòng chọn lý do sách hỏng hoặc mất cho từng dòng ghi giảm.');}
  try{$service->process($data,$request->user()->id);}catch(RuntimeException $e){return back()->withInput()->with('error',$e->getMessage());}
  return redirect()->route('admin.inventory.documents.index')->with('success','Đã xử lý chứng từ kho và cập nhật tồn kho.');
 }
}
