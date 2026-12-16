<?php

use App\Http\Controllers\BookController;
use Illuminate\Support\Facades\Route;

// Endpoint Buku
Route::get('/books', [BookController::class, 'indexBooks']);

// Endpoint Member & Transaksi Buku
Route::get('/members/{id}', [BookController::class, 'showMember']);
Route::post('/members/{member}/borrow-book', [BookController::class, 'borrowBook']);
Route::patch('/members/{member}/return-book/{book}', [BookController::class, 'returnBook']);
