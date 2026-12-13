<?php

use App\Http\Controllers\ListProductController;
use Illuminate\Support\Facades\Route;

Route::get('/', ListProductController::class)->name('home');

Route::get('/products', ListProductController::class)
    ->name('products.index');
