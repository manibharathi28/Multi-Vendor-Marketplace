<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VendorOrder extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'order_id',
        'vendor_id',
        'subtotal',
        'status',
        'tracking_number',
        'notes',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'subtotal' => 'decimal:2',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the order that owns the vendor order.
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Get the vendor store that owns the vendor order.
     */
    public function vendorStore(): BelongsTo
    {
        return $this->belongsTo(VendorStore::class, 'vendor_id');
    }

    /**
     * Get the order items for this vendor order.
     */
    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Get the formatted subtotal.
     */
    public function getFormattedSubtotalAttribute(): string
    {
        return '$' . number_format($this->subtotal, 2);
    }

    /**
     * Check if vendor order is pending.
     */
    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    /**
     * Check if vendor order is confirmed.
     */
    public function isConfirmed(): bool
    {
        return $this->status === 'confirmed';
    }

    /**
     * Check if vendor order is processing.
     */
    public function isProcessing(): bool
    {
        return $this->status === 'processing';
    }

    /**
     * Check if vendor order is shipped.
     */
    public function isShipped(): bool
    {
        return $this->status === 'shipped';
    }

    /**
     * Check if vendor order is delivered.
     */
    public function isDelivered(): bool
    {
        return $this->status === 'delivered';
    }

    /**
     * Check if vendor order is cancelled.
     */
    public function isCancelled(): bool
    {
        return $this->status === 'cancelled';
    }

    /**
     * Get status color for UI.
     */
    public function getStatusColorAttribute(): string
    {
        return match($this->status) {
            'pending' => 'yellow',
            'confirmed' => 'blue',
            'processing' => 'purple',
            'shipped' => 'indigo',
            'delivered' => 'green',
            'cancelled' => 'red',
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
            'processing' => 'Processing',
            'shipped' => 'Shipped',
            'delivered' => 'Delivered',
            'cancelled' => 'Cancelled',
            default => ucfirst($this->status),
        };
    }

    /**
     * Get total number of items in vendor order.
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
     * Confirm the vendor order.
     */
    public function confirm(): void
    {
        $this->update(['status' => 'confirmed']);
        $this->order->updateStatusBasedOnVendorOrders();
    }

    /**
     * Start processing the vendor order.
     */
    public function startProcessing(): void
    {
        $this->update(['status' => 'processing']);
    }

    /**
     * Ship the vendor order.
     */
    public function ship(string $trackingNumber = null): void
    {
        $this->update([
            'status' => 'shipped',
            'tracking_number' => $trackingNumber
        ]);
        $this->order->updateStatusBasedOnVendorOrders();
    }

    /**
     * Deliver the vendor order.
     */
    public function deliver(): void
    {
        $this->update(['status' => 'delivered']);
        $this->order->updateStatusBasedOnVendorOrders();
    }

    /**
     * Cancel the vendor order.
     */
    public function cancel(string $reason = null): void
    {
        $this->update([
            'status' => 'cancelled',
            'notes' => $reason ? ($this->notes . "\n\nCancelled: " . $reason) : $this->notes
        ]);
        $this->order->updateStatusBasedOnVendorOrders();
    }

    /**
     * Update tracking number.
     */
    public function updateTrackingNumber(string $trackingNumber): void
    {
        $this->update(['tracking_number' => $trackingNumber]);
    }

    /**
     * Add notes to the vendor order.
     */
    public function addNotes(string $notes): void
    {
        $this->update([
            'notes' => $this->notes ? $this->notes . "\n\n" . $notes : $notes
        ]);
    }

    /**
     * Check if tracking number is available.
     */
    public function hasTrackingNumber(): bool
    {
        return !empty($this->tracking_number);
    }

    /**
     * Get tracking URL (placeholder for integration).
     */
    public function getTrackingUrlAttribute(): ?string
    {
        if (!$this->hasTrackingNumber()) {
            return null;
        }

        // This would be replaced with actual tracking service URL
        return "https://track.example.com/" . $this->tracking_number;
    }

    /**
     * Get commission amount for vendor.
     */
    public function getCommissionAmountAttribute(): float
    {
        if (!$this->vendorStore) {
            return 0;
        }

        return $this->subtotal * ($this->vendorStore->commission_rate / 100);
    }

    /**
     * Get vendor earnings after commission.
     */
    public function getVendorEarningsAttribute(): float
    {
        return $this->subtotal - $this->commission_amount;
    }

    /**
     * Get formatted commission amount.
     */
    public function getFormattedCommissionAmountAttribute(): string
    {
        return '$' . number_format($this->commission_amount, 2);
    }

    /**
     * Get formatted vendor earnings.
     */
    public function getFormattedVendorEarningsAttribute(): string
    {
        return '$' . number_format($this->vendor_earnings, 2);
    }

    /**
     * Get next possible status transitions.
     */
    public function getNextStatuses(): array
    {
        return match($this->status) {
            'pending' => ['confirmed', 'cancelled'],
            'confirmed' => ['processing', 'cancelled'],
            'processing' => ['shipped', 'cancelled'],
            'shipped' => ['delivered'],
            'delivered' => [],
            'cancelled' => [],
            default => [],
        };
    }

    /**
     * Check if status can be changed to target status.
     */
    public function canChangeStatusTo(string $status): bool
    {
        return in_array($status, $this->getNextStatuses());
    }
}
