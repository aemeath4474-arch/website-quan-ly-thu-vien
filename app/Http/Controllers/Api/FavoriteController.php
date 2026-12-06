<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Book;
use Illuminate\Http\Request;

class FavoriteController extends Controller
{
    public function index(Request $request)
    {
        $books = $request->user()->favorites()
            ->with(['category', 'authors'])
            ->paginate(12);

        return response()->json(
            $books, 200, [], JSON_UNESCAPED_UNICODE
        );
    }

    public function store(Request $request, Book $book)
    {
        abort_if($book->status !== 'active', 404);

        $request->user()->favorites()
            ->syncWithoutDetaching([$book->id]);

        return response()->json([
            'message' => 'Đã thêm sách vào yêu thích'
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }

    public function destroy(Request $request, Book $book)
    {
        $request->user()->favorites()
            ->detach($book->id);

        return response()->json([
            'message' => 'Đã xóa sách khỏi yêu thích'
        ], 200, [], JSON_UNESCAPED_UNICODE);
    }
}
