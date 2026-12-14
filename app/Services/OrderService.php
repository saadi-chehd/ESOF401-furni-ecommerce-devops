<?php

namespace App\Services;

use App\Exceptions\InsufficientStockException;
use App\Models\Cart;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class OrderService
{
    public function __construct(
        private readonly MetricsService $metrics
    ) {}

    /**
     * Create an order atomically, verify and decrement stock, and optionally clear the user's cart.
     *
     * @param  array<string, mixed>  $orderData
     * @param  list<array{product_id: int, quantity: int}>  $items
     */
    public function createOrderForUser(
        User $user,
        array $orderData,
        array $items,
        bool $clearCart = false,
        string $source = 'api'
    ): Order {
        $order = DB::transaction(function () use ($user, $orderData, $items, $clearCart): Order {
            $preparedItems = [];
            $subtotal = 0.0;

            foreach ($items as $item) {
                $quantity = (int) $item['quantity'];
                $product = Product::whereKey((int) $item['product_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($product->stock < $quantity) {
                    throw new InsufficientStockException(
                        $product->id,
                        $quantity,
                        (int) $product->stock
                    );
                }

                $unitPrice = (float) $product->price;
                if ((int) $product->discount > 0) {
                    $unitPrice = round($unitPrice * (1 - ((int) $product->discount / 100)), 2);
                }

                $lineTotal = round($unitPrice * $quantity, 2);
                $subtotal += $lineTotal;

                $preparedItems[] = [
                    'product' => $product,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'line_total' => $lineTotal,
                ];
            }

            $subtotal = round($subtotal, 2);
            $shippingPrice = 0.0;
            $total = round($subtotal + $shippingPrice, 2);

            $order = Order::create([
                'user_id' => $user->id,
                'name' => $orderData['name'],
                'email' => $orderData['email'],
                'phone' => $orderData['phone'] ?? null,
                'address' => $orderData['address'],
                'city' => $orderData['city'] ?? null,
                'country' => $orderData['country'] ?? null,
                'zip_code' => $orderData['zip_code'] ?? null,
                'subtotal' => $subtotal,
                'shipping_price' => $shippingPrice,
                'total' => $total,
                'shipping_method' => $orderData['shipping_method'] ?? 'Free Shipping',
                'payment_method' => $orderData['payment_method'] ?? 'Cash / Bank Transfer',
                'status' => 'New',
            ]);

            foreach ($preparedItems as $prepared) {
                /** @var Product $product */
                $product = $prepared['product'];

                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'product_title' => $product->title,
                    'price' => $prepared['unit_price'],
                    'quantity' => $prepared['quantity'],
                    'total' => $prepared['line_total'],
                ]);

                $product->decrement('stock', $prepared['quantity']);
            }

            if ($clearCart) {
                Cart::where('user_id', $user->id)->delete();
            }

            return $order->load('items');
        });

        $this->metrics->incrementOrdersCreated();

        Log::info('order.created', [
            'order_id' => $order->id,
            'user_id' => $user->id,
            'item_count' => $order->items->count(),
            'total' => (float) $order->total,
            'source' => $source,
        ]);

        return $order;
    }

    /**
     * List orders visible to the authenticated user (all orders for admins, own orders for customers).
     */
    public function listOrdersForUser(User $user, int $perPage = 15): LengthAwarePaginator
    {
        $boundedPerPage = max(1, min(50, $perPage));
        $query = Order::with('items')->latest('id');

        if (! $user->hasRole('admin')) {
            $query->where('user_id', $user->id);
        }

        return $query->paginate($boundedPerPage);
    }
}
