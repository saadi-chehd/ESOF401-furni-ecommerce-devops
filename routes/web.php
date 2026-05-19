<?php

use App\Http\Controllers\admin\adminController;
use App\Http\Controllers\admin\CategoryController;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('front.home');

Route::get('/admin', [AdminController::class, 'index'])->name('admin.index');
Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
