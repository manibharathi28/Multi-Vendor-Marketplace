<?php

namespace App\Policies;

use Illuminate\Auth\Access\Response;
use App\Models\Product;
use App\Models\User;

class ProductPolicy
{
    /**
     * Determine whether the user can view any products.
     */
    public function viewAny(User $user): bool
    {
        // All authenticated users can view products (filtered in controller)
        return true;
    }

    /**
     * Determine whether the user can view the specific product.
     */
    public function view(User $user, Product $product): bool
    {
        // Admins can view any product
        if ($user->hasRole('admin')) {
            return true;
        }

        // Vendors can only view their own products
        if ($user->hasRole('vendor')) {
            return $product->vendor_id === $user->vendorStore->id;
        }

        // Buyers can view only active products
        if ($user->hasRole('buyer')) {
            return $product->isActive();
        }

        return false;
    }

    /**
     * Determine whether the user can create products.
     */
    public function create(User $user): bool
    {
        // Only vendors can create products
        if (!$user->hasRole('vendor')) {
            return false;
        }

        // Vendor must have an approved store
        if (!$user->hasVendorStore() || !$user->vendorStore->isApproved()) {
            return false;
        }

        return true;
    }

    /**
     * Determine whether the user can update the product.
     */
    public function update(User $user, Product $product): bool
    {
        // Admins can update any product
        if ($user->hasRole('admin')) {
            return true;
        }

        // Vendors can only update their own products
        if ($user->hasRole('vendor')) {
            return $product->vendor_id === $user->vendorStore->id;
        }

        return false;
    }

    /**
     * Determine whether the user can delete the product.
     */
    public function delete(User $user, Product $product): bool
    {
        // Admins can delete any product
        if ($user->hasRole('admin')) {
            return true;
        }

        // Vendors can only delete their own products
        if ($user->hasRole('vendor')) {
            return $product->vendor_id === $user->vendorStore->id;
        }

        return false;
    }

    /**
     * Determine whether the user can restore the product.
     */
    public function restore(User $user, Product $product): bool
    {
        // Admins can restore any product
        if ($user->hasRole('admin')) {
            return true;
        }

        // Vendors can only restore their own products
        if ($user->hasRole('vendor')) {
            return $product->vendor_id === $user->vendorStore->id;
        }

        return false;
    }

    /**
     * Determine whether the user can permanently delete the product.
     */
    public function forceDelete(User $user, Product $product): bool
    {
        // Only admins can permanently delete products
        return $user->hasRole('admin');
    }

    /**
     * Determine whether the user can manage product images.
     */
    public function manageImages(User $user, Product $product): bool
    {
        // Admins can manage any product images
        if ($user->hasRole('admin')) {
            return true;
        }

        // Vendors can only manage their own product images
        if ($user->hasRole('vendor')) {
            return $product->vendor_id === $user->vendorStore->id;
        }

        return false;
    }

    /**
     * Determine whether the user can update product status.
     */
    public function updateStatus(User $user, Product $product): bool
    {
        // Only admins can change product status (suspend/activate)
        return $user->hasRole('admin');
    }

    /**
     * Determine whether the user can view product analytics.
     */
    public function viewAnalytics(User $user, Product $product): bool
    {
        // Admins can view any product analytics
        if ($user->hasRole('admin')) {
            return true;
        }

        // Vendors can only view their own product analytics
        if ($user->hasRole('vendor')) {
            return $product->vendor_id === $user->vendorStore->id;
        }

        return false;
    }

    /**
     * Determine whether the user can duplicate the product.
     */
    public function duplicate(User $user, Product $product): bool
    {
        // Vendors can only duplicate their own products
        if ($user->hasRole('vendor')) {
            return $product->vendor_id === $user->vendorStore->id;
        }

        return false;
    }
}
