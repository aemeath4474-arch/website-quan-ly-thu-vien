<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\{Book,DisplayAllocation,InventoryLocation,InventoryReceipt,InventoryRepair,Supplier,PurchaseOrder};
use App\Services\{AdvancedInventoryService,InventoryWorkflowService};
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Support\Str;
use RuntimeException;

class AdvancedInventoryController extends Controller
{
    public function index(): View
    {
        $suppliers=Supplier::orderBy('name')->get();
        $purchaseOrders=PurchaseOrder::with(['supplier','items.book'])->latest()->paginate(10,['*'],'purchase_orders');
        $approvedPurchaseOrders=PurchaseOrder::whereIn('status',['approved','partially_received'])->with('supplier')->orderByDesc('id')->get();
        $locations=InventoryLocation::where('is_active',true)->orderBy('name')->get();
        $books=Book::where('status','active')->orderBy('title')->get(['id','title','isbn','barcode']);
        $receipts=InventoryReceipt::with(['supplier','location','creator','items.book'])->latest()->paginate(10,['*'],'receipts');
        $repairs=InventoryRepair::with(['book','location','creator'])->latest()->paginate(10,['*'],'repairs');
        $allocations=DisplayAllocation::with(['book','location'])->latest()->paginate(10,['*'],'allocations');
        return view('admin.inventory.advanced',compact('suppliers','locations','books','receipts','repairs','allocations','purchaseOrders','approvedPurchaseOrders'));
    }

    public function storeSupplier(Request $request): RedirectResponse
    {
        $data=$request->validate(['name'=>['required','string','max:180'],'contact_name'=>['nullable','string','max:150'],'phone'=>['nullable','string','max:30'],'email'=>['nullable','email','max:180'],'address'=>['nullable','string','max:2000'],'note'=>['nullable','string','max:2000']]);
        Supplier::create(['code'=>'SUP-'.now()->format('ymdHis').'-'.Str::upper(Str::random(3))]+$data+['is_active'=>true]);
        return back()->with('success','Đã thêm nhà cung cấp.');
    }

    public function storePurchaseOrder(Request $request, AdvancedInventoryService $service): RedirectResponse
    {
        $data=$request->validate(['supplier_id'=>['required','exists:suppliers,id'],'expected_date'=>['nullable','date'],'supplier_reference'=>['nullable','string','max:100'],'note'=>['nullable','string','max:2000'],'items'=>['required','array','min:1'],'items.*.book_id'=>['required','exists:books,id'],'items.*.quantity'=>['required','integer','min:1','max:100000'],'items.*.unit_cost'=>['nullable','numeric','min:0','max:999999999']]);
        if(count(array_unique(array_column($data['items'],'book_id')))!==count($data['items'])) return back()->withInput()->with('error','Không được lặp đầu sách trong cùng đơn mua.');
        $order=$service->createPurchaseOrder($data,$request->user()->id);
        return redirect()->route('admin.inventory.advanced')->with('success','Đã tạo đơn mua nháp '.$order->order_code.'.');
    }
    public function submitPurchaseOrder(PurchaseOrder $order, AdvancedInventoryService $service): RedirectResponse
    {
        try {$service->submitPurchaseOrder($order);} catch(RuntimeException $e){return back()->with('error',$e->getMessage());}
        return back()->with('success','Đã gửi đơn mua chờ duyệt.');
    }
    public function approvePurchaseOrder(PurchaseOrder $order, Request $request, AdvancedInventoryService $service): RedirectResponse
    {
        try {$service->approvePurchaseOrder($order,$request->user()->id);} catch(RuntimeException $e){return back()->with('error',$e->getMessage());}
        return back()->with('success','Đã duyệt đơn mua. Có thể lập phiếu nhập theo đơn này.');
    }

    public function updateSupplier(Request $request, Supplier $supplier): RedirectResponse
    {
        $data=$request->validate(['name'=>['required','string','max:180'],'contact_name'=>['nullable','string','max:150'],'phone'=>['nullable','string','max:30'],'email'=>['nullable','email','max:180'],'address'=>['nullable','string','max:2000'],'note'=>['nullable','string','max:2000'],'is_active'=>['required','boolean']]);
        $supplier->update($data);
        return back()->with('success','Đã cập nhật thông tin nhà cung cấp.');
    }

    public function storeReceipt(Request $request, AdvancedInventoryService $service): RedirectResponse
    {
        $data=$request->validate(['supplier_id'=>['nullable','exists:suppliers,id'],'purchase_order_id'=>['nullable','exists:purchase_orders,id'],'inventory_location_id'=>['required','exists:inventory_locations,id'],'supplier_reference'=>['nullable','string','max:100'],'note'=>['nullable','string','max:2000'],'items'=>['required','array','min:1'],'items.*.book_id'=>['required','exists:books,id'],'items.*.quantity'=>['required','integer','min:1','max:100000'],'items.*.unit_cost'=>['nullable','numeric','min:0','max:999999999']]);
        if(count(array_unique(array_column($data['items'],'book_id')))!==count($data['items'])) return back()->withInput()->with('error','Không được lặp đầu sách trong cùng phiếu nhập.');
        $receipt=$service->createReceipt($data,$request->user()->id);
        return redirect()->route('admin.inventory.advanced')->with('success','Đã tạo phiếu nhập nháp '.$receipt->receipt_code.'.');
    }

    public function submitReceipt(InventoryReceipt $receipt, AdvancedInventoryService $service): RedirectResponse
    {
        try {$service->submitReceipt($receipt);} catch(RuntimeException $e){return back()->with('error',$e->getMessage());}
        return back()->with('success','Đã gửi phiếu nhập chờ duyệt.');
    }
    public function approveReceipt(InventoryReceipt $receipt, Request $request, AdvancedInventoryService $service, InventoryWorkflowService $workflow): RedirectResponse
    {
        try {$service->approveReceipt($receipt,$request->user()->id,$workflow);} catch(RuntimeException $e){return back()->with('error',$e->getMessage());}
        return back()->with('success','Đã duyệt phiếu nhập và cập nhật tồn kho.');
    }
    public function rejectReceipt(Request $request, InventoryReceipt $receipt, AdvancedInventoryService $service): RedirectResponse
    {
        $data=$request->validate(['rejection_reason'=>['required','string','max:1000']]);
        try {$service->rejectReceipt($receipt,$request->user()->id,$data['rejection_reason']);} catch(RuntimeException $e){return back()->with('error',$e->getMessage());}
        return back()->with('success','Đã từ chối phiếu nhập.');
    }

    public function quarantine(Request $request, AdvancedInventoryService $service): RedirectResponse
    {
        $data=$request->validate(['inventory_location_id'=>['required','exists:inventory_locations,id'],'book_id'=>['required','exists:books,id'],'quantity'=>['required','integer','min:1'],'issue_description'=>['nullable','string','max:2000']]);
        try {$repair=$service->quarantine($data['inventory_location_id'],$data['book_id'],$data['quantity'],$request->user()->id,$data['issue_description']??null);} catch(RuntimeException $e){return back()->with('error',$e->getMessage());}
        return back()->with('success','Đã cách ly sách hỏng. Mã phiếu: '.$repair->repair_code);
    }
    public function completeRepair(Request $request, InventoryRepair $repair, AdvancedInventoryService $service): RedirectResponse
    {
        $data=$request->validate(['resolution_note'=>['required','string','max:2000'],'repair_cost'=>['nullable','numeric','min:0']]);
        try {$service->completeRepair($repair,$request->user()->id,$data['resolution_note'],$data['repair_cost']??0);} catch(RuntimeException $e){return back()->with('error',$e->getMessage());}
        return back()->with('success','Đã hoàn tất sửa chữa và đưa sách trở lại khả dụng.');
    }
    public function writeOffRepair(Request $request, InventoryRepair $repair, AdvancedInventoryService $service): RedirectResponse
    {
        $data=$request->validate(['resolution_note'=>['required','string','max:2000']]);
        try {$service->writeOffRepair($repair,$request->user()->id,$data['resolution_note']);} catch(RuntimeException $e){return back()->with('error',$e->getMessage());}
        return back()->with('success','Đã thanh lý số sách hỏng khỏi tồn vật lý.');
    }
    public function allocateDisplay(Request $request, AdvancedInventoryService $service): RedirectResponse
    {
        $data=$request->validate(['inventory_location_id'=>['required','exists:inventory_locations,id'],'book_id'=>['required','exists:books,id'],'quantity'=>['required','integer','min:1'],'display_area'=>['nullable','string','max:120']]);
        try {$service->allocateDisplay($data['inventory_location_id'],$data['book_id'],$data['quantity'],$request->user()->id,$data['display_area']??null);} catch(RuntimeException $e){return back()->with('error',$e->getMessage());}
        return back()->with('success','Đã phân bổ sách trưng bày và giảm tồn khả dụng.');
    }
    public function releaseDisplay(DisplayAllocation $allocation, Request $request, AdvancedInventoryService $service): RedirectResponse
    {
        try {$service->releaseDisplay($allocation,$request->user()->id);} catch(RuntimeException $e){return back()->with('error',$e->getMessage());}
        return back()->with('success','Đã thu hồi sách trưng bày về tồn khả dụng.');
    }
    public function barcodeLookup(Request $request): View
    {
        $data=$request->validate(['barcode'=>['required','string','max:80']]);
        $book=Book::where('barcode',$data['barcode'])->orWhere('isbn',$data['barcode'])->firstOrFail();
        return view('admin.inventory.barcode-result',compact('book'));
    }
}
