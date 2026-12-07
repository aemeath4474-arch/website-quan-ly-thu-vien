<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BorrowOrder;
use App\Services\ShippingWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Validation\ValidationException;

class ShippingController extends Controller
{
    public function index(Request $request): View
    {
        $orders = BorrowOrder::with(['user','deliveryEvidences'])
            ->whereIn('status', ['borrowing', 'overdue'])
            ->when($request->filled('shipping_status'), fn ($q) => $q->where('shipping_status', $request->shipping_status))
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = trim($request->string('q')->toString());
                $q->where(fn ($sub) => $sub->where('order_code', 'like', "%{$term}%")
                    ->orWhere('tracking_number', 'like', "%{$term}%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$term}%")));
            })->latest()->paginate(20)->withQueryString();

        return view('admin.shipping.index', compact('orders'));
    }

    public function update(Request $request, BorrowOrder $order, ShippingWorkflowService $workflow): RedirectResponse
    {
        $data = $request->validate([
            'shipping_status' => ['required', 'in:packed,shipped,in_transit,out_for_delivery,delivery_failed,delivered,return_shipped,return_in_transit,return_received'],
            'shipping_carrier' => ['nullable', 'string', 'max:100'],
            'tracking_number' => ['nullable', 'string', 'max:120'],
            'return_tracking_number' => ['nullable', 'string', 'max:120'],
            'recipient_name' => ['nullable', 'string', 'max:120'],
            'recipient_phone' => ['nullable', 'string', 'max:30'],
            'shipping_address' => ['nullable', 'string', 'max:2000'],
            'shipping_fee' => ['nullable', 'numeric', 'min:0', 'max:100000000'],
            'location' => ['nullable', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:2000'],
            'shipping_note' => ['nullable', 'string', 'max:2000'],
        ]);
        try {
            $workflow->transition($order, $data['shipping_status'], $data, $request->user()->id);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            report($e);
            return back()->with('error', 'Không thể cập nhật giao nhận. Vui lòng thử lại.');
        }
        return back()->with('success', 'Đã cập nhật trạng thái giao nhận và ghi nhật ký.');
    }

    public function evidence(\Illuminate\Http\Request $request, BorrowOrder $order): RedirectResponse
    {
        $data = $request->validate(['kind'=>['required','in:dispatch,delivery,return,condition'],'file'=>['required','file','mimes:jpg,jpeg,png,pdf','max:5120'],'description'=>['nullable','string','max:500']]);
        $path = $data['file']->store('shipping-evidence/'.$order->id, 'local');
        \App\Models\DeliveryEvidence::create(['borrow_order_id'=>$order->id,'uploaded_by'=>$request->user()->id,'kind'=>$data['kind'],'file_path'=>$path,'description'=>$data['description'] ?? null]);
        app(\App\Services\AuditService::class)->record('shipping.evidence.uploaded',$order,null,['kind'=>$data['kind'],'file_path'=>$path]);
        return back()->with('success','Đã lưu ảnh/tài liệu minh chứng giao nhận.');
    }

}
