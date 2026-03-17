<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'total',
        'status',
        'payment_status',
        'shipping_address',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'total' => 'decimal:2',
        'shipping_address' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the user that owns the order.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the vendor orders for this order.
     */
    public function vendorOrders(): HasMany
    {
        return $this->hasMany(VendorOrder::class);
    }

    /**
     * Get the order items for this order.
     */
    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Get the formatted total.
     */
    public function getFormattedTotalAttribute(): string
    {
        return '$' . number_format($this->total, 2);
    }

    /**
     * Check if order is pending.
     */
    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    /**
     * Check if order is confirmed.
     */
    public function isConfirmed(): bool
    {
        return $this->status === 'confirmed';
    }

    /**
     * Check if order is shipped.
     */
    public function isShipped(): bool
    {
        return $this->status === 'shipped';
    }

    /**
     * Check if order is delivered.
     */
    public function isDelivered(): bool
    {
        return $this->status === 'delivered';
    }

    /**
     * Check if order is cancelled.
     */
    public function isCancelled(): bool
    {
        return $this->status === 'cancelled';
    }

    /**
     * Check if payment is pending.
     */
    public function isPaymentPending(): bool
    {
        return $this->payment_status === 'pending';
    }

    /**
     * Check if payment is paid.
     */
    public function isPaid(): bool
    {
        return $this->payment_status === 'paid';
    }

    /**
     * Check if payment failed.
     */
    public function isPaymentFailed(): bool
    {
        return $this->payment_status === 'failed';
    }

    /**
     * Check if payment is refunded.
     */
    public function isRefunded(): bool
    {
        return $this->payment_status === 'refunded';
    }

    /**
     * Get status color for UI.
     */
    public function getStatusColorAttribute(): string
    {
        return match($this->status) {
            'pending' => 'yellow',
            'confirmed' => 'blue',
            'shipped' => 'purple',
            'delivered' => 'green',
            'cancelled' => 'red',
            default => 'gray',
        };
    }

    /**
     * Get payment status color for UI.
     */
    public function getPaymentStatusColorAttribute(): string
    {
        return match($this->payment_status) {
            'pending' => 'yellow',
            'paid' => 'green',
            'failed' => 'red',
            'refunded' => 'orange',
            default => 'gray',
        };
    }

    /**
     * Get status text for display.
     */
    public function getStatusTextAttribute(): string
    {
        return match($this->status) {
            'pending' => 'Pending',
            'confirmed' => 'Confirmed',
            'shipped' => 'Shipped',
            'delivered' => 'Delivered',
            'cancelled' => 'Cancelled',
            default => ucfirst($this->status),
        };
    }

    /**
     * Get payment status text for display.
     */
    public function getPaymentStatusTextAttribute(): string
    {
        return match($this->payment_status) {
            'pending' => 'Pending',
            'paid' => 'Paid',
            'failed' => 'Failed',
            'refunded' => 'Refunded',
            default => ucfirst($this->payment_status),
        };
    }

    /**
     * Get shipping address formatted.
     */
    public function getFormattedShippingAddressAttribute(): string
    {
        $address = $this->shipping_address;
        
        if (!$address) {
            return 'No address provided';
        }

        $parts = [];
        
        if (!empty($address['address_line_1'])) {
            $parts[] = $address['address_line_1'];
        }
        
        if (!empty($address['address_line_2'])) {
            $parts[] = $address['address_line_2'];
        }
        
        if (!empty($address['city'])) {
            $parts[] = $address['city'];
        }
        
        if (!empty($address['state'])) {
            $parts[] = $address['state'];
        }
        
        if (!empty($address['postal_code'])) {
            $parts[] = $address['postal_code'];
        }
        
        if (!empty($address['country'])) {
            $parts[] = $address['country'];
        }
        
        return implode(', ', $parts);
    }

    /**
     * Get total number of items in order.
     */
    public function getTotalItemsAttribute(): int
    {
        return $this->orderItems()->sum('quantity');
    }

    /**
     * Get total number of unique products.
     */
    public function getUniqueProductsCountAttribute(): int
    {
        return $this->orderItems()->count();
    }

    /**
     * Get total number of vendor orders.
     */
    public function getVendorOrdersCountAttribute(): int
    {
        return $this->vendorOrders()->count();
    }

    /**
     * Check if all vendor orders are delivered.
     */
    public function areAllVendorOrdersDelivered(): bool
    {
        return $this->vendorOrders()->where('status', '!=', 'delivered')->count() === 0;
    }

    /**
     * Check if any vendor order is shipped.
     */
    public function hasAnyVendorOrderShipped(): bool
    {
        return $this->vendorOrders()->where('status', 'shipped')->exists();
    }

    /**
     * Get vendor orders grouped by status.
     */
    public function getVendorOrdersByStatus(): \Illuminate\Support\Collection
    {
        return $this->vendorOrders()->with('vendorStore')->get()->groupBy('status');
    }

    /**
     * Update order status based on vendor order statuses.
     */
    public function updateStatusBasedOnVendorOrders(): void
    {
        $vendorOrders = $this->vendorOrders;
        
        if ($vendorOrders->where('status', 'cancelled')->count() === $vendorOrders->count()) {
            // All vendor orders cancelled
            $this->update(['status' => 'cancelled']);
        } elseif ($vendorOrders->where('status', 'delivered')->count() === $vendorOrders->count()) {
            // All vendor orders delivered
            $this->update(['status' => 'delivered']);
        } elseif ($vendorOrders->where('status', 'shipped')->count() > 0) {
            // At least one vendor order shipped
            $this->update(['status' => 'shipped']);
        } elseif ($vendorOrders->where('status', 'confirmed')->count() === $vendorOrders->count()) {
            // All vendor orders confirmed
            $this->update(['status' => 'confirmed']);
        }
    }
}
