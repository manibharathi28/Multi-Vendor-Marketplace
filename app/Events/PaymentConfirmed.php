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

class PaymentConfirmed
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public Order $order;
    public string $paymentIntentId;
    public string $chargeId;
    public array $transactions;

    /**
     * Create a new event instance.
     */
    public function __construct(Order $order, string $paymentIntentId, string $chargeId, array $transactions)
    {
        $this->order = $order;
        $this->paymentIntentId = $paymentIntentId;
        $this->chargeId = $chargeId;
        $this->transactions = $transactions;
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, Channel>
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('user.' . $this->order->user_id),
            new PrivateChannel('order.' . $this->order->id),
        ];
    }

    /**
     * The event's broadcast name.
     */
    public function broadcastAs(): string
    {
        return 'payment.confirmed';
    }

    /**
     * Get the data to broadcast.
     */
    public function broadcastWith(): array
    {
        return [
            'order_id' => $this->order->id,
            'payment_intent_id' => $this->paymentIntentId,
            'total_amount' => $this->order->total,
            'status' => $this->order->status,
            'payment_status' => $this->order->payment_status,
        ];
    }
}
