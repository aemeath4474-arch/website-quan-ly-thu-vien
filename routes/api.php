<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\BookController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\AuthorController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BorrowOrderController;
use App\Http\Controllers\Api\FavoriteController;
use App\Http\Controllers\Api\ChatbotController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::get('/books', [BookController::class, 'index']);
Route::get('/books/{book}', [BookController::class, 'show']);
Route::get('/categories', [CategoryController::class, 'index']);

Route::get('/authors', [AuthorController::class, 'index']);
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:5,1');


Route::middleware('auth:sanctum')->group(function () {

    Route::get('/profile', [AuthController::class, 'profile']);

    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/orders', [BorrowOrderController::class, 'index']);

    Route::get('/orders/{id}', [BorrowOrderController::class, 'show']);

    Route::post('/orders', [BorrowOrderController::class, 'store']);

    Route::patch('/orders/{id}/cancel', [BorrowOrderController::class, 'cancel']);

    Route::get('/favorites', [FavoriteController::class, 'index']);

Route::post('/favorites/{book}', [FavoriteController::class, 'store']);

Route::delete('/favorites/{book}', [FavoriteController::class, 'destroy']);

});
Route::post('/chatbot', [ChatbotController::class, 'chat'])
    ->middleware('throttle:5,1');
