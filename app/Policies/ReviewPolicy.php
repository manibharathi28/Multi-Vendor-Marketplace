<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Review;
use App\Models\Product;

class ReviewPolicy
{
    /**
     * Determine whether the user can view any reviews.
     */
    public function viewAny(User $user): bool
    {
        return true; // Anyone can view reviews
    }

    /**
     * Determine whether the user can view the review.
     */
    public function view(User $user, Review $review): bool
    {
        // Anyone can view approved reviews
        if ($review->is_approved) {
            return true;
        }

        // Review owner can always view their own review
        return $user->id === $review->user_id;
    }

    /**
     * Determine whether the user can create reviews.
     */
    public function create(User $user, Product $product = null): bool
    {
        // User must be a buyer
        if (!$user->isBuyer()) {
            return false;
        }

        // If product is provided, check if user can review it
        if ($product) {
            return Review::canUserReviewProduct($user, $product);
        }

        return true; // General create permission (used for reviewable products list)
    }

    /**
     * Determine whether the user can create a review for the specific product.
     */
    public function createForProduct(User $user, Product $product): bool
    {
        // Must be a buyer
        if (!$user->isBuyer()) {
            return false;
        }

        // Must have purchased the product and order must be delivered
        if (!Review::canUserReviewProduct($user, $product)) {
            return false;
        }

        // Product must be active
        if (!$product->isActive()) {
            return false;
        }

        return true;
    }

    /**
     * Determine whether the user can update the review.
     */
    public function update(User $user, Review $review): bool
    {
        // Only review owner can update
        if ($user->id !== $review->user_id) {
            return false;
        }

        // Can only edit within 30 days of creation
        if (!$review->canBeEditedBy($user)) {
            return false;
        }

        return true;
    }

    /**
     * Determine whether the user can delete the review.
     */
    public function delete(User $user, Review $review): bool
    {
        // Review owner can delete their own review
        if ($user->id === $review->user_id) {
            return true;
        }

        // Admin can delete any review
        if ($user->isAdmin()) {
            return true;
        }

        // Product owner can delete reviews on their products
        if ($user->isVendor() && $review->product->vendor_id === $user->vendorStore->id) {
            return true;
        }

        return false;
    }

    /**
     * Determine whether the user can approve the review.
     */
    public function approve(User $user, Review $review): bool
    {
        // Only admin can approve reviews
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can moderate the review.
     */
    public function moderate(User $user, Review $review): bool
    {
        // Only admin can moderate reviews
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can view unapproved reviews.
     */
    public function viewUnapproved(User $user): bool
    {
        // Only admin can view unapproved reviews
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can see review analytics.
     */
    public function viewAnalytics(User $user): bool
    {
        // Admin can see all analytics
        if ($user->isAdmin()) {
            return true;
        }

        // Vendors can see analytics for their products
        if ($user->isVendor()) {
            return true;
        }

        return false;
    }

    /**
     * Determine whether the user can bulk delete reviews.
     */
    public function bulkDelete(User $user): bool
    {
        // Only admin can bulk delete reviews
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can export reviews.
     */
    public function export(User $user): bool
    {
        // Admin can export all reviews
        if ($user->isAdmin()) {
            return true;
        }

        // Vendors can export reviews for their products
        if ($user->isVendor()) {
            return true;
        }

        return false;
    }

    /**
     * Determine whether the user can respond to reviews (vendor feature).
     */
    public function respond(User $user, Review $review): bool
    {
        // Only vendors can respond to reviews on their products
        if ($user->isVendor() && $review->product->vendor_id === $user->vendorStore->id) {
            return true;
        }

        return false;
    }

    /**
     * Determine whether the user can flag a review as inappropriate.
     */
    public function flag(User $user, Review $review): bool
    {
        // Any authenticated user can flag a review
        // (except the review owner)
        return $user->id !== $review->user_id;
    }

    /**
     * Determine whether the user can see flagged reviews.
     */
    public function viewFlagged(User $user): bool
    {
        // Only admin can see flagged reviews
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can mark a review as helpful.
     */
    public function markHelpful(User $user, Review $review): bool
    {
        // Any authenticated user can mark a review as helpful
        // (except the review owner)
        return $user->id !== $review->user_id;
    }

    /**
     * Determine whether the user can view review statistics.
     */
    public function viewStatistics(User $user): bool
    {
        // Admin can see all statistics
        if ($user->isAdmin()) {
            return true;
        }

        // Vendors can see statistics for their products
        if ($user->isVendor()) {
            return true;
        }

        return false;
    }
}
