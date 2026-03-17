<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'order_id',
        'vendor_order_id',
        'product_id',
        'vendor_id',
        'quantity',
        'unit_price',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'quantity' => 'integer',
        'unit_price' => 'decimal:2',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the order that owns the order item.
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Get the vendor order that owns the order item.
     */
    public function vendorOrder(): BelongsTo
    {
        return $this->belongsTo(VendorOrder::class);
    }

    /**
     * Get the product that owns the order item.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Get the vendor store that owns the order item.
     */
    public function vendorStore(): BelongsTo
    {
        return $this->belongsTo(VendorStore::class, 'vendor_id');
    }

    /**
     * Get the total price for this order item.
     */
    public function getTotalAttribute(): float
    {
        return $this->quantity * $this->unit_price;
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
    public function getFormattedUnitPriceAttribute(): string
    {
        return '$' . number_format($this->unit_price, 2);
    }

    /**
     * Get the product name (accessor for ease of use).
     */
    public function getProductNameAttribute(): string
    {
        return $this->product?->name ?? 'Product not available';
    }

    /**
     * Get the product slug.
     */
    public function getProductSlugAttribute(): string
    {
        return $this->product?->slug ?? '';
    }

    /**
     * Get the product URL.
     */
    public function getProductUrlAttribute(): string
    {
        return $this->product?->url ?? '';
    }

    /**
     * Get the primary image URL.
     */
    public function getProductImageUrlAttribute(): string
    {
        return $this->product?->primary_image_url ?? '';
    }

    /**
     * Get the vendor store name.
     */
    public function getVendorStoreNameAttribute(): string
    {
        return $this->vendorStore?->name ?? 'Unknown Vendor';
    }

    /**
     * Get the vendor store slug.
     */
    public function getVendorStoreSlugAttribute(): string
    {
        return $this->vendorStore?->slug ?? '';
    }

    /**
     * Get the vendor store URL.
     */
    public function getVendorStoreUrlAttribute(): string
    {
        return $this->vendorStore?->url ?? '';
    }

    /**
     * Check if the product is still available.
     */
    public function isProductAvailable(): bool
    {
        return $this->product && $this->product->isActive();
    }

    /**
     * Check if the product is still in stock.
     */
    public function isProductInStock(): bool
    {
        return $this->product && $this->product->isInStock();
    }

    /**
     * Get the current product price (may differ from order price).
     */
    public function getCurrentProductPriceAttribute(): ?float
    {
        return $this->product?->price;
    }

    /**
     * Check if the product price has changed since order.
     */
    public function hasPriceChanged(): bool
    {
        $currentPrice = $this->current_product_price;
        return $currentPrice && $currentPrice != $this->unit_price;
    }

    /**
     * Get the price difference.
     */
    public function getPriceDifferenceAttribute(): ?float
    {
        $currentPrice = $this->current_product_price;
        if (!$currentPrice) {
            return null;
        }

        return $currentPrice - $this->unit_price;
    }

    /**
     * Get the price difference percentage.
     */
    public function getPriceDifferencePercentageAttribute(): ?float
    {
        $difference = $this->price_difference;
        if (!$difference || $this->unit_price == 0) {
            return null;
        }

        return ($difference / $this->unit_price) * 100;
    }

    /**
     * Check if the product is on sale currently.
     */
    public function isProductOnSale(): bool
    {
        return $this->product && $this->product->isOnSale();
    }

    /**
     * Get the current product compare price.
     */
    public function getCurrentProductComparePriceAttribute(): ?float
    {
        return $this->product?->compare_price;
    }

    /**
     * Get the product rating.
     */
    public function getProductRatingAttribute(): float
    {
        return $this->product?->avg_rating ?? 0;
    }

    /**
     * Get the product reviews count.
     */
    public function getProductReviewsCountAttribute(): int
    {
        return $this->product?->reviews_count ?? 0;
    }

    /**
     * Get the product category name.
     */
    public function getProductCategoryNameAttribute(): string
    {
        return $this->product?->category?->name ?? 'Uncategorized';
    }

    /**
     * Get the product category slug.
     */
    public function getProductCategorySlugAttribute(): string
    {
        return $this->product?->category?->slug ?? '';
    }
}
