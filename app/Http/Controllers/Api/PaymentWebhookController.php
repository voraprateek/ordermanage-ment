<?php

namespace App\Http\Controllers\Api;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class PaymentWebhookController extends Controller
{
    public function handle(Request $request): JsonResponse
    {
        // Verify webhook signature.
        $secret = config('services.payment.webhook_secret');
       
        $signature = $request->header('X-Signature');

        if (! is_string($secret) || $secret === '') {
            return response()->json([
                'success' => false,
                'message' => 'Webhook secret is not configured.',
            ], 500);
        }

        $expectedSignature = hash_hmac(
            'sha256',
            $request->getContent(),
            $secret
        );

        // return response()->json([
        //         'success' => false,
        //         'message' => 'Webhook secret is not configured.',
        //         'e' => $expectedSignature,
        //         'c' => $signature,
        //     ], 500);

        if (
            ! is_string($signature) ||
            ! hash_equals($expectedSignature, $signature)
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid webhook signature.',
            ], 401);
        }

        // Validate payload only after signature verification.
        $validator = Validator::make($request->all(), [
            'order_id' => ['required', 'integer'],
            'transaction_id' => ['required', 'string', 'max:255'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $data = $validator->validated();

        $result = DB::transaction(function () use ($data) {
            $order = Order::query()
                ->lockForUpdate()
                ->findOrFail($data['order_id']);

            // Check whether this transaction was already processed.
            $existingOrder = Order::query()
                ->where('transaction_id', $data['transaction_id'])
                ->first();

            if ($existingOrder) {
                if ($existingOrder->id === $order->id) {
                    return 'already_processed';
                }

                return 'transaction_conflict';
            }

            // Do not allow a different transaction to pay an already-paid order.
            if ($order->status === OrderStatus::PAID) {
                return 'already_paid';
            }

            if ($order->status !== OrderStatus::PENDING) {
                return 'invalid_status';
            }

            $order->update([
                'status' => OrderStatus::PAID,
                'transaction_id' => $data['transaction_id'],
                'paid_at' => now(),
            ]);

            return 'success';
        });

        if ($result === 'transaction_conflict' || $result === 'already_paid') {
            return response()->json([
                'success' => false,
                'message' => 'This transaction or order has already been processed.',
            ], 409);
        }

        if ($result === 'invalid_status') {
            return response()->json([
                'success' => false,
                'message' => 'Order cannot be paid in its current status.',
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => $result === 'already_processed'
                ? 'Webhook already processed.'
                : 'Payment confirmed successfully.',
        ]);
    }
}