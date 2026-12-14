<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Models\Category;
use Illuminate\Support\Facades\View;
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
                $categories = Category::whereNull('parent_id')
                    ->orWhere('parent_id', 0)
                    ->with('children')
                    ->get();
            } catch (\Throwable $e) {
                $categories = collect();
            }

            $view->with('headerCategories', $categories);
        });
    }
}
