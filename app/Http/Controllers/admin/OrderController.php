<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index()
    {
        $orders = Order::latest()->get();

        return view(
            'admin.orders.index',
            compact('orders')
        );
    }

    public function show(Order $order)
    {
        $order->load('items');

        return view(
            'admin.orders.show',
            compact('order')
        );
    }

    public function updateStatus(
        Request $request,
        Order $order
    )
    {
        $order->status = $request->status;

        $order->save();

        return back()
            ->with(
                'success',
                'Order updated successfully.'
            );
    }

    public function status($status)
    {
        $orders = Order::where('status', $status)
            ->latest()
            ->get();

        return view(
            'admin.orders.index',
            compact('orders')
        );
    }
}
