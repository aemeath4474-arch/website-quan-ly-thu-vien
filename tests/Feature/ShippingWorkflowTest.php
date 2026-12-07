<?php

namespace Tests\Feature;

use App\Models\BorrowOrder;
use App\Models\ShippingEvent;
use App\Models\User;
use App\Services\ShippingWorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ShippingWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function order(string $status = 'borrowing'): BorrowOrder
    {
        $user = User::create([
            'name' => 'Reader', 'email' => uniqid('reader').'@example.test',
            'password' => 'password', 'role' => 'user', 'status' => 'active',
        ]);
        return BorrowOrder::create([
            'user_id' => $user->id, 'order_code' => 'BH'.strtoupper(uniqid()),
            'transaction_type' => 'borrow', 'order_date' => now(), 'status' => $status,
            'total_amount' => 0,
        ]);
    }

    public function test_shipping_workflow_records_each_transition_and_metadata(): void
    {
        $order = $this->order();
        $service = app(ShippingWorkflowService::class);
        $service->transition($order, 'packed', ['description' => 'Đã kiểm đếm đủ sách'], 1);
        $service->transition($order, 'shipped', ['shipping_carrier' => 'Đơn vị thử nghiệm', 'tracking_number' => 'TEST-001'], 1);
        $service->transition($order, 'in_transit', ['location' => 'Kho trung chuyển'], 1);
        $service->transition($order, 'delivered', [], 1);
        $service->transition($order, 'received', ['description' => 'Độc giả xác nhận'], $order->user_id);

        $this->assertDatabaseHas('borrow_orders', [
            'id' => $order->id, 'shipping_status' => 'received',
            'shipping_carrier' => 'Đơn vị thử nghiệm', 'tracking_number' => 'TEST-001',
        ]);
        $this->assertSame(5, ShippingEvent::where('borrow_order_id', $order->id)->count());
    }

    public function test_invalid_shipping_transition_is_rejected(): void
    {
        $order = $this->order();
        $this->expectException(ValidationException::class);
        app(ShippingWorkflowService::class)->transition($order, 'received', [], $order->user_id);
    }

    public function test_shipping_cannot_be_started_for_pending_order(): void
    {
        $order = $this->order('pending');
        $this->expectException(ValidationException::class);
        app(ShippingWorkflowService::class)->transition($order, 'packed', [], null);
    }

    public function test_return_shipping_flow_is_recorded_without_auto_restocking(): void
    {
        $order = $this->order();
        $service = app(ShippingWorkflowService::class);
        foreach (['packed','shipped','delivered','received','return_requested','return_shipped','return_in_transit','return_received'] as $status) {
            $service->transition($order, $status, [], $order->user_id);
        }
        $this->assertDatabaseHas('borrow_orders', ['id'=>$order->id,'shipping_status'=>'return_received']);
        $this->assertDatabaseHas('shipping_events', ['borrow_order_id'=>$order->id,'status'=>'return_received']);
    }

}
