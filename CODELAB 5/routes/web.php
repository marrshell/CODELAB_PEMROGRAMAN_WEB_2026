<?php

use App\Http\Controllers\MediaWebController;
use Illuminate\Support\Facades\Route;

Route::get('/media', [MediaWebController::class, 'index']);
