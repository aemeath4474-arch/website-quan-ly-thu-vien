<?php
namespace App\Services;

use App\Models\{Book,DisplayAllocation,InventoryLocation,InventoryReceipt,InventoryRepair,InventoryStock,ReservationCart,ReservationCartItem,BookReservation,PurchaseOrder};
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class AdvancedInventoryService
{
    public function createPurchaseOrder(array $data, int $userId): PurchaseOrder
    {
        return DB::transaction(function () use ($data, $userId) {
            $order = PurchaseOrder::create([
                'order_code' => 'PO-' . now()->format('ymdHis') . '-' . Str::upper(Str::random(4)),
                'supplier_id' => $data['supplier_id'], 'created_by' => $userId,
                'status' => 'draft', 'expected_date' => $data['expected_date'] ?? null,
                'supplier_reference' => $data['supplier_reference'] ?? null, 'note' => $data['note'] ?? null,
            ]);
            foreach ($data['items'] as $line) $order->items()->create([
                'book_id' => $line['book_id'], 'quantity' => $line['quantity'],
                'unit_cost' => $line['unit_cost'] ?? 0, 'received_quantity' => 0,
            ]);
            return $order->load('items.book','supplier');
        });
    }

    public function submitPurchaseOrder(PurchaseOrder $order): void
    {
        DB::transaction(function () use ($order) {
            $o=PurchaseOrder::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if($o->status!=='draft' || !$o->items()->exists()) throw new RuntimeException('Chỉ đơn mua nháp có ít nhất một dòng mới được gửi duyệt.');
            $o->update(['status'=>'submitted','submitted_at'=>now()]);
        });
    }

    public function approvePurchaseOrder(PurchaseOrder $order, int $userId): void
    {
        DB::transaction(function () use ($order,$userId) {
            $o=PurchaseOrder::whereKey($order->id)->lockForUpdate()->firstOrFail();
            if($o->status!=='submitted') throw new RuntimeException('Đơn mua không ở trạng thái chờ duyệt.');
            $o->update(['status'=>'approved','approved_by'=>$userId,'approved_at'=>now()]);
        });
    }

    public function createReceipt(array $data, int $userId): InventoryReceipt
    {
        return DB::transaction(function () use ($data, $userId) {
            if (!empty($data['purchase_order_id'])) {
                $po = PurchaseOrder::with('supplier')->whereKey($data['purchase_order_id'])->firstOrFail();
                if (isset($data['supplier_id']) && (int)$data['supplier_id'] !== (int)$po->supplier_id) throw new RuntimeException('Nhà cung cấp của phiếu nhập phải trùng với đơn mua.');
                $data['supplier_id'] = $po->supplier_id;
            }
            $receipt = InventoryReceipt::create([
                'receipt_code' => 'RCV-' . now()->format('ymdHis') . '-' . Str::upper(Str::random(4)),
                'supplier_id' => $data['supplier_id'] ?? null,
                'purchase_order_id' => $data['purchase_order_id'] ?? null,
                'inventory_location_id' => $data['inventory_location_id'],
                'created_by' => $userId,
                'status' => 'draft',
                'supplier_reference' => $data['supplier_reference'] ?? null,
                'note' => $data['note'] ?? null,
            ]);
            foreach ($data['items'] as $line) {
                $receipt->items()->create([
                    'book_id' => $line['book_id'],
                    'quantity' => $line['quantity'],
                    'unit_cost' => $line['unit_cost'] ?? 0,
                ]);
            }
            return $receipt->load('items.book');
        });
    }

    public function submitReceipt(InventoryReceipt $receipt): void
    {
        DB::transaction(function () use ($receipt) {
            $r = InventoryReceipt::whereKey($receipt->id)->lockForUpdate()->firstOrFail();
            if ($r->status !== 'draft') throw new RuntimeException('Chỉ phiếu nháp mới được gửi duyệt.');
            if (!$r->items()->exists()) throw new RuntimeException('Phiếu nhập phải có ít nhất một đầu sách.');
            $r->update(['status' => 'pending', 'submitted_at' => now()]);
        });
    }

    public function approveReceipt(InventoryReceipt $receipt, int $userId, InventoryWorkflowService $workflow): void
    {
        DB::transaction(function () use ($receipt, $userId, $workflow) {
            $r = InventoryReceipt::with('items')->whereKey($receipt->id)->lockForUpdate()->firstOrFail();
            if ($r->status !== 'pending') throw new RuntimeException('Phiếu nhập không ở trạng thái chờ duyệt.');
            $purchaseOrder = $r->purchase_order_id ? PurchaseOrder::with('items')->whereKey($r->purchase_order_id)->lockForUpdate()->firstOrFail() : null;
            if ($purchaseOrder && !in_array($purchaseOrder->status, ['approved','partially_received'], true)) throw new RuntimeException('Đơn mua liên kết chưa được duyệt hoặc đã hoàn tất.');
            if ($purchaseOrder) {
                foreach ($r->items as $line) {
                    $poLine = $purchaseOrder->items->firstWhere('book_id', $line->book_id);
                    if (!$poLine || ((int)$poLine->received_quantity + (int)$line->quantity) > (int)$poLine->quantity) throw new RuntimeException('Số lượng nhập vượt số lượng còn lại của đơn mua.');
                }
            }
            $doc = $workflow->process([
                'type' => 'receipt',
                'to_location_id' => $r->inventory_location_id,
                'reference' => $r->supplier_reference ?: $r->receipt_code,
                'note' => 'Nhập theo phiếu ' . $r->receipt_code . '. ' . ($r->note ?? ''),
                'items' => $r->items->map(fn ($i) => ['book_id' => $i->book_id, 'quantity' => $i->quantity])->all(),
            ], $userId);
            $r->update(['status' => 'approved', 'approved_by' => $userId, 'approved_at' => now(), 'inventory_document_id' => $doc->id]);
            if ($purchaseOrder) {
                foreach ($r->items as $line) {
                    $poLine = $purchaseOrder->items->firstWhere('book_id', $line->book_id);
                    $poLine->increment('received_quantity', (int)$line->quantity);
                }
                $purchaseOrder->load('items');
                $allReceived = $purchaseOrder->items->every(fn($line) => (int)$line->received_quantity >= (int)$line->quantity);
                $anyReceived = $purchaseOrder->items->contains(fn($line) => (int)$line->received_quantity > 0);
                $purchaseOrder->update(['status' => $allReceived ? 'received' : ($anyReceived ? 'partially_received' : 'approved')]);
            }
        });
    }

    public function rejectReceipt(InventoryReceipt $receipt, int $userId, string $reason): void
    {
        DB::transaction(function () use ($receipt, $userId, $reason) {
            $r = InventoryReceipt::whereKey($receipt->id)->lockForUpdate()->firstOrFail();
            if ($r->status !== 'pending') throw new RuntimeException('Chỉ phiếu chờ duyệt mới được từ chối.');
            $r->update(['status' => 'rejected', 'approved_by' => $userId, 'rejection_reason' => $reason]);
        });
    }

    public function quarantine(int $locationId, int $bookId, int $qty, int $userId, ?string $reason = null): InventoryRepair
    {
        return DB::transaction(function () use ($locationId, $bookId, $qty, $userId, $reason) {
            $book = Book::whereKey($bookId)->lockForUpdate()->firstOrFail();
            $stock = InventoryStock::where('inventory_location_id', $locationId)->where('book_id', $bookId)->lockForUpdate()->firstOrFail();
            if ($qty < 1 || $stock->available_quantity < $qty || $book->available_copies < $qty) throw new RuntimeException('Không đủ sách khả dụng để chuyển cách ly.');
            $stock->decrement('available_quantity', $qty);
            $stock->increment('damaged_quantity', $qty);
            $book->decrement('available_copies', $qty);
            $this->logStock($locationId, $bookId, $userId, 'issue', $qty, (int)$stock->quantity, (int)$stock->quantity, (int)$stock->available_quantity + $qty, (int)$stock->available_quantity, 'Cách ly sách hỏng');
            return InventoryRepair::create([
                'repair_code' => 'REP-' . now()->format('ymdHis') . '-' . Str::upper(Str::random(4)),
                'inventory_location_id' => $locationId, 'book_id' => $bookId,
                'created_by' => $userId, 'quantity' => $qty, 'status' => 'pending',
                'issue_description' => $reason,
            ]);
        });
    }

    public function completeRepair(InventoryRepair $repair, int $userId, string $resolution, float $cost = 0): void
    {
        DB::transaction(function () use ($repair, $userId, $resolution, $cost) {
            $r = InventoryRepair::whereKey($repair->id)->lockForUpdate()->firstOrFail();
            if ($r->status !== 'pending') throw new RuntimeException('Phiếu sửa chữa không còn ở trạng thái chờ xử lý.');
            $book = Book::whereKey($r->book_id)->lockForUpdate()->firstOrFail();
            $stock = InventoryStock::where('inventory_location_id', $r->inventory_location_id)->where('book_id', $r->book_id)->lockForUpdate()->firstOrFail();
            if ($stock->damaged_quantity < $r->quantity) throw new RuntimeException('Số sách cách ly không đủ để hoàn tất sửa chữa.');
            $stock->decrement('damaged_quantity', $r->quantity);
            $stock->increment('available_quantity', $r->quantity);
            $book->increment('available_copies', $r->quantity);
            $this->logStock($r->inventory_location_id, $r->book_id, $userId, 'receipt', $r->quantity, (int)$stock->quantity, (int)$stock->quantity, (int)$stock->available_quantity - $r->quantity, (int)$stock->available_quantity, 'Sách sửa chữa được đưa lại vào lưu thông');
            $r->update(['status' => 'completed', 'completed_by' => $userId, 'completed_at' => now(), 'resolution_note' => $resolution, 'repair_cost' => $cost]);
        });
    }

    public function writeOffRepair(InventoryRepair $repair, int $userId, string $reason): void
    {
        DB::transaction(function () use ($repair, $userId, $reason) {
            $r = InventoryRepair::whereKey($repair->id)->lockForUpdate()->firstOrFail();
            if ($r->status !== 'pending') throw new RuntimeException('Phiếu không còn ở trạng thái chờ xử lý.');
            $book = Book::whereKey($r->book_id)->lockForUpdate()->firstOrFail();
            $stock = InventoryStock::where('inventory_location_id', $r->inventory_location_id)->where('book_id', $r->book_id)->lockForUpdate()->firstOrFail();
            if ($stock->damaged_quantity < $r->quantity || $stock->quantity < $r->quantity || $book->total_copies < $r->quantity) throw new RuntimeException('Số lượng cách ly không khớp tồn vật lý.');
            $stock->decrement('damaged_quantity', $r->quantity);
            $stock->decrement('quantity', $r->quantity);
            $book->decrement('total_copies', $r->quantity);
            $this->logStock($r->inventory_location_id, $r->book_id, $userId, 'issue', $r->quantity, (int)$stock->quantity + $r->quantity, (int)$stock->quantity, (int)$stock->available_quantity, (int)$stock->available_quantity, 'Thanh lý sách hỏng');
            $r->update(['status' => 'written_off', 'completed_by' => $userId, 'completed_at' => now(), 'resolution_note' => $reason]);
        });
    }

    public function allocateDisplay(int $locationId, int $bookId, int $qty, int $userId, ?string $area): DisplayAllocation
    {
        return DB::transaction(function () use ($locationId, $bookId, $qty, $userId, $area) {
            $book = Book::whereKey($bookId)->lockForUpdate()->firstOrFail();
            $stock = InventoryStock::where('inventory_location_id', $locationId)->where('book_id', $bookId)->lockForUpdate()->firstOrFail();
            if ($qty < 1 || $stock->available_quantity < $qty || $book->available_copies < $qty) throw new RuntimeException('Không đủ tồn khả dụng để phân bổ trưng bày.');
            $stock->decrement('available_quantity', $qty);
            $book->decrement('available_copies', $qty);
            $this->logStock($locationId, $bookId, $userId, 'issue', $qty, (int)$stock->quantity, (int)$stock->quantity, (int)$stock->available_quantity + $qty, (int)$stock->available_quantity, 'Phân bổ sách trưng bày');
            return DisplayAllocation::create([
                'allocation_code' => 'DSP-' . now()->format('ymdHis') . '-' . Str::upper(Str::random(4)),
                'inventory_location_id' => $locationId, 'book_id' => $bookId,
                'created_by' => $userId, 'quantity' => $qty, 'display_area' => $area,
            ]);
        });
    }

    public function releaseDisplay(DisplayAllocation $allocation, int $userId): void
    {
        DB::transaction(function () use ($allocation, $userId) {
            $a = DisplayAllocation::whereKey($allocation->id)->lockForUpdate()->firstOrFail();
            if ($a->status !== 'active') throw new RuntimeException('Sách trưng bày đã được thu hồi trước đó.');
            $book = Book::whereKey($a->book_id)->lockForUpdate()->firstOrFail();
            $stock = InventoryStock::where('inventory_location_id', $a->inventory_location_id)->where('book_id', $a->book_id)->lockForUpdate()->firstOrFail();
            if ($stock->available_quantity + $a->quantity > $stock->quantity - $stock->damaged_quantity) throw new RuntimeException('Tồn khả dụng sau thu hồi vượt tồn sách lành.');
            $stock->increment('available_quantity', $a->quantity);
            $book->increment('available_copies', $a->quantity);
            $this->logStock($a->inventory_location_id, $a->book_id, $userId, 'receipt', $a->quantity, (int)$stock->quantity, (int)$stock->quantity, (int)$stock->available_quantity - $a->quantity, (int)$stock->available_quantity, 'Thu hồi sách trưng bày');
            $a->update(['status' => 'released', 'released_by' => $userId, 'released_at' => now()]);
        });
    }

    private function logStock(int $locationId, int $bookId, int $userId, string $type, int $qty, int $before, int $after, int $availableBefore, int $availableAfter, string $note): void
    {
        \App\Models\InventoryTransaction::create([
            'transaction_code' => 'ADV-' . now()->format('ymdHis') . '-' . Str::upper(Str::random(5)),
            'inventory_location_id' => $locationId,
            'book_id' => $bookId,
            'created_by' => $userId,
            'type' => $type,
            'quantity' => $qty,
            'quantity_before' => $before,
            'quantity_after' => $after,
            'available_quantity_before' => $availableBefore,
            'available_quantity_after' => $availableAfter,
            'reference' => null,
            'note' => $note,
        ]);
    }
}
