<?php

declare(strict_types=1);

use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\ProductController;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json(['status' => 'ok']));

Route::apiResource('categories', CategoryController::class)
    ->parameters(['categories' => 'id']);

Route::apiResource('products', ProductController::class)
    ->parameters(['products' => 'id']);
