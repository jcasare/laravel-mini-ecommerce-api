<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    /**
     * Create a new order with multiple products.
     *
     * Wrapped in a transaction with row locking to prevent overselling.
     * Calculates total_amount from current product prices × quantities.
     */
    public function store(StoreOrderRequest $request): JsonResponse
    {
        $order = DB::transaction(function () use ($request) {
            $totalAmount = 0;
            $pivotData = [];

            foreach ($request->products as $item) {
                $product = Product::lockForUpdate()->find($item['product_id']);

                if ($product->stock_quantity < $item['quantity']) {
                    abort(422, "Insufficient stock for product: {$product->name}. Available: {$product->stock_quantity}");
                }

                $product->decrement('stock_quantity', $item['quantity']);

                $lineTotal = $product->price * $item['quantity'];
                $totalAmount += $lineTotal;

                $pivotData[$product->id] = [
                    'quantity' => $item['quantity'],
                    'unit_price' => $product->price,
                ];
            }

            $order = Order::create([
                'user_id' => $request->user()->id,
                'total_amount' => $totalAmount,
                'status' => 'pending',
            ]);

            $order->products()->attach($pivotData);

            return $order;
        });

        $order->load('products');

        return response()->json([
            'message' => 'Order created successfully.',
            'order' => new OrderResource($order),
        ], 201);
    }

    /**
     * List the authenticated user's orders.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $orders = $request->user()
            ->orders()
            ->with('products')
            ->latest()
            ->paginate(15);

        return OrderResource::collection($orders);
    }

    /**
     * Show a single order (only if it belongs to the authenticated user).
     */
    public function show(Request $request, Order $order): OrderResource
    {
        abort_if($order->user_id !== $request->user()->id, 403, 'Unauthorized.');

        $order->load('products', 'payments');

        return new OrderResource($order);
    }
}
