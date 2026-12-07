<?php

namespace App\Services;

use App\Models\Book;
use App\Models\BookNotification;
use App\Models\BookReservation;
use App\Models\BorrowOrder;
use App\Models\InventoryLocation;
use App\Models\InventoryStock;
use App\Models\InventoryTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class ReservationService
{
    public function reserve(int $userId, int $bookId, int $quantity, ?string $note = null): BookReservation
    {
        if ($quantity < 1 || $quantity > 5) {
            throw new RuntimeException('Số lượng đặt trước phải từ 1 đến 5 bản.');
        }

        return DB::transaction(function () use ($userId, $bookId, $quantity, $note) {
            $book = Book::whereKey($bookId)->lockForUpdate()->firstOrFail();
            if ($book->status !== 'active') {
                throw new RuntimeException('Sách hiện không được cung cấp.');
            }

            $existing = BookReservation::where('user_id', $userId)
                ->where('book_id', $bookId)
                ->whereIn('status', ['queued', 'ready'])
                ->exists();
            if ($existing) {
                throw new RuntimeException('Bạn đã có yêu cầu đặt trước đang xử lý cho sách này.');
            }

            return BookReservation::create([
                'reservation_code' => 'RSV' . now()->format('ymd') . Str::upper(Str::random(6)),
                'user_id' => $userId,
                'book_id' => $bookId,
                'quantity' => $quantity,
                'status' => 'queued',
                'requested_at' => now(),
                'note' => $note,
            ]);
        });
    }

    public function markReady(BookReservation $reservation): void
    {
        DB::transaction(function () use ($reservation) {
            $r = BookReservation::whereKey($reservation->id)->lockForUpdate()->firstOrFail();
            $book = Book::whereKey($r->book_id)->lockForUpdate()->firstOrFail();
            if ($r->status !== 'queued') {
                throw new RuntimeException('Yêu cầu không còn ở hàng chờ.');
            }

            $earlier = BookReservation::where('book_id', $r->book_id)
                ->where('status', 'queued')
                ->where(function ($q) use ($r) {
                    $q->where('requested_at', '<', $r->requested_at)
                        ->orWhere(function ($tie) use ($r) {
                            $tie->where('requested_at', $r->requested_at)->where('id', '<', $r->id);
                        });
                })->exists();
            if ($earlier) {
                throw new RuntimeException('Còn độc giả đặt trước trước yêu cầu này.');
            }

            $stock = InventoryStock::where('book_id', $book->id)
                ->where('available_quantity', '>=', $r->quantity)
                ->whereHas('location', fn ($q) => $q->where('is_active', true))
                ->orderBy('inventory_location_id')
                ->lockForUpdate()
                ->first();
            if (!$stock || (int) $book->available_copies < $r->quantity) {
                throw new RuntimeException('Số sách khả dụng tại kho chưa đủ.');
            }

            $availableBefore = (int) $stock->available_quantity;
            $stock->decrement('available_quantity', $r->quantity);
            $book->decrement('available_copies', $r->quantity);
            $r->update([
                'status' => 'ready',
                'ready_until' => \Illuminate\Support\Carbon::parse($r->pickup_date ?? today())->endOfDay()->addDays(2),
                'inventory_location_id' => $stock->inventory_location_id,
            ]);
            $this->logAvailability($stock, $book, $r->quantity, $availableBefore, $availableBefore - $r->quantity, 'issue', 'Giữ sách theo yêu cầu đặt trước ' . $r->reservation_code);

            BookNotification::create([
                'user_id' => $r->user_id,
                'title' => 'Sách đặt trước đã sẵn sàng',
                'message' => 'Sách ' . $book->title . ' đã sẵn sàng nhận tại thư viện. Vui lòng nhận trước ' . $r->ready_until->format('d/m/Y H:i') . '.',
                'type' => 'order',
                'created_at' => now(),
            ]);
        });
    }

    public function cancel(BookReservation $reservation, int $userId, bool $admin = false): void
    {
        DB::transaction(function () use ($reservation, $userId, $admin) {
            $r = BookReservation::whereKey($reservation->id)->lockForUpdate()->firstOrFail();
            if (!$admin && (int) $r->user_id !== $userId) {
                abort(403);
            }
            if (!in_array($r->status, ['queued', 'ready'], true)) {
                throw new RuntimeException('Không thể hủy yêu cầu ở trạng thái hiện tại.');
            }
            if ($r->status === 'ready') {
                $book = Book::whereKey($r->book_id)->lockForUpdate()->firstOrFail();
                $stock = InventoryStock::where('inventory_location_id', $r->inventory_location_id)
                    ->where('book_id', $r->book_id)->lockForUpdate()->first();
                if (!$stock) {
                    throw new RuntimeException('Không tìm thấy tồn kho đã giữ; cần kiểm tra dữ liệu trước khi hủy.');
                }
                $availableBefore = (int) $stock->available_quantity;
                if ($availableBefore + (int) $r->quantity > (int) $stock->quantity - (int) ($stock->damaged_quantity ?? 0) || (int) $book->available_copies + (int) $r->quantity > (int) $book->total_copies) {
                    throw new RuntimeException('Số tồn khả dụng sau khi giải phóng giữ chỗ vượt tồn vật lý; cần đối soát kho.');
                }
                $stock->increment('available_quantity', $r->quantity);
                $book->increment('available_copies', $r->quantity);
                $this->logAvailability($stock, $book, $r->quantity, $availableBefore, $availableBefore + $r->quantity, 'receipt', 'Giải phóng giữ chỗ do hủy ' . $r->reservation_code);
            }
            $wasReady = $r->status === 'ready';
            $r->update(['status' => 'cancelled']);
            if ($wasReady) $this->promoteNextQueued((int) $r->book_id);
        });
    }

    public function fulfill(BookReservation $reservation): BorrowOrder
    {
        return DB::transaction(function () use ($reservation) {
            $r = BookReservation::whereKey($reservation->id)->lockForUpdate()->firstOrFail();
            if ($r->status !== 'ready') {
                throw new RuntimeException('Chỉ có thể tạo phiếu mượn từ yêu cầu đã sẵn sàng.');
            }
            if ($r->pickup_date && today()->lt($r->pickup_date)) {
                throw new RuntimeException('Chưa đến ngày nhận sách đã đăng ký.');
            }
            if ($r->ready_until && $r->ready_until->isPast()) {
                throw new RuntimeException('Thời hạn giữ sách đã hết.');
            }
            $book = Book::whereKey($r->book_id)->lockForUpdate()->firstOrFail();
            if (!$r->inventory_location_id) {
                throw new RuntimeException('Yêu cầu chưa được gắn vị trí kho giữ sách.');
            }
            $transactionType = in_array($r->transaction_type, ['borrow','rent'], true) ? $r->transaction_type : 'borrow';
            $rentalDays = $r->pickup_date && $r->due_date ? max(1, $r->pickup_date->diffInDays($r->due_date)) : 14;
            $unitPrice = $transactionType === 'rent' ? (float)$book->rental_price * (int)ceil($rentalDays / 7) : 0;
            $order = BorrowOrder::create([
                'user_id' => $r->user_id,
                'order_code' => 'BH' . now()->format('ymd') . Str::upper(Str::random(6)),
                'transaction_type' => $transactionType,
                'order_date' => now(),
                'status' => 'borrowing',
                'total_amount' => $unitPrice * (int)$r->quantity,
                'note' => 'Tạo từ đặt trước ' . $r->reservation_code,
                'approved_at' => now(),
            ]);
            $order->items()->create([
                'book_id' => $book->id,
                'quantity' => $r->quantity,
                'unit_price' => $unitPrice,
                'borrow_date' => $r->pickup_date ?? today(),
                'due_date' => $r->due_date ?? today()->addDays(14),
                'status' => 'borrowing',
                'inventory_location_id' => $r->inventory_location_id,
            ]);
            $r->update(['status' => 'fulfilled', 'fulfilled_order_id' => $order->id]);
            return $order;
        });
    }

    public function expireReady(): int
    {
        $count = 0;
        BookReservation::where('status', 'ready')
            ->whereNotNull('ready_until')
            ->where('ready_until', '<', now())
            ->orderBy('id')
            ->chunkById(100, function ($rows) use (&$count) {
                foreach ($rows as $row) {
                    DB::transaction(function () use ($row, &$count) {
                        $r = BookReservation::whereKey($row->id)->lockForUpdate()->first();
                        if (!$r || $r->status !== 'ready' || !$r->ready_until || $r->ready_until->isFuture()) {
                            return;
                        }
                        $book = Book::whereKey($r->book_id)->lockForUpdate()->firstOrFail();
                        $stock = InventoryStock::where('inventory_location_id', $r->inventory_location_id)
                            ->where('book_id', $r->book_id)->lockForUpdate()->first();
                        if (!$stock) {
                            throw new RuntimeException('Không tìm thấy tồn kho của yêu cầu giữ sách hết hạn: ' . $r->reservation_code);
                        }
                        $availableBefore = (int) $stock->available_quantity;
                        if ($availableBefore + (int) $r->quantity > (int) $stock->quantity - (int) ($stock->damaged_quantity ?? 0) || (int) $book->available_copies + (int) $r->quantity > (int) $book->total_copies) {
                            throw new RuntimeException('Số tồn khả dụng sau khi hết hạn giữ chỗ vượt tồn vật lý; cần đối soát kho.');
                        }
                        $stock->increment('available_quantity', $r->quantity);
                        $book->increment('available_copies', $r->quantity);
                        $r->update(['status' => 'expired']);
                        $this->logAvailability($stock, $book, $r->quantity, $availableBefore, $availableBefore + $r->quantity, 'receipt', 'Giải phóng giữ chỗ hết hạn ' . $r->reservation_code);
                        BookNotification::create([
                            'user_id' => $r->user_id,
                            'title' => 'Yêu cầu giữ sách đã hết hạn',
                            'message' => 'Thời hạn nhận sách ' . $r->reservation_code . ' đã kết thúc. Bạn có thể đặt trước lại nếu cần.',
                            'type' => 'order',
                            'created_at' => now(),
                        ]);
                        $count++;
                        $this->promoteNextQueued((int) $r->book_id);
                    });
                }
            });
        return $count;
    }

    private function promoteNextQueued(int $bookId): void
    {
        $next = BookReservation::where('book_id', $bookId)
            ->where('status', 'queued')
            ->orderBy('requested_at')->orderBy('id')->first();
        if (!$next) return;
        try {
            $this->markReady($next);
        } catch (RuntimeException $e) {
            // Keep the FIFO head queued if available stock is still insufficient.
        }
    }

    private function logAvailability(InventoryStock $stock, Book $book, int $quantity, int $before, int $after, string $type, string $note): void
    {
        InventoryTransaction::create([
            'transaction_code' => 'RSV-' . now()->format('ymdHis') . '-' . Str::upper(Str::random(5)),
            'inventory_location_id' => $stock->inventory_location_id,
            'book_id' => $book->id,
            'created_by' => auth()->id() ?: $this->systemUserId(),
            'type' => $type,
            'quantity' => $quantity,
            'quantity_before' => (int) $stock->quantity,
            'quantity_after' => (int) $stock->quantity,
            'available_quantity_before' => $before,
            'available_quantity_after' => $after,
            'reference' => null,
            'note' => $note,
        ]);
    }

    private function systemUserId(): int
    {
        // The ledger requires an actor; scheduled expiry uses the earliest administrator account.
        $id = DB::table('users')->where('role', 'admin')->orderBy('id')->value('id');
        if (!$id) {
            throw new RuntimeException('Không tìm thấy tài khoản quản trị để ghi nhật ký nghiệp vụ đặt trước.');
        }
        return (int) $id;
    }
}
