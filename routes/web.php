<?php

use App\Http\Controllers\admin\AdminController;
use App\Http\Controllers\admin\CategoryController;
use App\Http\Controllers\admin\ProductController;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('front.home');

Route::prefix('admin')->name('admin.')->group(function () {

    // Dashboard
    Route::get('/', [AdminController::class, 'index'])->name('index');

    // Categories
    Route::prefix('categories')->name('categories.')->group(function () {

        Route::get('/', [CategoryController::class, 'index'])->name('index');

        Route::get('/create', [CategoryController::class, 'create'])->name('create');

        Route::post('/store', [CategoryController::class, 'store'])->name('store');

        Route::get('/{category}', [CategoryController::class, 'show'])->name('show');

        Route::get('/{category}/edit', [CategoryController::class, 'edit'])->name('edit');

        Route::put('/{category}/update', [CategoryController::class, 'update'])->name('update');

        Route::delete('/{category}', [CategoryController::class, 'destroy'])->name('destroy');
    });

    // Products
    Route::prefix('products')->name('products.')->group(function () {

        Route::get('/', [ProductController::class, 'index'])->name('index');

        Route::get('/create', [ProductController::class, 'create'])->name('create');

        Route::post('/store', [ProductController::class, 'store'])->name('store');

        Route::get('/{product}', [ProductController::class, 'show'])->name('show');

        Route::get('/{product}/edit', [ProductController::class, 'edit'])->name('edit');

        Route::put('/{product}/update', [ProductController::class, 'update'])->name('update');

        Route::delete('/{product}', [ProductController::class, 'destroy'])->name('destroy');
    });

});
