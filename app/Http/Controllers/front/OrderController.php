<?php

namespace App\Http\Controllers\front;

use App\Exceptions\InsufficientStockException;
use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Services\MetricsService;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService,
        private readonly MetricsService $metrics,
    ) {}

    public function checkout()
    {
        $cartItems = Cart::with('product')
            ->where('user_id', auth()->id())
            ->get();

        if ($cartItems->isEmpty()) {
            return redirect()
                ->route('cart.index');
        }

        $subtotal = round($cartItems->sum(function (Cart $item): float {
            $unitPrice = $item->product
                ? $item->product->effective_price
                : (float) $item->price;

            return $unitPrice * (int) $item->quantity;
        }), 2);

        $shippingPrice = 0.0;
        $total = round($subtotal + $shippingPrice, 2);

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
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['required', 'string', 'max:1000'],
            'city' => ['nullable', 'string', 'max:100'],
            'country' => ['nullable', 'string', 'max:100'],
            'zip_code' => ['nullable', 'string', 'max:20'],
        ]);

        $cartItems = Cart::with('product')
            ->where('user_id', auth()->id())
            ->get();

        if ($cartItems->isEmpty()) {
            return redirect()
                ->route('cart.index');
        }

        $items = $cartItems->map(fn (Cart $item): array => [
            'product_id' => $item->product_id,
            'quantity' => $item->quantity,
        ])->values()->all();

        try {
            $this->orderService->createOrderForUser(
                $request->user(),
                $validated,
                $items,
                clearCart: true,
                source: 'web'
            );

            return redirect('/')
                ->with(
                    'success',
                    'Order placed successfully.'
                );
        } catch (InsufficientStockException $e) {
            $this->metrics->incrementOrderFailure('insufficient_stock');

            Log::warning('web.order.insufficient_stock', [
                'user_id' => auth()->id(),
                'product_id' => $e->productId,
                'requested_quantity' => $e->requestedQuantity,
                'available_stock' => $e->availableStock,
            ]);

            return back()
                ->withInput()
                ->with('error', 'One or more items in your cart do not have enough stock.');
        } catch (Throwable $e) {
            $this->metrics->incrementOrderFailure('server_error');

            Log::error('web.order.failed', [
                'user_id' => auth()->id(),
                'exception' => $e::class,
                'message' => $e->getMessage(),
            ]);

            return back()
                ->withInput()
                ->with('error', 'Unable to place your order right now. Please try again.');
        }
    }
}
