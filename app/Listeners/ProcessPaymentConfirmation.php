<?php

namespace App\Listeners;

use App\Events\PaymentConfirmed;
use App\Services\PaymentService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use App\Mail\OrderConfirmationEmail;
use App\Mail\VendorOrderNotificationEmail;

class ProcessPaymentConfirmation implements ShouldQueue
{
    use InteractsWithQueue;

    public PaymentService $paymentService;

    /**
     * Create the event listener.
     */
    public function __construct(PaymentService $paymentService)
    {
        $this->paymentService = $paymentService;
    }

    /**
     * Handle the event.
     */
    public function handle(PaymentConfirmed $event): void
    {
        try {
            $order = $event->order;
            $paymentIntentId = $event->paymentIntentId;
            $chargeId = $event->chargeId;

            // Update order payment status
            $order->update([
                'payment_status' => 'paid',
                'status' => 'confirmed',
            ]);

            // Update all vendor orders to confirmed
            $order->vendorOrders()->update(['status' => 'confirmed']);

            // Create transactions for each vendor
            $transactions = $this->paymentService->createTransactions(
                $order,
                $paymentIntentId,
                $chargeId
            );

            // Send confirmation email to buyer
            $this->sendOrderConfirmationEmail($order);

            // Send notification emails to vendors
            $this->sendVendorNotifications($order);

            Log::info('Payment confirmation processed successfully', [
                'order_id' => $order->id,
                'payment_intent_id' => $paymentIntentId,
                'transaction_count' => $transactions->count(),
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to process payment confirmation: ' . $e->getMessage(), [
                'order_id' => $event->order->id,
                'payment_intent_id' => $event->paymentIntentId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            // Re-queue the job for retry
            $this->release(60); // Retry after 60 seconds
        }
    }

    /**
     * Send order confirmation email to buyer.
     */
    private function sendOrderConfirmationEmail($order): void
    {
        try {
            Mail::to($order->user->email)
                ->queue(new OrderConfirmationEmail($order));

            Log::info('Order confirmation email queued', [
                'order_id' => $order->id,
                'user_email' => $order->user->email,
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to queue order confirmation email: ' . $e->getMessage(), [
                'order_id' => $order->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Send notification emails to all vendors.
     */
    private function sendVendorNotifications($order): void
    {
        foreach ($order->vendorOrders as $vendorOrder) {
            try {
                $vendorEmail = $vendorOrder->vendorStore->user->email;
                
                Mail::to($vendorEmail)
                    ->queue(new VendorOrderNotificationEmail($vendorOrder));

                Log::info('Vendor notification email queued', [
                    'vendor_order_id' => $vendorOrder->id,
                    'vendor_email' => $vendorEmail,
                ]);

            } catch (\Exception $e) {
                Log::error('Failed to queue vendor notification email: ' . $e->getMessage(), [
                    'vendor_order_id' => $vendorOrder->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(PaymentConfirmed $event, \Throwable $exception): void
    {
        Log::error('Payment confirmation job failed permanently', [
            'order_id' => $event->order->id,
            'payment_intent_id' => $event->paymentIntentId,
            'error' => $exception->getMessage(),
        ]);

        // Here you could add admin notification logic
        // or send email to admin about the failure
    }

    /**
     * Determine the number of times the job may be attempted.
     */
    public function tries(): int
    {
        return 5; // Maximum 5 attempts
    }

    /**
     * Determine the number of seconds to wait before retrying the job.
     */
    public function retryUntil(): \DateTime
    {
        return now()->addHours(2); // Retry for up to 2 hours
    }
}
