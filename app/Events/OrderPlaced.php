<?php

namespace App\Events;

use App\Models\Order;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class OrderPlaced implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public Order $order;

    /**
     * Create a new event instance.
     */
    public function __construct(Order $order)
    {
        $this->order = $order;
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, Channel>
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
     * Get the data to broadcast.
     */
    public function broadcastWith(): array
    {
        return [
            'type' => 'order_placed',
            'order_id' => $this->order->id,
            'total' => $this->order->total,
            'formatted_total' => $this->order->formatted_total,
            'status' => $this->order->status,
            'payment_status' => $this->order->payment_status,
            'items_count' => $this->order->total_items,
            'user_id' => $this->order->user_id,
            'vendor_orders' => $this->order->vendorOrders->map(function ($vendorOrder) {
                return [
                    'id' => $vendorOrder->id,
                    'vendor_id' => $vendorOrder->vendor_id,
                    'subtotal' => $vendorOrder->subtotal,
                    'status' => $vendorOrder->status,
                ];
            }),
            'timestamp' => now()->toISOString(),
        ];
    }
}
