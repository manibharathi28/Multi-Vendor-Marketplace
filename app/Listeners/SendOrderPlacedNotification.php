<?php

namespace App\Listeners;

use App\Events\OrderPlaced;
use App\Notifications\OrderPlacedNotification;
use App\Models\ActivityLog;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Log;

class SendOrderPlacedNotification implements ShouldQueue
{
    use InteractsWithQueue;

    /**
     * Handle the event.
     */
    public function handle(OrderPlaced $event): void
    {
        try {
            $order = $event->order;

            // Send notification to buyer
            $order->user->notify(new OrderPlacedNotification($order));

            // Send notifications to all vendors
            foreach ($order->vendorOrders as $vendorOrder) {
                $vendorOrder->vendorStore->user->notify(new OrderPlacedNotification($order));
            }

            // Log activity
            ActivityLog::logOrderPlaced($order, $order->user);

            Log::info('Order placed notifications sent', [
                'order_id' => $order->id,
                'user_id' => $order->user_id,
                'vendor_count' => $order->vendor_orders_count,
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to send order placed notifications: ' . $e->getMessage(), [
                'order_id' => $event->order->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            // Retry the job if it fails
            $this->release(60); // Retry after 60 seconds
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(OrderPlaced $event, \Throwable $exception): void
    {
        Log::error('Order placed notification job failed permanently', [
            'order_id' => $event->order->id,
            'error' => $exception->getMessage(),
            'trace' => $exception->getTraceAsString(),
        ]);

        // Here you could send admin notification about the failure
        // or implement alternative notification method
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
