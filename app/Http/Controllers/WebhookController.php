<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use App\Services\PaymentService;
use App\Models\Order;
use App\Events\PaymentConfirmed;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class WebhookController extends Controller
{
    private PaymentService $paymentService;

    public function __construct(PaymentService $paymentService)
    {
        $this->paymentService = $paymentService;
    }

    /**
     * Handle Stripe webhook.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function handleStripe(Request $request): JsonResponse
    {
        $payload = $request->getContent();
        $signature = $request->header('Stripe-Signature');

        // Verify webhook signature - CRITICAL SECURITY
        if (!$this->paymentService->verifyWebhookSignature($payload, $signature)) {
            Log::error('Webhook signature verification failed', [
                'signature' => $signature,
                'payload_length' => strlen($payload),
            ]);

            return response()->json(['error' => 'Invalid signature'], 403);
        }

        try {
            $event = \Stripe\Webhook::constructEvent($payload, $signature, config('services.stripe.webhook_secret'));
            
            Log::info('Stripe webhook received', [
                'event_type' => $event->type,
                'event_id' => $event->id,
            ]);

            // Handle different event types
            switch ($event->type) {
                case 'payment_intent.succeeded':
                    return $this->handlePaymentIntentSucceeded($event);
                
                case 'payment_intent.payment_failed':
                    return $this->handlePaymentIntentFailed($event);
                
                case 'payment_intent.canceled':
                    return $this->handlePaymentIntentCanceled($event);
                
                case 'charge.dispute.created':
                    return $this->handleChargeDisputeCreated($event);
                
                default:
                    Log::info('Unhandled webhook event', ['event_type' => $event->type]);
                    return response()->json(['status' => 'unhandled']);
            }

        } catch (\Stripe\Exception\SignatureVerificationException $e) {
            Log::error('Webhook signature verification exception: ' . $e->getMessage());
            return response()->json(['error' => 'Invalid signature'], 403);
        } catch (\Exception $e) {
            Log::error('Webhook processing error: ' . $e->getMessage(), [
                'event_type' => $event->type ?? 'unknown',
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            return response()->json(['error' => 'Processing error'], 500);
        }
    }

    /**
     * Handle successful payment intent.
     *
     * @param \Stripe\Event $event
     * @return JsonResponse
     */
    private function handlePaymentIntentSucceeded(\Stripe\Event $event): JsonResponse
    {
        $paymentIntent = $event->data->object;
        
        Log::info('Processing payment_intent.succeeded', [
            'payment_intent_id' => $paymentIntent->id,
            'amount' => $paymentIntent->amount,
            'currency' => $paymentIntent->currency,
        ]);

        try {
            // Get order from metadata
            $orderId = $paymentIntent->metadata->order_id ?? null;
            
            if (!$orderId) {
                Log::error('Order ID not found in payment intent metadata', [
                    'payment_intent_id' => $paymentIntent->id,
                ]);
                return response()->json(['error' => 'Order ID not found'], 400);
            }

            // Find order
            $order = Order::find($orderId);
            
            if (!$order) {
                Log::error('Order not found', ['order_id' => $orderId]);
                return response()->json(['error' => 'Order not found'], 404);
            }

            // Check if payment is already processed to prevent duplicate processing
            if ($order->payment_status === 'paid') {
                Log::info('Payment already processed', [
                    'order_id' => $orderId,
                    'payment_intent_id' => $paymentIntent->id,
                ]);
                return response()->json(['status' => 'already_processed']);
            }

            // Get charge ID
            $chargeId = $paymentIntent->charges->data[0]->id ?? null;

            // Process payment within database transaction
            DB::transaction(function () use ($order, $paymentIntent, $chargeId) {
                // Update order payment status
                $order->update([
                    'payment_status' => 'paid',
                    'status' => 'confirmed',
                ]);

                // Update vendor orders
                $order->vendorOrders()->update(['status' => 'confirmed']);

                // Create transactions
                $transactions = $this->paymentService->createTransactions(
                    $order,
                    $paymentIntent->id,
                    $chargeId
                );

                // Fire PaymentConfirmed event
                PaymentConfirmed::dispatch($order, $paymentIntent->id, $chargeId, $transactions->toArray());

                Log::info('Payment confirmation processed', [
                    'order_id' => $order->id,
                    'payment_intent_id' => $paymentIntent->id,
                    'charge_id' => $chargeId,
                    'transaction_count' => $transactions->count(),
                ]);
            });

            return response()->json(['status' => 'success']);

        } catch (\Exception $e) {
            Log::error('Failed to process payment_intent.succeeded: ' . $e->getMessage(), [
                'payment_intent_id' => $paymentIntent->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            
            return response()->json(['error' => 'Processing failed'], 500);
        }
    }

    /**
     * Handle failed payment intent.
     *
     * @param \Stripe\Event $event
     * @return JsonResponse
     */
    private function handlePaymentIntentFailed(\Stripe\Event $event): JsonResponse
    {
        $paymentIntent = $event->data->object;
        
        Log::info('Processing payment_intent.payment_failed', [
            'payment_intent_id' => $paymentIntent->id,
            'amount' => $paymentIntent->amount,
            'last_payment_error' => $paymentIntent->last_payment_error ?? null,
        ]);

        try {
            $orderId = $paymentIntent->metadata->order_id ?? null;
            
            if ($orderId) {
                $order = Order::find($orderId);
                
                if ($order) {
                    $order->update([
                        'payment_status' => 'failed',
                    ]);

                    Log::info('Order payment status updated to failed', [
                        'order_id' => $orderId,
                        'payment_intent_id' => $paymentIntent->id,
                    ]);
                }
            }

            return response()->json(['status' => 'failed']);

        } catch (\Exception $e) {
            Log::error('Failed to process payment_intent.payment_failed: ' . $e->getMessage());
            return response()->json(['error' => 'Processing failed'], 500);
        }
    }

    /**
     * Handle canceled payment intent.
     *
     * @param \Stripe\Event $event
     * @return JsonResponse
     */
    private function handlePaymentIntentCanceled(\Stripe\Event $event): JsonResponse
    {
        $paymentIntent = $event->data->object;
        
        Log::info('Processing payment_intent.canceled', [
            'payment_intent_id' => $paymentIntent->id,
        ]);

        try {
            $orderId = $paymentIntent->metadata->order_id ?? null;
            
            if ($orderId) {
                $order = Order::find($orderId);
                
                if ($order) {
                    $order->update([
                        'payment_status' => 'failed',
                        'status' => 'cancelled',
                    ]);

                    Log::info('Order status updated to cancelled', [
                        'order_id' => $orderId,
                        'payment_intent_id' => $paymentIntent->id,
                    ]);
                }
            }

            return response()->json(['status' => 'cancelled']);

        } catch (\Exception $e) {
            Log::error('Failed to process payment_intent.canceled: ' . $e->getMessage());
            return response()->json(['error' => 'Processing failed'], 500);
        }
    }

    /**
     * Handle charge dispute.
     *
     * @param \Stripe\Event $event
     * @return JsonResponse
     */
    private function handleChargeDisputeCreated(\Stripe\Event $event): JsonResponse
    {
        $dispute = $event->data->object;
        
        Log::warning('Charge dispute created', [
            'dispute_id' => $dispute->id,
            'charge_id' => $dispute->charge,
            'amount' => $dispute->amount,
            'reason' => $dispute->reason,
        ]);

        // Here you could:
        // 1. Find the order/transaction
        // 2. Notify admin
        // 3. Update order status to "disputed"
        // 4. Send email notifications

        return response()->json(['status' => 'dispute_received']);
    }
}
