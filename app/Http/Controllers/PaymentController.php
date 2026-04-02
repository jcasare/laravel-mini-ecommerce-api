<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePaymentRequest;
use App\Http\Resources\PaymentResource;
use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PaymentController extends Controller
{
    /**
     * Simulate a payment for an order.
     *
     * Validates: user owns the order, order is pending, no duplicate
     * successful payment exists, and amount matches the order total.
     */
    public function store(StorePaymentRequest $request): JsonResponse
    {
        $order = Order::findOrFail($request->order_id);

        // Ensure the authenticated user owns this order
        abort_if($order->user_id !== $request->user()->id, 403, 'Unauthorized.');

        // Order must still be pending
        abort_if($order->status !== 'pending', 422, 'Order is not in a payable state.');

        // Prevent duplicate successful payments
        $existingPayment = $order->payments()->where('status', 'success')->exists();
        abort_if($existingPayment, 422, 'This order has already been paid.');

        // Amount must match order total exactly
        if (bccomp($request->amount, $order->total_amount, 2) !== 0) {
            return response()->json([
                'message' => 'Payment amount must match the order total.',
                'expected' => $order->total_amount,
            ], 422);
        }

        $payment = DB::transaction(function () use ($order, $request) {
            $payment = Payment::create([
                'order_id' => $order->id,
                'amount' => $request->amount,
                'status' => 'success',
                'reference' => 'PAY-' . strtoupper(Str::random(16)),
            ]);

            $order->update(['status' => 'paid']);

            return $payment;
        });

        return response()->json([
            'message' => 'Payment processed successfully.',
            'payment' => new PaymentResource($payment),
        ], 201);
    }

    /**
     * Show a single payment (only if the user owns the related order).
     */
    public function show(Request $request, Payment $payment): PaymentResource
    {
        $payment->load('order');

        abort_if($payment->order->user_id !== $request->user()->id, 403, 'Unauthorized.');

        return new PaymentResource($payment);
    }
}
