<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;

class adminController extends Controller
{
    public function index(){
        $title = 'Admin Home Page';
        $message = 'Welcome to Admin Panel';

        return view('admin.index', compact('title', 'message'));
    }
}
