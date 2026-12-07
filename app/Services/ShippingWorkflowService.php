<?php

namespace App\Services;

use App\Models\BorrowOrder;
use App\Models\ShippingEvent;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ShippingWorkflowService
{
    private const TRANSITIONS = [
        'not_required' => ['packed'],
        'pending' => ['packed'],
        'packed' => ['shipped'],
        'shipped' => ['in_transit', 'delivery_failed', 'delivered'],
        'in_transit' => ['out_for_delivery', 'delivery_failed', 'delivered'],
        'out_for_delivery' => ['delivery_failed', 'delivered'],
        'delivery_failed' => ['in_transit', 'out_for_delivery'],
        'delivered' => ['received'],
        'received' => ['return_requested'],
        'return_requested' => ['return_shipped'],
        'return_shipped' => ['return_in_transit', 'return_received'],
        'return_in_transit' => ['return_received'],
        'return_received' => [],
    ];

    public function transition(BorrowOrder $order, string $next, array $meta = [], ?int $actorId = null): BorrowOrder
    {
        return DB::transaction(function () use ($order, $next, $meta, $actorId) {
            $locked = BorrowOrder::query()->lockForUpdate()->findOrFail($order->id);
            $current = $locked->shipping_status ?: 'not_required';
            if (!in_array($next, self::TRANSITIONS[$current] ?? [], true)) {
                throw ValidationException::withMessages(['shipping_status' => "Không thể chuyển trạng thái giao nhận từ {$current} sang {$next}."]);
            }
            if (!in_array($locked->status, ['borrowing', 'overdue'], true)) {
                throw ValidationException::withMessages(['order' => 'Chỉ đơn đã được duyệt và xuất sách mới được xử lý giao nhận.']);
            }

            $now = now();
            $updates = ['shipping_status' => $next];
            if ($next === 'packed') $updates['packed_at'] = $now;
            if ($next === 'shipped') $updates['shipped_at'] = $now;
            if ($next === 'delivered') $updates['delivered_at'] = $now;
            if ($next === 'received') $updates['received_confirmed_at'] = $now;
            if ($next === 'return_requested') $updates['return_requested_at'] = $now;
            if ($next === 'return_shipped') $updates['return_shipped_at'] = $now;
            if ($next === 'return_received') $updates['return_received_at'] = $now;
            foreach (['shipping_carrier', 'tracking_number', 'recipient_name', 'recipient_phone', 'shipping_address', 'shipping_fee', 'shipping_note', 'return_tracking_number'] as $field) {
                if (array_key_exists($field, $meta)) $updates[$field] = $meta[$field];
            }
            $locked->update($updates);

            $labels = [
                'packed' => 'Đã đóng gói', 'shipped' => 'Đã bàn giao vận chuyển',
                'in_transit' => 'Đang vận chuyển', 'out_for_delivery' => 'Đang giao đến người nhận',
                'delivery_failed' => 'Giao hàng không thành công', 'delivered' => 'Đơn vị vận chuyển báo đã giao',
                'received' => 'Người mượn xác nhận đã nhận sách',
                'return_requested' => 'Người mượn yêu cầu trả sách',
                'return_shipped' => 'Đã bàn giao sách trả cho vận chuyển',
                'return_in_transit' => 'Sách trả đang vận chuyển về thư viện',
                'return_received' => 'Thư viện đã nhận lại sách',
            ];
            ShippingEvent::create([
                'borrow_order_id' => $locked->id,
                'status' => $next,
                'title' => $labels[$next] ?? $next,
                'description' => $meta['description'] ?? null,
                'location' => $meta['location'] ?? null,
                'created_by' => $actorId,
                'occurred_at' => $now,
            ]);
            app(AuditService::class)->record('shipping.status.changed', $locked, ['shipping_status'=>$current], ['shipping_status'=>$next,'tracking_number'=>$locked->tracking_number], $actorId);
            return $locked->fresh(['shippingEvents']);
        });
    }
}
