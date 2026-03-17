<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cart extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the user that owns the cart.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the items in the cart.
     */
    public function items(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    /**
     * Get the total value of the cart.
     */
    public function getTotalAttribute(): float
    {
        return $this->items->sum(function ($item) {
            return $item->quantity * $item->price_snapshot;
        });
    }

    /**
     * Get the total number of items in the cart.
     */
    public function getTotalItemsAttribute(): int
    {
        return $this->items->sum('quantity');
    }

    /**
     * Check if cart is empty.
     */
    public function isEmpty(): bool
    {
        return $this->items()->count() === 0;
    }

    /**
     * Get the total number of unique products in cart.
     */
    public function getUniqueProductsCountAttribute(): int
    {
        return $this->items()->count();
    }

    /**
     * Add item to cart or update quantity if exists.
     */
    public function addItem(Product $product, int $quantity = 1): CartItem
    {
        $cartItem = $this->items()->where('product_id', $product->id)->first();

        if ($cartItem) {
            // Update existing item quantity
            $cartItem->increment('quantity', $quantity);
            return $cartItem->fresh();
        } else {
            // Create new cart item with price snapshot
            return $this->items()->create([
                'product_id' => $product->id,
                'quantity' => $quantity,
                'price_snapshot' => $product->price,
                'compare_price_snapshot' => $product->compare_price,
            ]);
        }
    }

    /**
     * Update item quantity.
     */
    public function updateItem(Product $product, int $quantity): CartItem
    {
        $cartItem = $this->items()->where('product_id', $product->id)->first();

        if ($cartItem) {
            if ($quantity <= 0) {
                $cartItem->delete();
                return null;
            }
            
            $cartItem->update(['quantity' => $quantity]);
            return $cartItem->fresh();
        }

        return null;
    }

    /**
     * Remove item from cart.
     */
    public function removeItem(Product $product): bool
    {
        return $this->items()->where('product_id', $product->id)->delete() > 0;
    }

    /**
     * Clear all items from cart.
     */
    public function clear(): bool
    {
        return $this->items()->delete() > 0;
    }

    /**
     * Get cart items grouped by vendor.
     */
    public function getItemsByVendor(): \Illuminate\Support\Collection
    {
        return $this->items()->with('product.vendorStore.vendor')->get()->groupBy('product.vendor_store_id');
    }

    /**
     * Check if all items in cart are in stock.
     */
    public function allItemsInStock(): bool
    {
        return $this->items()->every(function ($item) {
            return $item->product->isInStock() && $item->product->stock >= $item->quantity;
        });
    }

    /**
     * Get out of stock items.
     */
    public function getOutOfStockItems(): \Illuminate\Database\Eloquent\Collection
    {
        return $this->items()->filter(function ($item) {
            return !$item->product->isInStock() || $item->product->stock < $item->quantity;
        });
    }

    /**
     * Get cart items for specific vendor.
     */
    public function getItemsForVendor(int $vendorId): \Illuminate\Database\Eloquent\Collection
    {
        return $this->items()->whereHas('product', function ($query) use ($vendorId) {
            $query->where('vendor_id', $vendorId);
        })->get();
    }

    /**
     * Get cart subtotal for specific vendor.
     */
    public function getSubtotalForVendor(int $vendorId): float
    {
        return $this->getItemsForVendor($vendorId)->sum(function ($item) {
            return $item->quantity * $item->price_snapshot;
        });
    }
}
