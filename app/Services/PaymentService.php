<?php

namespace App\Services;

use Stripe\Stripe;
use Stripe\PaymentIntent as StripePaymentIntent;
use App\Models\Order;
use App\Models\VendorOrder;
use App\Models\Transaction;
use App\Models\VendorStore;
use Illuminate\Support\Facades\Log;

class PaymentService
{
    public function __construct()
    {
        Stripe::setApiKey(config('services.stripe.secret'));
    }

    /**
     * Create PaymentIntent for checkout.
     *
     * @param Order $order
     * @param string $successUrl
     * @param string $cancelUrl
     * @return array
     */
    public function createPaymentIntent(Order $order, string $successUrl, string $cancelUrl): array
    {
        try {
            $paymentIntent = StripePaymentIntent::create([
                'amount' => $order->total * 100, // Convert to cents
                'currency' => 'usd',
                'metadata' => [
                    'order_id' => $order->id,
                    'user_id' => $order->user_id,
                    'order_number' => $order->id, // You can add order number generation
                ],
                'automatic_payment_methods' => [
                    'enabled' => true,
                ],
                'receipt_email' => $order->user->email,
            ]);

            return [
                'success' => true,
                'client_secret' => $paymentIntent->client_secret,
                'payment_intent_id' => $paymentIntent->id,
                'amount' => $paymentIntent->amount,
                'currency' => $paymentIntent->currency,
            ];

        } catch (\Exception $e) {
            Log::error('PaymentIntent creation failed: ' . $e->getMessage(), [
                'order_id' => $order->id,
                'amount' => $order->total,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Calculate commission for each vendor order.
     *
     * @param Order $order
     * @return array
     */
    public function calculateCommissions(Order $order): array
    {
        $commissions = [];
        $totalCommission = 0;

        foreach ($order->vendorOrders as $vendorOrder) {
            $vendorStore = $vendorOrder->vendorStore;
            $commissionRate = $vendorStore->commission_rate;
            
            $grossAmount = $vendorOrder->subtotal;
            $commissionAmount = $grossAmount * ($commissionRate / 100);
            $netAmount = $grossAmount - $commissionAmount;

            $commissions[$vendorOrder->vendor_id] = [
                'vendor_order_id' => $vendorOrder->id,
                'vendor_id' => $vendorOrder->vendor_id,
                'vendor_name' => $vendorStore->name,
                'gross_amount' => $grossAmount,
                'commission_rate' => $commissionRate,
                'commission_amount' => $commissionAmount,
                'net_amount' => $netAmount,
            ];

            $totalCommission += $commissionAmount;
        }

        return [
            'commissions' => $commissions,
            'total_commission' => $totalCommission,
            'total_earnings' => $order->total - $totalCommission,
        ];
    }

    /**
     * Create transactions for all vendor orders.
     *
     * @param Order $order
     * @param string $paymentIntentId
     * @param string|null $chargeId
     * @return \Illuminate\Database\Eloquent\Collection
     */
    public function createTransactions(Order $order, string $paymentIntentId, ?string $chargeId = null): \Illuminate\Database\Eloquent\Collection
    {
        $commissions = $this->calculateCommissions($order);
        $transactions = collect();

        foreach ($commissions['commissions'] as $commission) {
            $transaction = Transaction::create([
                'order_id' => $order->id,
                'vendor_id' => $commission['vendor_id'],
                'gross_amount' => $commission['gross_amount'],
                'commission_rate' => $commission['commission_rate'],
                'commission_amount' => $commission['commission_amount'],
                'net_amount' => $commission['net_amount'],
                'status' => 'completed',
                'paid_at' => now(),
                'stripe_payment_intent_id' => $paymentIntentId,
                'stripe_charge_id' => $chargeId,
                'metadata' => [
                    'vendor_order_id' => $commission['vendor_order_id'],
                    'commission_calculated_at' => now()->toISOString(),
                ],
            ]);

            $transactions->push($transaction);
        }

        Log::info('Transactions created for order', [
            'order_id' => $order->id,
            'payment_intent_id' => $paymentIntentId,
            'transaction_count' => $transactions->count(),
            'total_commission' => $commissions['total_commission'],
        ]);

        return $transactions;
    }

    /**
     * Get payment intent details from Stripe.
     *
     * @param string $paymentIntentId
     * @return \Stripe\PaymentIntent|null
     */
    public function getPaymentIntent(string $paymentIntentId): ?\Stripe\PaymentIntent
    {
        try {
            return StripePaymentIntent::retrieve($paymentIntentId);
        } catch (\Exception $e) {
            Log::error('Failed to retrieve PaymentIntent: ' . $e->getMessage(), [
                'payment_intent_id' => $paymentIntentId,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Verify webhook signature.
     *
     * @param string $payload
     * @param string $signature
     * @return bool
     */
    public function verifyWebhookSignature(string $payload, string $signature): bool
    {
        try {
            $webhookSecret = config('services.stripe.webhook_secret');
            
            if (!$webhookSecret) {
                Log::error('Stripe webhook secret not configured');
                return false;
            }

            \Stripe\Webhook::constructEvent(
                $payload,
                $signature,
                $webhookSecret
            );

            return true;

        } catch (\Stripe\Exception\SignatureVerificationException $e) {
            Log::error('Webhook signature verification failed: ' . $e->getMessage());
            return false;
        } catch (\Exception $e) {
            Log::error('Webhook verification error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Get vendor earnings for a period.
     *
     * @param int $vendorId
     * @param \DateTime $startDate
     * @param \DateTime $endDate
     * @return array
     */
    public function getVendorEarnings(int $vendorId, \DateTime $startDate, \DateTime $endDate): array
    {
        $transactions = Transaction::where('vendor_id', $vendorId)
            ->where('status', 'completed')
            ->whereBetween('paid_at', [$startDate, $endDate])
            ->get();

        $totalGross = $transactions->sum('gross_amount');
        $totalCommission = $transactions->sum('commission_amount');
        $totalNet = $transactions->sum('net_amount');
        $orderCount = $transactions->pluck('order_id')->unique()->count();

        return [
            'total_gross' => $totalGross,
            'total_commission' => $totalCommission,
            'total_net' => $totalNet,
            'order_count' => $orderCount,
            'transaction_count' => $transactions->count(),
            'transactions' => $transactions,
        ];
    }

    /**
     * Get platform earnings for a period.
     *
     * @param \DateTime $startDate
     * @param \DateTime $endDate
     * @return array
     */
    public function getPlatformEarnings(\DateTime $startDate, \DateTime $endDate): array
    {
        $transactions = Transaction::where('status', 'completed')
            ->whereBetween('paid_at', [$startDate, $endDate])
            ->get();

        $totalGross = $transactions->sum('gross_amount');
        $totalCommission = $transactions->sum('commission_amount');
        $totalNet = $transactions->sum('net_amount');
        $vendorCount = $transactions->pluck('vendor_id')->unique()->count();
        $orderCount = $transactions->pluck('order_id')->unique()->count();

        return [
            'total_gross' => $totalGross,
            'total_commission' => $totalCommission,
            'total_net' => $totalNet,
            'platform_commission' => $totalCommission,
            'vendor_count' => $vendorCount,
            'order_count' => $orderCount,
            'transaction_count' => $transactions->count(),
        ];
    }

    /**
     * Create a refund for a payment intent.
     *
     * @param string $paymentIntentId
     * @param float $amount
     * @param string $reason
     * @return array
     */
    public function createRefund(string $paymentIntentId, float $amount, string $reason): array
    {
        try {
            $refund = \Stripe\Refund::create([
                'payment_intent' => $paymentIntentId,
                'amount' => $amount * 100, // Convert to cents
                'reason' => $reason,
                'metadata' => [
                    'refund_reason' => $reason,
                    'refunded_at' => now()->toISOString(),
                ],
            ]);

            return [
                'success' => true,
                'refund_id' => $refund->id,
                'amount' => $refund->amount,
                'status' => $refund->status,
            ];

        } catch (\Exception $e) {
            Log::error('Refund creation failed: ' . $e->getMessage(), [
                'payment_intent_id' => $paymentIntentId,
                'amount' => $amount,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }
}
