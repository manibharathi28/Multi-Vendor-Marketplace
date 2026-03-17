<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderPlacedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public Order $order;

    /**
     * Create a new notification instance.
     */
    public function __construct(Order $order)
    {
        $this->order = $order;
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
                ->subject("New Order #{$this->order->id} Placed")
                ->greeting("Hello {$notifiable->name},")
                ->line("Your order #{$this->order->id} has been successfully placed!")
                ->line("Total: {$this->order->formatted_total}")
                ->line("Payment Status: {$this->order->payment_status}")
                ->action('View Order', route('orders.show', $this->order->id))
                ->line('Thank you for your purchase!');
        }

        if ($isVendor) {
            return (new MailMessage)
                ->subject("New Order #{$this->order->id} Received")
                ->greeting("Hello {$notifiable->name},")
                ->line("You have received a new order!")
                ->line("Order ID: #{$this->order->id}")
                ->line("Total: {$this->order->formatted_total}")
                ->line("Items: {$this->order->total_items}")
                ->action('View Order', route('vendor.orders.show', $this->order->id))
                ->line('Please process this order promptly.');
        }

        return (new MailMessage)
            ->subject("Order #{$this->order->id} Notification")
            ->line('Order notification.');
    }

    /**
     * Get the array representation of the notification.
     */
    public function toArray(object $notifiable): array
    {
        return [
            'order_id' => $this->order->id,
            'order_total' => $this->order->total,
            'formatted_total' => $this->order->formatted_total,
            'payment_status' => $this->order->payment_status,
            'status' => $this->order->status,
            'items_count' => $this->order->total_items,
            'user_type' => $notifiable->isBuyer() ? 'buyer' : 'vendor',
            'vendor_orders' => $this->order->vendorOrders->map(function ($vendorOrder) {
                return [
                    'id' => $vendorOrder->id,
                    'subtotal' => $vendorOrder->subtotal,
                    'formatted_subtotal' => $vendorOrder->formatted_subtotal,
                    'vendor_name' => $vendorOrder->vendorStore->name,
                ];
            }),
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
            'type' => 'order_placed',
            'order_id' => $this->order->id,
            'total' => $this->order->total,
            'status' => $this->order->status,
            'payment_status' => $this->order->payment_status,
            'timestamp' => now()->toISOString(),
        ];
    }
}
