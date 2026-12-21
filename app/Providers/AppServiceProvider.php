<?php

namespace App\Providers;

use App\Models\Cart;
use App\Models\Category;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer('*', function ($view) {
            try {
                $categories = Category::where(function ($query): void {
                    $query->whereNull('parent_id')
                        ->orWhere('parent_id', 0);
                })
                    ->with('children')
                    ->withCount('products')
                    ->orderBy('id')
                    ->get();
            } catch (\Throwable $e) {
                $categories = collect();
            }

            try {
                $cartCount = Auth::check()
                    ? (int) Cart::where('user_id', Auth::id())->sum('quantity')
                    : 0;
            } catch (\Throwable $e) {
                $cartCount = 0;
            }

            $view->with('headerCategories', $categories)
                ->with('headerCartCount', $cartCount);
        });
    }
}
