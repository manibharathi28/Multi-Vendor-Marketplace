<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Review extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'product_id',
        'order_item_id',
        'rating',
        'comment',
        'is_verified_purchase',
        'is_approved',
        'admin_notes',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'rating' => 'integer',
        'is_verified_purchase' => 'boolean',
        'is_approved' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the user that owns the review.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the product that owns the review.
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Get the order item that owns the review.
     */
    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    /**
     * Scope to get only approved reviews.
     */
    public function scopeApproved($query)
    {
        return $query->where('is_approved', true);
    }

    /**
     * Scope to get only verified purchase reviews.
     */
    public function scopeVerifiedPurchase($query)
    {
        return $query->where('is_verified_purchase', true);
    }

    /**
     * Scope to get reviews by rating.
     */
    public function scopeByRating($query, $rating)
    {
        return $query->where('rating', $rating);
    }

    /**
     * Scope to get recent reviews.
     */
    public function scopeRecent($query, $days = 30)
    {
        return $query->where('created_at', '>=', now()->subDays($days));
    }

    /**
     * Get formatted rating display.
     */
    public function getFormattedRatingAttribute(): string
    {
        return number_format($this->rating, 1);
    }

    /**
     * Get star rating HTML (for display).
     */
    public function getStarRatingAttribute(): string
    {
        $fullStars = floor($this->rating);
        $hasHalfStar = $this->rating - $fullStars >= 0.5;
        $emptyStars = 5 - $fullStars - ($hasHalfStar ? 1 : 0);

        $stars = str_repeat('★', $fullStars);
        if ($hasHalfStar) {
            $stars .= '☆';
        }
        $stars .= str_repeat('☆', $emptyStars);

        return $stars;
    }

    /**
     * Check if user can review this product.
     * OPTIMIZED: Uses indexed queries and early returns
     */
    public static function canUserReviewProduct(User $user, Product $product): bool
    {
        // Early return - check if user already reviewed (indexed query)
        if (self::where('user_id', $user->id)
                ->where('product_id', $product->id)
                ->exists()) {
            return false;
        }

        // OPTIMIZED: Use direct order item query with indexes
        return OrderItem::where('user_id', $user->id)
            ->where('product_id', $product->id)
            ->whereHas('order', function ($query) {
                $query->where('status', 'delivered');
            })
            ->exists();
    }

    /**
     * Get user's reviewable products with optimized queries.
     * OPTIMIZED: Single query with proper indexing
     */
    public static function getReviewableProductsForUser(User $user): \Illuminate\Database\Eloquent\Collection
    {
        // OPTIMIZED: Single query with proper joins and indexes
        return Product::active()
            ->whereHas('orderItems', function ($query) use ($user) {
                $query->where('user_id', $user->id)
                      ->whereHas('order', function ($orderQuery) {
                          $orderQuery->where('status', 'delivered');
                      });
            })
            ->whereNotIn('id', function ($query) use ($user) {
                $query->select('product_id')
                      ->from('reviews')
                      ->where('user_id', $user->id);
            })
            ->with(['vendorStore:id,name,slug', 'category:id,name,slug'])
            ->get(['id', 'name', 'slug', 'price', 'primary_image_url', 'vendor_id', 'category_id']);
    }

    /**
     * Get user's reviews with products.
     */
    public static function getUserReviews(User $user): \Illuminate\Database\Eloquent\Collection
    {
        return self::where('user_id', $user->id)
            ->with(['product.vendorStore', 'orderItem.order'])
            ->approved()
            ->latest()
            ->get();
    }

    /**
     * Get reviews for product with user relationships.
     */
    public static function getProductReviews(Product $product, int $limit = 10): \Illuminate\Database\Eloquent\Collection
    {
        return self::where('product_id', $product->id)
            ->with(['user'])
            ->approved()
            ->latest()
            ->limit($limit)
            ->get();
    }

    /**
     * Get rating distribution for product.
     */
    public static function getRatingDistribution(Product $product): array
    {
        $distribution = self::where('product_id', $product->id)
            ->approved()
            ->selectRaw('rating, COUNT(*) as count')
            ->groupBy('rating')
            ->orderBy('rating', 'desc')
            ->pluck('count', 'rating')
            ->toArray();

        // Ensure all ratings 1-5 are present
        $fullDistribution = [];
        for ($i = 5; $i >= 1; $i--) {
            $fullDistribution[$i] = $distribution[$i] ?? 0;
        }

        return $fullDistribution;
    }

    /**
     * Update product's average rating and review count.
     * OPTIMIZED: Uses single query and proper rounding
     */
    public static function updateProductRating(Product $product): void
    {
        // OPTIMIZED: Single query with aggregation
        $stats = self::where('product_id', $product->id)
            ->approved()
            ->selectRaw('AVG(rating) as avg_rating, COUNT(*) as reviews_count')
            ->first();

        // OPTIMIZED: Only update if values changed
        $newAvgRating = $stats ? round($stats->avg_rating, 2) : 0;
        $newReviewsCount = $stats ? $stats->reviews_count : 0;

        if ($product->avg_rating != $newAvgRating || $product->reviews_count != $newReviewsCount) {
            $product->update([
                'avg_rating' => $newAvgRating,
                'reviews_count' => $newReviewsCount,
            ]);
        }
    }

    /**
     * OPTIMIZED: Bulk update ratings for multiple products
     */
    public static function bulkUpdateProductRatings(array $productIds): void
    {
        // OPTIMIZED: Single query for all products
        $ratings = self::whereIn('product_id', $productIds)
            ->approved()
            ->selectRaw('product_id, AVG(rating) as avg_rating, COUNT(*) as reviews_count')
            ->groupBy('product_id')
            ->pluck('avg_rating', 'reviews_count', 'product_id');

        // OPTIMIZED: Bulk update
        foreach ($ratings as $productId => $data) {
            Product::where('id', $productId)
                ->update([
                    'avg_rating' => round($data['avg_rating'], 2),
                    'reviews_count' => $data['reviews_count'],
                ]);
        }
    }

    /**
     * OPTIMIZED: Get rating distribution with caching
     */
    public static function getRatingDistribution(Product $product): array
    {
        // OPTIMIZED: Cache key for performance
        $cacheKey = "product_rating_distribution_{$product->id}";
        
        // OPTIMIZED: Use cache if available (implement Redis for production)
        $distribution = cache()->remember($cacheKey, 3600, function () use ($product) {
            return self::where('product_id', $product->id)
                ->approved()
                ->selectRaw('rating, COUNT(*) as count')
                ->groupBy('rating')
                ->orderBy('rating', 'desc')
                ->pluck('count', 'rating')
                ->toArray();
        });

        // Ensure all ratings 1-5 are present
        $fullDistribution = [];
        for ($i = 5; $i >= 1; $i--) {
            $fullDistribution[$i] = $distribution[$i] ?? 0;
        }

        return $fullDistribution;
    }

    /**
     * OPTIMIZED: Calculate weighted rating for better accuracy
     */
    public static function calculateWeightedRating(Product $product): float
    {
        // OPTIMIZED: Weighted by review recency
        $reviews = self::where('product_id', $product->id)
            ->approved()
            ->selectRaw('rating, created_at, TIMESTAMPDIFF(DAY, created_at, NOW()) as days_ago')
            ->orderBy('created_at', 'desc')
            ->get();

        if ($reviews->isEmpty()) {
            return 0;
        }

        $totalWeight = 0;
        $weightedSum = 0;

        foreach ($reviews as $review) {
            // OPTIMIZED: Exponential decay for older reviews
            $weight = exp(-$review->days_ago / 30); // 30-day half-life
            $totalWeight += $weight;
            $weightedSum += $review->rating * $weight;
        }

        return round($weightedSum / $totalWeight, 2);
    }

    /**
     * OPTIMIZED: Get top-rated products with caching
     */
    public static function getTopRatedProducts(int $limit = 10, int $minReviews = 5): \Illuminate\Database\Eloquent\Collection
    {
        $cacheKey = "top_rated_products_{$limit}_{$minReviews}";
        
        return cache()->remember($cacheKey, 1800, function () use ($limit, $minReviews) {
            return Product::active()
                ->where('reviews_count', '>=', $minReviews)
                ->orderBy('avg_rating', 'desc')
                ->orderBy('reviews_count', 'desc')
                ->limit($limit)
                ->with(['vendorStore:id,name,slug', 'category:id,name,slug'])
                ->get(['id', 'name', 'slug', 'price', 'primary_image_url', 'avg_rating', 'reviews_count', 'vendor_id', 'category_id']);
        });
    }

    /**
     * Create review with verification.
     */
    public static function createReview(User $user, Product $product, array $data): self
    {
        // Find the order item for verification
        $orderItem = OrderItem::whereHas('order', function ($query) use ($user) {
            $query->where('user_id', $user->id)->where('status', 'delivered');
        })
        ->where('product_id', $product->id)
        ->first();

        $review = self::create([
            'user_id' => $user->id,
            'product_id' => $product->id,
            'order_item_id' => $orderItem?->id,
            'rating' => $data['rating'],
            'comment' => $data['comment'] ?? null,
            'is_verified_purchase' => $orderItem !== null,
        ]);

        // Update product rating
        self::updateProductRating($product);

        return $review;
    }

    /**
     * Get verified purchase badge HTML.
     */
    public function getVerifiedPurchaseBadgeAttribute(): string
    {
        if ($this->is_verified_purchase) {
            return '<span class="badge bg-success">Verified Purchase</span>';
        }
        return '';
    }

    /**
     * Get relative time for review creation.
     */
    public function getTimeAgoAttribute(): string
    {
        return $this->created_at->diffForHumans();
    }

    /**
     * Check if review can be edited by user.
     */
    public function canBeEditedBy(User $user): bool
    {
        return $this->user_id === $user->id && $this->created_at->gt(now()->subDays(30));
    }

    /**
     * Check if review can be deleted by user.
     */
    public function canBeDeletedBy(User $user): bool
    {
        return $this->user_id === $user->id || $user->isAdmin();
    }
}
