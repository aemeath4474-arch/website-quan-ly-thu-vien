<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Idempotent demonstration data for operational modules added in P6-P8.
 * This seeder creates reviewable demo records only; it does not mutate book
 * stock balances or create real payment credentials.
 */
class Phase8DemoOperationsSeeder extends Seeder
{
    public function run(): void
    {
        $adminId = DB::table('users')->where('email', 'admin@example.test')->value('id')
            ?: DB::table('users')->where('role', 'admin')->value('id');
        $reader = DB::table('users')->where('email', 'an@example.test')->first();
        $reader2 = DB::table('users')->where('email', 'binh@example.test')->first();
        $book = DB::table('books')->where('title', 'Mắt biếc')->first();
        $book2 = DB::table('books')->where('title', 'Clean Code')->first();
        $order = DB::table('borrow_orders')->where('order_code', 'LIB004')->first();
        $paidOrder = DB::table('borrow_orders')->where('order_code', 'LIB002')->first();
        $locationId = DB::table('inventory_locations')->where('code', 'MAIN')->value('id');

        if (!$adminId || !$reader || !$reader2 || !$book || !$book2 || !$locationId) {
            throw new \RuntimeException('Thiếu dữ liệu nền. Hãy chạy DatabaseSeeder trước Phase8DemoOperationsSeeder.');
        }

        // Reservation queue demo: one queued request visible to admin for FIFO handling.
        if (Schema::hasTable('book_reservations')) {
            DB::table('book_reservations')->updateOrInsert(['reservation_code' => 'RSV-DEMO-001'], [
                'user_id' => $reader2->id, 'book_id' => $book->id,
                'inventory_location_id' => $locationId, 'quantity' => 1,
                'transaction_type' => 'borrow', 'status' => 'queued',
                'requested_at' => now()->subMinutes(15), 'ready_until' => null,
                'fulfilled_order_id' => null, 'note' => 'Yêu cầu minh họa, chờ thủ thư xử lý theo FIFO.',
                'pickup_date' => now()->addDay()->toDateString(),
                'due_date' => now()->addDays(8)->toDateString(), 'pickup_time' => '09:00',
                'reservation_cart_id' => null, 'created_at' => now()->subMinutes(15), 'updated_at' => now()->subMinutes(15),
            ]);
        }

        // A borrowing order with a shipping task to populate the shipping queue.
        $shippingOrder = DB::table('borrow_orders')->where('order_code', 'LIB001')->first();
        if ($shippingOrder && Schema::hasColumn('borrow_orders', 'shipping_status')
            && $shippingOrder->shipping_status === 'not_required') {
            DB::table('borrow_orders')->where('id', $shippingOrder->id)->update([
                'shipping_status' => 'packed', 'shipping_carrier' => 'Đơn vị vận chuyển mẫu',
                'tracking_number' => 'BH-DEMO-SHIP-001', 'recipient_name' => $reader?->name,
                'recipient_phone' => $reader?->phone, 'shipping_address' => $reader?->address,
                'packed_at' => now()->subMinutes(10), 'shipping_note' => 'Đơn minh họa chờ bàn giao cho đơn vị vận chuyển.',
                'updated_at' => now(),
            ]);
            if (Schema::hasTable('shipping_events')) {
                DB::table('shipping_events')->updateOrInsert(
                    ['borrow_order_id' => $shippingOrder->id, 'status' => 'packed', 'title' => 'Đã đóng gói'],
                    ['description' => 'Đơn hàng mẫu đã được đóng gói và chờ bàn giao.', 'location' => 'Kho chính',
                     'created_by' => $adminId, 'occurred_at' => now()->subMinutes(10),
                     'created_at' => now()->subMinutes(10), 'updated_at' => now()->subMinutes(10)]
                );
            }
        }

        // Supplier and purchase-order workflow.
        if (Schema::hasTable('suppliers')) {
            DB::table('suppliers')->updateOrInsert(['code' => 'SUP-DEMO-01'], [
                'name' => 'Nhà sách và phát hành Tri Thức', 'contact_name' => 'Nguyễn Minh Hà',
                'phone' => '0901234567', 'email' => 'supplier@example.test',
                'address' => 'Hai Bà Trưng, Hà Nội', 'note' => 'Nhà cung cấp dữ liệu minh họa',
                'is_active' => true, 'updated_at' => now(), 'created_at' => now(),
            ]);
            $supplierId = DB::table('suppliers')->where('code', 'SUP-DEMO-01')->value('id');

            if (Schema::hasTable('purchase_orders') && Schema::hasTable('purchase_order_items')) {
                DB::table('purchase_orders')->updateOrInsert(['order_code' => 'PO-DEMO-001'], [
                    'supplier_id' => $supplierId, 'created_by' => $adminId, 'approved_by' => null,
                    'status' => 'submitted', 'expected_date' => now()->addDays(7)->toDateString(),
                    'supplier_reference' => 'SUP-REF-DEMO-001', 'note' => 'Đơn mua bổ sung sách mẫu, chờ quản trị duyệt.',
                    'submitted_at' => now()->subHour(), 'approved_at' => null,
                    'created_at' => now()->subHour(), 'updated_at' => now()->subHour(),
                ]);
                $poId = DB::table('purchase_orders')->where('order_code', 'PO-DEMO-001')->value('id');
                DB::table('purchase_order_items')->updateOrInsert(
                    ['purchase_order_id' => $poId, 'book_id' => $book->id],
                    ['quantity' => 8, 'received_quantity' => 0, 'unit_cost' => 52000, 'created_at' => now(), 'updated_at' => now()]
                );
            }

            if (Schema::hasTable('inventory_receipts') && Schema::hasTable('inventory_receipt_items')) {
                DB::table('inventory_receipts')->updateOrInsert(['receipt_code' => 'GR-DEMO-001'], [
                    'supplier_id' => $supplierId, 'inventory_location_id' => $locationId,
                    'created_by' => $adminId, 'approved_by' => null, 'inventory_document_id' => null,
                    'status' => 'pending', 'supplier_reference' => 'SUP-REF-GR-001',
                    'note' => 'Phiếu nhập minh họa, đang chờ duyệt; chưa cộng tồn kho.',
                    'submitted_at' => now()->subMinutes(30), 'approved_at' => null,
                    'rejection_reason' => null, 'created_at' => now()->subMinutes(30), 'updated_at' => now()->subMinutes(30),
                ]);
                $receiptId = DB::table('inventory_receipts')->where('receipt_code', 'GR-DEMO-001')->value('id');
                DB::table('inventory_receipt_items')->updateOrInsert(
                    ['inventory_receipt_id' => $receiptId, 'book_id' => $book2->id],
                    ['quantity' => 5, 'unit_cost' => 180000, 'created_at' => now(), 'updated_at' => now()]
                );
            }
        }

        // Quarantine/repair queue. Pending records do not change available stock.
        if (Schema::hasTable('inventory_repairs')) {
            DB::table('inventory_repairs')->updateOrInsert(['repair_code' => 'REP-DEMO-001'], [
                'inventory_location_id' => $locationId, 'book_id' => $book2->id,
                'created_by' => $adminId, 'completed_by' => null, 'quantity' => 1,
                'status' => 'pending', 'repair_cost' => 0,
                'issue_description' => 'Bìa sách bị bong, cần kiểm tra và sửa chữa.',
                'resolution_note' => null, 'completed_at' => null,
                'created_at' => now()->subMinutes(20), 'updated_at' => now()->subMinutes(20),
            ]);
        }

        // Reader profiles.
        if (Schema::hasTable('reader_profiles')) {
            foreach ([[$reader->id, 'DG-DEMO-001'], [$reader2->id, 'DG-DEMO-002']] as [$userId, $code]) {
                DB::table('reader_profiles')->updateOrInsert(['user_id' => $userId], [
                    'reader_code' => $code, 'identity_number' => null,
                    'date_of_birth' => null, 'card_status' => 'active',
                    'card_expires_at' => now()->addYear()->toDateString(),
                    'verification_note' => 'Hồ sơ minh họa; cần cập nhật giấy tờ khi sử dụng thực tế.',
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }

        // Deposit, fine, refund and payment transaction samples.
        if ($order && Schema::hasTable('deposits')) {
            DB::table('deposits')->updateOrInsert(['payment_reference' => 'DEMO-DEPOSIT-LIB004'], [
                'order_id' => $order->id, 'user_id' => $order->user_id, 'amount' => 100000,
                'refunded_amount' => 0, 'status' => 'pending', 'paid_at' => null, 'refunded_at' => null,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        if ($paidOrder && Schema::hasTable('fines')) {
            $itemId = DB::table('borrow_order_items')->where('order_id', $paidOrder->id)->value('id');
            DB::table('fines')->updateOrInsert(
                ['order_id' => $paidOrder->id, 'type' => 'damage_demo'],
                ['order_item_id' => $itemId, 'user_id' => $paidOrder->user_id,
                 'description' => 'Khoản phí minh họa để kiểm tra màn hình phí phạt; chưa thu tiền.',
                 'amount' => 30000, 'paid_amount' => 0, 'status' => 'unpaid', 'created_by' => $adminId,
                 'created_at' => now(), 'updated_at' => now()]
            );
        }
        $paymentId = $paidOrder ? DB::table('payments')->where('order_id', $paidOrder->id)->where('status', 'completed')->value('id') : null;
        if ($paymentId && Schema::hasTable('refunds')) {
            DB::table('refunds')->updateOrInsert(['provider_reference' => 'DEMO-REFUND-001'], [
                'payment_id' => $paymentId, 'deposit_id' => null, 'user_id' => $paidOrder->user_id,
                'amount' => 15000, 'reason' => 'Yêu cầu hoàn khoản thu thừa minh họa.',
                'status' => 'pending', 'processed_by' => null, 'processed_at' => null,
                'payout_method' => 'bank_transfer', 'processing_note' => null,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            if (Schema::hasTable('payment_transactions')) {
                DB::table('payment_transactions')->updateOrInsert(['request_reference' => 'DEMO-TXN-001'], [
                    'payment_id' => $paymentId, 'gateway' => 'demo', 'gateway_transaction_id' => 'DEMO-GW-001',
                    'amount' => DB::table('payments')->where('id', $paymentId)->value('amount'),
                    'status' => 'success', 'request_payload' => json_encode(['demo' => true]),
                    'response_payload' => json_encode(['message' => 'Dữ liệu minh họa']),
                    'paid_at' => now()->subDays(3), 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }

        // Financial ledger demonstration entries; unique references make reruns safe.
        if (Schema::hasTable('financial_ledger_entries')) {
            foreach ([
                ['DEMO-LEDGER-IN-001', 'rental_income', 'in', 15000, $paidOrder?->id, $reader2->id, 'Khoản thu thuê sách minh họa'],
                ['DEMO-LEDGER-OUT-001', 'refund', 'out', 5000, $paidOrder?->id, $reader2->id, 'Khoản chi hoàn tiền minh họa'],
            ] as [$reference, $type, $direction, $amount, $orderId, $userId, $description]) {
                DB::table('financial_ledger_entries')->updateOrInsert(['reference' => $reference], [
                    'user_id' => $userId, 'order_id' => $orderId, 'entry_type' => $type,
                    'direction' => $direction, 'amount' => $amount, 'source_type' => 'demo', 'source_id' => null,
                    'payment_method' => 'bank_transfer', 'description' => $description,
                    'created_by' => $adminId, 'occurred_at' => now()->subDays(2),
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }

        // Wallet account is created with zero balance; no artificial cash balance is added.
        if (Schema::hasTable('wallet_accounts')) {
            DB::table('wallet_accounts')->insertOrIgnore([
                'user_id' => $reader->id, 'balance' => 0, 'status' => 'active',
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        // Audit trail examples for admin audit screen.
        if (Schema::hasTable('audit_logs')) {
            DB::table('audit_logs')->updateOrInsert(['action' => 'demo.seeded.phase8', 'subject_type' => 'BookhubDemo', 'subject_id' => 1], [
                'user_id' => $adminId, 'before_data' => null,
                'after_data' => json_encode(['modules' => ['procurement', 'repairs', 'readers', 'finance'], 'demo' => true]),
                'ip_address' => '127.0.0.1', 'user_agent' => 'Bookhub demo seeder',
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }
}
