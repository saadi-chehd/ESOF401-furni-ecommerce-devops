<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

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
        $validated = $request->validate([
            'status' => ['required', 'string', 'in:New,Accepted,Cancelled,Onshipping,Completed'],
        ]);

        $previousStatus = $order->status;
        $order->status = $validated['status'];

        $order->save();

        Log::info('admin.order.status_updated', [
            'order_id' => $order->id,
            'admin_user_id' => auth()->id(),
            'from_status' => $previousStatus,
            'to_status' => $order->status,
        ]);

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
