<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;

class CategoryController extends Controller
{
    public function index()
    {
        $categories = Category::withCount('books')
            ->orderBy('name')
            ->get();

        return response()->json(
            $categories, 200, [], JSON_UNESCAPED_UNICODE
        );
    }
}
