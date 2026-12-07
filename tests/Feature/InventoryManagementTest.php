<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Category;
use App\Models\InventoryLocation;
use App\Models\InventoryStock;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryManagementTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create([
            'name' => 'Quản trị viên',
            'email' => 'admin@example.test',
            'password' => 'password',
            'role' => 'admin',
            'status' => 'active',
        ]);
    }

    private function book(int $total = 5, int $available = 5): Book
    {
        $category = Category::create(['name' => 'Văn học']);
        return Book::create([
            'category_id' => $category->id,
            'title' => 'Sách kiểm thử',
            'isbn' => '9780000000001',
            'price' => 0,
            'rental_price' => 0,
            'total_copies' => $total,
            'available_copies' => $available,
            'status' => 'active',
        ]);
    }

    public function test_admin_can_receive_books_into_inventory(): void
    {
        $admin = $this->admin();
        $book = $this->book(5, 5);
        $location = InventoryLocation::where('code', 'MAIN')->firstOrFail();

        $response = $this->actingAs($admin)->post(route('admin.inventory.store'), [
            'inventory_location_id' => $location->id,
            'book_id' => $book->id,
            'type' => 'receipt',
            'quantity' => 3,
        ]);

        $response->assertRedirect(route('admin.inventory.index'));
        $this->assertDatabaseHas('books', ['id' => $book->id, 'total_copies' => 8, 'available_copies' => 8]);
        $this->assertDatabaseHas('inventory_stocks', ['inventory_location_id' => $location->id, 'book_id' => $book->id, 'quantity' => 8, 'available_quantity' => 8]);
        $this->assertDatabaseHas('inventory_transactions', ['book_id' => $book->id, 'type' => 'receipt', 'quantity' => 3, 'quantity_before' => 5, 'quantity_after' => 8, 'available_quantity_before' => 5, 'available_quantity_after' => 8]);
    }

    public function test_admin_cannot_issue_more_than_available_or_location_stock(): void
    {
        $admin = $this->admin();
        $book = $this->book(5, 5);
        $location = InventoryLocation::where('code', 'MAIN')->firstOrFail();
        InventoryStock::where('inventory_location_id', $location->id)->where('book_id', $book->id)->update(['quantity' => 2, 'available_quantity' => 2]);

        $response = $this->actingAs($admin)->from(route('admin.inventory.index'))->post(route('admin.inventory.store'), [
            'inventory_location_id' => $location->id,
            'book_id' => $book->id,
            'type' => 'issue',
            'quantity' => 3,
        ]);

        $response->assertRedirect(route('admin.inventory.index'));
        $this->assertDatabaseHas('books', ['id' => $book->id, 'total_copies' => 5, 'available_copies' => 5]);
        $this->assertDatabaseMissing('inventory_transactions', ['book_id' => $book->id]);
    }
}
