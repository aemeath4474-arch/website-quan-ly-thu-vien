<?php
namespace App\Services;
use App\Models\{Book,BookReservation,ReservationCart,ReservationCartItem};
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class ReservationCartService
{
    public function cart(int $userId): ReservationCart
    {
        return ReservationCart::firstOrCreate(['user_id'=>$userId], ['status'=>'active']);
    }
    public function add(int $userId, int $bookId, int $quantity, string $pickupDate, string $dueDate, ?string $pickupTime, string $transactionType = 'borrow'): void
    {
        DB::transaction(function () use ($userId,$bookId,$quantity,$pickupDate,$dueDate,$pickupTime, $transactionType) {
            $book=Book::whereKey($bookId)->where('status','active')->firstOrFail();
            if ($quantity<1 || $quantity>2) throw new RuntimeException('Mỗi đầu sách chỉ được đặt tối đa 2 bản trong giỏ.');
            if (strtotime($dueDate)<=strtotime($pickupDate)) throw new RuntimeException('Ngày trả phải sau ngày nhận sách.');
            $cart=$this->cart($userId);
            if ($cart->status!=='active') $cart->update(['status'=>'active']);
            $item=$cart->items()->where('book_id',$book->id)->first();
            $currentTotal=(int)$cart->items()->sum('quantity')-(int)($item?->quantity ?? 0);
            if ($currentTotal + $quantity > 5) throw new RuntimeException('Mỗi giỏ đặt mượn chỉ được tối đa 5 cuốn.');
            if ($item) {
                $item->update(['quantity'=>$quantity,'pickup_date'=>$pickupDate,'due_date'=>$dueDate,'pickup_time'=>$pickupTime,'transaction_type'=>$transactionType]);
            } else {
                $cart->items()->create(['book_id'=>$book->id,'quantity'=>$quantity,'pickup_date'=>$pickupDate,'due_date'=>$dueDate,'pickup_time'=>$pickupTime,'transaction_type'=>$transactionType]);
            }
        });
    }
    public function update(ReservationCartItem $item, int $userId, array $data): void
    {
        if ((int)$item->cart->user_id!==$userId) abort(403);
        if (strtotime($data['due_date'])<=strtotime($data['pickup_date'])) throw new RuntimeException('Ngày trả phải sau ngày nhận.');
        $currentTotal=(int)$item->cart->items()->sum('quantity')-(int)$item->quantity;
        if ($currentTotal + (int)$data['quantity'] > 5) throw new RuntimeException('Mỗi giỏ đặt mượn chỉ được tối đa 5 cuốn.');
        $item->update($data);
    }
    public function remove(ReservationCartItem $item, int $userId): void
    {
        if ((int)$item->cart->user_id!==$userId) abort(403);
        $item->delete();
    }
    public function checkout(int $userId, array $selectedItemIds = []): int
    {
        return DB::transaction(function () use ($userId, $selectedItemIds) {
            $cart = ReservationCart::where('user_id', $userId)
    ->where('status', 'active')
    ->lockForUpdate()
    ->first();

if (!$cart) {
    throw new RuntimeException(
        'Không tìm thấy giỏ đặt mượn đang hoạt động. Vui lòng tải lại giỏ.'
    );
}
            $itemsQuery=$cart->items()->with('book')->orderBy('book_id');
            if (!empty($selectedItemIds)) $itemsQuery->whereIn('id', array_map('intval', $selectedItemIds));
            $items=$itemsQuery->lockForUpdate()->get();
            if ($items->isEmpty()) throw new RuntimeException('Giỏ đặt mượn đang trống.');
            foreach ($items as $item) {
                $lockedBook = Book::whereKey($item->book_id)
    ->lockForUpdate()
    ->first();

if (!$lockedBook) {
    throw new RuntimeException(
        'Một đầu sách trong giỏ không còn tồn tại.'
    );
}
                if (!$lockedBook || $lockedBook->status!=='active') throw new RuntimeException('Có sách trong giỏ không còn được phép đặt.');
                $duplicate = BookReservation::where('user_id', $userId)->where('book_id', $item->book_id)->whereIn('status', ['queued','ready'])->exists();
                if ($duplicate) throw new RuntimeException('Bạn đã có yêu cầu đang xử lý cho sách: '.$lockedBook->title.'. Hãy hủy yêu cầu cũ trước khi gửi giỏ.');
                BookReservation::create([
                    'reservation_code'=>'RSV-'.now()->format('ymdHis').'-'.Str::upper(Str::random(5)),
                    'user_id'=>$userId,'book_id'=>$item->book_id,'quantity'=>$item->quantity,
                    'status'=>'queued','requested_at'=>now(),'note'=>'Tạo từ giỏ đặt mượn #'.$cart->id,
                    'pickup_date'=>$item->pickup_date,'due_date'=>$item->due_date,
                    'pickup_time'=>$item->pickup_time,'transaction_type'=>$item->transaction_type ?: 'borrow','reservation_cart_id'=>$cart->id,
                ]);
            }
            $count=$items->count();
            $cart->items()->whereIn('id', $items->pluck('id'))->delete();
            if (!$cart->items()->exists()) $cart->update(['status'=>'checked_out']);
            return $count;
        });
    }
}
