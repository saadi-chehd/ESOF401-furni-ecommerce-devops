<?php

namespace App\Http\Controllers\front;

use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use App\Models\Cart;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function checkout()
    {
        $cartItems = Cart::with('product')
            ->where('user_id', auth()->id())
            ->get();

        if ($cartItems->isEmpty()) {
            return redirect()
                ->route('cart.index');
        }

        $subtotal = $cartItems->sum(function ($item) {
            return $item->price * $item->quantity;
        });

        $shippingPrice = 0;

        $total = $subtotal + $shippingPrice;

        return view(
            'front.checkout',
            compact(
                'cartItems',
                'subtotal',
                'shippingPrice',
                'total'
            )
        );

    }
    public function placeOrder(Request $request)
    {
        $cartItems = Cart::with('product')
            ->where('user_id', auth()->id())
            ->get();

        if ($cartItems->isEmpty()) {
            return redirect()
                ->route('cart.index');
        }

        DB::beginTransaction();

        try {

            $subtotal = $cartItems->sum(function ($item) {
                return $item->price * $item->quantity;
            });

            $shippingPrice = 0;

            $total = $subtotal + $shippingPrice;

            $order = Order::create([

                'user_id' => auth()->id(),

                'name' => $request->name,
                'email' => $request->email,
                'phone' => $request->phone,

                'address' => $request->address,
                'city' => $request->city,
                'country' => $request->country,
                'zip_code' => $request->zip_code,

                'subtotal' => $subtotal,
                'shipping_price' => $shippingPrice,
                'total' => $total,

                'status' => 'New'
            ]);

            foreach ($cartItems as $item) {

                OrderItem::create([

                    'order_id' => $order->id,

                    'product_id' => $item->product_id,

                    'product_title' => $item->product->title,

                    'price' => $item->price,

                    'quantity' => $item->quantity,

                    'total' => $item->price * $item->quantity
                ]);
            }

            Cart::where(
                'user_id',
                auth()->id()
            )->delete();

            DB::commit();

            return redirect('/')
                ->with(
                    'success',
                    'Order placed successfully.'
                );

        } catch (\Exception $e) {

            DB::rollBack();

            return back()->with(
                'error',
                $e->getMessage()
            );
        }
    }
}
