<?php

namespace App\Http\Controllers;

use App\Models\BorrowOrder;
use App\Services\ShippingWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ShippingConfirmationController extends Controller
{
    public function confirm(Request $request, BorrowOrder $order, ShippingWorkflowService $workflow): RedirectResponse
    {
        abort_unless((int) $order->user_id === (int) $request->user()->id, 404);
        try {
            $workflow->transition($order, 'received', [
                'description' => 'Người mượn xác nhận đã nhận đủ sách.',
            ], $request->user()->id);
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }
        return back()->with('success', 'Đã xác nhận nhận sách.');
    }

    public function requestReturn(Request $request, BorrowOrder $order, ShippingWorkflowService $workflow): RedirectResponse
    {
        abort_unless((int)$order->user_id === (int)$request->user()->id, 404);
        try { $workflow->transition($order, 'return_requested', ['description'=>'Người mượn gửi yêu cầu trả sách.'], $request->user()->id); }
        catch (ValidationException $e) { return back()->withErrors($e->errors()); }
        return back()->with('success','Đã gửi yêu cầu trả sách.');
    }

}
