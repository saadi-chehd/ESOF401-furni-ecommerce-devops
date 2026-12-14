<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\InsufficientStockException;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrderRequest;
use App\Models\Order;
use App\Services\MetricsService;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService,
        private readonly MetricsService $metrics,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $perPage = (int) $request->integer('per_page', 15);
        $orders = $this->orderService->listOrdersForUser($user, $perPage);

        Log::info('api.orders.listed', [
            'user_id' => $user->id,
            'is_admin' => $user->hasRole('admin'),
            'count' => $orders->count(),
        ]);

        return response()->json([
            'data' => $orders->items(),
            'meta' => [
                'current_page' => $orders->currentPage(),
                'per_page' => $orders->perPage(),
                'total' => $orders->total(),
                'last_page' => $orders->lastPage(),
            ],
        ]);
    }

    public function show(Request $request, Order $order): JsonResponse
    {
        $user = $request->user();

        if (! $user->hasRole('admin') && $order->user_id !== $user->id) {
            Log::warning('api.orders.forbidden', [
                'user_id' => $user->id,
                'order_id' => $order->id,
            ]);

            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $order->load('items');

        Log::info('api.orders.viewed', [
            'user_id' => $user->id,
            'order_id' => $order->id,
        ]);

        return response()->json([
            'data' => $order,
        ]);
    }

    public function store(StoreOrderRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $user = $request->user();

        try {
            $order = $this->orderService->createOrderForUser(
                $user,
                $validated,
                $validated['items'],
                clearCart: false,
                source: 'api'
            );

            return response()->json([
                'message' => 'Order created successfully.',
                'data' => $order,
            ], 201);
        } catch (InsufficientStockException $e) {
            $this->metrics->incrementOrderFailure('insufficient_stock');

            Log::warning('api.orders.insufficient_stock', [
                'user_id' => $user->id,
                'product_id' => $e->productId,
                'requested_quantity' => $e->requestedQuantity,
                'available_stock' => $e->availableStock,
            ]);

            return response()->json([
                'message' => 'Insufficient stock for one or more requested products.',
                'errors' => [
                    'items' => [
                        "Product {$e->productId} has only {$e->availableStock} units in stock.",
                    ],
                ],
            ], 422);
        } catch (Throwable $e) {
            $this->metrics->incrementOrderFailure('server_error');

            Log::error('api.orders.failed', [
                'user_id' => $user->id,
                'exception' => $e::class,
                'message' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Unable to process order.',
            ], 500);
        }
    }
}
