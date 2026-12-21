<?php

use App\Http\Controllers\admin\AdminController;
use App\Http\Controllers\admin\CategoryController;
use App\Http\Controllers\admin\ProductController;
use App\Http\Controllers\front\ProductController as FrontProductController;
use App\Http\Controllers\front\CartController;
use App\Http\Controllers\front\OrderController as FrontOrderController;
use App\Http\Controllers\admin\OrderController;
use App\Http\Controllers\admin\UserController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('front.home');
Route::post('/newsletter', [HomeController::class, 'subscribeNewsletter'])->name('front.newsletter.subscribe');

Route::get('/dashboard', function () {
    if (auth()->user()?->hasRole('admin')) {
        return redirect()->route('admin.index');
    }

    return redirect()->route('front.home');
})->middleware(['auth', 'verified'])->name('dashboard');
Route::get('/products', [FrontProductController::class, 'index'])
    ->name('front.products.index');

Route::get('/product/{product}', [FrontProductController::class, 'show'])
    ->name('front.product.show');

Route::get('/category/{category}',
    [HomeController::class, 'category'])
    ->name('front.category');

Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'role:admin'])
    ->group(function () {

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
        Route::prefix('orders')->name('orders.')->group(function () {

            Route::get('/', [OrderController::class,'index'])
                ->name('index');

            Route::get('/status/{status}',
                [OrderController::class,'status'])
                ->name('status');

            Route::get('/{order}',
                [OrderController::class,'show'])
                ->name('show');

            Route::put('/{order}/status',
                [OrderController::class,'updateStatus'])
                ->name('updateStatus');

        });
        Route::prefix('users')->name('users.')->group(function () {

            Route::get('/',
                [UserController::class,'index'])
                ->name('index');

            Route::get('/{user}',
                [UserController::class,'show'])
                ->name('show');

            Route::get('/{user}/edit',
                [UserController::class,'edit'])
                ->name('edit');

            Route::put('/{user}',
                [UserController::class,'update'])
                ->name('update');

            Route::delete('/{user}',
                [UserController::class,'destroy'])
                ->name('destroy');

        });
    });

Route::middleware('auth')->group(function () {

    Route::get('/profile', [ProfileController::class, 'edit'])
        ->name('profile.edit');

    Route::patch('/profile', [ProfileController::class, 'update'])
        ->name('profile.update');

    Route::delete('/profile', [ProfileController::class, 'destroy'])
        ->name('profile.destroy');

    Route::get('/cart',
        [CartController::class,'index'])
        ->name('cart.index');

    Route::post('/cart/add/{product}',
        [CartController::class,'add'])
        ->name('cart.add');
    Route::post('/cart/update/{cart}',
        [CartController::class,'update'])
        ->name('cart.update');
    Route::delete('/cart/remove/{cart}',
        [CartController::class,'remove'])
        ->name('cart.remove');
    Route::get('/checkout',
        [FrontOrderController::class,'checkout'])
        ->name('checkout');

    Route::post('/place-order',
        [FrontOrderController::class,'placeOrder'])
        ->name('place.order');
});

require __DIR__.'/auth.php';
