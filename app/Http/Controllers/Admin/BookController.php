<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Category;
use App\Models\Author;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

class BookController extends Controller
{
    public function index(Request $request): View
    {
        $query = Book::with(['category','authors']);
        if ($request->filled('q')) {
            $term = trim($request->q);
            $query->where(fn($q) => $q->where('title','like',"%{$term}%")
                ->orWhere('isbn','like',"%{$term}%")->orWhere('barcode','like',"%{$term}%")
                ->orWhere('publisher','like',"%{$term}%"));
        }
        if ($request->filled('category_id')) $query->where('category_id',$request->category_id);
        if ($request->filled('status')) $query->where('status',$request->status);
        $books = $query->latest()->paginate(10)->withQueryString();
        $categories = Category::orderBy('name')->get();
        return view('admin.books.index', compact('books','categories'));
    }

    public function create(): View
    {
        return view('admin.books.create', [
            'book' => new Book(),
            'categories' => Category::orderBy('name')->get(),
            'authors' => Author::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedData($request);
        $authorIds = $data['author_ids'] ?? [];
        unset($data['author_ids']);
        if ($request->hasFile('cover_image')) {
            $data['cover_image'] = $request->file('cover_image')->store('books','public');
        }
        $book = Book::create($data);
        $book->authors()->sync($authorIds);
        return redirect()->route('admin.books.index')->with('success','Đã thêm sách mới.');
    }

    public function edit(Book $book): View
    {
        $book->load('authors');
        return view('admin.books.edit', [
            'book' => $book,
            'categories' => Category::orderBy('name')->get(),
            'authors' => Author::orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Book $book): RedirectResponse
    {
        $data = $this->validatedData($request, $book);
        $authorIds = $data['author_ids'] ?? [];
        unset($data['author_ids']);
        if ($request->hasFile('cover_image')) {
            if ($book->cover_image) Storage::disk('public')->delete($book->cover_image);
            $data['cover_image'] = $request->file('cover_image')->store('books','public');
        }
        \Illuminate\Support\Facades\DB::transaction(function () use ($book, $data, $authorIds) {
            $oldTotal = (int) $book->total_copies;
            $oldAvailable = (int) $book->available_copies;
            $newTotal = (int) $data['total_copies'];
            $newAvailable = (int) $data['available_copies'];
            $totalDelta = $newTotal - $oldTotal;
            $availableDelta = $newAvailable - $oldAvailable;
            $stocks = \App\Models\InventoryStock::where('book_id', $book->id)->orderBy('inventory_location_id')->lockForUpdate()->get();
            if ($totalDelta < 0 && $availableDelta !== $totalDelta) {
                throw \Illuminate\Validation\ValidationException::withMessages(['total_copies' => 'Khi giảm tổng bản sách, cần giảm tương ứng số bản khả dụng. Hãy dùng phiếu kho để xử lý sách đang mượn, hỏng hoặc mất.']);
            }
            if ($totalDelta === 0 && $availableDelta > 0) {
                throw \Illuminate\Validation\ValidationException::withMessages(['available_copies' => 'Để đưa sách từ trạng thái không khả dụng trở lại lưu thông, hãy xử lý qua kiểm kê/phiếu kho.']);
            }
            if ($totalDelta > 0 && $availableDelta > $totalDelta) {
                throw \Illuminate\Validation\ValidationException::withMessages(['available_copies' => 'Số bản khả dụng tăng vượt số bản vật lý nhập thêm; hãy dùng phiếu nhập kho hoặc kiểm kê.']);
            }
            if ($totalDelta > 0 || $availableDelta > 0) {
                $main = \App\Models\InventoryLocation::where('code', 'MAIN')->first();
                if ($main) {
                    $stock = \App\Models\InventoryStock::firstOrCreate(['inventory_location_id' => $main->id, 'book_id' => $book->id], ['quantity' => 0, 'available_quantity' => 0]);
                    $stock->increment('quantity', max(0, $totalDelta));
                    if ($availableDelta > 0) $stock->increment('available_quantity', $availableDelta);
                }
            }
            if ($totalDelta > 0 && $availableDelta < 0) {
                $remaining = abs($availableDelta);
                foreach ($stocks as $stock) { $take = min($remaining, (int) $stock->available_quantity); if ($take > 0) { $stock->decrement('available_quantity', $take); $remaining -= $take; } if ($remaining === 0) break; }
                if ($remaining > 0) throw \Illuminate\Validation\ValidationException::withMessages(['available_copies' => 'Tồn khả dụng tại kho không đủ để điều chỉnh.']);
            }
            if ($totalDelta < 0) {
                $remaining = abs($totalDelta);
                foreach ($stocks as $stock) {
                    $take = min($remaining, (int) $stock->available_quantity);
                    if ($take > 0) { $stock->decrement('quantity', $take); $stock->decrement('available_quantity', $take); $remaining -= $take; }
                    if ($remaining === 0) break;
                }
                if ($remaining > 0) throw \Illuminate\Validation\ValidationException::withMessages(['total_copies' => 'Tồn khả dụng theo vị trí kho không đủ để giảm số lượng.']);
            } elseif ($totalDelta === 0 && $availableDelta < 0) {
                $remaining = abs($availableDelta);
                foreach ($stocks as $stock) { $take = min($remaining, (int) $stock->available_quantity); if ($take > 0) { $stock->decrement('available_quantity', $take); $remaining -= $take; } if ($remaining === 0) break; }
                if ($remaining > 0) throw \Illuminate\Validation\ValidationException::withMessages(['available_copies' => 'Tồn khả dụng tại kho không đủ để điều chỉnh.']);
            } elseif ($totalDelta === 0 && $availableDelta > 0 && ($stocks->sum('available_quantity') + $availableDelta) > $stocks->sum('quantity')) {
                throw \Illuminate\Validation\ValidationException::withMessages(['available_copies' => 'Số lượng khả dụng vượt quá tồn vật lý trong kho.']);
            }
            $book->update($data);
            $book->authors()->sync($authorIds);
        });
        return redirect()->route('admin.books.index')->with('success','Đã cập nhật thông tin sách.');
    }

    public function destroy(Book $book): RedirectResponse
    {
        if ($book->borrowOrderItems()->exists()) {
            return back()->with('error','Không thể xóa sách đã phát sinh giao dịch mượn/thuê. Bạn có thể chuyển trạng thái sang Ẩn.');
        }
        if ($book->cover_image) Storage::disk('public')->delete($book->cover_image);
        $book->authors()->detach();
        $book->delete();
        return redirect()->route('admin.books.index')->with('success','Đã xóa sách.');
    }

    private function validatedData(Request $request, ?Book $book = null): array
    {
        return $request->validate([
            'category_id'=>['required','exists:categories,id'],
            'title'=>['required','string','max:255'],
            'isbn'=>['required','string','max:20',Rule::unique('books','isbn')->ignore($book?->id)],
            'barcode'=>['nullable','string','max:80',Rule::unique('books','barcode')->ignore($book?->id)],
            'publisher'=>['nullable','string','max:150'],
            'publication_year'=>['nullable','integer','min:1000','max:'.(date('Y')+1)],
            'description'=>['nullable','string'],
            'cover_image'=>['nullable','image','mimes:jpg,jpeg,png,webp','max:2048'],
            'price'=>['required','numeric','min:0'],
            'rental_price'=>['required','numeric','min:0'],
            'total_copies'=>['required','integer','min:0'],
            'available_copies'=>['required','integer','min:0','lte:total_copies'],
            'status'=>['required',Rule::in(['active','hidden'])],
            'author_ids'=>['nullable','array'],
            'author_ids.*'=>['integer','exists:authors,id'],
        ],[
            'isbn.unique'=>'ISBN này đã được sử dụng.',
            'cover_image.max'=>'Ảnh bìa không được vượt quá 2MB.',
            'available_copies.lte'=>'Số lượng còn phải nhỏ hơn hoặc bằng tổng số lượng.',
        ]);
    }
}
