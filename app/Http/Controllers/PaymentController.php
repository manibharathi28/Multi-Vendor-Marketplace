<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\PaymentService;
use App\Services\CheckoutService;
use App\Models\Order;
use App\Models\Cart;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;

class PaymentController extends Controller
{
    private PaymentService $paymentService;
    private CheckoutService $checkoutService;

    public function __construct(PaymentService $paymentService, CheckoutService $checkoutService)
    {
        $this->paymentService = $paymentService;
        $this->checkoutService = $checkoutService;
    }

    /**
     * Create PaymentIntent for checkout.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function createPaymentIntent(Request $request): JsonResponse
    {
        $user = auth()->user();
        
        // Only buyers can create payment intents
        if (!$user->isBuyer()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        try {
            $validated = $request->validate([
                'shipping_address' => ['required', 'array'],
                'shipping_address.address_line_1' => ['required', 'string', 'max:255'],
                'shipping_address.city' => ['required', 'string', 'max:100'],
                'shipping_address.state' => ['required', 'string', 'max:100'],
                'shipping_address.postal_code' => ['required', 'string', 'max:20'],
                'shipping_address.country' => ['required', 'string', 'max:100'],
                'shipping_address.phone' => ['nullable', 'string', 'max:20'],
            ]);

            $cart = $user->cart;

            if (!$cart || $cart->isEmpty()) {
                return response()->json(['error' => 'Cart is empty'], 400);
            }

            // Validate cart for checkout
            $validation = $this->checkoutService->validateForCheckout($cart);
            if (!$validation['valid']) {
                return response()->json([
                    'error' => $validation['error'],
                    'out_of_stock_items' => $validation['out_of_stockItems'] ?? []
                ], 400);
            }

            // Create order first
            try {
                $order = $this->checkoutService->processCheckout($cart, $validated['shipping_address']);
            } catch (\Exception $e) {
                Log::error('Checkout failed: ' . $e->getMessage(), [
                    'user_id' => $user->id,
                    'error' => $e->getMessage(),
                ]);
                return response()->json(['error' => 'Checkout failed: ' . $e->getMessage()], 500);
            }

            // Create PaymentIntent
            $successUrl = route('checkout.success', ['order' => $order->order->id]);
            $cancelUrl = route('checkout.cancel');

            $paymentResult = $this->paymentService->createPaymentIntent(
                $order['order'],
                $successUrl,
                $cancelUrl
            );

            if (!$paymentResult['success']) {
                // Rollback order creation if payment intent fails
                $this->checkoutService->cancelCheckout($order['order'], 'Payment intent creation failed');
                
                return response()->json(['error' => $paymentResult['error']], 500);
            }

            return response()->json([
                'success' => true,
                'client_secret' => $paymentResult['client_secret'],
                'payment_intent_id' => $paymentResult['payment_intent_id'],
                'order_id' => $order['order']->id,
                'amount' => $paymentResult['amount'],
                'currency' => $paymentResult['currency'],
                'order_summary' => [
                    'order_id' => $order['order']->id,
                    'total' => $order['order']->total,
                    'formatted_total' => $order['order']->formatted_total,
                    'vendor_orders_count' => $order['order']->vendor_orders_count,
                    'total_items' => $order['order']->total_items,
                ],
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'error' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('PaymentIntent creation failed: ' . $e->getMessage(), [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);
            
            return response()->json(['error' => 'Payment processing failed'], 500);
        }
    }

    /**
     * Get payment status for an order.
     *
     * @param Request $request
     * @param Order $order
     * @return JsonResponse
     */
    public function getPaymentStatus(Request $request, Order $order): JsonResponse
    {
        $user = auth()->user();
        
        // Only order owner can view payment status
        if ($order->user_id !== $user->id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        try {
            $paymentIntentId = $order->transactions()->first()?->stripe_payment_intent_id;
            
            if (!$paymentIntentId) {
                return response()->json([
                    'status' => 'not_started',
                    'payment_status' => $order->payment_status,
                    'order_status' => $order->status,
                ]);
            }

            $paymentIntent = $this->paymentService->getPaymentIntent($paymentIntentId);
            
            if (!$paymentIntent) {
                return response()->json([
                    'status' => 'unknown',
                    'payment_status' => $order->payment_status,
                    'order_status' => $order->status,
                ]);
            }

            return response()->json([
                'status' => $paymentIntent->status,
                'payment_status' => $order->payment_status,
                'order_status' => $order->status,
                'amount' => $paymentIntent->amount,
                'currency' => $paymentIntent->currency,
                'created' => $paymentIntent->created,
                'metadata' => $paymentIntent->metadata,
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to get payment status: ' . $e->getMessage(), [
                'order_id' => $order->id,
                'error' => $e->getMessage(),
            ]);
            
            return response()->json(['error' => 'Failed to get payment status'], 500);
        }
    }

    /**
     * Cancel payment intent.
     *
     * @param Request $request
     * @param Order $order
     * @return JsonResponse
     */
    public function cancelPayment(Request $request, Order $order): JsonResponse
    {
        $user = auth()->user();
        
        // Only order owner can cancel payment
        if ($order->user_id !== $user->id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        // Only allow cancellation of pending orders
        if ($order->payment_status !== 'pending') {
            return response()->json(['error' => 'Order cannot be cancelled'], 400);
        }

        try {
            $paymentIntentId = $order->transactions()->first()?->stripe_payment_intent_id;
            
            if ($paymentIntentId) {
                $paymentIntent = $this->paymentService->getPaymentIntent($paymentIntentId);
                
                if ($paymentIntent && $paymentIntent->status === 'requires_payment_method') {
                    $paymentIntent->cancel();
                }
            }

            // Cancel order and restore stock
            $cancelled = $this->checkoutService->cancelCheckout($order, 'User cancelled payment');
            
            if ($cancelled) {
                return response()->json([
                    'success' => true,
                    'message' => 'Payment cancelled successfully',
                ]);
            } else {
                return response()->json(['error' => 'Failed to cancel payment'], 500);
            }

        } catch (\Exception $e) {
            Log::error('Failed to cancel payment: ' . $e->getMessage(), [
                'order_id' => $order->id,
                'error' => $e->getMessage(),
            ]);
            
            return response()->json(['error' => 'Failed to cancel payment'], 500);
        }
    }

    /**
     * Get payment methods for checkout.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function getPaymentMethods(Request $request): JsonResponse
    {
        $user = auth()->user();
        
        // Only buyers can access payment methods
        if (!$user->isBuyer()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        try {
            // For now, return basic payment methods
            // In production, you might integrate with Stripe to get available methods
            return response()->json([
                'payment_methods' => [
                    [
                        'id' => 'card',
                        'type' => 'card',
                        'name' => 'Credit/Debit Card',
                        'description' => 'Pay with Visa, Mastercard, American Express',
                        'icon' => 'credit-card',
                        'enabled' => true,
                    ],
                    [
                        'id' => 'apple_pay',
                        'type' => 'wallet',
                        'name' => 'Apple Pay',
                        'description' => 'Pay with Apple Pay',
                        'icon' => 'apple',
                        'enabled' => true,
                    ],
                    [
                        'id' => 'google_pay',
                        'type' => 'wallet',
                        'name' => 'Google Pay',
                        'description' => 'Pay with Google Pay',
                        'icon' => 'google',
                        'enabled' => true,
                    ],
                ],
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to get payment methods: ' . $e->getMessage());
            return response()->json(['error' => 'Failed to get payment methods'], 500);
        }
    }

    /**
     * Calculate checkout totals including shipping and tax.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function calculateTotals(Request $request): JsonResponse
    {
        $user = auth()->user();
        
        // Only buyers can calculate totals
        if (!$user->isBuyer()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        try {
            $validated = $request->validate([
                'shipping_address' => ['required', 'array'],
            ]);

            $cart = $user->cart;

            if (!$cart || $cart->isEmpty()) {
                return response()->json(['error' => 'Cart is empty'], 400);
            }

            $totals = $this->checkoutService->calculateOrderTotal($cart, $validated['shipping_address']);

            return response()->json([
                'success' => true,
                'totals' => $totals,
            ]);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'error' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('Failed to calculate totals: ' . $e->getMessage());
            return response()->json(['error' => 'Failed to calculate totals'], 500);
        }
    }
}
