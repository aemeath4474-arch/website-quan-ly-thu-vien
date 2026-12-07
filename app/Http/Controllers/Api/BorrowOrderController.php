<?php

namespace App\Http\Controllers\Api;
use App\Models\Book;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use App\Http\Controllers\Controller;
use App\Models\BorrowOrder;
use Illuminate\Http\Request;


class BorrowOrderController extends Controller
{
    public function index(Request $request)
    {
        $orders = BorrowOrder::with(['items.book'])
            ->where('user_id', $request->user()->id)
            ->latest()
            ->paginate(10);

        return response()->json(
            $orders, 200, [], JSON_UNESCAPED_UNICODE
        );
    }
    public function show(Request $request, $id)
{
    $order = BorrowOrder::with(['items.book', 'payments'])
        ->where('user_id', $request->user()->id)
        ->findOrFail($id);

    return response()->json(
        $order, 200, [], JSON_UNESCAPED_UNICODE
    );
}
public function store(Request $request)
{
    abort_if($request->user()->status !== 'active', 403);

    $data = $request->validate([
        'book_id' => 'required|integer|exists:books,id',
        'transaction_type' => 'required|in:borrow,rent',
        'quantity' => 'required|integer|min:1|max:5',
        'note' => 'nullable|string|max:1000',
    ]);

    $book = Book::findOrFail($data['book_id']);

    if ($book->status !== 'active') {
        throw ValidationException::withMessages([
            'book_id' => 'Sách hiện không được cung cấp.'
        ]);
    }

    if ($book->available_copies < $data['quantity']) {
        throw ValidationException::withMessages([
            'quantity' => 'Số lượng sách còn lại không đủ.'
        ]);
    }

    $days = $data['transaction_type'] === 'rent' ? 7 : 14;

    $price = $data['transaction_type'] === 'rent'
        ? $book->rental_price
        : 0;

    $order = DB::transaction(function () use (
        $request, $data, $book, $days, $price
    ) {

        $order = BorrowOrder::create([
            'user_id' => $request->user()->id,
            'order_code' => 'BH' . now()->format('ymd')
                . strtoupper(Str::random(6)),
            'transaction_type' => $data['transaction_type'],
            'order_date' => now(),
            'status' => 'pending',
            'total_amount' => $price * $data['quantity'],
            'note' => $data['note'] ?? null,
        ]);

        $order->items()->create([
            'book_id' => $book->id,
            'quantity' => $data['quantity'],
            'unit_price' => $price,
            'borrow_date' => today(),
            'due_date' => today()->addDays($days),
            'status' => 'pending',
        ]);

        return $order;
    });

    return response()->json([
        'message' => 'Đặt sách thành công. Vui lòng chờ duyệt.',
        'order' => $order->load('items.book'),
    ], 201, [], JSON_UNESCAPED_UNICODE);
}
public function cancel(Request $request, $id)
{
    $order = DB::transaction(function () use ($request, $id) {

        $order = BorrowOrder::where('user_id', $request->user()->id)
            ->lockForUpdate()
            ->findOrFail($id);

        if ($order->status !== 'pending') {
            abort(409, 'Chỉ có thể hủy đơn đang chờ duyệt.');
        }

        $order->update([
            'status' => 'cancelled'
        ]);

        $order->items()->update([
            'status' => 'cancelled'
        ]);

        return $order;
    });

    return response()->json([
        'message' => 'Hủy đơn thành công',
        'order' => $order->load('items.book')
    ], 200, [], JSON_UNESCAPED_UNICODE);
}
}
