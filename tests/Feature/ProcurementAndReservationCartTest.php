<?php

namespace Tests\Feature;

use App\Models\{Book,Category,DisplayAllocation,InventoryLocation,InventoryRepair,InventoryStock,Supplier,User,ReservationCart};
use App\Services\{AdvancedInventoryService,InventoryWorkflowService,ReservationCartService};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProcurementAndReservationCartTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create(['name'=>'Admin','email'=>'admin-phase45@example.test','password'=>'password','role'=>'admin','status'=>'active']);
    }
    private function user(): User
    {
        return User::create(['name'=>'Reader','email'=>'reader-phase45@example.test','password'=>'password','role'=>'user','status'=>'active']);
    }
    private function book(int $total=10): Book
    {
        $category=Category::create(['name'=>'Phase45']);
        $book=Book::create(['category_id'=>$category->id,'title'=>'Phase 4-5 Book','isbn'=>'9780000000451','barcode'=>'BC-0451','price'=>0,'rental_price'=>0,'total_copies'=>$total,'available_copies'=>$total,'status'=>'active']);
        $main=InventoryLocation::where('code','MAIN')->firstOrFail();
        InventoryStock::where('inventory_location_id',$main->id)->where('book_id',$book->id)->update(['quantity'=>$total,'available_quantity'=>$total]);
        return $book;
    }

    public function test_supplier_receipt_requires_submission_and_approval_before_stock_changes(): void
    {
        $admin=$this->admin(); $book=$this->book(3); $main=InventoryLocation::where('code','MAIN')->firstOrFail();
        $supplier=Supplier::create(['code'=>'SUP-T1','name'=>'Nhà cung cấp thử','is_active'=>true]);
        $service=app(AdvancedInventoryService::class);
        $receipt=$service->createReceipt(['supplier_id'=>$supplier->id,'inventory_location_id'=>$main->id,'items'=>[['book_id'=>$book->id,'quantity'=>4,'unit_cost'=>1000]]],$admin->id);
        $this->assertSame(3,(int)$book->fresh()->total_copies);
        $service->submitReceipt($receipt);
        $service->approveReceipt($receipt,$admin->id,app(InventoryWorkflowService::class));
        $this->assertSame(7,(int)$book->fresh()->total_copies);
        $this->assertDatabaseHas('inventory_receipts',['id'=>$receipt->id,'status'=>'approved']);
    }

    public function test_quarantine_repair_and_writeoff_keep_physical_and_available_counts_consistent(): void
    {
        $admin=$this->admin(); $book=$this->book(8); $main=InventoryLocation::where('code','MAIN')->firstOrFail(); $service=app(AdvancedInventoryService::class);
        $repair=$service->quarantine($main->id,$book->id,2,$admin->id,'Rách bìa');
        $this->assertSame(6,(int)$book->fresh()->available_copies);
        $this->assertDatabaseHas('inventory_stocks',['book_id'=>$book->id,'damaged_quantity'=>2,'quantity'=>8]);
        $service->completeRepair($repair,$admin->id,'Đã đóng lại bìa',5000);
        $this->assertSame(8,(int)$book->fresh()->available_copies);
        $repair2=$service->quarantine($main->id,$book->id,1,$admin->id,'Mốc nặng');
        $service->writeOffRepair($repair2,$admin->id,'Không thể phục hồi');
        $this->assertSame(7,(int)$book->fresh()->total_copies);
        $this->assertSame(7,(int)$book->fresh()->available_copies);
    }

    public function test_display_allocation_reduces_availability_and_release_restores_it(): void
    {
        $admin=$this->admin(); $book=$this->book(6); $main=InventoryLocation::where('code','MAIN')->firstOrFail(); $service=app(AdvancedInventoryService::class);
        $allocation=$service->allocateDisplay($main->id,$book->id,2,$admin->id,'Kệ A');
        $this->assertSame(4,(int)$book->fresh()->available_copies);
        $service->releaseDisplay($allocation,$admin->id);
        $this->assertSame(6,(int)$book->fresh()->available_copies);
        $this->assertDatabaseHas('display_allocations',['id'=>$allocation->id,'status'=>'released']);
    }

    public function test_reservation_cart_checkout_creates_individual_requests_with_dates(): void
    {
        $user=$this->user(); $book1=$this->book(4);
        $category=Category::create(['name'=>'Phase45B']);
        $book2=Book::create(['category_id'=>$category->id,'title'=>'Second book','isbn'=>'9780000000452','price'=>0,'rental_price'=>0,'total_copies'=>2,'available_copies'=>2,'status'=>'active']);
        $service=app(ReservationCartService::class);
        $service->add($user->id,$book1->id,2,'2026-12-05','2026-12-12','09:30');
        $service->add($user->id,$book2->id,1,'2026-12-06','2026-12-14','14:00');
        $this->assertSame(2,$service->checkout($user->id));
        $reservation = \Illuminate\Support\Facades\DB::table('book_reservations')
            ->where('user_id', $user->id)
            ->where('book_id', $book1->id)
            ->where('quantity', 2)
            ->first();

        $this->assertNotNull($reservation);

        $this->assertSame(
            '2026-12-05',
            \Carbon\Carbon::parse($reservation->pickup_date)->format('Y-m-d')
        );

        $this->assertSame(
            '2026-12-12',
            \Carbon\Carbon::parse($reservation->due_date)->format('Y-m-d')
        );

        $this->assertSame(
            '09:30:00',
            \Carbon\Carbon::parse($reservation->pickup_time)->format('H:i:s')
        );
        $this->assertDatabaseHas('book_reservations',['user_id'=>$user->id,'book_id'=>$book2->id,'quantity'=>1]);
        $this->assertDatabaseHas('reservation_carts',['user_id'=>$user->id,'status'=>'checked_out']);
    }

    public function test_purchase_order_requires_approval_and_receipt_cannot_exceed_ordered_quantity(): void
    {
        $admin=$this->admin(); $book=$this->book(2); $main=InventoryLocation::where('code','MAIN')->firstOrFail();
        $supplier=Supplier::create(['code'=>'SUP-PO1','name'=>'Nhà cung cấp PO','is_active'=>true]);
        $service=app(AdvancedInventoryService::class);
        $po=$service->createPurchaseOrder(['supplier_id'=>$supplier->id,'items'=>[['book_id'=>$book->id,'quantity'=>3,'unit_cost'=>12000]]],$admin->id);
        $service->submitPurchaseOrder($po);
        $service->approvePurchaseOrder($po,$admin->id);
        $receipt=$service->createReceipt(['purchase_order_id'=>$po->id,'inventory_location_id'=>$main->id,'items'=>[['book_id'=>$book->id,'quantity'=>2]]],$admin->id);
        $service->submitReceipt($receipt);
        $service->approveReceipt($receipt,$admin->id,app(InventoryWorkflowService::class));
        $this->assertDatabaseHas('purchase_orders',['id'=>$po->id,'status'=>'partially_received']);
        $this->assertSame(4,(int)$book->fresh()->total_copies);
    }

    public function test_cancelling_ready_reservation_promotes_next_fifo_request_when_stock_is_available(): void
    {
        $this->admin(); $firstUser=$this->user();
        $secondUser=User::create(['name'=>'Second reader','email'=>'second-phase45@example.test','password'=>'password','role'=>'user','status'=>'active']);
        $book=$this->book(3); $service=app(\App\Services\ReservationService::class);
        $first=$service->reserve($firstUser->id,$book->id,1);
        $second=$service->reserve($secondUser->id,$book->id,1);
        $service->markReady($first);
        $service->cancel($first,$firstUser->id);
        $this->assertDatabaseHas('book_reservations',['id'=>$second->id,'status'=>'ready']);
        $this->assertSame(2,(int)$book->fresh()->available_copies);
    }

    public function test_rent_reservation_uses_selected_dates_and_seven_day_price_periods(): void
    {
        $this->admin(); $reader=$this->user(); $book=$this->book(3);
        $book->update(['rental_price'=>12000]);
        $today=today()->toDateString(); $due=today()->addDays(14)->toDateString();
        $cartService=app(ReservationCartService::class);
        $cartService->add($reader->id,$book->id,1,$today,$due,null,'rent');
        $cartService->checkout($reader->id);
        $reservation=\App\Models\BookReservation::where('user_id',$reader->id)->firstOrFail();
        $inventoryService=app(\App\Services\ReservationService::class);
        $inventoryService->markReady($reservation);
        $order=$inventoryService->fulfill($reservation);
        $this->assertSame('rent',$order->transaction_type);
        $this->assertEquals(24000,(float)$order->total_amount);
        $this->assertEquals(24000,(float)$order->items()->first()->unit_price);
    }

    public function test_selected_cart_checkout_keeps_unselected_lines_in_the_active_cart(): void
    {
        $reader=$this->user(); $first=$this->book(4);
        $cat=Category::create(['name'=>'Phase45C']);
        $second=Book::create(['category_id'=>$cat->id,'title'=>'Unselected','isbn'=>'9780000000453','price'=>0,'rental_price'=>0,'total_copies'=>2,'available_copies'=>2,'status'=>'active']);
        $service=app(ReservationCartService::class);
        $service->add($reader->id,$first->id,1,today()->toDateString(),today()->addDays(7)->toDateString(),null,'borrow');
        $service->add($reader->id,$second->id,1,today()->toDateString(),today()->addDays(7)->toDateString(),null,'borrow');
        $cart=$service->cart($reader->id)->load('items');
        $selected=$cart->items->firstWhere('book_id',$first->id);
        $this->assertSame(1,$service->checkout($reader->id,[$selected->id]));
        $this->assertDatabaseHas('reservation_cart_items',['reservation_cart_id'=>$cart->id,'book_id'=>$second->id]);
        $this->assertDatabaseMissing('reservation_cart_items',['reservation_cart_id'=>$cart->id,'book_id'=>$first->id]);
        $this->assertDatabaseHas('reservation_carts',['id'=>$cart->id,'status'=>'active']);
    }
}
