<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;

class adminController extends Controller
{
    public function index()
    {
        $categoriesCount = \App\Models\Category::count();
        $productsCount = \App\Models\Product::count();
        $usersCount = \App\Models\User::count();
        $ordersCount = \App\Models\Order::count();

        $latestOrders = \App\Models\Order::latest()
            ->take(5)
            ->get();

        return view(
            'admin.index',
            compact(
                'categoriesCount',
                'productsCount',
                'usersCount',
                'ordersCount',
                'latestOrders'
            )
        );
    }
}
