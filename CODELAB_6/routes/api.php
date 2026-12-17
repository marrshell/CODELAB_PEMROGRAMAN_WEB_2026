<?php

use App\Http\Controllers\BookController;
use App\Http\Controllers\MemberController;
use Illuminate\Support\Facades\Route;

// Endpoint Katalog, Tambah, & Hapus Buku (Codelab 6)
Route::get('/books', [BookController::class, 'indexBooks']);
Route::post('/books', [BookController::class, 'store']);
Route::delete('/books/{book}', [BookController::class, 'destroy']);

// Endpoint Member & Transaksi Peminjaman (lanjutan Modul 4)
Route::get('/members', [MemberController::class, 'index']);
Route::get('/members/{member}', [MemberController::class, 'show']);
Route::post('/members/{member}/borrow-book', [MemberController::class, 'borrowBook']);
Route::patch('/members/{member}/return-book/{book}', [MemberController::class, 'returnBook']);
