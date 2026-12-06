<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Book;
use Illuminate\Http\Request;

class BookController extends Controller
{
   public function index(Request $request)
{
    $request->validate([
        'search' => 'nullable|string|max:255',
        'category_id' => 'nullable|integer|exists:categories,id',
        'author_id' => 'nullable|integer|exists:authors,id',
        'min_price' => 'nullable|numeric|min:0',
        'max_price' => 'nullable|numeric|min:0',
        'available' => 'nullable|boolean',
    ]);

    $query = Book::with(['category', 'authors'])
        ->where('status', 'active');

    if ($request->filled('search')) {
        $query->where('title', 'like',
            '%' . $request->query('search') . '%');
    }

    if ($request->filled('category_id')) {
        $query->where('category_id',
            $request->query('category_id'));
    }

    if ($request->filled('author_id')) {
        $query->whereHas('authors', function ($q) use ($request) {
            $q->where('authors.id', $request->query('author_id'));
        });
    }

    if ($request->filled('min_price')) {
        $query->where('price', '>=', $request->query('min_price'));
    }

    if ($request->filled('max_price')) {
        $query->where('price', '<=', $request->query('max_price'));
    }

    if ($request->boolean('available')) {
        $query->where('available_copies', '>', 0);
    }

    $books = $query->paginate(12)->withQueryString();

    return response()->json(
        $books, 200, [], JSON_UNESCAPED_UNICODE
    );
}
    public function show(Book $book)
{
    abort_if($book->status !== 'active', 404);

    $book->load(['category', 'authors']);

    return response()->json(
        $book, 200, [], JSON_UNESCAPED_UNICODE
    );
}
}
