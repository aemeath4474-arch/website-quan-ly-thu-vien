<?php

namespace App\Services;

use App\Models\Book;
use App\Models\InventoryDocument;
use App\Models\InventoryDocumentItem;
use App\Models\InventoryLocation;
use App\Models\InventoryStock;
use App\Models\InventoryTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class InventoryWorkflowService
{
    public function process(array $data, int $userId): InventoryDocument
    {
        return DB::transaction(function () use ($data, $userId) {
            $type = $data['type'];
            $from = !empty($data['from_location_id'])
                ? InventoryLocation::whereKey($data['from_location_id'])->where('is_active', true)->lockForUpdate()->firstOrFail()
                : null;
            $to = !empty($data['to_location_id'])
                ? InventoryLocation::whereKey($data['to_location_id'])->where('is_active', true)->lockForUpdate()->firstOrFail()
                : null;

            if (in_array($type, ['issue', 'transfer', 'writeoff', 'stocktake'], true) && !$from) {
                throw new RuntimeException('Vui lòng chọn kho nguồn đang hoạt động.');
            }
            if (in_array($type, ['receipt', 'transfer'], true) && !$to) {
                throw new RuntimeException('Vui lòng chọn kho đích đang hoạt động.');
            }
            if ($type === 'transfer' && $from->id === $to->id) {
                throw new RuntimeException('Kho nguồn và kho đích phải khác nhau.');
            }

            $bookIds = array_map('intval', array_column($data['items'], 'book_id'));
            if (count($bookIds) !== count(array_unique($bookIds))) {
                throw new RuntimeException('Mỗi đầu sách chỉ được xuất hiện một lần trong cùng chứng từ.');
            }

            $doc = InventoryDocument::create([
                'document_code' => 'DOC-' . now()->format('ymdHis') . '-' . Str::upper(Str::random(4)),
                'type' => $type,
                'created_by' => $userId,
                'from_location_id' => $from?->id,
                'to_location_id' => $to?->id,
                'reference' => $data['reference'] ?? null,
                'note' => $data['note'] ?? null,
            ]);

            foreach ($data['items'] as $line) {
                $book = Book::whereKey($line['book_id'])->lockForUpdate()->firstOrFail();
                $qty = (int) $line['quantity'];
                if ($type === 'writeoff' && !in_array($line['condition'] ?? null, ['damaged', 'lost'], true)) {
                    throw new RuntimeException('Ghi giảm kho phải chọn lý do sách hỏng hoặc mất.');
                }
                if ($qty < 0 || ($qty === 0 && $type !== 'stocktake')) {
                    throw new RuntimeException('Số lượng phải lớn hơn 0; kiểm kê có thể bằng 0.');
                }

                $source = null;
                $before = $after = $availableBefore = $availableAfter = 0;
                if ($from) {
                    $source = InventoryStock::firstOrCreate(
                        ['inventory_location_id' => $from->id, 'book_id' => $book->id],
                        ['quantity' => 0, 'available_quantity' => 0]
                    );
                    $source = InventoryStock::whereKey($source->id)->lockForUpdate()->firstOrFail();
                    $before = (int) $source->quantity;
                    $after = $before;
                    $availableBefore = (int) $source->available_quantity;
                    $availableAfter = $availableBefore;
                }

                if ($type === 'receipt') {
                    $dest = InventoryStock::firstOrCreate(
                        ['inventory_location_id' => $to->id, 'book_id' => $book->id],
                        ['quantity' => 0, 'available_quantity' => 0]
                    );
                    $dest = InventoryStock::whereKey($dest->id)->lockForUpdate()->firstOrFail();
                    $before = (int) $dest->quantity;
                    $availableBefore = (int) $dest->available_quantity;
                    $after = $before + $qty;
                    $availableAfter = $availableBefore + $qty;
                    $dest->update(['quantity' => $after, 'available_quantity' => $availableAfter]);
                    $book->increment('total_copies', $qty);
                    $book->increment('available_copies', $qty);
                    $this->log($to, $book, $userId, 'receipt', $qty, $before, $after, $availableBefore, $availableAfter, $doc);
                } elseif (in_array($type, ['issue', 'writeoff'], true)) {
                    $this->assertAvailable($source, $book, $qty);
                    $after = $before - $qty;
                    $availableAfter = $availableBefore - $qty;
                    $source->update(['quantity' => $after, 'available_quantity' => $availableAfter]);
                    $book->decrement('total_copies', $qty);
                    $book->decrement('available_copies', $qty);
                    $this->log($from, $book, $userId, 'issue', $qty, $before, $after, $availableBefore, $availableAfter, $doc);
                } elseif ($type === 'transfer') {
                    $this->assertAvailable($source, $book, $qty);
                    $dest = InventoryStock::firstOrCreate(
                        ['inventory_location_id' => $to->id, 'book_id' => $book->id],
                        ['quantity' => 0, 'available_quantity' => 0]
                    );
                    $dest = InventoryStock::whereKey($dest->id)->lockForUpdate()->firstOrFail();
                    $destBefore = (int) $dest->quantity;
                    $destAvailableBefore = (int) $dest->available_quantity;
                    $source->update(['quantity' => $before - $qty, 'available_quantity' => $availableBefore - $qty]);
                    $dest->update(['quantity' => $destBefore + $qty, 'available_quantity' => $destAvailableBefore + $qty]);
                    $after = $before - $qty;
                    $availableAfter = $availableBefore - $qty;
                    $this->log($from, $book, $userId, 'issue', $qty, $before, $after, $availableBefore, $availableAfter, $doc);
                    $this->log($to, $book, $userId, 'receipt', $qty, $destBefore, $destBefore + $qty, $destAvailableBefore, $destAvailableBefore + $qty, $doc);
                } else { // stocktake: quantity is physical count at selected location
                    $count = $qty;
                    $delta = $count - $before;
                    $nonAvailable = max(0, $before - $availableBefore); // currently borrowed or reserved at this location
                    if ($count < $nonAvailable) {
                        throw new RuntimeException('Số kiểm kê thấp hơn số sách đang được mượn/giữ tại vị trí này.');
                    }
                    $newAvailable = $count - $nonAvailable;
                    $availableDelta = $newAvailable - $availableBefore;
                    if ($availableDelta < 0 && abs($availableDelta) > (int) $book->available_copies) {
                        throw new RuntimeException('Điều chỉnh vượt quá tổng số sách khả dụng của đầu sách.');
                    }
                    $source->update(['quantity' => $count, 'available_quantity' => $newAvailable]);
                    if ($delta > 0) $book->increment('total_copies', $delta);
                    elseif ($delta < 0) $book->decrement('total_copies', abs($delta));
                    if ($availableDelta > 0) $book->increment('available_copies', $availableDelta);
                    elseif ($availableDelta < 0) $book->decrement('available_copies', abs($availableDelta));
                    $after = $count;
                    $availableAfter = $newAvailable;
                    if ($delta !== 0 || $availableDelta !== 0) {
                        $this->log($from, $book, $userId, $delta >= 0 ? 'receipt' : 'issue', abs($delta), $before, $after, $availableBefore, $availableAfter, $doc);
                    }
                }

                InventoryDocumentItem::create([
                    'inventory_document_id' => $doc->id,
                    'book_id' => $book->id,
                    'quantity' => $qty,
                    'quantity_before' => $before,
                    'quantity_after' => $after,
                    'available_quantity_before' => $availableBefore,
                    'available_quantity_after' => $availableAfter,
                    'condition' => $line['condition'] ?? null,
                ]);
            }

            return $doc->load('items.book');
        });
    }

    private function assertAvailable(InventoryStock $stock, Book $book, int $qty): void
    {
        if ((int) $stock->quantity < $qty || (int) $stock->available_quantity < $qty || (int) $book->available_copies < $qty) {
            throw new RuntimeException('Tồn khả dụng tại kho nguồn không đủ.');
        }
    }

    private function log(
        InventoryLocation $location,
        Book $book,
        int $userId,
        string $type,
        int $qty,
        int $before,
        int $after,
        int $availableBefore,
        int $availableAfter,
        InventoryDocument $doc
    ): void {
        InventoryTransaction::create([
            'transaction_code' => 'INV-' . now()->format('ymdHis') . '-' . Str::upper(Str::random(5)),
            'inventory_location_id' => $location->id,
            'book_id' => $book->id,
            'created_by' => $userId,
            'type' => $type,
            'quantity' => $qty,
            'quantity_before' => $before,
            'quantity_after' => $after,
            'available_quantity_before' => $availableBefore,
            'available_quantity_after' => $availableAfter,
            'reference' => $doc->document_code,
            'note' => $doc->note,
        ]);
    }
}
