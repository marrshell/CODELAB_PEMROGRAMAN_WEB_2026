<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CollectionController;
use App\Http\Controllers\MediaController;
use Illuminate\Support\Facades\Route;

// Auth routes (register & login publik | logout & me dilindungi JWT)
Route::group(['middleware' => 'api', 'prefix' => 'auth'], function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);
    Route::post('logout', [AuthController::class, 'logout'])->middleware('auth:api');
    Route::get('me', [AuthController::class, 'me'])->middleware('auth:api');
});

// Public route (bisa diakses tanpa login)
Route::get('/media', [MediaController::class, 'index']);
Route::get('/media/{medium}', [MediaController::class, 'show']);

// Protected route (wajib Bearer Token JWT)
Route::middleware('auth:api')->group(function () {
    Route::post('/media', [MediaController::class, 'store']);
    Route::match(['put', 'patch'], '/media/{medium}', [MediaController::class, 'update']);
    Route::delete('/media/{medium}', [MediaController::class, 'destroy']);

    Route::get('/users/{user}/collection', [CollectionController::class, 'index']);
    Route::post('/users/{user}/collection', [CollectionController::class, 'store']);
    Route::delete('/users/{user}/collection/{media}', [CollectionController::class, 'destroy']);
});
