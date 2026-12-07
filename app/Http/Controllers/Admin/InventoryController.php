<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\InventoryLocation;
use App\Models\InventoryStock;
use App\Models\InventoryTransaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;

class InventoryController extends Controller
{
    public function index(Request $request): View
    {
        $locations = InventoryLocation::where('is_active', true)->orderBy('name')->get();
        $books = Book::where('status', 'active')->orderBy('title')->get(['id', 'title', 'isbn']);

        $query = InventoryTransaction::with(['book:id,title,isbn', 'location:id,name', 'creator:id,name'])
            ->latest();
        if ($request->filled('location_id')) $query->where('inventory_location_id', $request->integer('location_id'));
        if ($request->filled('type')) $query->where('type', $request->string('type')->toString());
        if ($request->filled('q')) {
            $term = trim($request->string('q')->toString());
            $query->where(fn ($q) => $q->where('transaction_code', 'like', "%{$term}%")
                ->orWhere('reference', 'like', "%{$term}%")
                ->orWhereHas('book', fn ($b) => $b->where('title', 'like', "%{$term}%")->orWhere('isbn', 'like', "%{$term}%")));
        }

        $transactions = $query->paginate(15)->withQueryString();
        $stats = [
            'books' => Book::count(),
            'copies' => (int) Book::sum('total_copies'),
            'available' => (int) Book::sum('available_copies'),
            'locations' => InventoryLocation::where('is_active', true)->count(),
        ];

        return view('admin.inventory.index', compact('locations', 'books', 'transactions', 'stats'));
    }

    public function storeLocation(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:30', 'alpha_dash', 'unique:inventory_locations,code'],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        InventoryLocation::create([
            'code' => strtoupper($data['code']),
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'is_active' => true,
        ]);

        return redirect()->route('admin.inventory.index')->with('success', 'Đã tạo vị trí kho mới.');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'inventory_location_id' => ['required', 'integer', 'exists:inventory_locations,id'],
            'book_id' => ['required', 'integer', 'exists:books,id'],
            'type' => ['required', 'in:receipt,issue'],
            'quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'reference' => ['nullable', 'string', 'max:100'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            DB::transaction(function () use ($data, $request) {
                $location = InventoryLocation::whereKey($data['inventory_location_id'])->where('is_active', true)->lockForUpdate()->firstOrFail();
                $book = Book::whereKey($data['book_id'])->lockForUpdate()->firstOrFail();
                $stock = InventoryStock::firstOrCreate(
                    ['inventory_location_id' => $location->id, 'book_id' => $book->id],
                    ['quantity' => 0, 'available_quantity' => 0]
                );
                $stock = InventoryStock::whereKey($stock->id)->lockForUpdate()->firstOrFail();
                $before = (int) $stock->quantity;
                $availableBefore = (int) $stock->available_quantity;
                $quantity = (int) $data['quantity'];

                if ($data['type'] === 'receipt') {
                    $after = $before + $quantity;
                    $book->total_copies = (int) $book->total_copies + $quantity;
                    $book->available_copies = (int) $book->available_copies + $quantity;
                    $stock->available_quantity = (int) $stock->available_quantity + $quantity;
                } else {
                    if ($before < $quantity || (int) $stock->available_quantity < $quantity) throw new RuntimeException('Tồn khả dụng tại vị trí kho không đủ để xuất số lượng yêu cầu.');
                    if ((int) $book->available_copies < $quantity) throw new RuntimeException('Không thể xuất sách đang được độc giả mượn hoặc đã được giữ cho nghiệp vụ khác.');
                    $after = $before - $quantity;
                    $book->total_copies = (int) $book->total_copies - $quantity;
                    $book->available_copies = (int) $book->available_copies - $quantity;
                    $stock->available_quantity = (int) $stock->available_quantity - $quantity;
                }

                $stock->update(['quantity' => $after, 'available_quantity' => (int) $stock->available_quantity]);
                $book->save();
                InventoryTransaction::create([
                    'transaction_code' => 'INV-' . now()->format('ymdHis') . '-' . Str::upper(Str::random(4)),
                    'inventory_location_id' => $location->id,
                    'book_id' => $book->id,
                    'created_by' => $request->user()->id,
                    'type' => $data['type'],
                    'quantity' => $quantity,
                    'quantity_before' => $before,
                    'quantity_after' => $after,
                    'available_quantity_before' => $availableBefore,
                    'available_quantity_after' => (int) $stock->available_quantity,
                    'reference' => $data['reference'] ?? null,
                    'note' => $data['note'] ?? null,
                ]);
            });
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.inventory.index')->with('success', 'Đã ghi nhận giao dịch kho và cập nhật tồn sách.');
    }
}
