<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index()
    {
        $categories = Category::where('parent_id', '=', 0)->with('children')->get();
        $deals = Product::latest()->take(8)->get();
        $title = 'Home Page';
        $message = 'Welcome to home page';

        return view('front.home', compact('title', 'message', 'categories', 'deals'));
    }

    public function category(Category $category)
    {
        $categoryIds = [$category->id];

        foreach ($category->children as $child) {
            $categoryIds[] = $child->id;
        }

        $products = Product::whereIn('category_id', $categoryIds)->get();

        return view('front.products', compact('products', 'category'));
    }
}
