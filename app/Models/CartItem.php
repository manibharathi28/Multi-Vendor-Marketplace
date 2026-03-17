<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CartItem extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'cart_id',
        'product_id',
        'quantity',
        'price_snapshot',
        'compare_price_snapshot',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'quantity' => 'integer',
        'price_snapshot' => 'decimal:2',
        'compare_price_snapshot' => 'decimal:2',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the cart that owns the cart item.
     */
    public function cart(): BelongsTo
    {
        return $this->belongsTo(Cart::class);
    }

    /**
     * Get the product that owns the cart item.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Get the total price for this cart item.
     */
    public function getTotalAttribute(): float
    {
        return $this->quantity * $this->price_snapshot;
    }

    /**
     * Get the formatted total price.
     */
    public function getFormattedTotalAttribute(): string
    {
        return '$' . number_format($this->total, 2);
    }

    /**
     * Get the formatted unit price.
     */
    public function getFormattedPriceAttribute(): string
    {
        return '$' . number_format($this->price_snapshot, 2);
    }

    /**
     * Get the formatted compare price.
     */
    public function getFormattedComparePriceAttribute(): ?string
    {
        return $this->compare_price_snapshot ? '$' . number_format($this->compare_price_snapshot, 2) : null;
    }

    /**
     * Check if the product is on sale in the cart.
     */
    public function isOnSale(): bool
    {
        return $this->compare_price_snapshot && $this->compare_price_snapshot > $this->price_snapshot;
    }

    /**
     * Get the discount percentage.
     */
    public function getDiscountPercentageAttribute(): ?int
    {
        if (!$this->isOnSale()) {
            return null;
        }

        return round((($this->compare_price_snapshot - $this->price_snapshot) / $this->compare_price_snapshot) * 100);
    }

    /**
     * Check if the product is still in stock.
     */
    public function isInStock(): bool
    {
        return $this->product && $this->product->isInStock();
    }

    /**
     * Check if the requested quantity is available.
     */
    public function isQuantityAvailable(): bool
    {
        return $this->product && $this->product->stock >= $this->quantity;
    }

    /**
     * Get the vendor store for this cart item.
     */
    public function getVendorStoreAttribute(): ?VendorStore
    {
        return $this->product?->vendorStore;
    }

    /**
     * Get the vendor ID for this cart item.
     */
    public function getVendorIdAttribute(): ?int
    {
        return $this->product?->vendor_id;
    }

    /**
     * Update quantity and validate stock.
     */
    public function updateQuantity(int $quantity): bool
    {
        if ($quantity <= 0) {
            return $this->delete();
        }

        if ($this->product && $this->product->track_stock && $quantity > $this->product->stock) {
            return false; // Not enough stock
        }

        return $this->update(['quantity' => $quantity]);
    }

    /**
     * Increment quantity with stock validation.
     */
    public function incrementQuantity(int $amount = 1): bool
    {
        $newQuantity = $this->quantity + $amount;

        if ($this->product && $this->product->track_stock && $newQuantity > $this->product->stock) {
            return false; // Not enough stock
        }

        return $this->increment('quantity', $amount);
    }

    /**
     * Decrement quantity.
     */
    public function decrementQuantity(int $amount = 1): bool
    {
        $newQuantity = $this->quantity - $amount;

        if ($newQuantity <= 0) {
            return $this->delete();
        }

        return $this->decrement('quantity', $amount);
    }
}
