<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\BookReservation;
use App\Models\BorrowOrder;
use App\Models\BorrowOrderItem;
use App\Models\Category;
use App\Models\InventoryLocation;
use App\Models\InventoryStock;
use App\Models\InventoryTransaction;
use App\Models\User;
use App\Services\InventoryWorkflowService;
use App\Services\ReservationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class InventoryWorkflowAndReservationTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role = 'admin'): User
    {
        return User::create([
            'name' => 'Test ' . $role,
            'email' => $role . '@example.test',
            'password' => 'password',
            'role' => $role,
            'status' => 'active',
        ]);
    }

    private function book(int $total = 10, int $available = 10): Book
    {
        $category = Category::create(['name' => 'Kiểm thử']);
        $book = Book::create([
            'category_id' => $category->id,
            'title' => 'Sách thử',
            'isbn' => '9780000000009',
            'price' => 0,
            'rental_price' => 0,
            'total_copies' => $total,
            'available_copies' => $available,
            'status' => 'active',
        ]);

        // Book::created tự tạo tồn MAIN; cập nhật bản ghi đó thay vì insert trùng unique key.
        InventoryStock::where('inventory_location_id', InventoryLocation::where('code', 'MAIN')->value('id'))
            ->where('book_id', $book->id)
            ->update(['quantity' => $total, 'available_quantity' => $available]);

        return $book;
    }

    public function test_inventory_transfer_preserves_global_book_totals_and_writes_two_ledger_rows(): void
    {
        $admin = $this->user();
        $book = $this->book();
        $main = InventoryLocation::where('code', 'MAIN')->firstOrFail();
        $branch = InventoryLocation::create(['code' => 'BRANCH', 'name' => 'Kho chi nhánh', 'is_active' => true]);

        app(InventoryWorkflowService::class)->process([
            'type' => 'transfer',
            'from_location_id' => $main->id,
            'to_location_id' => $branch->id,
            'items' => [['book_id' => $book->id, 'quantity' => 4]],
        ], $admin->id);

        $this->assertDatabaseHas('inventory_stocks', ['inventory_location_id' => $main->id, 'book_id' => $book->id, 'quantity' => 6, 'available_quantity' => 6]);
        $this->assertDatabaseHas('inventory_stocks', ['inventory_location_id' => $branch->id, 'book_id' => $book->id, 'quantity' => 4, 'available_quantity' => 4]);
        $this->assertDatabaseHas('books', ['id' => $book->id, 'total_copies' => 10, 'available_copies' => 10]);
        $this->assertSame(2, InventoryTransaction::where('book_id', $book->id)->count());
    }

    public function test_receipt_and_writeoff_update_physical_and_available_counts(): void
    {
        $admin = $this->user();
        $book = $this->book(4, 4);
        $main = InventoryLocation::where('code', 'MAIN')->firstOrFail();

        app(InventoryWorkflowService::class)->process([
            'type' => 'receipt', 'to_location_id' => $main->id,
            'items' => [['book_id' => $book->id, 'quantity' => 3]],
        ], $admin->id);
        app(InventoryWorkflowService::class)->process([
            'type' => 'writeoff', 'from_location_id' => $main->id,
            'items' => [['book_id' => $book->id, 'quantity' => 2, 'condition' => 'lost']],
        ], $admin->id);

        $this->assertDatabaseHas('books', ['id' => $book->id, 'total_copies' => 5, 'available_copies' => 5]);
        $this->assertDatabaseHas('inventory_stocks', ['inventory_location_id' => $main->id, 'book_id' => $book->id, 'quantity' => 5, 'available_quantity' => 5]);
    }

    public function test_stocktake_adjusts_physical_count_without_consuming_borrowed_copies(): void
    {
        $admin = $this->user();
        $book = $this->book(10, 7); // 3 copies are not currently available.
        $main = InventoryLocation::where('code', 'MAIN')->firstOrFail();

        app(InventoryWorkflowService::class)->process([
            'type' => 'stocktake', 'from_location_id' => $main->id,
            'items' => [['book_id' => $book->id, 'quantity' => 9]],
        ], $admin->id);

        $this->assertDatabaseHas('books', ['id' => $book->id, 'total_copies' => 9, 'available_copies' => 6]);
        $this->assertDatabaseHas('inventory_stocks', ['inventory_location_id' => $main->id, 'book_id' => $book->id, 'quantity' => 9, 'available_quantity' => 6]);
    }

    public function test_transfer_between_same_location_is_rejected(): void
    {
        $admin = $this->user();
        $book = $this->book();
        $main = InventoryLocation::where('code', 'MAIN')->firstOrFail();

        $this->expectException(\RuntimeException::class);
        app(InventoryWorkflowService::class)->process([
            'type' => 'transfer', 'from_location_id' => $main->id, 'to_location_id' => $main->id,
            'items' => [['book_id' => $book->id, 'quantity' => 1]],
        ], $admin->id);
    }

    public function test_reservation_ready_holds_available_copies_and_cancel_releases_them(): void
    {
        $admin = $this->user();
        $user = $this->user('user');
        $book = $this->book(5, 5);
        $reservation = app(ReservationService::class)->reserve($user->id, $book->id, 2);

        $this->assertSame('queued', $reservation->status);
        app(ReservationService::class)->markReady($reservation);
        $this->assertDatabaseHas('books', ['id' => $book->id, 'available_copies' => 3]);
        app(ReservationService::class)->cancel($reservation, $user->id);
        $this->assertDatabaseHas('books', ['id' => $book->id, 'available_copies' => 5]);
        $this->assertDatabaseHas('book_reservations', ['id' => $reservation->id, 'status' => 'cancelled']);
        $this->assertGreaterThanOrEqual(2, InventoryTransaction::where('book_id', $book->id)->count());
    }

    public function test_fifo_queue_prevents_later_reservation_being_marked_ready_first(): void
    {
        $admin = $this->user();
        $firstUser = $this->user('user');
        $secondUser = User::create(['name' => 'Second', 'email' => 'second@example.test', 'password' => 'password', 'role' => 'user', 'status' => 'active']);
        $book = $this->book(5, 5);
        $service = app(ReservationService::class);
        $first = $service->reserve($firstUser->id, $book->id, 1);
        Carbon::setTestNow(now()->addSecond());
        $second = $service->reserve($secondUser->id, $book->id, 1);
        Carbon::setTestNow();

        $this->expectException(\RuntimeException::class);
        $service->markReady($second);
    }

    public function test_ready_reservation_expires_and_releases_held_stock(): void
    {
        $admin = $this->user();
        $user = $this->user('user');
        $book = $this->book(5, 5);
        $service = app(ReservationService::class);
        $reservation = $service->reserve($user->id, $book->id, 1);
        $service->markReady($reservation);
        Carbon::setTestNow(now()->addDays(3));

        $this->assertSame(1, $service->expireReady());
        $this->assertDatabaseHas('book_reservations', ['id' => $reservation->id, 'status' => 'expired']);
        $this->assertDatabaseHas('books', ['id' => $book->id, 'available_copies' => 5]);
        Carbon::setTestNow();
    }

    public function test_ready_reservation_converts_to_borrow_order_without_double_decrement(): void
    {
        $admin = $this->user();
        $user = $this->user('user');
        $book = $this->book(5, 5);
        $service = app(ReservationService::class);
        $reservation = $service->reserve($user->id, $book->id, 1);
        $service->markReady($reservation);
        $order = $service->fulfill($reservation);

        $this->assertDatabaseHas('borrow_orders', ['id' => $order->id, 'status' => 'borrowing']);
        $this->assertDatabaseHas('borrow_order_items', ['order_id' => $order->id, 'book_id' => $book->id, 'quantity' => 1]);
        $this->assertDatabaseHas('books', ['id' => $book->id, 'available_copies' => 4]);
        $this->assertDatabaseHas('book_reservations', ['id' => $reservation->id, 'status' => 'fulfilled', 'fulfilled_order_id' => $order->id]);
    }
    private function activeBorrow(User $user, Book $book): array
    {
        $location = InventoryLocation::where('code', 'MAIN')->firstOrFail();
        $order = BorrowOrder::create([
            'user_id' => $user->id,
            'order_code' => 'TEST' . strtoupper(\Illuminate\Support\Str::random(8)),
            'transaction_type' => 'borrow',
            'order_date' => now(),
            'status' => 'borrowing',
            'total_amount' => 0,
            'approved_at' => now(),
        ]);
        $item = $order->items()->create([
            'book_id' => $book->id,
            'quantity' => 1,
            'unit_price' => 0,
            'borrow_date' => today(),
            'due_date' => today()->addDays(7),
            'status' => 'borrowing',
            'inventory_location_id' => $location->id,
        ]);
        return [$order, $item, $location];
    }

    public function test_returning_good_copy_restores_available_quantity_and_logs_it(): void
    {
        $admin = $this->user();
        $borrower = $this->user('user');
        $book = $this->book(5, 4);
        [$order, $item, $location] = $this->activeBorrow($borrower, $book);

        $response = $this->actingAs($admin)->patch(route('admin.orders.items.return', [$order, $item]), [
            'return_condition' => 'good',
            'damage_fee' => 0,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('books', ['id' => $book->id, 'total_copies' => 5, 'available_copies' => 5]);
        $this->assertDatabaseHas('inventory_stocks', ['inventory_location_id' => $location->id, 'book_id' => $book->id, 'available_quantity' => 5]);
        $this->assertDatabaseHas('borrow_order_items', ['id' => $item->id, 'return_condition' => 'good']);
        $this->assertDatabaseHas('inventory_transactions', ['book_id' => $book->id, 'type' => 'receipt', 'available_quantity_before' => 4, 'available_quantity_after' => 5]);
    }

    public function test_returning_damaged_copy_keeps_it_out_of_available_stock_and_creates_fee(): void
    {
        $admin = $this->user();
        $borrower = $this->user('user');
        $book = $this->book(5, 4);
        [$order, $item] = $this->activeBorrow($borrower, $book);

        $this->actingAs($admin)->patch(route('admin.orders.items.return', [$order, $item]), [
            'return_condition' => 'damaged',
            'damage_fee' => 75000,
        ])->assertRedirect();

        $this->assertDatabaseHas('books', ['id' => $book->id, 'total_copies' => 5, 'available_copies' => 4]);
        $this->assertDatabaseHas('borrow_order_items', ['id' => $item->id, 'return_condition' => 'damaged', 'damage_fee' => 75000]);
        $this->assertDatabaseHas('payments', ['order_id' => $order->id, 'amount' => 75000, 'payment_type' => 'other', 'status' => 'pending']);
    }

    public function test_returning_lost_copy_decreases_physical_total_and_inventory_stock(): void
    {
        $admin = $this->user();
        $borrower = $this->user('user');
        $book = $this->book(5, 4);
        [$order, $item, $location] = $this->activeBorrow($borrower, $book);

        $this->actingAs($admin)->patch(route('admin.orders.items.return', [$order, $item]), [
            'return_condition' => 'lost',
            'damage_fee' => 0,
        ])->assertRedirect();

        $this->assertDatabaseHas('books', ['id' => $book->id, 'total_copies' => 4, 'available_copies' => 4]);
        $this->assertDatabaseHas('inventory_stocks', ['inventory_location_id' => $location->id, 'book_id' => $book->id, 'quantity' => 4, 'available_quantity' => 4]);
        $this->assertDatabaseHas('borrow_order_items', ['id' => $item->id, 'return_condition' => 'lost']);
    }

}
