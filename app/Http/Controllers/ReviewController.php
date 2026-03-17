<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Review;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class ReviewController extends Controller
{
    /**
     * Display reviews for a product.
     */
    public function index(Request $request, Product $product)
    {
        $reviews = Review::where('product_id', $product->id)
            ->with(['user'])
            ->approved()
            ->when($request->rating, function ($query, $rating) {
                return $query->where('rating', $rating);
            })
            ->when($request->verified_only, function ($query) {
                return $query->verifiedPurchase();
            })
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        $ratingDistribution = Review::getRatingDistribution($product);

        return response()->json([
            'reviews' => $reviews,
            'rating_distribution' => $ratingDistribution,
            'product_stats' => [
                'avg_rating' => $product->avg_rating,
                'reviews_count' => $product->reviews_count,
            ],
        ]);
    }

    /**
     * Store a newly created review.
     */
    public function store(Request $request): JsonResponse
    {
        $user = Auth::user();

        $validated = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        $product = Product::findOrFail($validated['product_id']);

        // Policy check - user must be able to review this product
        $this->authorize('createForProduct', $product);

        try {
            $review = Review::createReview($user, $product, [
                'rating' => $validated['rating'],
                'comment' => $validated['comment'],
            ]);

            Log::info('Review created', [
                'review_id' => $review->id,
                'user_id' => $user->id,
                'product_id' => $product->id,
                'rating' => $review->rating,
                'verified_purchase' => $review->is_verified_purchase,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Review submitted successfully',
                'review' => $review->load('user'),
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to create review: ' . $e->getMessage(), [
                'user_id' => $user->id,
                'product_id' => $product->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'error' => 'Failed to submit review',
            ], 500);
        }
    }

    /**
     * Display the specified review.
     */
    public function show(Review $review)
    {
        $this->authorize('view', $review);

        $review->load(['user', 'product.vendorStore']);

        return response()->json([
            'review' => $review,
        ]);
    }

    /**
     * Update the specified review.
     */
    public function update(Request $request, Review $review): JsonResponse
    {
        $this->authorize('update', $review);

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $review->update([
                'rating' => $validated['rating'],
                'comment' => $validated['comment'],
            ]);

            // Update product rating
            Review::updateProductRating($review->product);

            Log::info('Review updated', [
                'review_id' => $review->id,
                'user_id' => Auth::id(),
                'new_rating' => $review->rating,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Review updated successfully',
                'review' => $review->fresh(),
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to update review: ' . $e->getMessage(), [
                'review_id' => $review->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'error' => 'Failed to update review',
            ], 500);
        }
    }

    /**
     * Remove the specified review.
     */
    public function destroy(Review $review): JsonResponse
    {
        $this->authorize('delete', $review);

        $productId = $review->product_id;

        try {
            $review->delete();

            // Update product rating
            Review::updateProductRating(Product::find($productId));

            Log::info('Review deleted', [
                'review_id' => $review->id,
                'user_id' => Auth::id(),
                'product_id' => $productId,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Review deleted successfully',
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to delete review: ' . $e->getMessage(), [
                'review_id' => $review->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'error' => 'Failed to delete review',
            ], 500);
        }
    }

    /**
     * Get user's reviewable products.
     */
    public function reviewableProducts(): JsonResponse
    {
        $user = Auth::user();

        $this->authorize('create', Review::class);

        $reviewableProducts = Review::getReviewableProductsForUser($user);

        return response()->json([
            'reviewable_products' => $reviewableProducts->map(function ($product) {
                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'slug' => $product->slug,
                    'price' => $product->price,
                    'formatted_price' => $product->formatted_price,
                    'primary_image_url' => $product->primary_image_url,
                    'vendor_store' => [
                        'name' => $product->vendorStore->name,
                        'slug' => $product->vendorStore->slug,
                    ],
                ];
            }),
        ]);
    }

    /**
     * Get user's reviews.
     */
    public function userReviews(): JsonResponse
    {
        $user = Auth::user();

        $reviews = Review::getUserReviews($user);

        return response()->json([
            'reviews' => $reviews->map(function ($review) {
                return [
                    'id' => $review->id,
                    'rating' => $review->rating,
                    'formatted_rating' => $review->formatted_rating,
                    'star_rating' => $review->star_rating,
                    'comment' => $review->comment,
                    'is_verified_purchase' => $review->is_verified_purchase,
                    'verified_purchase_badge' => $review->verified_purchase_badge,
                    'time_ago' => $review->time_ago,
                    'can_edit' => $review->canBeEditedBy($user),
                    'can_delete' => $review->canBeDeletedBy($user),
                    'product' => [
                        'id' => $review->product->id,
                        'name' => $review->product->name,
                        'slug' => $review->product->slug,
                        'primary_image_url' => $review->product->primary_image_url,
                        'vendor_store' => [
                            'name' => $review->product->vendorStore->name,
                            'slug' => $review->product->vendorStore->slug,
                        ],
                    ],
                    'order' => [
                        'id' => $review->orderItem?->order->id,
                        'created_at' => $review->orderItem?->order->created_at,
                    ],
                ];
            }),
        ]);
    }

    /**
     * Check if user can review a product.
     */
    public function canReview(Product $product): JsonResponse
    {
        $user = Auth::user();

        $canReview = Review::canUserReviewProduct($user, $product);

        return response()->json([
            'can_review' => $canReview,
            'reason' => $canReview ? null : 'You can only review products you have purchased and have been delivered.',
        ]);
    }

    /**
     * Mark review as helpful (for future implementation).
     */
    public function markHelpful(Request $request, Review $review): JsonResponse
    {
        $this->authorize('markHelpful', $review);

        // This would require a separate table for helpful votes
        // For now, return a placeholder response

        return response()->json([
            'success' => true,
            'message' => 'Review marked as helpful',
        ]);
    }

    /**
     * Flag review as inappropriate (for future implementation).
     */
    public function flag(Request $request, Review $review): JsonResponse
    {
        $this->authorize('flag', $review);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        // This would require a separate table for flags
        // For now, log the flag and return response

        Log::warning('Review flagged', [
            'review_id' => $review->id,
            'user_id' => Auth::id(),
            'reason' => $validated['reason'],
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Review has been flagged for review',
        ]);
    }

    /**
     * Get review statistics for admin/vendor dashboard.
     */
    public function statistics(Request $request): JsonResponse
    {
        $user = Auth::user();

        $this->authorize('viewStatistics', Review::class);

        $query = Review::query();

        // Vendors can only see stats for their products
        if ($user->isVendor()) {
            $query->whereHas('product', function ($query) use ($user) {
                $query->where('vendor_id', $user->vendorStore->id);
            });
        }

        $stats = [
            'total_reviews' => $query->count(),
            'approved_reviews' => $query->approved()->count(),
            'pending_reviews' => $query->where('is_approved', false)->count(),
            'verified_purchase_reviews' => $query->verifiedPurchase()->count(),
            'average_rating' => $query->approved()->avg('rating'),
            'rating_distribution' => $query->approved()
                ->selectRaw('rating, COUNT(*) as count')
                ->groupBy('rating')
                ->pluck('count', 'rating')
                ->toArray(),
        ];

        return response()->json([
            'statistics' => $stats,
        ]);
    }
}
