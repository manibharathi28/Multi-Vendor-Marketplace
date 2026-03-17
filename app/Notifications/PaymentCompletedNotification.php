<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PaymentCompletedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public Order $order;
    public float $amount;

    /**
     * Create a new notification instance.
     */
    public function __construct(Order $order, float $amount)
    {
        $this->order = $order;
        $this->amount = $amount;
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail', 'database', 'broadcast'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $isBuyer = $notifiable->isBuyer();
        $isVendor = $notifiable->isVendor();

        if ($isBuyer) {
            return (new MailMessage)
                ->subject("Payment Confirmed for Order #{$this->order->id}")
                ->greeting("Great news {$notifiable->name},")
                ->line("Your payment of {$this->order->formatted_total} has been successfully processed!")
                ->line("Order ID: #{$this->order->id}")
                ->line("Payment Method: Credit Card")
                ->line("Transaction ID: {$this->order->transactions()->first()?->stripe_payment_intent_id}")
                ->action('View Order', route('orders.show', $this->order->id))
                ->line('Your order will now be processed for shipping.');
        }

        if ($isVendor) {
            // Calculate vendor's earnings
            $vendorOrder = $this->order->vendorOrders()->where('vendor_id', $notifiable->vendorStore->id)->first();
            $earnings = $vendorOrder ? $vendorOrder->subtotal * 0.9 : 0; // Assuming 10% commission

            return (new MailMessage)
                ->subject("Payment Received for Order #{$this->order->id}")
                ->greeting("Hello {$notifiable->name},")
                ->line("Payment has been confirmed for order #{$this->order->id}!")
                ->line("Your earnings: $" . number_format($earnings, 2))
                ->line("Order total: {$this->order->formatted_total}")
                ->action('View Order', route('vendor.orders.show', $this->order->id))
                ->line('Please prepare the order for shipping.');
        }

        return (new MailMessage)
            ->subject("Payment Completed")
            ->line('Payment notification.');
    }

    /**
     * Get the array representation of the notification.
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'payment_completed',
            'order_id' => $this->order->id,
            'amount' => $this->amount,
            'formatted_amount' => number_format($this->amount, 2),
            'currency' => $this->order->currency,
            'user_type' => $notifiable->isBuyer() ? 'buyer' : 'vendor',
            'order_status' => $this->order->status,
            'vendor_earnings' => $notifiable->isVendor() 
                ? $this->order->vendorOrders()->where('vendor_id', $notifiable->vendorStore->id)->first()?->subtotal * 0.9 
                : null,
        ];
    }

    /**
     * Get the broadcastable representation of the notification.
     */
    public function broadcastOn(): array
    {
        $channels = [];

        // Send to buyer
        $channels[] = new PrivateChannel('user.' . $this->order->user_id);

        // Send to all vendors in this order
        foreach ($this->order->vendorOrders as $vendorOrder) {
            $channels[] = new PrivateChannel('vendor.' . $vendorOrder->vendor_id);
        }

        return $channels;
    }

    /**
     * Get the broadcastable data.
     */
    public function broadcastWith(): array
    {
        return [
            'type' => 'payment_completed',
            'order_id' => $this->order->id,
            'amount' => $this->amount,
            'currency' => $this->order->currency,
            'status' => $this->order->status,
            'timestamp' => now()->toISOString(),
        ];
    }
}
